<?php

declare(strict_types=1);

namespace App\Controller;

use App\Plan;
use App\YooKassa;

use App\Database;
use App\Http\Request;
use App\Http\Response;
use App\Util\HostNormalizer;
use PDO;

final class ApplicationController
{
    public function __construct(
        private readonly Database $db,
        private readonly string $appUrl,
    ) {
    }

    public function requestPlan(Request $request): Response
    {
        $uid = (int)$request->attributes['user_id'];
        if (YooKassa::configured($this->appUrl)) return Response::json(['error'=>'checkout_required'],409);
        $target = $request->body['plan'] ?? null;
        if (!is_string($target) || !isset(Plan::LIMITS[$target])) {
            return Response::json(['error'=>'invalid_plan'], 422);
        }
        $db = $this->db->pdo();
        $db->beginTransaction();
        try {
            // Decisions and direct changes also lock the account before reading its queue.
            $current = Plan::forUser($db, $uid, true);
            if ($current === $target) return Response::json(['error'=>'already_active'],409);
            $pending = $db->prepare("SELECT id FROM plan_requests WHERE user_id=? AND status='pending'");
            $pending->execute([$uid]);
            if ($pending->fetchColumn()) return Response::json(['error'=>'pending'],409);
            $db->prepare('INSERT INTO plan_requests (user_id,from_plan,target_plan) VALUES (?,?,?)')
                ->execute([$uid,$current,$target]);
            $id = (int)$db->lastInsertId();
            $db->commit();
            return Response::json(['id'=>$id,'target_plan'=>$target,'status'=>'pending'],201);
        } finally {
            if ($db->inTransaction()) $db->rollBack();
        }
    }

    public function list(Request $request): Response
    {
        $uid = (int) ($request->attributes['user_id'] ?? 0);
        $st = $this->db->pdo()->prepare(
            'SELECT id, site_url, status, widget_token, moderator_note, created_at, updated_at
             FROM widget_applications WHERE user_id = ? ORDER BY id DESC',
        );
        $st->execute([$uid]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        $pdo = $this->db->pdo();
        $base = rtrim($this->appUrl, '/');
        foreach ($rows as &$r) {
            $r['id'] = (int) $r['id'];
            $r['fairies'] = [];
            if ($r['status'] !== 'approved' || empty($r['widget_token'])) {
                unset($r['widget_token']);
                continue;
            }
            $appTok = htmlspecialchars((string) $r['widget_token'], ENT_QUOTES, 'UTF-8');
            unset($r['widget_token']);
            $r['embed_snippet'] = '<script src="' . $base . '/widget-loader?token=' . $appTok . '"></script>';
            $appId = (int) $r['id'];
            $stdSt = $pdo->prepare(
                'SELECT id FROM widget_events WHERE application_id = ? AND event_key = ? LIMIT 1',
            );
            $stdSt->execute([$appId, '_standard']);
            $stdCol = $stdSt->fetchColumn();
            $stdEventId = $stdCol !== false ? (int) $stdCol : 0;
            $fst = $pdo->prepare(
                'SELECT id, name, body_key, wings_key FROM widget_fairies WHERE application_id = ? ORDER BY id ASC',
            );
            $fst->execute([$appId]);
            $frows = $fst->fetchAll(PDO::FETCH_ASSOC);
            foreach ($frows as $fr) {
                $fid = (int) $fr['id'];
                $es = $pdo->prepare(
                    'SELECT widget_event_id FROM fairy_events WHERE fairy_id = ? ORDER BY widget_event_id ASC',
                );
                $es->execute([$fid]);
                $assigned = array_map('intval', $es->fetchAll(PDO::FETCH_COLUMN));
                $r['fairies'][] = [
                    'id' => $fid,
                    'name' => $fr['name'],
                    'body_key' => $fr['body_key'],
                    'wings_key' => $fr['wings_key'],
                    'standard_behavior' => $stdEventId > 0 && in_array($stdEventId, $assigned, true),
                    'assigned_event_ids' => $assigned,
                ];
            }
        }
        unset($r);

        $subscription = Plan::subscription($pdo, $uid);
        $plan = $subscription['fairy_plan'] ?? 'free';
        $latest = $pdo->prepare('SELECT id,target_plan,status FROM plan_requests WHERE user_id=? ORDER BY id DESC LIMIT 1');
        $latest->execute([$uid]);
        return Response::json(['checkout'=>YooKassa::configured($this->appUrl)?->mode, 'plan_until'=>$subscription['plan_until'] ?? null, 'plan_request'=>$latest->fetch(PDO::FETCH_ASSOC) ?: null, 'applications'=>$rows, 'fairy_plan'=>$plan, 'quota'=>Plan::snapshot($pdo, $uid, $plan)]);
    }

    public function prioritize(Request $request): Response
    {
        $uid = (int)$request->attributes['user_id'];
        $key = $request->body['resource'] ?? '';
        $item = $request->body['item'] ?? null;
        $db = $this->db->pdo();
        $db->beginTransaction();
        try {
            $plan = Plan::forUser($db, $uid, true);
            $state = Plan::snapshot($db, $uid, $plan);
            if (!is_string($key) || !in_array($item, $state['eligible'][$key] ?? [], true)) {
                return Plan::denied('Элемент недоступен на текущем тарифе');
            }
            $st = $db->prepare('SELECT plan_priority FROM users WHERE id=?');
            $st->execute([$uid]);
            $pref = json_decode((string)$st->fetchColumn(), true) ?: [];
            if ($key !== 'sites') {
                // Keep choices for other sites, even while their subscription is paused.
                $pref[$key] = array_merge([$item], array_diff($pref[$key] ?? [], [$item]));
            } else {
                $others = array_diff(array_intersect($pref[$key] ?? [], $state['eligible'][$key]), [$item]);
                $pref[$key] = array_slice(array_merge([$item], $others), 0, $state['limits'][$key]);
            }
            $db->prepare('UPDATE users SET plan_priority=? WHERE id=?')->execute([json_encode($pref),$uid]);
            $db->commit();
            return Response::json(['ok'=>true]);
        } finally {
            if ($db->inTransaction()) $db->rollBack();
        }
    }

    public function create(Request $request): Response
    {
        $b = $request->body;
        if (!is_array($b)) {
            return Response::json(['error' => 'invalid_json'], 400);
        }
        $siteUrl = trim((string) ($b['site_url'] ?? ''));
        $host = HostNormalizer::fromUrl($siteUrl);
        if ($host === null) {
            return Response::json(['error' => 'validation', 'message' => 'Некорректный site_url'], 422);
        }
        $uid = (int) ($request->attributes['user_id'] ?? 0);
        $st = $this->db->pdo()->prepare(
            'INSERT INTO widget_applications (user_id, site_url, status) VALUES (?,?,?)',
        );
        $st->execute([$uid, $siteUrl, 'pending']);
        $id = (int) $this->db->pdo()->lastInsertId();

        return Response::json(['id' => $id, 'site_url' => $siteUrl, 'status' => 'pending'], 201);
    }
}
