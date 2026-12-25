<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Database;
use App\Plan;
use App\Http\Request;
use App\Http\Response;

final class PlanGuard implements MiddlewareInterface
{
    public function __construct(private Database $db, private string $resource) {}

    public function handle(Request $request, callable $next): Response
    {
        $pdo = $this->db->pdo();
        $uid = (int)$request->attributes['user_id'];
        $app = (int)($request->attributes['route_params']['id'] ?? 0);
        $pdo->beginTransaction();
        try {
            // Serialize quota checks with other creates and moderator changes.
            $plan = Plan::forUser($pdo, $uid, true);
            $state = Plan::snapshot($pdo, $uid, $plan, $app);
            if ($app && !in_array($app, $state['active']['sites'], true)) {
                return Plan::denied('Сайт недоступен на текущем тарифе');
            }
            if ($plan === 'free' && in_array($this->resource, ['survey','video','media'], true)) {
                return Plan::denied();
            }
            if ($this->resource === 'sites' && $state['usage']['sites'] >= $state['limits']['sites']) {
                return Plan::full('sites');
            }
            if ($request->method === 'POST' && in_array($this->resource,['media','text','survey','video'],true)
                && $state['widgetsBySite'][$app] >= $state['limits']['widgets']) {
                return Plan::full('widgets');
            }
            $response = $next($request);
            if ($response->status >= 400) return $response;
            if ($this->resource === 'events') {
                $after = Plan::snapshot($pdo, $uid, $plan, $app);
                $id = json_decode($response->body, true)['id'];
                if (count($after['eligible']['events']) > count($state['eligible']['events'])
                    && $state['eventsBySite'][$app] >= $state['limits']['events']) {
                    return Plan::full('events');
                }
                if (!in_array($id, $after['active']['events'], true)) {
                    return Plan::denied('Событие или выбранный виджет недоступны на текущем тарифе');
                }
            }
            $pdo->commit();
            return $response;
        } finally {
            if ($pdo->inTransaction()) $pdo->rollBack();
        }
    }
}
