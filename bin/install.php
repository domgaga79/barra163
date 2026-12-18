<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
require BARRA_ROOT . '/app/Installer.php';

function read_value(string $label, bool $secret = false): string
{
    fwrite(STDOUT, $label . ': ');
    $tty = function_exists('stream_isatty') && stream_isatty(STDIN);
    if ($secret && $tty && function_exists('shell_exec')) { shell_exec('stty -echo'); }
    try {
        $value = fgets(STDIN);
        if ($value === false) { throw new RuntimeException('Entrada encerrada.'); }
        return trim($value);
    } finally {
        if ($secret && $tty && function_exists('shell_exec')) { shell_exec('stty echo'); fwrite(STDOUT, "\n"); }
    }
}

try {
    echo "Barra 163 — instalação inicial (não sobrescreve tabelas existentes)\n";
    $name = read_value('Nome do administrador');
    $email = read_value('E-mail de acesso');
    $password = read_value('Senha inicial (12 a 72 bytes)', true);
    $confirmation = read_value('Confirme a senha', true);
    if ($password !== $confirmation) { throw new HttpError('As senhas não conferem.'); }
    $result = Installer::install($name, $email, $password);
    echo "Instalação concluída. Acesse " . $result['app_url'] . "/\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Instalação não concluída: ' . $e->getMessage() . "\n");
    exit(1);
}
