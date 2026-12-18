<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
security_headers(false);
header('Cache-Control: no-cache');
$settings = ['hostel_name'=>'Hostel Barra 163','address'=>'Rua Barão de Itapoan, 163 — Barra, Salvador/BA','phone'=>'','checkin_time'=>'14:00','checkout_time'=>'11:00'];
try { $settings = array_merge($settings,Domain::settings()); } catch (Throwable $e) { /* A apresentação permanece acessível quando a consulta está indisponível. */ }
try { $base = app_url(); } catch (Throwable $e) { $base = 'https://barra163.bacuridigital.com'; }
$phone = preg_replace('/\D/','',(string)$settings['phone']);
if (strlen($phone) === 10 || strlen($phone) === 11) { $phone = '55'.$phone; }
$whatsapp = strlen($phone) >= 12 && strlen($phone) <= 15 ? 'https://wa.me/'.$phone : '';
$maps = 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($settings['address']);
$beachRoute = 'https://www.google.com/maps/dir/?api=1&origin='.rawurlencode($settings['address']).'&destination='.rawurlencode('Praia do Porto da Barra, Salvador, Bahia').'&travelmode=walking';
$heroPhrases = [
    ['Chegue.','Descanse.','Viva a Barra.'],
    ['Sinta o sol.','Ouça o mar.','Viva Salvador.'],
    ['Faça amigos.','Crie memórias.','Leve histórias.'],
];
$icon = function (string $name): string {
    $paths = ['arrow'=>'<path d="M5 12h14m-5-5 5 5-5 5"/>','sun'=>'<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19M5 19l1.5-1.5m11-11L19 5"/>','pin'=>'<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>','bed'=>'<path d="M3 18V6m18 12V9M3 14h18M3 10h5V7H3m5 3h13v4H8"/>','check'=>'<path d="m5 12 4 4L19 6"/>','wave'=>'<path d="M2 8q3-4 6 0t6 0t8 0M2 16q3-4 6 0t6 0t8 0"/>','heart'=>'<path d="M12 21S2 15 2 8a5 5 0 0 1 10-1 5 5 0 0 1 10 1c0 7-10 13-10 13Z"/>'];
    return '<svg viewBox="0 0 24 24" class="lp-icon" aria-hidden="true">'.($paths[$name] ?? $paths['arrow']).'</svg>';
};
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
  <meta name="theme-color" content="#e8ba37">
  <title><?= h($settings['hostel_name']) ?> · Seu lugar na Barra, Salvador</title>
  <meta name="description" content="Viva Salvador no ritmo da Barra. Consulte as acomodações e envie sua solicitação de reserva direto ao Hostel Barra 163. Confirmação pela administração.">
  <link rel="canonical" href="<?= h($base.'/landing-page.php') ?>">
  <meta property="og:type" content="website">
  <meta property="og:locale" content="pt_BR">
  <meta property="og:title" content="<?= h($settings['hostel_name']) ?> · Seu lugar na Barra">
  <meta property="og:description" content="Escolha suas datas e solicite sua reserva direto com o hostel. Salvador espera por você.">
  <meta property="og:url" content="<?= h($base.'/landing-page.php') ?>">
  <meta property="og:image" content="https://barra163.bacuridigital.com/assets/og-barra163-whatsapp-1200x630.jpg">
  <meta property="og:image:secure_url" content="https://barra163.bacuridigital.com/assets/og-barra163-whatsapp-1200x630.jpg">
  <meta property="og:image:width" content="1200">
  <meta property="og:image:height" content="630">
  <meta property="og:image:type" content="image/jpeg">
  <meta property="og:site_name" content="Hostel Barra 163">
  <meta property="og:image:alt" content="Hostel Barra 163 — farol e marca oficial">
  <meta name="twitter:card" content="summary_large_image">
  <meta name="twitter:image" content="https://barra163.bacuridigital.com/assets/og-barra163-whatsapp-1200x630.jpg">
  <link rel="icon" type="image/svg+xml" href="<?= h($base.'/assets/icon.svg') ?>">
  <link rel="alternate icon" type="image/png" href="<?= h($base.'/assets/favicon-32.png') ?>">
  <link rel="apple-touch-icon" href="<?= h($base.'/assets/apple-touch-icon.png') ?>">
  <link rel="stylesheet" href="assets/landing-galeria-v5.css">
  <script src="assets/vendor/jquery-3.7.1.min.js" defer></script>
  <script src="assets/landing-reservas-v9.js" defer></script>
  <script src="assets/landing-play-v6.js" defer></script>
  <script src="assets/landing-privacidade-v7.js" defer></script>
  <link rel="stylesheet" href="assets/landing-privacidade-v7.css">
  <link rel="stylesheet" href="assets/landing-marca-v8.css">
  <link rel="stylesheet" href="assets/landing-reservas-v9.css">
  <!-- Ajuste exclusivo para a foto principal da fachada no celular. -->
  <style>
    @media (max-width: 767px) {
      .lp-hero .lp-hero-photo {
        box-sizing: border-box !important;
        position: relative !important;
        left: 50% !important;
        transform: translateX(-50%) !important;
        width: calc(100vw - 24px) !important;
        max-width: none !important;
        min-width: 0 !important;
        height: auto !important;
        min-height: 0 !important;
        max-height: none !important;
        aspect-ratio: auto !important;
        margin-left: 0 !important;
        margin-right: 0 !important;
        overflow: visible !important;
      }
      .lp-hero .lp-hero-photo > img {
        box-sizing: border-box !important;
        position: relative !important;
        inset: auto !important;
        display: block !important;
        width: 100% !important;
        max-width: none !important;
        height: auto !important;
        max-height: none !important;
        aspect-ratio: auto !important;
        object-fit: contain !important;
        object-position: center !important;
      }
    }
  </style>
