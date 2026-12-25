<?php
declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Http\Request;
use App\Http\Response;
use App\Plan;
use App\YooKassa;
use DateTimeImmutable;
use PDO;

final class PaymentController
{
    private const PRICES = ['magic'=>'490.00','business'=>'1490.00'];

    public function __construct(private Database $db, private ?YooKassa $gateway) {}

    private function order(string $where, array $params): ?array
    {
        $st = $this->db->pdo()->prepare("SELECT *, created_at < NOW() - INTERVAL 23 HOUR AS stale
            FROM plan_payments WHERE shop_id=? AND is_test=? AND $where");
        $st->execute([$this->gateway->shop, (int)($this->gateway->mode === 'test'), ...$params]);
        return $st->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function checkout(Request $request): Response
    {
        if (!$this->gateway) return Response::json(['error'=>'disabled'],503);
        $uid = (int)$request->attributes['user_id'];
        $plan = $request->body['plan'] ?? null;
        if (!is_string($plan) || !isset(self::PRICES[$plan])) return Response::json(['error'=>'invalid_plan'],422);
        $db = $this->db->pdo();
        $db->beginTransaction();
        try {
            $sub = Plan::subscription($db, $uid, true);
            if (!$sub || ($sub['fairy_plan'] !== 'free' && ($sub['fairy_plan'] !== $plan || !$sub['plan_until']))) {
                return Response::json(['error'=>'active_plan'],409);
            }
            $pending = $db->prepare("SELECT id FROM plan_requests WHERE user_id=? AND status='pending'");
            $pending->execute([$uid]);
            if ($pending->fetchColumn()) return Response::json(['error'=>'pending_request'],409);
            $order = $this->order("user_id=? AND status='pending'", [$uid]);
            if (!$order) {
                $email = $db->prepare('SELECT email FROM users WHERE id=?');
                $email->execute([$uid]);
                $address = $email->fetchColumn();
                if (!filter_var($address, FILTER_VALIDATE_EMAIL)) return Response::json(['error'=>'invalid_email'],422);
                $id = bin2hex(random_bytes(16));
                $db->prepare('INSERT INTO plan_payments(order_id,user_id,plan,amount,receipt_email,shop_id,is_test) VALUES(?,?,?,?,?,?,?)')
                    ->execute([$id,$uid,$plan,self::PRICES[$plan],$address,$this->gateway->shop,(int)($this->gateway->mode === 'test')]);
                $order = $this->order('order_id=?', [$id]);
            }
            $db->commit();
        } finally {
            if ($db->inTransaction()) $db->rollBack();
        }
        // Never hold the account lock during a network call.
        return $this->sync($order, $plan);
    }

    public function check(Request $request): Response
    {
        if (!$this->gateway) return Response::json(['error'=>'disabled'],503);
        $id = $request->body['order_id'] ?? '';
        if (!is_string($id)) return Response::json(['error'=>'invalid_order'],422);
        $order = $this->order('user_id=? AND order_id=?', [(int)$request->attributes['user_id'],$id]);
        if (!$order) return Response::json(['error'=>'not_found'],404);
        return $this->sync($order);
    }

    public function notify(Request $request): Response
    {
        if (!$this->gateway) return Response::json(['error'=>'disabled'],503);
        $id = $request->body['object']['id'] ?? null;
        $key = $request->body['object']['metadata']['order_id'] ?? null;
        if (!is_string($id) || !is_string($key) || !preg_match('/^[a-zA-Z0-9-]{1,64}$/D', $id)) {
            return Response::json(['ignored'=>true]);
        }
        $order = $this->order('order_id=?', [$key]);
        if (!$order || ($order['payment_id'] && $order['payment_id'] !== $id)) return Response::json(['ignored'=>true]);
        if ($order['status'] !== 'pending') return Response::json(['ok'=>true]);
        // Only the authenticated API response is authoritative.
        $result = $this->sync($order, null, $id);
        return Response::json(['ok'=>$result->status === 200], $result->status);
    }

    private function sync(array $order, ?string $requested = null, ?string $notificationId = null): Response
    {
        $url = null;
        if ($order['status'] === 'pending') {
            $id = $order['payment_id'] ?? $notificationId;
            // Do not reuse a creation key beyond the provider's idempotence window.
            if (!$id && (!$requested || $order['stale'])) return Response::json(['error'=>'check_order'],409);
            try {
                $payment = $id ? $this->gateway->get($id) : $this->gateway->create($order);
            } catch (\RuntimeException) {
                return Response::json(['error'=>'provider_unavailable'],502);
            }
            if (($id && $payment['id'] !== $id) || !$this->apply($order, $payment)) {
                return Response::json(['error'=>'unverified'],502);
            }
            $order = $this->order('order_id=?', [$order['order_id']]);
            if ($requested === $order['plan'] && $order['status'] === 'pending') {
                $url = $payment['confirmation']['confirmation_url'] ?? null;
                if (!is_string($url) || !str_starts_with($url,'https://')) $url = null;
            }
        }
        return Response::json(['order_id'=>$order['order_id'],'plan'=>$order['plan'],'status'=>$order['status'],'url'=>$url]);
    }

    private function apply(array $order, array $payment): bool
    {
        if (($payment['metadata']['order_id'] ?? null) !== $order['order_id']
            || ($payment['amount']['currency'] ?? null) !== 'RUB'
            || ($payment['amount']['value'] ?? null) !== $order['amount']
            || ($payment['test'] ?? null) !== (bool)$order['is_test']
            || (string)($payment['recipient']['account_id'] ?? '') !== $order['shop_id']
            || empty($payment['id'])) return false;
        $status = $payment['status'] ?? '';
        if (!in_array($status, ['pending','succeeded','canceled'], true)
            || ($status === 'succeeded' && ($payment['paid'] ?? null) !== true)) return false;

        $db = $this->db->pdo();
        $db->beginTransaction();
        try {
            $uid = (int)$order['user_id'];
            $sub = Plan::subscription($db, $uid, true);
            $current = $this->order('order_id=? FOR UPDATE', [$order['order_id']]);
            if (!$current || ($current['payment_id'] && $current['payment_id'] !== $payment['id'])) return false;
            if ($current['status'] !== 'pending') return true;
            $until = null;
            if ($status === 'succeeded') {
                if ($sub['fairy_plan'] === 'free' || ($sub['fairy_plan'] === $order['plan'] && $sub['plan_until'])) {
                    $until = self::endDate($sub['plan_until']);
                    $db->prepare('UPDATE users SET fairy_plan=?,plan_until=? WHERE id=?')->execute([$order['plan'],$until,$uid]);
                } else {
                    // A moderator changed the plan while checkout was open.
                    $status = 'review';
                }
            }
            $db->prepare('UPDATE plan_payments SET payment_id=?,status=?,plan_until=?,paid_at=IF(?,NOW(),NULL) WHERE order_id=?')
                ->execute([$payment['id'],$status,$until,(int)in_array($status,['succeeded','review'],true),$order['order_id']]);
            $db->commit();
            return true;
        } finally {
            if ($db->inTransaction()) $db->rollBack();
        }
    }

    public static function endDate(?string $until): string
    {
        $start = $until ? (new DateTimeImmutable($until))->modify('+1 day') : new DateTimeImmutable(Plan::today());
        $next = $start->modify('first day of next month');
        $days = min((int)$start->format('j') - 1, (int)$next->format('t'));
        return $next->modify("+$days days")->modify('-1 day')->format('Y-m-d');
    }
}
