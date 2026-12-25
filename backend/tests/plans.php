<?php
// Run with CLI on a disposable MySQL database after sql/init.sql.
use App\{Application, Database, Jwt, Router};
use App\Http\Request;
spl_autoload_register(function ($class) {
    require dirname(__DIR__).'/src/'.str_replace('\\','/',substr($class,4)).'.php';
});
$db = Database::fromConfig(['host'=>getenv('DB_HOST'),'name'=>getenv('DB_NAME'),'user'=>getenv('DB_USER'),'pass'=>getenv('DB_PASSWORD')]);
$pdo = $db->pdo();
$router = new Router();
(new Application($router,$db,['jwt_secret'=>'test','app_url'=>'https://example.org']))->registerRoutes();
$key = bin2hex(random_bytes(6));
$pdo->prepare("INSERT INTO users (login,email,password_hash) VALUES (?,?,'disabled')")->execute([$key,$key.'@example.org']);
$uid = (int)$pdo->lastInsertId();
function callApi($path,$body=null,$status=200,$mod=false,$method=null) {
    global $router,$uid;
    $jwt = Jwt::encode(['role'=>$mod?'moderator':'client','sub'=>$uid],'test');
    $res = $router->dispatch(new Request($method ?? ($body===null?'GET':'POST'),'/api/'.$path,[],
        ['Origin'=>'https://example.org','Authorization'=>'Bearer '.$jwt],$body));
    if ($res->status !== $status) throw new Exception("$path expected $status got $res->status $res->body");
    return json_decode($res->body,true);
}
try {
    $today = App\Plan::today();
    $future = (new DateTimeImmutable($today))->modify('+1 month')->format('Y-m-d');
    $yesterday = (new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d');
    $change = fn($plan)=>callApi("mod/clients/$uid/plan",['plan'=>$plan,'plan_until'=>$future],200,true,'PUT');
    callApi("mod/clients/$uid/plan",['plan'=>'magic'],422,true,'PUT');
    callApi("mod/clients/$uid/plan",['plan'=>'business'],403,false,'PUT');
    callApi("mod/clients/$uid/plan",['plan'=>'paid'],422,true,'PUT');
    $request = fn($target,$code=201)=>callApi('plan-requests',['plan'=>$target],$code);
    $decide = fn($id,$decision,$code=200,$mod=true)=>callApi("mod/clients/$uid/plan-request",
        ['request_id'=>$id,'decision'=>$decision,'plan_until'=>$decision === 'approve' ? $today : null],$code,$mod,'PUT');
    $check = function($plan,$status) {
        $data = callApi('applications');
        if ($data['fairy_plan'] !== $plan || $data['plan_request']['status'] !== $status) {
            throw new Exception('Wrong plan or request status');
        }
    };
    $request('free',409);
    $request('unknown',422);
    $rid = $request('magic')['id'];
    $request('business',409);
    $check('free','pending');
    if (!in_array($rid,array_column(callApi('mod/applications',null,200,true)['plan_requests'],'id'))) {
        throw new Exception('Missing moderator request');
    }
    $decide($rid,'approve',403,false);
    $decide($rid,'reject');
    $check('free','rejected');
    $next = $request('business')['id'];
    $decide($rid,'approve',409);
    foreach ([null, $yesterday,'2030-02-30','invalid',[]] as $date) {
        callApi("mod/clients/$uid/plan-request", ['request_id'=>$next,'decision'=>'approve','plan_until'=>$date],422,true,'PUT');
        $check('free','pending');
    }
    $decide($next,'approve');
    $check('business','approved');
    if (callApi('applications')['plan_until'] !== $today) throw new Exception('End date must be inclusive');
    $change('business');
    if (callApi('applications')['plan_until'] !== $future) throw new Exception('Renewal failed');
    $rejected = $request('magic')['id'];
    $decide($rejected,'reject');
    if (callApi('applications')['plan_until'] !== $future) throw new Exception('Rejection changed expiry');
    $decide($next,'reject',409);
    $request('magic');
    $change('free');
    $check('free','superseded');
    $request('magic');
    $change('magic');
    $check('magic','approved');
    $rid = $request('free')['id'];
    $decide($rid,'approve');
    $check('free','approved');
    $site = ['site_url'=>'https://example.org'];
    $id = callApi('applications',$site,201)['id'];
    callApi('applications',$site,409);
    $token = callApi("mod/applications/$id/approve",[],200,true,'PUT')['widget_token'];
    $app = "applications/$id";
    callApi("$app/fairies",[],201);
    callApi("$app/fairies",[],409);
    callApi("$app/survey-widgets",[],403);
    callApi("$app/video-widgets",[],403);
    callApi("$app/media",[],403);
    callApi("$app/analytics",null,403);
    for ($i=1;$i<=4;$i++) {
        $w = callApi("$app/text-widgets",['name'=>"t$i",'body'=>'hello'],$i===4?409:201);
        $e = ['event_key'=>"e$i",'action_type'=>'text','widget_id'=>$w['id']??$e['widget_id']];
        callApi("$app/events",$e,$i===4?409:201);
    }
    $begin = fn($key,$status=200)=>callApi("widget/event-begin",['token'=>$token,'session_key'=>bin2hex(random_bytes(16)),
        'event_key'=>$key,'page_url'=>'https://example.org/demo?secret=1'],$status);
    if (!$begin('e1')['action']['branding']) throw new Exception('Missing branding');
    $change('magic');
    $second = callApi('applications',['site_url'=>'https://other.example.org'],201)['id'];
    callApi("mod/applications/$second/approve",[],200,true,'PUT');
    $third = callApi('applications',['site_url'=>'https://third.example.org'],201)['id'];
    callApi('applications',['site_url'=>'https://fourth.example.org'],409);
    for ($i=2; $i<=5; $i++) {
        $other = callApi("applications/$second/fairies",['name'=>"Fairy $i"],201)['id'];
    }
    for ($i=2; $i<=5; $i++) callApi("$app/fairies",[],201);
    callApi("$app/fairies",[],409);
    callApi("applications/$second/fairies",[],201);
    callApi("applications/$second/fairies",[],409);
    $extra = callApi("$app/text-widgets",['name'=>'extra','body'=>'extra'],201)['id'];
    callApi("$app/events",['event_key'=>'extra','action_type'=>'text','widget_id'=>$extra],201);
    callApi("$app/events",['event_key'=>'repeat','action_type'=>'text','widget_id'=>$e['widget_id']],201);

    $wid = callApi("$app/survey-widgets",['name'=>'survey','title'=>'Rate'],201)['id'];
    callApi("$app/events",['event_key'=>'rate','action_type'=>'survey','widget_id'=>$wid],201);
    $begin('rate');
    $report = callApi("$app/analytics");
    if ($report['pages'][0]['label'] !== 'https://example.org/demo' || $report['fairies'][0]['shows'] !== 2 || isset($report['previous'])) throw new Exception('Report mismatch');
    callApi("$app/text-widgets");
    callApi("$app/survey-widgets");
    callApi("$app/video-widgets");
    $change('free');
    $begin('rate',403);
    $begin('extra',403);
    callApi('plan-priority',['resource'=>'widgets','item'=>"text-$extra"],200,false,'PUT');
    $begin('extra');
    callApi('plan-priority',['resource'=>'widgets','item'=>"survey-$wid"],403,false,'PUT');
    callApi('plan-priority',['resource'=>'sites','item'=>$second],200,false,'PUT');
    callApi('plan-priority',['resource'=>'fairies','item'=>$other],200,false,'PUT');
    $begin('e1',403);
    $state=callApi('applications')['quota'];
    if ($state['active']['fairies'] !== [$other]) throw new Exception('Priority not applied');
    callApi('plan-priority',['resource'=>'sites','item'=>$id],200,false,'PUT');
    $change('business');
    if ($begin('rate')['action']['branding'] || !isset(callApi("$app/analytics")['previous'])) throw new Exception('Upgrade failed');
    callApi("mod/applications/$third/approve",[],200,true,'PUT');
    $sites = [$id,$second,$third];
    for ($i=4; $i<=10; $i++) {
        $siteId = callApi('applications',['site_url'=>"https://site$i.example.org"],201)['id'];
        callApi("mod/applications/$siteId/approve",[],200,true,'PUT');
        $sites[] = $siteId;
    }
    foreach ($sites as $siteId) {
        $used = callApi('applications')['quota']['fairiesBySite'][$siteId];
        for ($i=$used; $i<20; $i++) {
            $last[$siteId] = callApi("applications/$siteId/fairies",[],201)['id'];
        }
        callApi("applications/$siteId/fairies",[],409);
    }
    $quota = callApi('applications')['quota'];
    if (count($quota['active']['fairies']) !== 200) throw new Exception('Expected 200 active fairies');
    $change('magic');
    foreach ([$id,$second,$third] as $siteId) {
        callApi('plan-priority',['resource'=>'fairies','item'=>$last[$siteId]],200,false,'PUT');
    }
    $quota = callApi('applications')['quota'];
    if (count($quota['active']['fairies']) !== 15 || count(array_intersect($last,$quota['active']['fairies'])) !== 3) {
        throw new Exception('Expected 5 active fairies per site including each preferred fairy');
    }
    // Each site gets a full allowance even when the previous site is at capacity.
    foreach ([$id,$second,$third] as $siteId) {
        $path = "applications/$siteId";
        $quota = callApi('applications')['quota'];
        for ($i=$quota['widgetsBySite'][$siteId]; $i<20; $i++) {
            $widgetId = callApi("$path/text-widgets",['name'=>"widget$i",'body'=>'demo'],201)['id'];
        }
        callApi("$path/text-widgets",['name'=>'excess','body'=>'demo'],409);
        for ($i=$quota['eventsBySite'][$siteId]; $i<30; $i++) {
            $event = ['event_key'=>"demo$i",'action_type'=>'text','widget_id'=>$widgetId];
            callApi("$path/events",$event,201);
        }
        callApi("$path/events",$event,201); // editing at capacity
        callApi("$path/events",['event_key'=>'too_many']+$event,409);
    }
    $quota = callApi('applications')['quota'];
    if ($quota['usage']['widgets'] !== 60 || $quota['usage']['events'] !== 90) {
        throw new Exception('Expected 20 widgets and 30 events on each Magic site');
    }
    $change('business');
    foreach ($sites as $siteId) {
        $quota = callApi('applications')['quota'];
        $addWidgets = 100 - $quota['widgetsBySite'][$siteId];
        $addEvents = 150 - $quota['eventsBySite'][$siteId];
        $pdo->exec("INSERT INTO widget_text_widgets(application_id,name,body) VALUES ".
            implode(',',array_fill(0,$addWidgets,"($siteId,'bulk','test')")));
        $wid = (int)$pdo->lastInsertId();
        $type = App\EventAction::TYPE_ID_TEXT;
        $rows = [];
        for ($i=0; $i<$addEvents; $i++) $rows[] = "($siteId,'bulk$i',$type,$wid)";
        $pdo->exec("INSERT INTO widget_events(application_id,event_key,action_type_id,text_widget_id) VALUES ".implode(',',$rows));
        callApi("applications/$siteId/text-widgets",['name'=>'excess','body'=>'demo'],409);
        callApi("applications/$siteId/events",['event_key'=>'too_many','action_type'=>'text','widget_id'=>$wid],409);
    }
    $quota = callApi('applications')['quota'];
    if ($quota['usage']['widgets'] !== 1000 || $quota['usage']['events'] !== 1500) {
        throw new Exception('Business per-site capacity mismatch');
    }
    $change('magic');
    $quota = callApi('applications')['quota'];
    if ($quota['usage']['widgets'] !== 60 || $quota['usage']['events'] !== 90) {
        throw new Exception('Downgrade did not preserve independent quotas');
    }
    $expire = $pdo->prepare("UPDATE users SET plan_until=? WHERE id=?");
    $expire->execute([$yesterday,$uid]);
    $clients = callApi('mod/applications',null,200,true)['clients'];
    if (array_column($clients,'fairy_plan','id')[$uid] !== 'free') throw new Exception('Expired in moderator list');
    $begin('rate',403);
    callApi("$app/analytics",null,403);
    callApi("$app/video-widgets",[],403);
    $expired = callApi('applications');
    if ($expired['fairy_plan'] !== 'free' || $expired['plan_until'] !== null || count($expired['quota']['active']['sites']) !== 1) {
        throw new Exception('Expected automatic downgrade');
    }
    $change('business');
    if (callApi('applications')['quota']['usage']['events'] !== 1500) throw new Exception('Data lost on expiry');
    echo "Plans OK\n";
} finally {
    $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$uid]);
}
