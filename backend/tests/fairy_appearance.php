<?php
// Run with PHP CLI against a disposable database initialized from sql/init.sql.
declare(strict_types=1);

use App\Controller\ApplicationController;
use App\Controller\FairyController;
use App\Controller\ModeratorController;
use App\Controller\WidgetController;
use App\Database;
use App\Http\Request;
use App\Http\Response;

spl_autoload_register(function (string $class) {
    require dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
});
$db = Database::fromConfig([
    'host' => getenv('DB_HOST'), 'name' => getenv('DB_NAME'),
    'user' => getenv('DB_USER'), 'pass' => getenv('DB_PASSWORD'),
]);
$pdo = $db->pdo();
function checkResponse(Response $r, int $status = 200): array {
    if ($r->status !== $status) {
        throw new RuntimeException("Expected $status, received $r->status $r->body");
    }
    return json_decode($r->body, true, flags: JSON_THROW_ON_ERROR);
}
$login = 'test-' . bin2hex(random_bytes(6));
$pdo->prepare("INSERT INTO users (login,email,password_hash) VALUES (?,?,'disabled')")
    ->execute([$login, $login . '@example.org']);
$uid = (int) $pdo->lastInsertId();
$request = fn(int $id, array $body = []) => new Request('POST', '/', [], ['Origin' => 'https://example.org'],
    $body, ['user_id' => $uid, 'route_params' => ['id' => $id]]);
try {
    $moderator = new ModeratorController($db);
    $ctrl = new FairyController($db);
    $apps = new ApplicationController($db, 'https://localhost');
    $widget = new WidgetController($db, 'https://localhost');
    foreach ([1, 2] as $i) {
        $pdo->prepare('INSERT INTO widget_applications (user_id,site_url) VALUES (?,?)')
            ->execute([$uid, "https://example.org/$i"]);
        $app[$i] = (int) $pdo->lastInsertId();
        $token[$i] = checkResponse($moderator->approve($request($app[$i])))['widget_token'];
    }
    $normal = ['body_key' => 'normal-7', 'wings_key' => 'normal-14'];
    $perfect = ['body_key' => 'perfect-4', 'wings_key' => 'perfect-6'];
    checkResponse($ctrl->create($request($app[1], $perfect)), 403);
    $id = checkResponse($ctrl->create($request($app[1], $normal)), 201)['id'];
    checkResponse($ctrl->create($request($app[1], $normal)), 409);
    checkResponse($ctrl->create($request($app[2], $normal)), 403);
    checkResponse($ctrl->update($request($id, $perfect)), 403);
    checkResponse($ctrl->update($request($id, ['body_key' => 'normal-8'] + $normal)), 422);
    $look = ['body_key' => 'normal-2', 'wings_key' => 'normal-10'];
    checkResponse($ctrl->update($request($id, ['name' => 'Ирис'] + $look)));
    $rows = checkResponse($apps->list($request(0)))['applications'];
    $f = $rows[1]['fairies'][0];
    if ($f['name'] !== 'Ирис' || array_diff_assoc($look, $f)) throw new RuntimeException('Persistence');
    $event = checkResponse($widget->eventBegin($request(0, [
        'token' => $token[1], 'event_key' => '_standard', 'session_key' => bin2hex(random_bytes(10)),
    ])));
    if ($event['fairy'] !== $look) throw new RuntimeException('Wrong appearance in widget');
    $pdo->prepare("UPDATE users SET fairy_plan = 'magic' WHERE id = ?")->execute([$uid]);
    checkResponse($ctrl->create($request($app[2], ['body_key' => 'normal-1'] + $perfect)), 422);
    checkResponse($ctrl->create($request($app[2], $perfect)), 201);
    checkResponse($ctrl->update($request($id, ['wings_key' => 'normal-1'] + $perfect)));
    echo "Fairy appearance OK\n";
} finally {
    $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
}
