<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';

$file = null;
try {
    $dir = BARRA_ROOT . '/storage/backups';
    if (!is_dir($dir) && !mkdir($dir, 0700, true)) { throw new RuntimeException('Não foi possível criar a pasta de backup.'); }
    $file = $dir . '/barra163-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.sql';
    $out = fopen($file, 'xb');
    if (!$out) { throw new RuntimeException('Não foi possível criar o arquivo de backup.'); }
    chmod($file, 0600);
    $pdo = Database::connection();
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');
    $write = function (string $v) use ($out): void { if (fwrite($out, $v) === false) { throw new RuntimeException('Falha ao gravar backup.'); } };
    $write("-- Hostel Barra 163 — backup consistente\n-- Gerado em " . date('c') . "\n-- Importe apenas em banco novo/vazio. Não inclui DROP TABLE.\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
    $tables = [];
    foreach (Database::all('SHOW TABLES') as $row) {
        $t = (string) array_values($row)[0];
        if (preg_match('/^b163_[a-z_]+$/', $t)) { $tables[] = $t; }
    }
    if (!$tables) { throw new RuntimeException('Nenhuma tabela Barra 163 encontrada.'); }
    foreach ($tables as $table) {
        $create = Database::one('SHOW CREATE TABLE `' . $table . '`');
        $write($create['Create Table'] . ";\n");
        $statement = $pdo->query('SELECT * FROM `' . $table . '`');
        while ($row = $statement->fetch(PDO::FETCH_ASSOC)) {
            $columns = array_map(function ($k) { return '`' . $k . '`'; }, array_keys($row));
            $values = array_map(function ($v) use ($pdo) { return $v === null ? 'NULL' : $pdo->quote((string) $v); }, array_values($row));
            $write('INSERT INTO `' . $table . '` (' . implode(',', $columns) . ') VALUES (' . implode(',', $values) . ");\n");
        }
        $write("\n");
    }
    $pdo->commit();
    $write("SET FOREIGN_KEY_CHECKS=1;\n"); fclose($out);
    echo 'Backup criado: ' . $file . "\n";
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) { $pdo->rollBack(); }
    if (isset($out) && is_resource($out)) { fclose($out); }
    if ($file && is_file($file)) { unlink($file); }
    fwrite(STDERR, 'Backup não concluído: ' . $e->getMessage() . "\n"); exit(1);
}
