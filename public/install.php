<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require BARRA_ROOT . '/app/Installer.php';
security_headers();
$error = ''; $done = false; $installed = false; $csrf = '';
try {
    Installer::validateEnvironment();
    Auth::start();
    $csrf = Auth::csrf();
    $installed = Installer::installed();
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !$installed) {
        Auth::verifyCsrf();
        $configuredKey = (string) (config()['install_key'] ?? '');
        $key = Domain::text($_POST, 'key', 128, true);
        if (strlen($configuredKey) < 32 || strpos($configuredKey, 'SUBSTITUA') !== false || !hash_equals($configuredKey, $key)) {
            throw new HttpError('A chave de instalação não confere com a configuração.');
        }
        $password = Domain::text($_POST, 'password', 72, true);
        if ($password !== Domain::text($_POST, 'confirmation', 72, true)) {
            throw new HttpError('As senhas não conferem.');
        }
        Installer::install(Domain::text($_POST, 'name', 120, true), Domain::text($_POST, 'email', 190, true), $password);
        $done = true;
    }
} catch (HttpError $e) {
    $error = $e->getMessage();
} catch (Throwable $e) {
    $ref = log_error($e);
    $error = 'Confira a configuração e a conexão com o MySQL. Referência: ' . $ref . '.';
}
?>
<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Preparar hostel · Barra 163</title><link rel="icon" href="assets/icon.svg"><link rel="stylesheet" href="assets/app.css"></head><body>
<main class="setup-page"><img src="assets/brand-dark.svg" alt="Hostel Barra 163">
<?php if ($done || $installed): ?>
  <h1><?= $done ? 'Seu hostel está pronto.' : 'Sistema já instalado.' ?></h1><p><?= $done ? 'O acesso de administração foi criado. Agora entre e cadastre os quartos e camas reais do hostel.' : 'A instalação está bloqueada para preservar os dados existentes.' ?></p><p style="margin-top:22px"><a class="btn btn-primary" href="./">Entrar no painel →</a></p>
<?php else: ?>
  <h1>Vamos preparar seu hostel.</h1><p>Crie o primeiro acesso de administração. A chave de instalação é a chave exclusiva definida na configuração do pacote.</p>
  <?php if ($error): ?><p class="form-error" role="alert"><?= h($error) ?></p><?php endif; ?>
  <form method="post" class="form-stack" style="margin-top:22px">
    <input type="hidden" name="_csrf" value="<?= h($csrf) ?>">
    <label>Chave de instalação<input name="key" type="password" required minlength="32" maxlength="128" autocomplete="off"></label>
    <label>Seu nome<input name="name" required maxlength="120" autocomplete="name"></label>
    <label>E-mail de acesso<input name="email" type="email" required maxlength="190" autocomplete="email"></label>
    <label>Senha inicial<input name="password" type="password" required minlength="12" maxlength="72" autocomplete="new-password"></label>
    <label>Confirme a senha<input name="confirmation" type="password" required minlength="12" maxlength="72" autocomplete="new-password"></label>
    <p class="form-note">Use uma senha com pelo menos 12 caracteres. O banco deve estar preparado no cPanel e informado em config.php.</p>
    <button type="submit" class="btn btn-primary btn-full">Preparar sistema</button>
  </form>
<?php endif; ?>
</main></body></html>
