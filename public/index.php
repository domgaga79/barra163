<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
security_headers();
try {
    $base = app_url();
    $legacy = rtrim((string) parse_url($base, PHP_URL_PATH), '/') . '/public';
    $requestedPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)
        && in_array($requestedPath, [$legacy, $legacy . '/', $legacy . '/index.php'], true)) {
        header('Location: ' . $base . '/', true, 302);
        exit;
    }
} catch (Throwable $e) {
    http_response_code(503);
    echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Barra 163</title><link rel="stylesheet" href="assets/public-requests-v1.css">
  <link rel="stylesheet" href="assets/app.css"><main class="setup-page"><img src="assets/brand-dark.svg" alt="Hostel Barra 163"><h1>Vamos preparar seu hostel</h1><p>O sistema está pronto para ser configurado. Siga o arquivo INSTALAR.md que acompanha o pacote para conectar o banco e criar o primeiro acesso.</p></main></html>';
    exit;
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="theme-color" content="#E8BA37">
  <meta name="robots" content="noindex,nofollow">
  <title>Barra 163 · Gestão do hostel</title>
  <meta name="description" content="Reservas, hóspedes e operação do Hostel Barra 163 em um só lugar.">
  <link rel="canonical" href="<?= h($base) ?>/">
  <link rel="icon" type="image/svg+xml" href="<?= h($base) ?>/assets/icon.svg">
  <link rel="icon" type="image/png" sizes="32x32" href="<?= h($base) ?>/assets/favicon-32.png">
  <link rel="apple-touch-icon" sizes="180x180" href="<?= h($base) ?>/assets/apple-touch-icon.png">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="pt_BR">
  <meta property="og:site_name" content="Hostel Barra 163">
  <meta property="og:title" content="Hostel Barra 163 · Gestão">
  <meta property="og:description" content="Uma operação organizada. Uma estadia melhor.">
  <meta property="og:url" content="<?= h($base) ?>/">
  <meta property="og:image" content="https://barra163.bacuridigital.com/assets/og-barra163-whatsapp-1200x630.jpg">
  <meta property="og:image:secure_url" content="https://barra163.bacuridigital.com/assets/og-barra163-whatsapp-1200x630.jpg">
  <meta property="og:image:type" content="image/jpeg">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:alt" content="Hostel Barra 163 — farol e marca oficial">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:image" content="https://barra163.bacuridigital.com/assets/og-barra163-whatsapp-1200x630.jpg">
  <link rel="stylesheet" href="assets/app.css?v=1.1.0">
  <link rel="stylesheet" href="assets/compact-rolagem-v1.css">
  <script src="assets/vendor/jquery-3.7.1.min.js" defer></script>
  <script src="assets/app-mapa-v14.js" defer></script>
  <link rel="stylesheet" href="assets/menu-reservas-v11.css">
  <script src="assets/menu-reservas-v11.js" defer></script>
  <link rel="stylesheet" href="assets/acomodacoes-v12.css">
  <link rel="stylesheet" href="assets/mapa-v14.css">
  <!-- Preserva a proporção das imagens da área de Configurações no desktop. -->
  <style>
    @media (min-width: 768px) {
      body.settings-image-safe #view img:not(.avatar):not(.icon):not(.lp-icon) {
        max-width: 100% !important;
        height: auto !important;
        object-fit: contain !important;
        object-position: center !important;
      }
    }
  </style>
  <script>
    // A área de Configurações é carregada dinamicamente dentro de #view.
    // Aplica a correção apenas quando essa tela está aberta.
    (function () {
      function syncSettingsImageFix() {
        document.body.classList.toggle('settings-image-safe',
          window.location.hash.replace(/^#/, '').split(/[/?]/)[0] === 'settings');
      }
      window.addEventListener('hashchange', syncSettingsImageFix);
      document.addEventListener('DOMContentLoaded', syncSettingsImageFix);
    }());
  </script>
</head>
<body>
<div id="loading-screen" class="loading-screen"><img src="assets/brand-dark.svg" alt="Hostel Barra 163"><div class="loading-track"><span></span></div><p>Preparando sua operação…</p></div>
<div id="login-screen" class="login-screen" hidden>
  <section class="login-form-side">
    <img class="login-brand" src="assets/brand-dark.svg" alt="Hostel Barra 163">
    <div class="login-copy"><span class="eyebrow">BEM-VINDO À BARRA</span><h1>Boas estadias<br>começam aqui<span>.</span></h1><p>Um lugar para cuidar das reservas,<br>dos hóspedes e de cada detalhe.</p></div>
    <form id="login-form" class="login-form">
      <label>E-mail<input name="email" type="email" autocomplete="username" placeholder="Seu e-mail de acesso" required maxlength="190" value="hostelbarra163@gmail.com"></label>
      <label>Senha<span class="password-field"><input name="password" type="password" autocomplete="current-password" placeholder="Sua senha" required maxlength="72" value="hostelbarra163"><button type="button" class="password-toggle" aria-label="Mostrar senha">Ver</button></span></label>
      <p id="login-error" class="form-error" role="alert" hidden></p>
      <button type="submit" class="btn btn-primary btn-full">Entrar no painel <span aria-hidden="true">→</span></button>
      <p class="login-help">Precisa recuperar seu acesso? Fale com a administração do hostel.</p>
    </form>
    <p class="login-foot">HOSTEL BARRA 163 <span>·</span> Salvador, Bahia</p>
  </section>
  <section class="login-visual" aria-label="Fachada do Hostel Barra 163">
    <img src="assets/fachada.jpg" alt="Fachada amarela com identificação Hostel Barra 163">
    <div class="visual-caption"><span>PORTO DA BARRA · SALVADOR</span><p>Acolher bem.<br>Organizar melhor.</p></div>
  </section>
</div>
<div id="app-shell" class="app-shell" hidden>
  <button class="sidebar-backdrop" id="sidebar-backdrop" aria-label="Fechar menu" hidden></button>
  <aside class="sidebar" id="sidebar">
    <a href="#dashboard" class="sidebar-brand"><img src="assets/brand-light.svg" alt="Hostel Barra 163"></a>
    <div class="property-label"><span class="property-dot"></span><div><strong>Hostel Barra 163</strong><small>Barra · Salvador, BA</small></div></div>
    <span class="nav-label">SEU HOSTEL</span>
    <nav id="main-nav" aria-label="Navegação principal">
      <a href="#dashboard" data-view="dashboard" data-roles="admin,recepcao"><span data-icon="dashboard"></span><span>Visão geral</span></a>
      <a href="#publicrequests" class="nav-link" data-view="publicrequests" id="public-requests-nav" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v16H4V5Zm3-3v6m10-6v6M4 10h16m-10 5 2 2 4-4"/></svg><span>Reservas do site</span><span class="public-requests-badge" id="public-requests-badge" hidden>0</span></a>
      <a href="#calendar" data-view="calendar" data-roles="admin,recepcao"><span data-icon="calendar"></span><span>Mapa de reservas</span></a>
      <a href="#reservations" data-view="reservations" data-roles="admin,recepcao"><span data-icon="book"></span><span>Reservas</span></a>
      <a href="#guests" data-view="guests" data-roles="admin,recepcao"><span data-icon="users"></span><span>Hóspedes</span></a>
      <a href="#housekeeping" data-view="housekeeping" data-roles="admin,recepcao,limpeza"><span data-icon="sparkles"></span><span>Limpeza</span><span id="cleaning-badge" class="nav-badge" hidden></span></a>
      <a href="#finance" data-view="finance" data-roles="admin,recepcao"><span data-icon="wallet"></span><span>Financeiro</span></a>
      <a href="#reports" data-view="reports" data-roles="admin"><span data-icon="chart"></span><span>Relatórios</span></a>
    </nav>
    <div class="sidebar-bottom">
      <a href="#settings" class="settings-link" data-roles="admin"><span data-icon="settings"></span>Configurações</a>
      <div class="sidebar-user"><div class="avatar" id="user-avatar">B</div><div><strong id="user-name"></strong><small id="user-role"></small></div><button id="account-button" class="icon-btn" aria-label="Minha conta" title="Minha conta"><span data-icon="more"></span></button></div>
      <button type="button" id="logout-sidebar" class="btn btn-small sidebar-logout" data-logout><span data-icon="logout"></span>Sair do sistema</button>
    </div>
  </aside>
  <div class="workspace">
    <header class="topbar">
      <div class="topbar-left"><button class="icon-btn mobile-menu" id="menu-toggle" aria-label="Abrir menu" aria-expanded="false"><span data-icon="menu"></span></button><span class="breadcrumb"><span class="breadcrumb-prefix">Operação <span>/</span></span><strong id="page-breadcrumb">Visão geral</strong></span></div>
      <div class="topbar-right"><span id="connection-status" class="connection-status"><i></i>Atualizado</span><button id="refresh-button" class="icon-btn" title="Atualizar dados" aria-label="Atualizar dados"><span data-icon="refresh"></span></button><button id="new-reservation-top" class="btn btn-primary btn-small" data-roles="admin,recepcao"><span data-icon="plus"></span><span>Nova reserva</span></button><button type="button" id="logout-top" class="btn btn-small logout-button" data-logout title="Sair do sistema"><span data-icon="logout"></span><span>Sair</span></button></div>
    </header>
    <main id="view" class="view" aria-live="polite" aria-busy="false"></main>
    <footer class="workspace-footer"><span>Hostel Barra 163</span><span>Feito para receber bem.</span></footer>
  </div>
</div>
<dialog id="modal" class="modal"><div class="modal-header"><div><span id="modal-eyebrow" class="eyebrow"></span><h2 id="modal-title"></h2></div><button type="button" id="modal-close" class="icon-btn" aria-label="Fechar"><span data-icon="close"></span></button></div><div id="modal-body" class="modal-body"></div></dialog>
<div id="toasts" class="toasts" aria-live="polite" aria-atomic="false"></div>
<noscript><p class="noscript">Ative o JavaScript no navegador para usar o painel.</p></noscript>
</body>
</html>
