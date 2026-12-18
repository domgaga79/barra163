<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$project=dirname(__DIR__);
foreach (array_slice($argv,1) as $argument) {
    if (strpos($argument,'--projeto=')===0) { $project=substr($argument,10); }
}
$project=realpath($project);
if (!$project || !is_file($project.'/app/bootstrap.php')) { fwrite(STDERR,"Projeto não localizado.\n"); exit(1); }
require $project.'/app/bootstrap.php';

$locked=false; $lock='';
try {
    $simulate=in_array('--simular',$argv,true);
    $db=Database::one('SELECT DATABASE() AS db')['db'];
    $lock='b163_beds_v9_'.substr(hash('sha256',(string)$db),0,32);
    $locked=(int)Database::one('SELECT GET_LOCK(?,10) AS acquired',[$lock])['acquired']===1;
    if (!$locked) { throw new RuntimeException('Cadastro de camas já está em andamento. Tente novamente.'); }
    $result=Database::transaction(function () use ($simulate): string {
        $marker=Database::one("SELECT meta_value FROM b163_meta WHERE meta_key='individual_beds_v9' FOR UPDATE");
        if ($marker) { return 'As oito camas deste cadastro já foram registradas. Nenhuma cama ou diária foi alterada.'; }
        if (Database::one('SELECT id FROM b163_rooms WHERE name=?',['Camas individuais'])) {
            throw new RuntimeException('Já existe uma acomodação chamada Camas individuais. Cadastro preservado; confira antes de criar outras camas.');
        }
        $actor=Database::one("SELECT id FROM b163_users WHERE active=1 AND role='admin' ORDER BY (LOWER(name)='fernando bastista souza') DESC,id LIMIT 1");
        if (!$actor) { throw new RuntimeException('Cadastre um administrador antes de cadastrar camas.'); }
        if ($simulate) { return 'Simulação: criar Camas individuais com Cama 01 a Cama 08, capacidade 1 e diária a configurar. Nenhum dado alterado.'; }
        $dir=BARRA_ROOT.'/storage/backups';
        if (is_link($dir)) { throw new RuntimeException('Pasta de backup inválida.'); }
        if (!is_dir($dir) && !mkdir($dir,0700,true)) { throw new RuntimeException('Falha ao criar backup.'); }
        $file=$dir.'/antes-camas-v9-'.date('Ymd-His').'-'.bin2hex(random_bytes(3)).'.json';
        $before=['created_at'=>date('c'),'rooms'=>Database::all('SELECT * FROM b163_rooms ORDER BY id'),'units'=>Database::all('SELECT * FROM b163_units ORDER BY id'),'marker'=>null];
        $data=json_encode($before,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        $out=fopen($file,'xb');
        if (!$out || !chmod($file,0600)) { throw new RuntimeException('Falha no backup do inventário.'); }
        if (fwrite($out,$data)!==strlen($data)) { fclose($out); throw new RuntimeException('Backup incompleto. Nenhuma cama cadastrada.'); }
        fclose($out);
        Database::execute('INSERT INTO b163_rooms (name,type,notes) VALUES (?,?,?)',['Camas individuais','dorm_mixed','Oito camas individuais; configure as diárias e ajuste o nome/tipo conforme a organização real do hostel.']);
        $room=(int)Database::connection()->lastInsertId();
        $ids=[];
        for ($i=1;$i<=8;$i++) {
            Database::execute('INSERT INTO b163_units (room_id,code,capacity,rate_cents) VALUES (?,?,1,0)',[$room,'Cama '.str_pad((string)$i,2,'0',STR_PAD_LEFT)]);
            $ids[]=(int)Database::connection()->lastInsertId();
        }
        Domain::audit((int)$actor['id'],'room.created','room',$room,['units'=>8,'source'=>'cadastro-camas-v9','unit_ids'=>$ids,'rate_pending'=>true]);
        Database::execute('INSERT INTO b163_meta (meta_key,meta_value) VALUES (?,?)',['individual_beds_v9',json_encode(['room_id'=>$room,'unit_ids'=>$ids],JSON_THROW_ON_ERROR)]);
        return 'Oito camas cadastradas: Cama 01 a Cama 08. Backup do inventário: '.$file."\nConfigure as diárias em Configurações > Acomodações para disponibilizá-las na reserva online.";
    });
    echo $result."\n";
} catch (Throwable $e) {
    fwrite(STDERR,'Cadastro não concluído: '.$e->getMessage()."\n"); exit(1);
} finally {
    if ($locked) { try { Database::one('SELECT RELEASE_LOCK(?) AS released',[$lock]); } catch (Throwable $ignored) {} }
}
