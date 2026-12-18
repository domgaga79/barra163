<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
security_headers();
try {
    $u = Auth::requireUser(['admin', 'recepcao']);
    $type = Domain::text($_GET, 'type', 20, true);
    $from = Domain::text($_GET, 'from', 10, true);
    $to = Domain::text($_GET, 'to', 10, true);
    $rows = [];
    $numericColumns = [];
    if ($type === 'reservations') {
        $items = Domain::reservations($from, $to, Domain::text($_GET, 'q', 100), Domain::text($_GET, 'status', 25));
        if (count($items) > 1000) { throw new HttpError('Reduza o período: há mais de 1.000 reservas para exportar.'); }
        $rows[] = ['Código', 'Hóspede responsável', 'Entrada', 'Saída', 'Pessoas', 'Acomodações', 'Origem', 'Status', 'Total (R$)', 'Recebido líquido (R$)', 'Saldo (R$)'];
        $numericColumns = [8,9,10];
        foreach ($items as $r) {
            $rows[] = [$r['code'], $r['guest_name'], $r['checkin'], $r['checkout'], $r['pax'], $r['unit_names'], $r['source'], $r['status'], number_format($r['total_cents']/100, 2, ',', ''), number_format($r['paid_cents']/100, 2, ',', ''), number_format($r['balance_cents']/100, 2, ',', '')];
        }
    } elseif ($type === 'finance') {
        $d = Domain::finance($from, $to);
        if (count($d['payments']) > 5000 || count($d['expenses']) > 5000) { throw new HttpError('Reduza o período: há mais de 5.000 lançamentos para exportar.'); }
        $rows[] = ['Data', 'Tipo', 'Descrição', 'Reserva', 'Forma', 'Valor (R$)', 'Operador'];
        $numericColumns = [5];
        foreach ($d['payments'] as $p) {
            $local = (new DateTimeImmutable($p['paid_at'], new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(config()['timezone']));
            $rows[] = [$local->format('Y-m-d H:i'), $p['kind'] === 'refund' ? 'Devolução' : 'Recebimento', $p['guest_name'], $p['code'], $p['method'], number_format($p['amount_cents']/100 * ($p['kind'] === 'receive' ? 1 : -1), 2, ',', ''), $p['operator']];
        }
        foreach ($d['expenses'] as $e) {
            $rows[] = [$e['paid_on'], 'Despesa', $e['description'], '', $e['method'], number_format(-$e['amount_cents']/100, 2, ',', ''), $e['operator']];
        }
    } else { throw new HttpError('Exportação não encontrada.', 404); }
    Domain::audit((int) $u['id'], 'export.' . $type, 'export', 0, ['from' => $from, 'to' => $to, 'rows' => count($rows)-1]);
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="barra163-' . $type . '-' . $from . '.csv"');
    $out = fopen('php://output', 'w'); fwrite($out, "\xEF\xBB\xBF");
    foreach ($rows as $index => $row) {
        $safe = [];
        foreach ($row as $column => $value) {
            $s = (string) $value;
            $trustedNumber = $index > 0 && in_array($column, $numericColumns, true) && preg_match('/^-?\d+,\d{2}$/', $s);
            $safe[] = !$trustedNumber && preg_match('/^[\s]*[=+@\-\t\r]/u', $s) ? "'" . $s : $s;
        }
        fputcsv($out, $safe, ';', '"', '\\');
    }
    fclose($out);
} catch (HttpError $e) {
    http_response_code($e->status); header('Content-Type: text/plain; charset=utf-8'); echo $e->getMessage();
} catch (Throwable $e) {
    http_response_code(500); header('Content-Type: text/plain; charset=utf-8'); echo 'Não foi possível exportar. Referência: ' . log_error($e) . '.';
}