</head>
<body>
  <a class="lp-skip" href="#reserva">Ir para solicitar reserva</a>
  <header class="lp-header"><a href="#inicio" class="lp-brand lp-brand-official" aria-label="<?= h($settings['hostel_name']) ?> — início"><img src="assets/marca-oficial-v8.jpg" width="150" height="150" alt="<?= h($settings['hostel_name']) ?>"></a><nav aria-label="Navegação da página"><a href="#hostel">O hostel</a><a href="#galeria">Fotos</a><a href="#praias">A Barra</a><button class="lp-motion-control" type="button" hidden aria-pressed="false" aria-label="Ativar animações" title="Ativar animações"><span aria-hidden="true">▶</span></button><a class="lp-button lp-button-small" href="#reserva">Solicitar reserva <?= $icon('arrow') ?></a></nav></header>
  <main>
    <section class="lp-hero lp-container" id="inicio">
      <div class="lp-hero-copy"><span class="lp-eyebrow"><span class="lp-dot"></span> BARRA · SALVADOR · BAHIA</span>
        <h1 class="lp-type-title" data-phrases="<?= h(json_encode($heroPhrases,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)) ?>">
          <span class="lp-sr-only">Chegue. Descanse. Viva a Barra.</span>
          <?php foreach($heroPhrases as $phrase): ?><span class="lp-type-measure" aria-hidden="true"><span class="lp-type-line"><?= h($phrase[0]) ?></span><span class="lp-type-line"><?= h($phrase[1]) ?></span><em class="lp-type-line"><?= h($phrase[2]) ?></em></span><?php endforeach; ?>
          <span class="lp-type-visual" aria-hidden="true"><span class="lp-type-line">Chegue.</span><span class="lp-type-line">Descanse.</span><em class="lp-type-line">Viva a Barra.</em></span>
        </h1>
        <p>Dias de sol, novas histórias e um lugar para chamar de seu em Salvador. Sua próxima viagem começa por aqui.</p><a class="lp-button" href="#reserva">Encontre sua estadia <?= $icon('arrow') ?></a><a class="lp-text-link" href="#hostel">Conheça o nosso canto <span>↓</span></a><div class="lp-hero-note"><?= $icon('heart') ?><span>Mais que uma estadia.<br><strong>Um ponto de encontro.</strong></span></div></div>
      <div class="lp-hero-photo"><img src="assets/fachada.jpg" alt="Fachada amarela do Hostel Barra 163, com a marca sobre a entrada" width="553" height="768" fetchpriority="high"><span class="lp-photo-label"><?= $icon('pin') ?> Seu endereço na Barra.</span><div class="lp-stamp" aria-hidden="true"><?= $icon('sun') ?><span>VEM VIVER<br>SALVADOR</span></div></div>
    </section>
    <div class="lp-strip" aria-hidden="true"><div>BOAS HISTÓRIAS <?= $icon('sun') ?> NOVOS ENCONTROS <?= $icon('wave') ?> SALVADOR NO SEU RITMO <?= $icon('sun') ?> BOAS HISTÓRIAS <?= $icon('wave') ?></div></div>
    <section class="lp-container lp-about lp-reveal" id="hostel"><div><span class="lp-eyebrow">SEU CANTO NA CIDADE</span><h2>Uma casa para chegar.<br>Uma cidade para <em>sentir.</em></h2><p>Na Rua Barão de Itapoan, a nossa fachada amarela é um convite para fazer uma pausa e aproveitar a Barra. Entre um passeio e outro, encontre seu lugar para descansar e planejar o próximo dia.</p><a class="lp-text-link" href="https://www.instagram.com/hostelbarra163/" target="_blank" rel="noopener noreferrer">Acompanhe @hostelbarra163 <?= $icon('arrow') ?></a></div><div class="lp-values"><article><span>01</span><div><h3>Do seu jeito</h3><p>Consulte as opções cadastradas para suas datas e escolha a acomodação para a sua viagem.</p></div><?= $icon('bed') ?></article><article><span>02</span><div><h3>Direto com o hostel</h3><p>Envie seu pedido por aqui. A administração cuida da análise e da confirmação da sua estadia.</p></div><?= $icon('heart') ?></article><article><span>03</span><div><h3>Salvador por perto</h3><p>Explore a Barra, aproveite o Porto da Barra e descubra os caminhos até o Farol.</p></div><?= $icon('wave') ?></article></div></section>
    <section class="lp-container lp-hostel-gallery lp-reveal" id="galeria" aria-labelledby="gallery-title">
      <div class="lp-beaches-heading"><div><span class="lp-eyebrow">ENTRE, A CASA É SUA</span><h2 id="gallery-title">Conheça o nosso <em>canto.</em></h2></div><p>Ambientes do Hostel Barra 163.<br>Toque em uma foto para ver os detalhes.</p></div>
      <div class="lp-gallery-grid">
        <a class="lp-gallery-card" href="assets/hostel-fachada-v1-1280.webp" data-caption="Nossa fachada" aria-label="Ampliar foto: nossa fachada"><img src="assets/hostel-fachada-v1-640.webp" srcset="assets/hostel-fachada-v1-640.webp 640w, assets/hostel-fachada-v1-1280.webp 1280w" sizes="(max-width: 540px) 92vw, (max-width: 900px) 45vw, 30vw" width="553" height="768" alt="Fachada amarela do Hostel Barra 163 com identificação sobre a entrada" loading="lazy" decoding="async"><span>Nossa fachada<span class="lp-gallery-zoom" aria-hidden="true">↗</span></span></a>
        <a class="lp-gallery-card" href="assets/hostel-convivencia-v1-1280.webp" data-caption="Um lugar para encontrar" aria-label="Ampliar foto: um lugar para encontrar"><img src="assets/hostel-convivencia-v1-640.webp" srcset="assets/hostel-convivencia-v1-640.webp 640w, assets/hostel-convivencia-v1-1280.webp 1280w" sizes="(max-width: 540px) 92vw, (max-width: 900px) 45vw, 30vw" width="640" height="614" alt="Sala de convivência do Hostel Barra 163 com sofá e televisão" loading="lazy" decoding="async"><span>Um lugar para encontrar<span class="lp-gallery-zoom" aria-hidden="true">↗</span></span></a>
        <a class="lp-gallery-card" href="assets/hostel-refeicoes-v1-1280.webp" data-caption="Pausa para o café" aria-label="Ampliar foto: pausa para o café"><img src="assets/hostel-refeicoes-v1-640.webp" srcset="assets/hostel-refeicoes-v1-640.webp 640w, assets/hostel-refeicoes-v1-1280.webp 1280w" sizes="(max-width: 540px) 92vw, (max-width: 900px) 45vw, 30vw" width="640" height="360" alt="Área de refeições do Hostel Barra 163 com mesas de madeira e escada" loading="lazy" decoding="async"><span>Pausa para o café<span class="lp-gallery-zoom" aria-hidden="true">↗</span></span></a>
        <a class="lp-gallery-card" href="assets/hostel-cozinha-v1-1280.webp" data-caption="Seu jeito de preparar" aria-label="Ampliar foto: seu jeito de preparar"><img src="assets/hostel-cozinha-v1-640.webp" srcset="assets/hostel-cozinha-v1-640.webp 640w, assets/hostel-cozinha-v1-1280.webp 1280w" sizes="(max-width: 540px) 92vw, (max-width: 900px) 45vw, 30vw" width="640" height="481" alt="Cozinha do Hostel Barra 163 com pia, bancada e armários" loading="lazy" decoding="async"><span>Seu jeito de preparar<span class="lp-gallery-zoom" aria-hidden="true">↗</span></span></a>
        <a class="lp-gallery-card" href="assets/hostel-dormitorio-v1-1280.webp" data-caption="Espaço para descansar" aria-label="Ampliar foto: espaço para descansar"><img src="assets/hostel-dormitorio-v1-640.webp" srcset="assets/hostel-dormitorio-v1-640.webp 640w, assets/hostel-dormitorio-v1-1280.webp 1280w" sizes="(max-width: 540px) 92vw, (max-width: 900px) 45vw, 30vw" width="640" height="360" alt="Dormitório do Hostel Barra 163 com beliches e armário" loading="lazy" decoding="async"><span>Espaço para descansar<span class="lp-gallery-zoom" aria-hidden="true">↗</span></span></a>
        <a class="lp-gallery-card" href="assets/hostel-banheiro-v1-1280.webp" data-caption="Os detalhes da casa" aria-label="Ampliar foto: os detalhes da casa"><img src="assets/hostel-banheiro-v1-640.webp" srcset="assets/hostel-banheiro-v1-640.webp 640w, assets/hostel-banheiro-v1-1280.webp 1280w" sizes="(max-width: 540px) 92vw, (max-width: 900px) 45vw, 30vw" width="640" height="614" alt="Banheiro do Hostel Barra 163 com pia, vaso e área de banho" loading="lazy" decoding="async"><span>Os detalhes da casa<span class="lp-gallery-zoom" aria-hidden="true">↗</span></span></a>
      </div><p class="lp-photo-credit">Fotos do Hostel Barra 163. <a href="https://www.booking.com/hotel/br/hostel-barra-163-salvador.pt-br.html" target="_blank" rel="noopener noreferrer">Veja também nosso anúncio no Booking.com</a>.</p>
    </section>
    <section class="lp-container lp-beaches lp-reveal" id="praias" aria-labelledby="beaches-title">
      <div class="lp-beaches-heading"><div><span class="lp-eyebrow">A BARRA EM IMAGENS</span><h2 id="beaches-title">Seu próximo <em>cenário.</em></h2></div><p>Do Porto da Barra à praia do Farol,<br>encontre seu jeito de viver Salvador.</p></div>
      <div class="lp-beach-grid">
        <figure class="lp-beach-card"><img src="assets/praia-porto-barra-v1-1280.webp" srcset="assets/praia-porto-barra-v1-640.webp 640w, assets/praia-porto-barra-v1-1280.webp 1280w" sizes="(max-width:760px) calc(100vw - 46px), (max-width:1190px) calc(50vw - 44px), 551px" width="1280" height="757" loading="lazy" decoding="async" alt="Praia do Porto da Barra, com areia, mar, barcos e o Forte de Santa Maria"><figcaption><strong>Porto da Barra</strong><span>Foto: <a href="https://commons.wikimedia.org/wiki/File:Porto_da_Barra_-_Foto_Tereza_Torres_-_Setur_(15657936364).jpg" target="_blank" rel="noopener noreferrer">Tereza Torres / Setur — Turismo Bahia</a> · <a href="https://creativecommons.org/licenses/by-sa/2.0/" target="_blank" rel="noopener noreferrer">CC BY-SA 2.0</a></span></figcaption></figure>
        <figure class="lp-beach-card"><img src="assets/praia-farol-barra-v1-1280.webp" srcset="assets/praia-farol-barra-v1-640.webp 640w, assets/praia-farol-barra-v1-1280.webp 1280w" sizes="(max-width:760px) calc(100vw - 46px), (max-width:1190px) calc(50vw - 44px), 551px" width="1280" height="853" loading="lazy" decoding="async" alt="Praia do Farol da Barra, vista do Farol, com faixa de areia, orla e mar de Salvador"><figcaption><strong>Praia do Farol da Barra</strong><span>Foto: <a href="https://commons.wikimedia.org/wiki/File:Praia_do_Farol_da_Barra,_Salvador_BA_-_Brasil_(4269533192).jpg" target="_blank" rel="noopener noreferrer">Roberto Sabino / Wikimedia Commons</a> · <a href="https://creativecommons.org/licenses/by/2.0/" target="_blank" rel="noopener noreferrer">CC BY 2.0</a></span></figcaption></figure>
      </div><p class="lp-photo-credit">Fotos redimensionadas e comprimidas para esta página.</p>
    </section>
    <section class="lp-reservation-section" id="reserva"><div class="lp-container lp-booking-layout"><div class="lp-booking-copy lp-reveal"><span class="lp-eyebrow">VAMOS PLANEJAR SUA VIAGEM?</span><h2>Escolha as datas.<br>A gente cuida<br><em>da chegada.</em></h2><p>Consulte as acomodações disponíveis e envie sua solicitação. Fernando vai analisar o pedido e entrar em contato para confirmar sua reserva.</p><ol class="lp-steps"><li><span>1</span> Escolha as datas e a acomodação.</li><li><span>2</span> Envie seus dados e receba um código.</li><li><span>3</span> Aguarde a confirmação de Fernando.</li></ol><div class="lp-important"><?= $icon('check') ?><p><strong>Solicitação sujeita à confirmação.</strong><br>O envio do formulário registra um pedido pendente. Aguarde o contato do hostel antes de considerar sua estadia confirmada.</p></div></div>
      <div class="lp-booking-card">
        <div class="lp-card-heading"><span class="lp-eyebrow">RESERVA DIRETA</span><h3>Sua estadia começa aqui.</h3><p>Até 8 hóspedes · estadias de até 30 noites</p></div>
        <div id="booking-error" class="lp-error" role="alert" hidden></div>
        <form id="public-reservation" novalidate>
          <fieldset class="lp-date-fields"><legend class="lp-sr-only">Datas e hóspedes</legend><label>Entrada<input name="checkin" id="public-checkin" type="date" required></label><label>Saída<input name="checkout" id="public-checkout" type="date" required></label><label>Hóspedes<select name="pax" id="public-pax"><?php for($i=1;$i<=8;$i++): ?><option value="<?= $i ?>"><?= $i ?> <?= $i===1 ? 'hóspede' : 'hóspedes' ?></option><?php endfor; ?></select></label></fieldset>
          <button class="lp-button lp-button-outline lp-full" id="check-availability" type="button">Consultar disponibilidade <?= $icon('arrow') ?></button>
          <fieldset id="accommodation-options" class="lp-options" hidden><legend>Escolha sua acomodação</legend><div id="availability-options"></div><div id="availability-message" class="lp-form-note" aria-live="polite" tabindex="-1"></div></fieldset>
          <div id="contact-fields" hidden><p class="lp-contact-required">Informe o nome do hóspede responsável e um telefone válido. O hostel usará esses dados para analisar e confirmar o pedido.</p><div class="lp-form-divider"><span>SEUS DADOS</span></div><label>Nome completo do hóspede responsável <span class="lp-required">Obrigatório</span><input name="name" id="public-responsible-name" autocomplete="name" required aria-required="true" minlength="3" maxlength="150" placeholder="Nome de quem será responsável pela reserva"></label><div class="lp-contact-grid"><label>E-mail<input name="email" type="email" autocomplete="email" required maxlength="190" placeholder="voce@email.com"></label><label>Telefone / WhatsApp <span class="lp-required">Obrigatório</span><input name="phone" id="public-responsible-phone" type="tel" inputmode="tel" autocomplete="tel" required aria-required="true" maxlength="30" placeholder="DDD + número ou código do país"></label></div><label>Algo que devemos saber? <span class="lp-optional">Opcional</span><textarea name="notes" rows="2" maxlength="1000" placeholder="Horário previsto de chegada ou uma dúvida sobre a estadia"></textarea></label><label class="lp-honeypot" aria-hidden="true">Website<input name="website" tabindex="-1" autocomplete="off"></label><div id="booking-summary" class="lp-summary" aria-live="polite"></div><label class="lp-consent"><input type="checkbox" name="consent" required value="1"><span>Autorizo o uso dos meus dados para analisar esta solicitação e receber contato sobre a reserva. <a href="#privacidade">Como usamos seus dados</a>.</span></label><button class="lp-button lp-full" id="send-request" type="submit">Enviar solicitação <?= $icon('arrow') ?></button><p class="lp-form-note lp-centered">Sua reserva ficará pendente até a confirmação do hostel.<br>Nenhum pagamento é realizado neste formulário.</p></div>
        </form>
        <div id="booking-success" class="lp-success" role="status" tabindex="-1" hidden><div class="lp-success-icon"><?= $icon('check') ?></div><span class="lp-eyebrow" id="receipt-status">SOLICITAÇÃO RECEBIDA</span><h3>Agora é com a gente.</h3><p id="receipt-message">Seu pedido está pendente, aguardando a análise de Fernando.</p><dl id="receipt-details"></dl><p class="lp-form-note">Guarde seu código. A equipe entrará em contato pelo telefone ou e-mail informado.</p><button type="button" class="lp-button lp-button-outline lp-full" id="new-public-request">Enviar outra solicitação</button></div>
        <noscript><p class="lp-error">Ative o JavaScript para consultar datas e enviar sua reserva, ou entre em contato pelo Instagram do hostel.</p></noscript>
      </div></div></section>
    <section class="lp-container lp-location lp-reveal" id="localizacao" aria-labelledby="walk-title">
      <figure class="lp-route-art">
        <?php readfile(__DIR__.'/assets/caminho-porto-barra-v1.svg'); ?>
        <figcaption>Percurso ilustrativo, sem escala. O tempo varia conforme o trajeto e seu ritmo.</figcaption>
      </figure>
      <div><span class="lp-eyebrow">DA NOSSA PORTA AO MAR</span><h2 id="walk-title">O mar está<br>logo <em>ali.</em></h2>
        <p>Saia da nossa fachada amarela e aproveite a Praia do Porto da Barra. Um pequeno passeio para começar o dia com os pés na areia.</p>
        <div class="lp-walk-time"><span class="lp-walk-number" data-count="3">3</span><div><strong>minutos a pé, aproximadamente</strong><span>Hostel Barra 163 → Porto da Barra</span></div></div>
        <div class="lp-address"><?= $icon('pin') ?><div><strong><?= h($settings['hostel_name']) ?></strong><p><?= h($settings['address']) ?></p></div></div>
        <a class="lp-button lp-button-outline" href="<?= h($beachRoute) ?>" target="_blank" rel="noopener noreferrer">Ver caminho até a praia <?= $icon('arrow') ?></a>
        <p class="lp-route-source">Referência de caminhada: <a href="https://www.booking.com/hotel/br/hostel-barra-163-salvador.pt-br.html" target="_blank" rel="noopener noreferrer">descrição da hospedagem no Booking.com</a>. Consulte o mapa para o percurso atualizado.</p>
      </div>
    </section>
    <section class="lp-container lp-faq lp-reveal"><div><span class="lp-eyebrow">ANTES DE ARRUMAR A MALA</span><h2>Algumas respostas.<br><em>Mais tranquilidade.</em></h2></div><div><details open><summary>Minha reserva é confirmada na hora?</summary><p>O formulário registra uma solicitação pendente. Fernando analisa o pedido e a disponibilidade para confirmar sua estadia. A equipe entrará em contato pelos dados que você informou.</p></details><details><summary>Quais são os horários de entrada e saída?</summary><p>Entrada a partir de <?= h($settings['checkin_time']) ?> e saída até <?= h($settings['checkout_time']) ?>. Se precisar de outro horário, informe na solicitação para a equipe avaliar.</p></details><details><summary>Preciso pagar por esta página?</summary><p>Nenhum pagamento é cobrado neste formulário. Os valores exibidos usam as diárias cadastradas para as acomodações. Condições de pagamento e detalhes da estadia serão informados pelo hostel na confirmação.</p></details><details id="privacidade" open><summary>Como meus dados são utilizados?</summary><p>Seu nome, e-mail, telefone, datas e observações são armazenados no sistema privado do hostel para analisar o pedido, entrar em contato e organizar sua estadia. Informe apenas os dados necessários. Documentos pessoais serão conferidos pela equipe no atendimento.</p><p>Para pedir atualização ou exclusão dos seus dados, entre em contato com a administração do hostel.</p></details></div></section>
  </main>
  <dialog class="lp-gallery-dialog" aria-labelledby="lp-gallery-caption">
    <div class="lp-lightbox-top"><span id="lp-gallery-count" aria-live="polite"></span><button type="button" class="lp-gallery-close" aria-label="Fechar galeria">Fechar ×</button></div>
    <div class="lp-lightbox-stage"><button type="button" class="lp-gallery-prev" aria-label="Foto anterior">‹</button><img class="lp-gallery-full" alt=""><button type="button" class="lp-gallery-next" aria-label="Próxima foto">›</button></div>
    <p id="lp-gallery-caption"></p>
  </dialog>
  <dialog class="lp-privacy-dialog" aria-labelledby="lp-privacy-title">
    <div class="lp-privacy-heading"><h2 id="lp-privacy-title">Privacidade</h2><button type="button" class="lp-privacy-close" aria-label="Fechar privacidade">Fechar ×</button></div>
    <div class="lp-privacy-content"><h3>Como usamos seus dados</h3><p>Seu nome, e-mail, telefone, datas e observações são armazenados no sistema privado do hostel para analisar o pedido, entrar em contato e organizar sua estadia. Informe apenas os dados necessários. Documentos pessoais serão conferidos pela equipe no atendimento.</p><p>Para pedir atualização ou exclusão dos seus dados, entre em contato com a administração do hostel.</p><p><a href="https://www.instagram.com/hostelbarra163/" target="_blank" rel="noopener noreferrer">Falar com a administração do hostel</a></p></div>
  </dialog>
  <footer class="lp-footer"><div class="lp-container"><div><img src="assets/brand-light.svg" alt="<?= h($settings['hostel_name']) ?>" width="218" height="32"><p>Um lugar para chegar.<br>Boas histórias para levar.</p></div><div class="lp-footer-links"><a href="#reserva">Solicitar reserva</a><a href="https://www.instagram.com/hostelbarra163/" target="_blank" rel="noopener noreferrer">Instagram</a><?php if($whatsapp): ?><a href="<?= h($whatsapp) ?>" target="_blank" rel="noopener noreferrer">Falar no WhatsApp</a><?php endif; ?><a href="<?= h($base.'/') ?>">Acesso da equipe</a></div><div class="lp-footer-bottom"><span>© <?= date('Y') ?> <?= h($settings['hostel_name']) ?> · Salvador, Bahia</span><div class="lp-footer-credits"><a href="#privacidade">Privacidade</a><a href="https://sites.bacuridigital.com" target="_blank" rel="noopener noreferrer">Bacuri Digital</a></div></div></div></footer>
</body>
</html>
