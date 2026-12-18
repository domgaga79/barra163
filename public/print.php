<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
security_headers();
try {
    Auth::requireUser(['admin', 'recepcao']);
    $id = Domain::integer($_GET['id'] ?? 0, 1, PHP_INT_MAX, 'reserva');
    $r = Domain::reservation($id); $settings = Domain::settings();
} catch (HttpError $e) {
    http_response_code($e->status); header('Content-Type: text/plain; charset=utf-8'); echo $e->getMessage(); exit;
} catch (Throwable $e) {
    http_response_code(500); header('Content-Type: text/plain; charset=utf-8'); echo 'Não foi possível abrir a ficha. Referência: ' . log_error($e); exit;
}
function br_money($c): string { return 'R$ ' . number_format((int) $c / 100, 2, ',', '.'); }
function br_date($d): string { return $d ? (new DateTimeImmutable($d))->format('d/m/Y') : '—'; }
$statuses = ['pending'=>'Pendente','confirmed'=>'Confirmada','in_house'=>'Hospedado','checked_out'=>'Encerrada','cancelled'=>'Cancelada','no_show'=>'Não compareceu'];
$methods = ['pix'=>'Pix','dinheiro'=>'Dinheiro','cartao_credito'=>'Crédito','cartao_debito'=>'Débito','transferencia'=>'Transferência','outro'=>'Outro'];
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= h($r['code']) ?> · Ficha e conta</title><link rel="icon" href="assets/icon.svg"><link rel="stylesheet" href="assets/print.css"><script src="assets/print.js" defer></script></head><body>
<div class="print-tools"><a href="./#reservations">← Voltar ao painel</a><button id="print-button">Imprimir / Salvar PDF</button></div>
<main class="print-sheet">
  <header class="print-header"><div><img src="assets/brand-dark.svg" alt="Hostel Barra 163"><p><?= h($settings['address']) ?></p><?php if ($settings['phone']): ?><p><?= h($settings['phone']) ?></p><?php endif; ?></div><div><strong>FICHA E CONTA DA ESTADIA</strong><p><?= h($r['code']) ?></p><p><?= h($statuses[$r['status']] ?? $r['status']) ?></p></div></header>
  <div class="print-grid"><div><small>HÓSPEDE RESPONSÁVEL</small><strong><?= h($r['guest_name']) ?></strong></div><div><small>ENTRADA / SAÍDA</small><strong><?= br_date($r['checkin']) ?> → <?= br_date($r['checkout']) ?></strong></div><div><small>ACOMODAÇÕES</small><strong><?= h($r['unit_names']) ?></strong></div><div><small>PESSOAS / HORÁRIOS</small><strong><?= h($r['pax']) ?> pessoa(s) · <?= h($settings['checkin_time']) ?> / <?= h($settings['checkout_time']) ?></strong></div></div>
  <h2>Hóspedes vinculados</h2>
  <table><thead><tr><th>Nome</th><th>Documento</th><th>Nascimento</th><th>Contato</th></tr></thead><tbody><?php foreach ($r['guests'] as $g): ?><tr><td><?= h($g['name']) ?><br><small><?= h($g['nationality']) ?></small></td><td><?= h(strtoupper($g['document_type'])) ?> <?= h($g['document']) ?></td><td><?= br_date($g['birthdate']) ?></td><td><?= h($g['phone']) ?><br><small><?= h($g['email']) ?></small></td></tr><?php endforeach; ?></tbody></table>
  <h2>Diárias e consumos</h2>
  <table><thead><tr><th>Descrição</th><th>Quantidade / diária</th><th class="number">Valor</th></tr></thead><tbody>
  <?php foreach ($r['units'] as $u): ?><tr><td><?= h($u['room_name']) ?> · <?= h($u['code']) ?></td><td><?= h($u['nights']) ?> noite(s) × <?= br_money($u['nightly_cents']) ?></td><td class="number"><?= br_money($u['nights'] * $u['nightly_cents']) ?></td></tr><?php endforeach; ?>
  <?php foreach ($r['charges'] as $c): ?><tr><td><?= h($c['description']) ?></td><td>Consumo / serviço</td><td class="number"><?= br_money($c['amount_cents']) ?></td></tr><?php endforeach; ?>
  <?php if ((int) $r['discount_cents']): ?><tr><td>Desconto</td><td></td><td class="number">− <?= br_money($r['discount_cents']) ?></td></tr><?php endif; ?>
  <tr class="total"><td colspan="2">Total da conta</td><td class="number"><?= br_money($r['total_cents']) ?></td></tr></tbody></table>
  <h2>Pagamentos</h2>
  <table><thead><tr><th>Data</th><th>Operação / forma</th><th>Referência</th><th class="number">Valor</th></tr></thead><tbody>
  <?php foreach ($r['payments'] as $p): $local = (new DateTimeImmutable($p['paid_at'],new DateTimeZone('UTC')))->setTimezone(new DateTimeZone(config()['timezone'])); ?><tr><td><?= $local->format('d/m/Y H:i') ?></td><td><?= $p['kind'] === 'refund' ? 'Devolução' : 'Recebimento' ?> · <?= h($methods[$p['method']] ?? $p['method']) ?></td><td><?= h($p['note']) ?></td><td class="number"><?= $p['kind'] === 'refund' ? '−' : '+' ?> <?= br_money($p['amount_cents']) ?></td></tr><?php endforeach; ?>
  <?php if (!$r['payments']): ?><tr><td colspan="4">Nenhum pagamento registrado.</td></tr><?php endif; ?>
  <tr class="total"><td colspan="3">Saldo da conta</td><td class="number"><?= br_money($r['balance_cents']) ?></td></tr></tbody></table>
  <?php if ($r['notes']): ?><h2>Observações</h2><p class="notes"><?= nl2br(h($r['notes'])) ?></p><?php endif; ?>
  <div class="signatures"><div>Hóspede responsável</div><div>Recepção</div></div>
  <footer><p>Documento interno de controle. Não é nota fiscal nem confirmação bancária.</p><p>Emitido em <?= date('d/m/Y H:i') ?> · <?= h($settings['hostel_name']) ?></p></footer>
</main></body></html>
