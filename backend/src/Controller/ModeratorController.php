<?php

declare(strict_types=1);

namespace App\Controller;

use App\Plan;

use App\Database;
use App\Http\Request;
use App\Http\Response;
use PDO;

final class ModeratorController
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    public function list(Request $request): Response
    {
        $st = $this->db->pdo()->query(
            'SELECT a.id, a.user_id, a.site_url, a.status, a.widget_token, a.moderator_note, a.created_at, u.login AS user_login
             FROM widget_applications a
             JOIN users u ON u.id = a.user_id
             ORDER BY a.id DESC',
        );
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['user_id'] = (int) $r['user_id'];
        }
        unset($r);
        $clients = $this->db->pdo()->query("SELECT id, login, fairy_plan, plan_until FROM users WHERE role='client' ORDER BY login")->fetchAll(PDO::FETCH_ASSOC);
        $today = Plan::today();
        $plans = [];
        foreach ($clients as &$client) {
            if ($client['plan_until'] !== null && $client['plan_until'] < $today) {
                $client['fairy_plan'] = 'free';
                $client['plan_until'] = null;
            }
            $plans[$client['id']] = $client['fairy_plan'];
        }
        unset($client);
        $pending = $this->db->pdo()->query("SELECT p.id,p.user_id,p.from_plan,p.target_plan,p.created_at,u.login,u.email
            FROM plan_requests p JOIN users u ON u.id=p.user_id WHERE p.status='pending' ORDER BY p.id")
            ->fetchAll(PDO::FETCH_ASSOC);
        foreach ($pending as &$item) {
            $item['current_plan'] = $plans[$item['user_id']];
        }
        unset($item);
        return Response::json(['today'=>$today, 'applications'=>$rows, 'clients'=>$clients, 'plan_requests'=>$pending]);
    }

    public function changePlan(Request $request): Response
    {
        $uid = (int)$request->attributes['route_params']['id'];
        $plan = $request->body['plan'] ?? null;
        if (!is_string($plan) || !isset(Plan::LIMITS[$plan])) {
            return Response::json(['error'=>'invalid_plan'], 422);
        }
        return $this->applyPlan($request, $uid, $plan);
    }

    public function decidePlan(Request $request): Response
    {
        if (!in_array($request->body['decision'] ?? null, ['approve','reject'], true)
            || !is_int($request->body['request_id'] ?? null)) {
            return Response::json(['error'=>'invalid_decision'],422);
        }
        return $this->applyPlan($request, (int)$request->attributes['route_params']['id'], null);
    }

    private function applyPlan(Request $request, int $uid, ?string $plan): Response
    {
        $db = $this->db->pdo();
        $db->beginTransaction();
        try {
            $subscription = Plan::subscription($db, $uid, true);
            $current = $subscription['fairy_plan'] ?? null;
            if (!$current) return Response::json(['error'=>'not_found'],404);
            $st = $db->prepare("SELECT id,target_plan FROM plan_requests WHERE user_id=? AND status='pending' FOR UPDATE");
            $st->execute([$uid]);
            $pending = $st->fetch(PDO::FETCH_ASSOC);
            if ($plan === null) {
                if (!$pending || (int)$pending['id'] !== $request->body['request_id']) {
                    return Response::json(['error'=>'already_processed'],409);
                }
                $status = $request->body['decision'] === 'approve' ? 'approved' : 'rejected';
                $plan = $status === 'approved' ? $pending['target_plan'] : $current;
            } elseif ($pending && $plan !== $current) {
                $status = $pending['target_plan'] === $plan ? 'approved' : 'superseded';
            }
            $until = null;
            if (($status ?? null) === 'rejected') {
                $until = $subscription['plan_until'];
            } elseif ($plan !== 'free') {
                $until = $request->body['plan_until'] ?? null;
                if (!Plan::validEndDate($until)) {
                    return Response::json(['error'=>'invalid_plan_until','message'=>'Укажите сегодняшнюю или более позднюю дату по Москве'],422);
                }
            }
            if (isset($status)) {
                $db->prepare('UPDATE plan_requests SET status=?,resolved_at=NOW(),moderator_id=?,plan_until=? WHERE id=?')
                    ->execute([$status,$request->attributes['user_id'],$status === 'approved' ? $until : null,$pending['id']]);
            }
            if ($plan !== $current || $until !== $subscription['plan_until']) {
                $db->prepare('UPDATE users SET fairy_plan=?, plan_until=? WHERE id=?')->execute([$plan,$until,$uid]);
            }
            $db->commit();
            return Response::json(['plan'=>$plan, 'plan_until'=>$until]);
        } finally {
            if ($db->inTransaction()) $db->rollBack();
        }
    }

    public function approve(Request $request): Response
    {
        $params = $request->attributes['route_params'] ?? [];
        $id = (int) ($params['id'] ?? 0);
        if ($id < 1) {
            return Response::json(['error' => 'invalid_id'], 400);
        }
        $pdo = $this->db->pdo();
        $st = $pdo->prepare('SELECT id, status FROM widget_applications WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return Response::json(['error' => 'not_found'], 404);
        }
        if ($row['status'] !== 'pending') {
            return Response::json(['error' => 'invalid_state', 'message' => 'Только pending'], 409);
        }
        $token = bin2hex(random_bytes(24));
        $up = $pdo->prepare(
            'UPDATE widget_applications SET status = ?, widget_token = ?, moderator_note = NULL WHERE id = ?',
        );
        $up->execute(['approved', $token, $id]);
        $pdo->prepare(
            'INSERT INTO widget_text_widgets (application_id, name, body) VALUES (?,?,?)',
        )->execute([$id, 'Приветствие', 'Привет! Я фея виджета.']);
        $twId = (int) $pdo->lastInsertId();
        $pdo->prepare(
            'INSERT INTO widget_events (application_id, event_key, action_type_id, text_widget_id)
             VALUES (?,?,?,?)
             ON DUPLICATE KEY UPDATE text_widget_id = VALUES(text_widget_id)',
        )->execute([$id, '_standard', 1, $twId]);

        return Response::json(['ok' => true, 'id' => $id, 'widget_token' => $token]);
    }

    public function reject(Request $request): Response
    {
        $params = $request->attributes['route_params'] ?? [];
        $id = (int) ($params['id'] ?? 0);
        $b = $request->body;
        $note = is_array($b) ? trim((string) ($b['note'] ?? '')) : '';
        if ($id < 1) {
            return Response::json(['error' => 'invalid_id'], 400);
        }
        $pdo = $this->db->pdo();
        $st = $pdo->prepare('SELECT id, status FROM widget_applications WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            return Response::json(['error' => 'not_found'], 404);
        }
        if ($row['status'] !== 'pending') {
            return Response::json(['error' => 'invalid_state'], 409);
        }
        $up = $pdo->prepare(
            'UPDATE widget_applications SET status = ?, moderator_note = ? WHERE id = ?',
        );
        $up->execute(['rejected', $note !== '' ? $note : null, $id]);
        return Response::json(['ok' => true, 'id' => $id]);
    }

    public function stats(Request $request): Response
    {
        $params = $request->attributes['route_params'] ?? [];
        $id = (int) ($params['id'] ?? 0);
        if ($id < 1) {
            return Response::json(['error' => 'invalid_id'], 400);
        }
        $pdo = $this->db->pdo();
        $st = $pdo->prepare('SELECT id, site_url, status FROM widget_applications WHERE id = ? LIMIT 1');
        $st->execute([$id]);
        $app = $st->fetch(PDO::FETCH_ASSOC);
        if (!$app) {
            return Response::json(['error' => 'not_found'], 404);
        }
        $agg = $pdo->prepare(
            'SELECT page_url, COUNT(*) AS cnt FROM widget_views WHERE application_id = ? GROUP BY page_url ORDER BY cnt DESC',
        );
        $agg->execute([$id]);
        $byPage = $agg->fetchAll(PDO::FETCH_ASSOC);
        $total = $pdo->prepare('SELECT COUNT(*) AS c FROM widget_views WHERE application_id = ?');
        $total->execute([$id]);
        $totalRow = $total->fetch(PDO::FETCH_ASSOC);
        return Response::json([
            'application_id' => $id,
            'site_url' => $app['site_url'],
            'total_views' => (int) ($totalRow['c'] ?? 0),
            'by_page' => $byPage,
        ]);
    }
}
