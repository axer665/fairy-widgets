<?php
declare(strict_types=1);

// CLI only, disposable DB. Replace the HTTP transport in the gateway's namespace.
namespace App;
use App\Http\Request;
use App\Controller\PaymentController;
use Exception;

function file_get_contents($url, $include, $context) {
    global $remote;
    $http = stream_context_get_options($context)['http'];
    if ($http['method'] === 'POST') {
        $body = json_decode($http['content'], true);
        $key = $body['metadata']['order_id'];
        if (!in_array("Idempotence-Key: $key", $http['header'], true) || !$body['capture']
            || $body['confirmation']['return_url'] !== "https://example.org/cabinet?payment=$key") throw new Exception('checkout');
        $remote = ['id'=>'pay-'.$key,'test'=>true,'status'=>'pending','recipient'=>['account_id'=>'123'],
            'confirmation'=>['confirmation_url'=>'https://example.org/pay']] + $body;
    } elseif (!str_ends_with($url, '/'.$remote['id'])) throw new Exception('payment lookup');
    return json_encode($remote);
}
spl_autoload_register(function ($class) {
    require dirname(__DIR__).'/src/'.str_replace('\\','/',substr($class,4)).'.php';
});
putenv('YOOKASSA_MODE=test');
putenv('YOOKASSA_SHOP_ID=123');
putenv('YOOKASSA_SECRET_KEY=test_dummy');
$db = Database::fromConfig(['host'=>getenv('DB_HOST'),'name'=>getenv('DB_NAME'),'user'=>getenv('DB_USER'),'pass'=>getenv('DB_PASSWORD')]);
$pdo = $db->pdo();
$router = new Router();
(new Application($router,$db,['jwt_secret'=>'test','app_url'=>'https://example.org']))->registerRoutes();
$key = bin2hex(random_bytes(6));
$pdo->prepare("INSERT INTO users (login,email,password_hash) VALUES (?,?,'disabled')")->execute([$key,$key.'@example.org']);
$uid = (int)$pdo->lastInsertId();
function post($path,$body,$status=200,$user=null) {
    global $router,$uid;
    $jwt = Jwt::encode(['role'=>'client','sub'=>$user ?? $uid],'test');
    $res = $router->dispatch(new Request('POST','/api/payments/'.$path,[],
        $path==='yookassa'?[]:['Authorization'=>'Bearer '.$jwt],$body));
    if ($res->status !== $status) throw new Exception("$path expected $status got $res->status $res->body");
    return json_decode($res->body,true);
}
function verify($ok) { if (!$ok) throw new Exception('unexpected payment state'); }
try {
    post('checkout',['plan'=>'free'],422);
    $first = post('checkout',['plan'=>'magic','amount'=>'0.01']);
    verify($remote['amount']['value']==='490.00' && $first['url']==='https://example.org/pay');
    verify(post('checkout',['plan'=>'magic'])===$first);
    post('check',$first,404,$uid+1);
    $event = ['object'=>['status'=>'succeeded']+$remote];
    post('yookassa',$event);
    verify(Plan::forUser($pdo,$uid)==='free');
    $remote['paid']=true;
    $remote['status']='succeeded';
    $remote['amount']['value']='1.00';
    post('yookassa',$event,502);
    verify(Plan::forUser($pdo,$uid)==='free');
    $remote['amount']['value']='490.00';
    post('yookassa',$event);
    post('yookassa',$event);
    verify(post('check',$first)['status']==='succeeded');
    $end = PaymentController::endDate(null);
    verify(Plan::subscription($pdo,$uid)===['fairy_plan'=>'magic','plan_until'=>$end]);
    post('checkout',['plan'=>'business'],409);
    $second = post('checkout',['plan'=>'magic']);
    $remote['status']='succeeded';
    $remote['paid']=true;
    post('check',$second);
    verify(Plan::subscription($pdo,$uid)['plan_until']===PaymentController::endDate($end));
    $third = post('checkout',['plan'=>'magic']);
    $remote['status']='canceled';
    verify(post('check',$third)['status']==='canceled');
    verify(PaymentController::endDate('2028-01-30')==='2028-02-29');
    echo "Payments OK\n";
} finally {
    $pdo->prepare('DELETE FROM plan_payments WHERE user_id=?')->execute([$uid]);
    $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$uid]);
}
