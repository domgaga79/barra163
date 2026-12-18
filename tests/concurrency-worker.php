<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
if (PHP_SAPI!=='cli' || strpos(config()['db']['database'],'test_')!==0) { exit(2); }
$c=json_decode(file_get_contents(BARRA_ROOT.'/storage/test-context.json'),true,64,JSON_THROW_ON_ERROR);
echo "READY\n"; fflush(STDOUT); fgets(STDIN);
try {
    $r=Domain::saveReservation(['guest_id'=>$c['guest_id'],'guest_ids'=>[$c['guest_id']],'checkin'=>$c['checkin'],'checkout'=>$c['checkout'],'pax'=>1,'source'=>'direto','status'=>'confirmed','units'=>[['unit_id'=>$c['unit_id'],'nightly_cents'=>8500]]],(int)$c['actor']);
    echo json_encode(['ok'=>true,'id'=>$r['id']]),"\n";
} catch (HttpError $e) { echo json_encode(['ok'=>false,'status'=>$e->status,'message'=>$e->getMessage()]),"\n"; }
