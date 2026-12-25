<?php
declare(strict_types=1);

namespace App;

use App\Http\Response;
use PDO;

final class Plan
{
    public const LIMITS = [
        'free' => ['sites'=>1, 'fairies'=>1, 'widgets'=>3, 'events'=>3, 'days'=>7],
        'magic' => ['sites'=>3, 'fairies'=>5, 'widgets'=>20, 'events'=>30, 'days'=>90],
        'business' => ['sites'=>10, 'fairies'=>20, 'widgets'=>100, 'events'=>150, 'days'=>365],
    ];

    // Inclusive calendar dates. Use the same timezone on all servers, independent of MySQL settings.
    public static function today(): string
    {
        return (new \DateTimeImmutable('now', new \DateTimeZone('Europe/Moscow')))->format('Y-m-d');
    }

    public static function validEndDate(mixed $value): bool
    {
        return is_string($value) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $value, $parts)
            && checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]) && $value >= self::today();
    }

    public static function subscription(PDO $db, int $uid, bool $lock = false): ?array
    {
        $st = $db->prepare("SELECT fairy_plan, plan_until FROM users WHERE id=? AND role='client'" . ($lock ? ' FOR UPDATE' : ''));
        $st->execute([$uid]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;
        if ($row['plan_until'] !== null && $row['plan_until'] < self::today()) {
            // A concurrent renewal must never be overwritten by an earlier read.
            $reset = $db->prepare("UPDATE users SET fairy_plan='free', plan_until=NULL WHERE id=? AND plan_until < ?");
            $reset->execute([$uid, self::today()]);
            $st->execute([$uid]);
            $row = $st->fetch(PDO::FETCH_ASSOC);
            if (!$row) return null;
            // A repeatable-read transaction can still see the pre-renewal snapshot.
            if ($row['plan_until'] !== null && $row['plan_until'] < self::today()) {
                return ['fairy_plan'=>'free','plan_until'=>null];
            }
        }
        if ($row['fairy_plan'] === 'paid') $row['fairy_plan'] = 'magic';
        return $row;
    }

    public static function forUser(PDO $db, int $uid, bool $lock = false): string
    {
        return self::subscription($db, $uid, $lock)['fairy_plan'] ?? 'free';
    }

    public static function owner(PDO $db, int $app): int
    {
        $st = $db->prepare('SELECT user_id FROM widget_applications WHERE id = ?');
        $st->execute([$app]);
        return (int)$st->fetchColumn();
    }

    public static function denied(string $message = 'Доступно на тарифах Magic и Business'): Response
    {
        return Response::json(['error'=>'plan', 'message'=>$message], 403);
    }

    public static function full(string $resource): Response
    {
        $what = ['sites'=>'сайтов', 'fairies'=>'фей', 'widgets'=>'виджетов', 'events'=>'событий'];
        $scope = $resource === 'sites' ? ' на аккаунт' : ' на этом сайте';
        return Response::json(['error'=>'limit', 'message'=>'Достигнут лимит '.$what[$resource].$scope], 409);
    }

    /** Preferred items first, then oldest. Ignore removed or ineligible items. */
    private static function ordered(array $ids, array $preferred): array
    {
        return array_values(array_merge(array_intersect($preferred, $ids), array_diff($ids, $preferred)));
    }

    // Select sites first, then apply independent limits within each site. Never delete on downgrade.
    public static function snapshot(PDO $db, int $uid, string $plan, ?int $onlySite = null): array
    {
        $limits = self::LIMITS[$plan];
        $pref = $db->prepare('SELECT plan_priority FROM users WHERE id=?');
        $pref->execute([$uid]);
        $priority = json_decode((string)$pref->fetchColumn(), true) ?: [];
        $q = $db->prepare("SELECT id FROM widget_applications WHERE user_id=? AND status IN ('approved','pending')
                           ORDER BY status='approved' DESC, id");
        $q->execute([$uid]);
        $sites = array_map('intval', $q->fetchAll(PDO::FETCH_COLUMN));
        $sites = self::ordered($sites, $priority['sites'] ?? []);
        $active = ['sites'=>array_slice($sites,0,$limits['sites']), 'fairies'=>[], 'widgets'=>[], 'events'=>[]];
        $usage = ['sites'=>count($sites), 'fairies'=>0, 'widgets'=>0, 'events'=>0];
        // A widget request needs only its own site's resources, after checking the account's site limit.
        $scope = $onlySite === null ? $active['sites'] : array_intersect($active['sites'], [$onlySite]);
        $ids = implode(',', $scope) ?: '0';
        $free = $plan === 'free';
        $normal = $free ? " AND body_key LIKE 'normal-%' AND wings_key LIKE 'normal-%'" : '';
        // Fairy slots belong to each site. A preference on one site cannot displace another site's fairy.
        $fairiesBySite = array_fill_keys($scope, 0);
        $groups = $db->query("SELECT application_id, id FROM widget_fairies WHERE application_id IN ($ids) $normal ORDER BY id")
            ->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
        $fairies = [];
        foreach ($groups as $site => $group) {
            $ordered = self::ordered(array_map('intval', $group), $priority['fairies'] ?? []);
            $selected = array_slice($ordered, 0, $limits['fairies']);
            $fairiesBySite[$site] = count($selected);
            array_push($fairies, ...$ordered);
            array_push($active['fairies'], ...$selected);
        }
        $usage['fairies'] = count($active['fairies']);
        $eventsBySite = $widgetsBySite = array_fill_keys($scope, 0);
        $eventGroups = $db->query("SELECT application_id, id, event_key, text_widget_id, survey_widget_id, video_widget_id, action_type_id
            FROM widget_events WHERE application_id IN ($ids) ORDER BY id")->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_ASSOC);
        $queries = [];
        foreach ($free ? ['text'] : ['text','survey','video'] as $type) {
            $queries[] = "SELECT application_id, CONCAT('$type-',id) AS k, created_at, id FROM widget_{$type}_widgets WHERE application_id IN ($ids)";
        }
        $widgetGroups = $db->query(implode(' UNION ALL ', $queries).' ORDER BY created_at,id,k')
            ->fetchAll(PDO::FETCH_GROUP | PDO::FETCH_COLUMN);
        $widgets = $events = [];
        foreach ($scope as $site) {
            $siteEvents = $eventGroups[$site] ?? [];
            $keys = $widgetGroups[$site] ?? [];
            $standard = [];
            foreach ($siteEvents as $event) {
                if ($event['event_key'] === '_standard') {
                    $standard[] = 'text-'.$event['text_widget_id'];
                }
            }
            $ordered = self::ordered(array_diff($keys, $standard), $priority['widgets'] ?? []);
            $selected = array_slice($ordered, 0, $limits['widgets']);
            $widgetsBySite[$site] = count($selected);
            array_push($widgets, ...$ordered);
            $siteWidgets = array_merge($selected, array_intersect($keys, $standard));
            array_push($active['widgets'], ...$siteWidgets);

            $available = [];
            foreach ($siteEvents as $event) {
                $type = EventAction::typeCodeFromRow($event);
                if (!in_array($type.'-'.$event[$type.'_widget_id'], $siteWidgets, true)) continue;
                if ($event['event_key'] === '_standard') {
                    $active['events'][] = (int)$event['id'];
                } else {
                    $available[] = (int)$event['id'];
                }
            }
            $ordered = self::ordered($available, $priority['events'] ?? []);
            $selected = array_slice($ordered, 0, $limits['events']);
            $eventsBySite[$site] = count($selected);
            array_push($events, ...$ordered);
            array_push($active['events'], ...$selected);
        }
        $usage['widgets'] = array_sum($widgetsBySite);
        $usage['events'] = array_sum($eventsBySite);
        $eligible = compact('sites','fairies','widgets','events');
        return compact('plan', 'limits', 'usage', 'fairiesBySite', 'widgetsBySite', 'eventsBySite', 'active', 'eligible');
    }
}
