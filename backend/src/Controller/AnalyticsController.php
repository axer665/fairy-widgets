<?php
declare(strict_types=1);

namespace App\Controller;

use App\Database;
use App\Http\Request;
use App\Http\Response;
use App\Plan;
use PDO;

final class AnalyticsController
{
    public function __construct(private Database $db) {}

    public function report(Request $request): Response
    {
        $db = $this->db->pdo();
        $uid = (int)$request->attributes['user_id'];
        $app = (int)$request->attributes['route_params']['id'];
        if (!$uid || Plan::owner($db, $app) !== $uid) return Response::json(['error'=>'forbidden'],403);
        $plan = Plan::forUser($db, $uid);
        if ($plan === 'free') return Plan::denied();
        $history = Plan::LIMITS[$plan]['days'];
        $days = (int)($request->query['days'] ?? 7);
        if ($days < 1 || $days > $history) return Response::json(['error'=>'period'],422);
        $compare = $plan === 'business' && $days * 2 <= $history;
        $depth = ($compare ? $days * 2 : $days) - 1;
        $union = [];
        foreach (['text','video','survey'] as $type) {
            $union[] = "SELECT execution_id, page_url, created_at, '$type' AS kind
                FROM widget_{$type}_impressions WHERE application_id = ? AND created_at >= CURRENT_DATE - INTERVAL $depth DAY";
        }
        // Each rating and video session is unique per execution. Count the day of the impression.
        $sql = 'WITH impressions AS ('.implode(' UNION ALL ', $union)."),
            stats AS (
                SELECT DATE(i.created_at) AS dt, DATEDIFF(CURRENT_DATE,i.created_at) AS age,
                  COALESCE(NULLIF(SUBSTRING_INDEX(SUBSTRING_INDEX(i.page_url,'?',1),'#',1),''),'—') AS page,
                  CONCAT(f.name,' #',f.id) AS fairy, i.kind,
                  r.id IS NOT NULL AS answered, COALESCE(v.completed_full,0) AS finished,
                  COALESCE(v.link_clicked,0) AS clicked
                FROM impressions i JOIN widget_event_executions x ON x.id=i.execution_id
                JOIN widget_fairies f ON f.id=x.fairy_id
                LEFT JOIN widget_survey_ratings r ON r.execution_id=i.execution_id
                LEFT JOIN widget_video_sessions v ON v.execution_id=i.execution_id
            ) ";
        $groups = ['total'=>"'Итого'", 'daily'=>'dt', 'pages'=>'page', 'fairies'=>'fairy'];
        if ($compare) $groups['previous'] = "'Предыдущий период'";
        $queries = [];
        foreach ($groups as $group=>$column) {
            $range = $group === 'previous' ? "age >= $days" : "age < $days";
            $order = $group === 'daily' ? 'label DESC' : 'shows DESC, label';
            $queries[] = "(SELECT '$group' AS bucket, $column AS label, COUNT(*) AS shows,
                SUM(kind='survey') AS surveys, SUM(answered) AS answers,
                SUM(kind='video') AS videos, SUM(finished) AS finishes, SUM(clicked) AS clicks
                FROM stats WHERE $range GROUP BY label ORDER BY $order LIMIT 365)";
        }
        $st = $db->prepare($sql.implode(' UNION ALL ', $queries));
        $st->execute([$app,$app,$app]);
        $result = array_fill_keys(array_keys($groups), []);
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $bucket = $row['bucket'];
            $label = $row['label'];
            unset($row['bucket'], $row['label']);
            $result[$bucket][] = ['label'=>$label] + array_map('intval', $row);
        }
        return Response::json($result);
    }
}
