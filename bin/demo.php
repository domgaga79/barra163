<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { exit(2); }
require dirname(__DIR__) . '/app/bootstrap.php';
// Never seed the operational database. Requires an explicitly named demo DB.
if (!preg_match('/(?:^|_)demo$/',config()['db']['database'])) {
    fwrite(STDERR,"Use um banco separado com nome terminado em _demo.\n"); exit(1);
}
if ((int)Database::one('SELECT COUNT(*) AS n FROM b163_guests')['n'] || (int)Database::one('SELECT COUNT(*) AS n FROM b163_rooms')['n']) {
    fwrite(STDERR,"A demonstração só pode ser preenchida em sistema vazio.\n"); exit(1);
}
$admin=Database::one("SELECT id FROM b163_users WHERE role='admin' AND active=1 ORDER BY id LIMIT 1");
$actor=(int)$admin['id'];
$today=date('Y-m-d'); $day=function($n) use($today) {return (new DateTimeImmutable($today))->modify(($n>=0?'+':'').$n.' days')->format('Y-m-d');};
$names=['Lucas Almeida','Camila Santos','Gabriel Lima','Sofia Martins','Pedro Rocha','Juliana Costa','Rafael Souza','Beatriz Oliveira','Marcos Ferreira','Laura Pereira','Bruno Ribeiro','Ana Moreira','Diego Carvalho','Clara Nunes','Felipe Azevedo','Nina Barbosa','João Monteiro','Luiza Cardoso','Mateus Alves','Alice Dias'];
$guests=[];
foreach($names as $i=>$name) {
    $guests[]=Domain::saveGuest(['name'=>$name,'document_type'=>'outro','document'=>'EXEMPLO-'.str_pad((string)($i+1),3,'0',STR_PAD_LEFT),'nationality'=>'Brasil','email'=>'hospede'.($i+1).'@example.invalid','notes'=>'Registro fictício para demonstração.'],$actor);
}
Domain::createRoom(['name'=>'Dormitório Farol','type'=>'dorm_mixed','quantity'=>6,'rate_cents'=>8500,'floor'=>'Térreo'],$actor);
Domain::createRoom(['name'=>'Dormitório Porto','type'=>'dorm_female','quantity'=>4,'rate_cents'=>9500,'floor'=>'1º andar'],$actor);
Domain::createRoom(['name'=>'Dormitório Bahia','type'=>'dorm_mixed','quantity'=>4,'rate_cents'=>8900,'floor'=>'1º andar'],$actor);
Domain::createRoom(['name'=>'Suíte Sol','type'=>'private','capacity'=>2,'rate_cents'=>24000,'floor'=>'1º andar'],$actor);
Domain::createRoom(['name'=>'Suíte Mar','type'=>'private','capacity'=>2,'rate_cents'=>26000,'floor'=>'1º andar'],$actor);
$units=Domain::units();
$make=function($guest,$unit,$a,$b,$in=false,$source='direto')use($guests,$units,$actor,$day){
    $g=$guests[$guest];$u=$units[$unit];
    $r=Domain::saveReservation(['guest_id'=>$g['id'],'guest_ids'=>[$g['id']],'checkin'=>$day($a),'checkout'=>$day($b),'pax'=>1,'source'=>$source,'status'=>'confirmed','units'=>[['unit_id'=>$u['id'],'nightly_cents'=>$u['rate_cents']]]],$actor);
    if($in){$r=Domain::transition(['id'=>$r['id'],'version'=>$r['version'],'target'=>'in_house'],$actor);}
    return $r;
};
$r1=$make(0,0,-2,1,true,'booking');
$r2=$make(1,6,-1,3,true,'whatsapp');
$r3=$make(2,2,-2,2,true,'direto');
$r4=$make(3,7,0,3,true,'booking');
$r5=$make(4,3,-3,1,true,'hostelworld');
$r6=$make(5,14,-1,2,true,'whatsapp');
$r7=$make(6,10,-1,0,false,'direto');
// A departure due today is represented as an actual in-house stay.
Database::execute("UPDATE b163_reservations SET status='in_house',checked_in_at=UTC_TIMESTAMP() WHERE id=?",[$r7['id']]);
$r8=$make(7,8,-2,0,false,'booking');
Database::execute("UPDATE b163_reservations SET status='in_house',checked_in_at=UTC_TIMESTAMP() WHERE id=?",[$r8['id']]);
$make(8,4,0,3,false,'booking'); $make(9,9,0,2,false,'whatsapp'); $make(10,11,0,4,false,'direto');
$make(11,5,1,4,false,'hostelworld'); $make(12,12,2,5,false,'booking'); $make(13,13,3,6,false,'direto');
$make(14,1,4,6,false,'booking'); $make(15,6,4,7,false,'whatsapp');
Domain::cleanUnit(['id'=>$units[1]['id'],'status'=>'dirty','note'=>'Conferir roupa de cama e amenities'],$actor);
Domain::cleanUnit(['id'=>$units[12]['id'],'status'=>'cleaning','note'=>'Preparação para próxima chegada'],$actor);
Domain::addCharge(['reservation_id'=>$r1['id'],'description'=>'Lavanderia','amount_cents'=>3000],$actor);
Domain::addPayment(['reservation_id'=>$r1['id'],'amount_cents'=>20000,'method'=>'pix','idempotency_key'=>'demo-pagamento-000000000001'],$actor);
Domain::addPayment(['reservation_id'=>$r2['id'],'amount_cents'=>15000,'method'=>'cartao_credito','idempotency_key'=>'demo-pagamento-000000000002'],$actor);
Domain::addPayment(['reservation_id'=>$r5['id'],'amount_cents'=>8500,'method'=>'dinheiro','idempotency_key'=>'demo-pagamento-000000000003'],$actor);
Domain::addExpense(['description'=>'Produtos de limpeza','category'=>'limpeza','amount_cents'=>6800,'method'=>'pix','paid_on'=>$today],$actor);
Database::execute("INSERT INTO b163_meta (meta_key,meta_value) VALUES ('demo','1')");
echo "Demonstração preenchida. Nomes, quartos e valores são exemplos fictícios.\n";
