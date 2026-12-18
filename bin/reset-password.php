<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
try {
    fwrite(STDOUT, 'E-mail do acesso a recuperar: '); $email = trim((string) fgets(STDIN));
    $user = Database::one('SELECT id FROM b163_users WHERE email=? AND active=1', [$email]);
    if (!$user) { throw new RuntimeException('Acesso ativo não encontrado.'); }
    fwrite(STDOUT, 'Nova senha provisória (12 a 72 bytes): ');
    $tty = function_exists('stream_isatty') && stream_isatty(STDIN);
    if ($tty && function_exists('shell_exec')) { shell_exec('stty -echo'); }
    try { $password = trim((string) fgets(STDIN)); }
    finally { if ($tty && function_exists('shell_exec')) { shell_exec('stty echo'); fwrite(STDOUT, "\n"); } }
    if (strlen($password) < 12 || strlen($password) > 72) { throw new RuntimeException('Senha fora do limite.'); }
    Database::transaction(function () use ($password, $user) {
        Database::execute('UPDATE b163_users SET password_hash=?,must_change_password=1,session_version=session_version+1 WHERE id=?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
        Domain::audit(0, 'user.password_reset_cli', 'user', (int) $user['id'], []);
    });
    echo "Senha provisória definida. A pessoa deverá trocá-la no próximo login.\n";
} catch (Throwable $e) { fwrite(STDERR, $e->getMessage() . "\n"); exit(1); }
