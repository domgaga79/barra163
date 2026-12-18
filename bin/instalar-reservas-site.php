<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require dirname(__DIR__) . '/app/bootstrap.php';
require BARRA_ROOT . '/app/Installer.php';
try {
    Installer::validateEnvironment();
    $owner = PublicBooking::migrate();
    echo 'Reservas públicas habilitadas. Responsável: ' . $owner['name'] . ' (ID ' . $owner['id'] . ").\n";
    echo 'Página pública: ' . app_url('landing-page.php') . "\nAcesse o sistema com essa conta e abra Reservas do site.\n";
} catch (Throwable $e) { fwrite(STDERR,'Atualização não concluída: ' . $e->getMessage() . "\n"); exit(1); }
