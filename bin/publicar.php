<?php
declare(strict_types=1);
// Prepara uma raiz pública sem colocar configuração, banco ou backups na web.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$project = dirname(__DIR__);
try {
    $target = $argv[1] ?? '';
    $update = ($argv[2] ?? '') === '--atualizar';
    if (isset($argv[2]) && !$update) {
        throw new RuntimeException('Opção desconhecida. Para atualizar uma raiz já preparada, use --atualizar.');
    }
    if ($target === '' || $target[0] !== '/') {
        throw new RuntimeException('Uso: php bin/publicar.php /caminho/absoluto/da/raiz/do/subdominio [--atualizar]');
    }
    if (!is_dir($target) && !mkdir($target, 0755, true)) { throw new RuntimeException('Não foi possível criar a raiz pública.'); }
    $target = realpath($target);
    if (!$target || $target === realpath($project) || strpos($target . '/', realpath($project) . '/') === 0 || strpos(realpath($project) . '/', $target . '/') === 0) {
        throw new RuntimeException('Escolha uma raiz pública separada da pasta privada do projeto.');
    }
    $entries = [];
    foreach (['index','api','install','export','print','landing-page','public-booking'] as $entry) {
        $path = var_export($project . '/public/' . $entry . '.php', true);
        $entries[$entry . '.php'] = "<?php\ndeclare(strict_types=1);\nrequire " . $path . ";\n";
    }
    $managed = ['index.php','api.php','install.php','export.php','print.php','landing-page.php','public-booking.php','assets','.htaccess','public'];
    foreach ($managed as $name) {
        if (is_link($target . '/' . $name)) {
            throw new RuntimeException('O destino contém um link em ' . $name . '. Use uma raiz sem links.');
        }
        if (!$update && file_exists($target . '/' . $name)) {
            throw new RuntimeException('O destino já contém ' . $name . '. Use uma pasta nova/vazia; este comando não sobrescreve arquivos.');
        }
    }
    if ($update) {
        foreach ($entries as $name => $expected) {
            $existing = $target . '/' . $name;
            if (in_array($name, ['landing-page.php','public-booking.php'], true) && !file_exists($existing)) { continue; }
            if (!is_file($existing) || str_replace("\r\n", "\n", file_get_contents($existing)) !== $expected) {
                throw new RuntimeException('A entrada ' . $name . ' não pertence a este projeto. Atualização recusada; confira a pasta privada e a raiz do subdomínio.');
            }
        }
        if (is_dir($target . '/public')) {
            foreach (new DirectoryIterator($target . '/public') as $file) {
                if ($file->isDot()) { continue; }
                if ($file->isLink() || !$file->isFile() || $file->getFilename() !== 'index.php'
                    || str_replace("\r\n", "\n", file_get_contents($file->getPathname())) !== $entries['index.php']) {
                    throw new RuntimeException('A pasta public do destino não é o redirecionamento gerenciado. Use a raiz correta ou uma pasta nova/vazia.');
                }
            }
        } elseif (file_exists($target . '/public')) {
            throw new RuntimeException('public precisa ser um diretório.');
        }
    }
    $copyDir = function (string $source, string $destination) use (&$copyDir): void {
        if (!is_dir($destination) && !mkdir($destination, 0755, true)) { throw new RuntimeException('Falha ao criar diretório público.'); }
        foreach (new DirectoryIterator($source) as $f) {
            if ($f->isDot() || $f->isLink()) { continue; }
            $to = $destination . '/' . $f->getFilename();
            if (is_link($to)) { throw new RuntimeException('Destino com link recusado.'); }
            if ($f->isDir()) { $copyDir($f->getPathname(), $to); }
            elseif (!copy($f->getPathname(), $to)) { throw new RuntimeException('Falha ao copiar ' . $f->getFilename()); }
        }
    };
    if ($update) {
        $backup = $project . '/storage/backups/publicacao_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3));
        if (!mkdir($backup, 0700, true)) { throw new RuntimeException('Falha ao criar backup da raiz pública.'); }
        foreach ($managed as $name) {
            $source = $target . '/' . $name;
            if (is_dir($source)) { $copyDir($source, $backup . '/' . $name); }
            elseif (is_file($source) && !copy($source, $backup . '/' . $name)) { throw new RuntimeException('Falha ao salvar backup de ' . $name); }
        }
        echo "Backup dos arquivos públicos: $backup\n";
    }
    $copyDir($project . '/public/assets', $target . '/assets');
    if (!copy($project . '/public/.htaccess', $target . '/.htaccess')) { throw new RuntimeException('Falha ao preparar .htaccess.'); }
    foreach ($entries as $entry => $contents) {
        if (file_put_contents($target . '/' . $entry, $contents) === false) {
            throw new RuntimeException('Falha ao preparar a entrada pública.');
        }
    }
    if (!is_dir($target . '/public') && !mkdir($target . '/public', 0755)) { throw new RuntimeException('Falha ao preparar o redirecionamento antigo.'); }
    if (file_put_contents($target . '/public/index.php', $entries['index.php']) === false) { throw new RuntimeException('Falha ao preparar o redirecionamento antigo.'); }
    echo "Raiz pública preparada em $target\nAcesse a raiz do subdomínio, sem /public na URL.\nConfigurações e dados permanecem na pasta privada do projeto.\n";
} catch (Throwable $e) { fwrite(STDERR, 'Publicação não concluída: ' . $e->getMessage() . "\n"); exit(1); }
