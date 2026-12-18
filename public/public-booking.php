<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
security_headers();
try {
    Auth::start();
    $route = Domain::text($_GET,'r',30,true);
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method === 'GET' && $route === 'session') {
        if (empty($_SESSION['public_submission'])) { $_SESSION['public_submission'] = bin2hex(random_bytes(32)); }
        $ownerName = 'Fernando';
        try { $ownerName = explode(' ',PublicBooking::owner()['name'])[0]; } catch (Throwable $e) { /* A consulta de disponibilidade informa se o serviço está indisponível. */ }
        json_response(['ok'=>true,'data'=>['csrf'=>Auth::csrf(),'submission_key'=>$_SESSION['public_submission'],'today'=>date('Y-m-d'),'max_date'=>(new DateTimeImmutable('today'))->modify('+366 days')->format('Y-m-d'),'owner_name'=>$ownerName,'receipt'=>isset($_SESSION['public_receipt']) ? PublicBooking::receipt((int)$_SESSION['public_receipt']) : null]]);
    }
    if ($method === 'GET' && $route === 'availability') {
        json_response(['ok'=>true,'data'=>PublicBooking::availability($_GET)]);
    }
    if ($method !== 'POST') { throw new HttpError('Recurso não encontrado.',404); }
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 16384) { throw new HttpError('A solicitação é muito grande.',413); }
    if (strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) { throw new HttpError('Formato inválido.',415); }
    Auth::verifyCsrf();
    $input = json_decode(file_get_contents('php://input'),true,32,JSON_THROW_ON_ERROR);
    if (!is_array($input)) { throw new HttpError('Dados inválidos.',400); }
    if ($route === 'new') {
        unset($_SESSION['public_receipt']);
        $_SESSION['public_submission'] = bin2hex(random_bytes(32));
        json_response(['ok'=>true,'data'=>['submission_key'=>$_SESSION['public_submission']]]);
    }
    if ($route !== 'request') { throw new HttpError('Recurso não encontrado.',404); }
    $key = Domain::text($input,'submission_key',64,true);
    if (!isset($_SESSION['public_submission']) || !hash_equals($_SESSION['public_submission'],$key)) { throw new HttpError('A sessão mudou. Atualize a página para enviar.',419); }
    $receipt = PublicBooking::request($input,$key,(string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $saved = Database::one('SELECT reservation_id FROM b163_public_requests WHERE submission_hash=?',[hash('sha256',$key)]);
    $_SESSION['public_receipt'] = (int)$saved['reservation_id'];
    json_response(['ok'=>true,'data'=>$receipt],201);
} catch (HttpError $e) {
    $message = $e->getMessage();
    if ($e->status === 409 && strpos($message,'B163-') !== false) { $message = 'A disponibilidade mudou. Consulte as datas novamente.'; }
    json_response(['ok'=>false,'message'=>$message],$e->status);
} catch (JsonException $e) {
    json_response(['ok'=>false,'message'=>'Dados inválidos. Atualize a página e tente novamente.'],400);
} catch (Throwable $e) {
    $reference = log_error($e);
    json_response(['ok'=>false,'message'=>'Não foi possível concluir agora. Tente novamente com os mesmos dados. Referência: '.$reference],503);
}
