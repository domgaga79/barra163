/* Hostel Barra 163 · interface AJAX com jQuery local · rolagem v1 */
(() => {
  'use strict';
  const S = {
    user: null, csrf: '', settings: {}, today: '', view: '', seq: 0,
    calendarStart: '', calendarMode: '14', guestPage: 1, guestQuery: '', cleaningFilter: 'all',
    reservationFilter: null, financeFilter: null, reportFilter: null,
    settingsTab: 'rooms', currentReservation: null, editingReservation: null,
    selectedGuest: null, party: [], availability: [], receptionTab: 'arrivals', dashboardMore: false
  };
  const names = {
    publicrequests: 'Reservas do site', dashboard: 'Visão geral', calendar: 'Mapa de reservas', reservations: 'Reservas',
    guests: 'Hóspedes', housekeeping: 'Limpeza', finance: 'Financeiro', reports: 'Relatórios', settings: 'Configurações'
  };
  const roles = { admin: 'Administração', recepcao: 'Recepção', limpeza: 'Equipe de limpeza' };
  const statusNames = { pending: 'Pendente', confirmed: 'Confirmada', in_house: 'Hospedado', checked_out: 'Encerrada', cancelled: 'Cancelada', no_show: 'Não compareceu', clean: 'Pronta', dirty: 'A limpar', cleaning: 'Em limpeza', blocked: 'Bloqueada' };
  const roomTypes = { dorm_mixed: 'Dormitório misto', dorm_female: 'Dormitório feminino', dorm_male: 'Dormitório masculino', private: 'Quarto privativo' };
  const sources = { site: 'Site do hostel', direto: 'Direto', whatsapp: 'WhatsApp', booking: 'Booking.com', hostelworld: 'Hostelworld', airbnb: 'Airbnb', outro: 'Outro' };
  const methods = { pix: 'Pix', dinheiro: 'Dinheiro', cartao_credito: 'Cartão de crédito', cartao_debito: 'Cartão de débito', transferencia: 'Transferência', outro: 'Outro' };
  const categories = { limpeza: 'Limpeza', manutencao: 'Manutenção', alimentacao: 'Alimentação', pessoal: 'Pessoal', contas: 'Contas', outros: 'Outros' };
  const paths = {
    dashboard: '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
    calendar: '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18M8 15h1M12 15h1M16 15h1M8 18h1M12 18h1"/>',
    book: '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 3v18M11 8h5M11 12h5M11 16h3"/>',
    users: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M22 21v-2a4 4 0 0 0-3-3.9"/><circle cx="9" cy="7" r="4"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/>',
    sparkles: '<path d="m12 3 2.5 6.5L21 12l-6.5 2.5L12 21l-2.5-6.5L3 12l6.5-2.5L12 3ZM3 3v4M1 5h4M21 18v4M19 20h4"/>',
    wallet: '<path d="M20 8V5a2 2 0 0 0-2-2H5a3 3 0 0 0 0 6h15v12H5a3 3 0 0 1-3-3V6"/><path d="M16 12h6v5h-6a2.5 2.5 0 0 1 0-5Z"/>',
    chart: '<path d="M3 3v18h18M7 16v-4M12 16V7M17 16V4"/>',
    settings: '<path d="m9 3-.5 3-2 1.2-2.8-1.1L2 10.9l2.4 1.9v2.4L2 17.1l2.7 4.7 2.8-1.1 2 1.2.5 3h5l.5-3 2-1.2 2.8 1.1 2.7-4.7-2.4-1.9v-2.4l2.4-1.9-2.7-4.8-2.8 1.1-2-1.2L15 3Z" transform="translate(1 -1) scale(.84)"/><circle cx="12" cy="12" r="3"/>',
    more: '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
    menu: '<path d="M4 6h16M4 12h16M4 18h16"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    close: '<path d="m6 6 12 12M6 18 18 6"/>',
    refresh: '<path d="M20 7a8 8 0 0 0-14-2L3 8M3 3v5h5M4 17a8 8 0 0 0 14 2l3-3M21 21v-5h-5"/>',
    bed: '<path d="M3 18V6M21 18V9M3 14h18M3 10h5V7H3M8 10h13v4H8Z"/>',
    login: '<path d="M14 4h5v16h-5M3 12h12m-4-4 4 4-4 4"/>',
    logout: '<path d="M10 4H5v16h5M10 12h11m-4-4 4 4-4 4"/>',
    check: '<path d="m5 12 4 4L19 6"/>',
    search: '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>',
    arrow: '<path d="M5 12h14m-5-5 5 5-5 5"/>',
    left: '<path d="m14 6-6 6 6 6"/>',
    right: '<path d="m10 6 6 6-6 6"/>',
    sun: '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M2 12h2M20 12h2M5 5l1.5 1.5M17.5 17.5 19 19M5 19l1.5-1.5M17.5 6.5 19 5"/>',
    lock: '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 14v3"/>',
    download: '<path d="M12 3v12m-5-5 5 5 5-5M4 15v5h16v-5"/>',
    edit: '<path d="m15 4 5 5M4 20l4-1L20 7a2 2 0 0 0-3-3L5 16l-1 4Z"/>',
    alert: '<path d="m12 3 10 18H2L12 3ZM12 9v5M12 17v.1"/>',
    print: '<path d="M6 9V3h12v6M6 17H3V9h18v8h-3M6 14h12v7H6ZM17 12h1"/>',
    whatsapp: '<path d="M21 11.5a9 9 0 0 1-13.2 8L3 21l1.5-4.8A9 9 0 1 1 21 11.5Z"/><path d="M8 7c-2 4 3 9 7 7l-2-2-1 1-2-2 1-1-2-3Z"/>',
    home: '<path d="m3 10 9-7 9 7M5 9v12h14V9M9 21v-8h6v8"/>',
    mail: '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/>'
  };
  const icon = (n) => `<svg class="icon" viewBox="0 0 24 24" aria-hidden="true">${paths[n] || paths.book}</svg>`;
  const esc = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const money = (n) => new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(Number(n || 0) / 100);
  const moneyInput = (n) => (Number(n || 0) / 100).toFixed(2).replace('.', ',');
  function cents(v) {
    const raw = String(v ?? '').trim().replace(/R\$\s*/g, '').replace(/\s/g, '');
    let norm = raw;
    if (raw.includes(',')) norm = raw.replace(/\./g, '').replace(',', '.');
    if (!/^\d+(?:\.\d{1,2})?$/.test(norm)) throw new Error('Informe um valor válido, como 85,00.');
    const [whole, part = ''] = norm.split('.');
    const result = Number(whole) * 100 + Number((part + '00').slice(0, 2));
    if (!Number.isSafeInteger(result) || result > 1000000000) throw new Error('O valor está acima do limite permitido.');
    return result;
  }
  const dateObj = (v) => new Date(`${v}T12:00:00`);
  const shortDate = (v) => v ? dateObj(v).toLocaleDateString('pt-BR', { day: '2-digit', month: 'short' }).replace('.', '') : '—';
  const fullDate = (v) => v ? dateObj(v).toLocaleDateString('pt-BR') : '—';
  const utcDate = (v) => v ? new Date(v.replace(' ', 'T') + 'Z').toLocaleString('pt-BR', { timeZone: 'America/Bahia', day: '2-digit', month: '2-digit', hour: '2-digit', minute: '2-digit' }) : '—';
  const addDays = (v, n) => { const d = dateObj(v); d.setDate(d.getDate() + n); return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`; };
  const monthStart = v => v.slice(0,7)+'-01';
  const daysInMonth = v => { const d=dateObj(monthStart(v)); return new Date(d.getFullYear(),d.getMonth()+1,0,12).getDate(); };
  const shiftMonth = (v,n) => { const d=dateObj(monthStart(v)); d.setMonth(d.getMonth()+n); return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-01`; };
  const nightsBetween = (a, b) => Math.round((Date.parse(b + 'T00:00:00Z') - Date.parse(a + 'T00:00:00Z')) / 86400000);
  const initials = (v) => { const parts = String(v || '').match(/\S+/g) || ['B']; return (parts[0][0] + (parts.length > 1 ? parts[parts.length - 1][0] : '')).toUpperCase(); };
  const badge = (s) => `<span class="badge badge-${esc(s)}">${esc(statusNames[s] || s)}</span>`;
  const options = (map, current = '') => Object.entries(map).map(([v, label]) => `<option value="${esc(v)}" ${v === current ? 'selected' : ''}>${esc(label)}</option>`).join('');
  const field = (name, label, value = '', extra = '', full = false) => `<label class="${full ? 'full' : ''}">${esc(label)}<input name="${esc(name)}" value="${esc(value)}" ${extra}></label>`;
  const select = (name, label, map, current = '', extra = '') => `<label>${esc(label)}<select name="${esc(name)}" ${extra}>${options(map, current)}</select></label>`;
  const formData = (form) => Object.fromEntries(new FormData(form).entries());
  const monthRange = () => { const d = S.today.slice(0, 7) + '-01'; const next = dateObj(d); next.setMonth(next.getMonth() + 1); return { from: d, to: `${next.getFullYear()}-${String(next.getMonth() + 1).padStart(2, '0')}-01` }; };
  const heading = (title, desc, action = '', eyebrow = '') => `<div class="page-heading"><div>${eyebrow ? `<span class="eyebrow">${esc(eyebrow)}</span>` : ''}<h1>${esc(title)}</h1><p>${esc(desc)}</p></div>${action}</div>`;
  const empty = (title, description, button = '', ic = 'calendar') => `<div class="empty">${icon(ic)}<strong>${esc(title)}</strong><p>${esc(description)}</p>${button}</div>`;
  function fillIcons(scope = document) { $(scope).find('[data-icon]').each((_, el) => { $(el).html(icon(el.dataset.icon)); }); }
  function toast(message, error = false) {
    if (!error) $('#toasts .toast:not(.error)').remove();
    const box = $(`<div class="toast ${error ? 'error' : ''}" role="${error ? 'alert' : 'status'}">${icon(error ? 'alert' : 'check')}<p>${esc(message)}</p><button aria-label="Fechar aviso">×</button></div>`).appendTo('#toasts');
    box.find('button').on('click', () => box.remove());
    window.setTimeout(() => box.fadeOut(200, () => box.remove()), error ? 9000 : 4500);
  }
  async function api(route, data = null, params = {}) {
    try {
      const result = await $.ajax({
        url: `api.php?${new URLSearchParams({ r: route, ...params })}`,
        method: data === null ? 'GET' : 'POST', dataType: 'json', timeout: 20000, cache: false,
        contentType: data === null ? undefined : 'application/json; charset=utf-8',
        headers: data === null ? {} : { 'X-CSRF-Token': S.csrf },
        data: data === null ? undefined : JSON.stringify(data)
      });
      if (!result.ok) throw new Error(result.message || 'Não foi possível concluir.');
      $('#connection-status').removeClass('failed').html('<i></i>Atualizado');
      return result.data;
    } catch (xhr) {
      const status = xhr.status || 0;
      const error = new Error(xhr.responseJSON?.message || xhr.message || (xhr.statusText === 'timeout' ? 'A conexão demorou. Confira se a operação foi salva antes de tentar de novo.' : 'Não foi possível conectar. Tente atualizar os dados.'));
      error.status = status;
      $('#connection-status').addClass('failed').html('<i></i>Conexão pendente');
      if (status === 401 && route !== 'login') showLogin();
      if (status === 428 && route !== 'password') passwordModal(true);
      throw error;
    }
  }
  async function run(task) { try { return await task(); } catch (e) { toast(e.message, true); return null; } }
  async function submit(form, task) {
    const buttons = $(form).find('button[type=submit]').prop('disabled', true);
    const errorBox = $(form).find('.form-error').first(); errorBox.prop('hidden', true);
    try { return await task(); } catch (e) {
      if (errorBox.length) errorBox.text(e.message).prop('hidden', false); else toast(e.message, true);
      return null;
    } finally { buttons.prop('disabled', false); }
  }
  function modal(title, body, eyebrow = '', size = '') {
    const el = document.getElementById('modal');
    $('#modal').removeClass('narrow wide').addClass(size);
    $('#modal-title').text(title); $('#modal-eyebrow').text(eyebrow); $('#modal-body').html(body).scrollTop(0);
    fillIcons(el); if (!el.open) el.showModal();
    const first = el.querySelector('input:not([type=hidden]),select,button:not(#modal-close)');
    if (first) first.focus({ preventScroll: true });
  }
  const closeModal = () => document.getElementById('modal').close();
  function confirmModal(title, description, action, danger = false) {
    modal(title, `<p class="muted">${esc(description)}</p><p class="form-error" hidden></p><div class="form-actions"><button class="btn" id="confirm-cancel">Voltar</button><button class="btn ${danger ? 'btn-danger' : 'btn-primary'}" id="confirm-action">Confirmar</button></div>`, 'CONFIRMAR AÇÃO', 'narrow');
    $('#confirm-cancel').on('click', closeModal);
    $('#confirm-action').on('click', async function () {
      $(this).prop('disabled', true);
      try { await action(); } catch (e) { $('#modal-body .form-error').text(e.message).prop('hidden', false); }
      finally { $(this).prop('disabled', false); }
    });
  }
  function showLogin() {
    S.user = null; S.view = ''; S.seq++;
    document.getElementById('modal').close();
    hideMenu();
    Object.assign(S, { settings: {}, today: '', calendarStart: '', calendarMode: '14', guestPage: 1, guestQuery: '', cleaningFilter: 'all', reservationFilter: null, financeFilter: null, reportFilter: null, settingsTab: 'rooms', currentReservation: null, editingReservation: null, selectedGuest: null, party: [], availability: [], receptionTab: 'arrivals', dashboardMore: false });
    dashboardCache = null; unitCache = []; roomsCache = []; financeCache = null; reportsCache = null; usersCache = [];
    $('#view,#modal-body,#user-name,#user-role,#user-avatar').empty();
    $('#toasts').empty();
    $('#modal').off('cancel.password');
    $('#login-form input[name=password]').attr('type', 'password');
    $('.password-toggle').text('Ver').attr('aria-label', 'Mostrar senha');
    $('#login-error').empty().prop('hidden', true);
    history.replaceState(null, '', location.pathname + location.search);
    document.title = 'Barra 163 · Gestão do hostel';
    $('#app-shell,#loading-screen').prop('hidden', true); $('#login-screen').prop('hidden', false);
    $('#login-form input[name=email]').trigger('focus');
    window.scrollTo(0, 0);
  }
  let loggingOut = false;
  async function logout() {
    if (!S.user || loggingOut) return;
    loggingOut = true; $('[data-logout]').prop('disabled', true);
    try { const d = await api('logout', {}); S.csrf = d.csrf; showLogin(); }
    finally { loggingOut = false; $('[data-logout]').prop('disabled', false); }
  }
  async function enterApp() {
    const data = await api('bootstrap');
    Object.assign(S, { user: data.user, csrf: data.csrf, settings: data.settings, today: data.today, appUrl: data.app_url, publicBooking: data.public_booking || {owner_id:0,count:0} });
    $('#public-requests-nav').prop('hidden', Number(S.publicBooking.owner_id) !== Number(S.user.id));
    $('#public-requests-badge').text(S.publicBooking.count).prop('hidden', !S.publicBooking.count);
    if (!S.calendarStart) S.calendarStart = addDays(S.today, -2);
    $('#user-name').text(S.user.name); $('#user-role').text(roles[S.user.role]); $('#user-avatar').text(initials(S.user.name));
    $('.property-label strong').text(S.settings.hostel_name);
    $('[data-roles]').each((_, el) => { el.hidden = !el.dataset.roles.split(',').includes(S.user.role); });
    $('#login-screen,#loading-screen').prop('hidden', true); $('#app-shell').prop('hidden', false);
    fillIcons();
    if (Number(S.user.must_change_password)) { passwordModal(true); return; }
    const requested = location.hash.slice(1).split('/')[0];
    await navigate(names[requested] ? requested : (S.user.role === 'limpeza' ? 'housekeeping' : 'dashboard'));
  }
  function skeleton() {
    return '<div class="page-heading"><div class="skeleton" style="width:220px;height:31px"></div></div><div class="metrics">' + Array(4).fill('<div class="skeleton-card"><div class="skeleton"></div><div class="skeleton"></div></div>').join('') + '</div><div class="skeleton-panel">' + Array(4).fill('<div class="skeleton"></div>').join('') + '</div>';
  }
  async function navigate(view = S.view, quiet = false) {
    if (!S.user || Number(S.user.must_change_password)) return;
    if (S.user.role === 'limpeza' && view !== 'housekeeping') view = 'housekeeping';
    if (['settings', 'reports'].includes(view) && S.user.role !== 'admin') view = 'dashboard';
    if (!names[view] || (view === 'publicrequests' && Number(S.publicBooking?.owner_id) !== Number(S.user.id))) view = 'dashboard';
    S.view = view;
    const seq = ++S.seq;
    history.replaceState(null, '', `#${view}`);
    $('nav a').removeClass('active').filter(`[data-view="${view}"]`).addClass('active');
    $('#page-breadcrumb').text(names[view]); document.title = `${names[view]} · Barra 163`;
    hideMenu();
    if (!quiet) $('#view').html(skeleton());
    $('#view').attr({ 'aria-busy': 'true', 'data-view': view }).toggleClass('dashboard-expanded', view === 'dashboard' && S.dashboardMore);
    try {
      const html = await views[view]();
      if (seq !== S.seq) return;
      $('#view').html(html).attr('aria-busy', 'false');
      fillIcons(document.getElementById('view'));
      bindView(view);
      if (!quiet) {
        window.scrollTo({ top: 0, left: 0, behavior: 'instant' });
        document.getElementById('view').style.animation = 'none';
        requestAnimationFrame(() => document.getElementById('view').style.animation = '');
      }
      animateNumbers();
    } catch (e) {
      if (seq !== S.seq || !S.user) return;
      $('#view').attr('aria-busy', 'false').html(`<div class="view-error"><h2>Os dados não carregaram</h2><p>${esc(e.message)}</p><button class="btn btn-primary" id="retry-view">Tentar novamente</button></div>`);
      $('#retry-view').on('click', () => navigate(view));
    }
  }
  function animateNumbers() {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    $('[data-count]').each((_, el) => {
      const target = Number(el.dataset.count); const start = performance.now();
      function tick(t) { const f = Math.min(1, (t - start) / 450); el.textContent = Math.round(target * (1 - (1 - f) ** 3)); if (f < 1 && el.isConnected) requestAnimationFrame(tick); }
      requestAnimationFrame(tick);
    });
  }
  function hideMenu() { $('#sidebar').removeClass('open'); $('#sidebar-backdrop').prop('hidden', true); $('#menu-toggle').attr('aria-expanded', 'false'); }
  const person = (r, ix = 0) => `<div class="cell-person"><div class="avatar ${['blue', 'green', 'yellow'][ix % 3]}">${esc(initials(r.guest_name || r.name))}</div><div><strong>${esc(r.guest_name || r.name)}</strong><small>${esc(r.code || r.nationality || '')}</small></div></div>`;
  const tableReservations = (items, compact = false) => !items.length ? empty('Nenhuma reserva neste período', 'As novas reservas aparecerão aqui.', '', 'book') : `<div class="table-wrap"><table><thead><tr><th>Hóspede</th><th>Acomodação</th><th>Entrada / Saída</th><th>Status</th>${compact ? '' : '<th>Saldo</th>'}<th></th></tr></thead><tbody>${items.map((r, i) => `<tr><td>${person(r, i)}</td><td class="td-room">${esc(r.unit_names)}</td><td><span class="small mono">${shortDate(r.checkin)} <span class="muted">→</span> ${shortDate(r.checkout)}</span><br><span class="small muted">${esc(sources[r.source] || r.source)}</span></td><td>${badge(r.status)}</td>${compact ? '' : `<td class="mono ${Number(r.balance_cents) > 0 ? 'amount-negative' : 'amount-positive'}">${money(r.balance_cents)}</td>`}<td class="table-action"><button class="btn btn-small open-reservation" data-id="${r.id}">Ver ${icon('right')}</button></td></tr>`).join('')}</tbody></table></div>`;
  const metric = (label, value, note, ic, moneyValue = false) => `<div class="metric"><div class="metric-top"><span>${label}</span><span class="metric-icon">${icon(ic)}</span></div><div class="metric-value ${moneyValue ? 'money' : ''}">${moneyValue ? String(value).replace(/\u00a0/g, ' ') : value}</div><div class="metric-foot">${note}</div></div>`;
  function receptionList(list, departure = false) {
    if (!list.length) return empty(departure ? 'Nenhuma saída prevista' : 'Tudo tranquilo por aqui', departure ? 'As saídas de hoje aparecerão nesta lista.' : 'Não há entradas previstas para hoje.', '', departure ? 'logout' : 'sun');
    return list.map((r, i) => `<div class="reception-item"><div class="avatar ${['blue', 'yellow', 'green'][i % 3]}">${esc(initials(r.guest_name))}</div><div class="reception-person"><strong>${esc(r.guest_name)}</strong><p>${esc(r.unit_names)}</p>${departure && r.checkout < S.today ? '<p class="due">Saída prevista já passou · conferir estadia</p>' : ''}</div><div class="reception-status">${badge(r.status)}<button class="btn btn-small open-reservation" data-id="${r.id}">${departure ? 'Checkout' : r.status === 'in_house' ? 'Ver estadia' : 'Check-in'} ${icon('right')}</button></div></div>`).join('');
  }
  let roomsCache = [];
  let dashboardCache = null, unitCache = [], financeCache = null, reportsCache = null, usersCache = [];
  const views = {
    async publicrequests() {
      const rows = await api('public.requests');
      $('#public-requests-badge').text(rows.length).prop('hidden', !rows.length);
      return heading('Reservas do site', 'Solicitações pendentes aguardando sua análise. Confirmar mantém a acomodação reservada; recusar libera a disponibilidade.', `<a class="btn" href="landing-page.php" target="_blank" rel="noopener">${icon('home')} Ver página pública</a>`, 'CONFIRMAÇÃO DO RESPONSÁVEL') +
        `<section class="panel"><div class="panel-header"><h2>${rows.length} solicitações pendentes</h2><span class="small muted">Atualização automática</span></div>${rows.length ? `<div class="table-wrap"><table><thead><tr><th>Hóspede / contato</th><th>Acomodação</th><th>Entrada / Saída</th><th>Total</th><th>Ações</th></tr></thead><tbody>${rows.map((r,i)=>`<tr><td>${person(r,i)}<p class="small muted">${esc(r.guest_phone)}<br>${esc(r.guest_email)}</p></td><td class="td-room">${esc(r.unit_names)}</td><td class="small mono">${fullDate(r.checkin)} → ${fullDate(r.checkout)}<br><span class="muted">${r.pax} hóspedes</span></td><td class="mono">${money(r.total_cents)}</td><td><div class="public-request-actions"><button class="btn btn-small open-reservation" data-id="${r.id}">Detalhes</button><button class="btn btn-small btn-primary public-review" data-id="${r.id}" data-version="${r.version}" data-target="confirmed">Confirmar</button><button class="btn btn-small btn-danger public-review" data-id="${r.id}" data-version="${r.version}" data-target="cancelled">Recusar</button></div></td></tr>`).join('')}</tbody></table></div><p class="form-note" style="padding:15px 16px">Após confirmar, abra os detalhes da reserva para contatar o hóspede pelo WhatsApp. O envio da mensagem é revisado pela equipe.</p>` : empty('Nenhuma solicitação pendente', 'Os pedidos enviados pela página pública aparecerão aqui.', '', 'check')}</section>`;
    },
    async dashboard() {
      const d = await api('dashboard'); dashboardCache = d;
      $('#cleaning-badge').text(d.dirty).prop('hidden', !d.dirty);
      const firstName = S.user.name.split(' ')[0];
      const hour = new Date().toLocaleString('en-US', { timeZone: 'America/Bahia', hour: 'numeric', hour12: false });
      const greet = Number(hour) < 12 ? 'Bom dia' : Number(hour) < 18 ? 'Boa tarde' : 'Boa noite';
      const weekday = dateObj(S.today).toLocaleDateString('pt-BR', { weekday: 'long', day: 'numeric', month: 'long' });
      const count = (n) => `<span data-count="${n}">${n}</span>`;
      const max = Math.max(1, d.total_units);
      return heading(`${greet}, ${firstName}.`, 'Seu hostel em um olhar. Vamos receber bem hoje?', `<span class="date-chip">${icon('calendar')}${esc(weekday)}</span>`, 'OPERAÇÃO DE HOJE') +
        `<div class="metrics">${metric('Ocupação agora', `${count(d.occupancy_percent)}<small>%</small>`, `${d.occupied} de ${d.total_units} acomodações com hóspedes`, 'bed')}${metric('Entradas de hoje', count(d.arrivals.length), `<span>${d.arrivals.filter(r => r.status === 'in_house').length} check-ins realizados</span>`, 'login')}${metric('Saídas a acompanhar', count(d.departures.length), `${d.dirty} acomodações aguardando limpeza`, 'logout')}${metric('Recebido hoje', money(d.received_today_cents), 'Pagamentos registrados · líquido de devoluções', 'wallet', true)}</div>` +
        `<div class="dashboard-grid"><div class="dashboard-main"><section class="panel reception-panel"><div class="panel-header"><div class="reception-tabs"><button class="tab ${S.receptionTab === 'arrivals' ? 'active' : ''}" data-tab="arrivals">Entradas <span class="number-chip">${d.arrivals.length}</span></button><button class="tab ${S.receptionTab === 'departures' ? 'active' : ''}" data-tab="departures">Saídas <span class="number-chip">${d.departures.length}</span></button></div><a href="#reservations" class="link-button">Ver todas ${icon('right')}</a></div><div id="reception-list">${receptionList(S.receptionTab === 'arrivals' ? d.arrivals : d.departures, S.receptionTab === 'departures')}</div></section><section class="panel upcoming-panel dashboard-extra" id="dashboard-upcoming"><div class="panel-header"><div><h2>Próximas chegadas</h2><p>Quem vai passar por aqui nos próximos dias</p></div><a class="link-button" href="#calendar">Ver mapa ${icon('right')}</a></div>${tableReservations(d.upcoming, true)}</section><button type="button" class="btn dashboard-more" id="dashboard-more" aria-expanded="${S.dashboardMore}" aria-controls="dashboard-right dashboard-upcoming">${S.dashboardMore ? "Recolher detalhes" : "Mais da operação"} ${icon(S.dashboardMore ? "close" : "plus")}</button></div><div class="dashboard-right dashboard-extra" id="dashboard-right"><section class="panel"><div class="panel-header"><div><h2>Os próximos 7 dias</h2><p>Acomodações reservadas por noite</p></div>${icon('chart')}</div><div class="trend"><div class="trend-bars">${d.trend.map(t => `<div class="trend-col"><small>${t.count}</small><div class="trend-bar" style="height:${Math.max(5, t.count * 84 / max)}px" title="${fullDate(t.date)}: ${t.count} acomodações"></div></div>`).join('')}</div><div class="trend-labels">${d.trend.map(t => `<span>${dateObj(t.date).toLocaleDateString('pt-BR', { weekday: 'short' }).replace('.', '')}</span>`).join('')}</div></div><p class="trend-note">Capacidade atual: ${d.total_units} camas / quartos à venda</p></section><section class="panel"><div class="panel-header"><h2>De olho na operação</h2></div><div class="operations-list"><a href="#housekeeping" class="operation-line">${icon('sparkles')}<span>Limpeza pendente</span><strong>${d.dirty}</strong></a><a href="#calendar" class="operation-line">${icon('lock')}<span>Bloqueadas hoje</span><strong>${d.blocked}</strong></a><a href="#finance" class="operation-line">${icon('wallet')}<span>A receber · reservas abertas</span><strong>${money(d.receivable_cents)}</strong></a><a href="#guests" class="operation-line">${icon('users')}<span>Hóspedes cadastrados</span><strong>${d.total_guests}</strong></a></div></section><div class="brand-note">${icon('sun')}<p><strong>Acolher é cuidar dos detalhes.</strong>Uma operação organizada deixa mais tempo para boas conversas.</p></div></div></div>`;
    },
    async calendar() {
      const monthly=S.calendarMode==='month';
      if (monthly) S.calendarStart=monthStart(S.calendarStart);
      const d = await api('calendar', null, { start: S.calendarStart, days: monthly ? daysInMonth(S.calendarStart) : 14 });
      let cells = `<div class="cal-label cal-head head">ACOMODAÇÕES</div>`;
      const dates = Array.from({ length: d.days }, (_, i) => addDays(d.start, i));
      cells += dates.map(date => `<div class="cal-head ${date === S.today ? 'today' : ''}">${dateObj(date).toLocaleDateString('pt-BR', { weekday: 'short' }).replace('.', '')}<strong>${date.slice(-2)}</strong></div>`).join('');
      let room = null;
      for (const u of d.units) {
        if (u.room_id !== room) { cells += `<div class="cal-room">${esc(u.room_name)} <span class="muted">· ${esc(roomTypes[u.room_type])}</span></div>`; room = u.room_id; }
        cells += `<div class="cal-label">${icon('bed')}<span>${esc(u.code)}</span></div>`;
        for (const date of dates) {
          const bookings = d.reservations.filter(r => Number(r.unit_id) === Number(u.id) && r.checkin <= date && (r.checkout > date || (r.status === 'in_house' && r.checkout <= S.today && date >= S.today)));
          const block = d.blocks.find(b => Number(b.unit_id) === Number(u.id) && b.start_date <= date && b.end_date > date);
          const booked = bookings.find(r => r.status === 'in_house') || bookings.find(r => r.status !== 'checked_out') || bookings[0];
          if (booked) {
            const first = date === booked.checkin || date === dates[0];
            const overdue = booked.status === 'in_house' && booked.checkout <= S.today && date >= booked.checkout;
            const tooltip = `${booked.guest_name} · ${statusNames[booked.status]} · ${fullDate(booked.checkin)} → ${fullDate(booked.checkout)}${overdue ? ' · Saída em atraso' : ''}`;
            cells += `<div class="cal-cell ${date === S.today ? 'today' : ''}"><button class="cal-booking ${esc(booked.status)} ${first ? '' : 'continuation'} ${overdue ? 'overnight' : ''} open-reservation" data-id="${booked.id}" title="${esc(tooltip)}" aria-label="${esc(tooltip)}">${first ? esc(booked.guest_name.split(' ')[0]) : '&nbsp;'}</button></div>`;
          } else if (block) {
            cells += `<div class="cal-cell"><button class="cal-booking block view-block" data-id="${block.id}" title="${esc(block.reason)}">${icon('lock')} ${date === block.start_date || date === dates[0] ? 'Bloqueio' : ''}</button></div>`;
          } else {
            cells += `<div class="cal-cell free ${date === S.today ? 'today' : ''}"><button class="cal-free-plus new-from-calendar" data-unit="${u.id}" data-date="${date}" aria-label="Reservar ${esc(u.room_name)} ${esc(u.code)} em ${fullDate(date)}">+</button></div>`;
          }
        }
      }
      return heading('Mapa de reservas', 'Cada cama, cada estadia. Tudo no mesmo lugar.', `<button class="btn" id="new-block">${icon('lock')} Bloquear acomodação</button>`).replace('class="page-heading"','class="page-heading calendar-heading"') +
        `<div class="toolbar calendar-toolbar"><div class="list-switch"><button id="calendar-prev" aria-label="${monthly ? 'Mês anterior' : 'Semana anterior'}">${icon('left')}</button><button id="calendar-today">${monthly ? 'Este mês' : 'Hoje'}</button><button id="calendar-next" aria-label="${monthly ? 'Próximo mês' : 'Próxima semana'}">${icon('right')}</button></div><label class="field-inline">Visualização <select id="calendar-mode"><option value="14" ${monthly ? '' : 'selected'}>14 dias</option><option value="month" ${monthly ? 'selected' : ''}>Mês completo</option></select></label>${monthly ? `<label class="field-inline">Mês <input id="calendar-month" type="month" min="2000-01" max="2100-12" value="${S.calendarStart.slice(0,7)}" required></label>` : `<label class="field-inline">A partir de <input id="calendar-start" type="date" value="${S.calendarStart}"></label>`}<span class="toolbar-spacer"></span><span class="calendar-period small muted">${monthly ? esc(dateObj(d.start).toLocaleDateString('pt-BR',{month:'long',year:'numeric'}))+' · '+d.days+' dias' : shortDate(d.start)+' — '+shortDate(addDays(d.end,-1))}</span></div><div class="calendar-legend">${['confirmed', 'in_house', 'pending', 'checked_out', 'blocked'].map(s => `<span class="legend-item"><i class="legend-dot" style="background:${{ confirmed: '#c7dfcd', in_house: '#c1d6ef', pending: '#f0d98f', checked_out: '#dde1d5', blocked: '#e8c9bf' }[s]}"></i>${statusNames[s]}</span>`).join('')}</div>${d.units.length ? `<div class="calendar-scroll ${monthly ? 'calendar-month-view' : ''}"><div class="calendar-grid" style="--days:${d.days}">${cells}</div></div><p class="calendar-hint">Selecione uma célula livre para reservar. Toque na estadia para abrir a conta. O dia da saída fica livre para a próxima entrada.</p>` : `<section class="panel">${empty('Seu mapa começa pelos quartos', 'Cadastre os dormitórios e as camas para começar.', S.user.role === 'admin' ? '<a class="btn btn-primary" href="#settings">Cadastrar acomodações</a>' : '', 'bed')}</section>`}`;
    },
    async reservations() {
      if (!S.reservationFilter) S.reservationFilter = { from: addDays(S.today, -7), to: addDays(S.today, 31), q: '', status: '' };
      const f = S.reservationFilter; const items = await api('reservations', null, f);
      return heading('Reservas', 'Da primeira mensagem ao último dia de estadia.', `<button class="btn" id="export-reservations">${icon('download')} Exportar</button>`) +
        `<form id="reservations-filter" class="toolbar"><div class="search-box">${icon('search')}<input name="q" value="${esc(f.q)}" placeholder="Nome do hóspede ou código"></div><label class="field-inline">Estadias entre <input name="from" type="date" value="${f.from}" required></label><label class="field-inline">até <input name="to_inclusive" type="date" value="${addDays(f.to, -1)}" required></label><select name="status" aria-label="Status"><option value="">Todos os status</option>${options({ pending: 'Pendente', confirmed: 'Confirmada', in_house: 'Hospedado', checked_out: 'Encerrada', cancelled: 'Cancelada', no_show: 'Não compareceu' }, f.status)}</select><button class="btn btn-small" type="submit">Filtrar</button></form>${items.length > 1000 ? '<p class="notice">Há mais de 1.000 reservas. Reduza o período para visualizar todas.</p>' : ''}<section class="panel"><div class="panel-header"><h2>${Math.min(items.length, 1000)} reservas no período</h2><span class="small muted">Inclui estadias que atravessam as datas selecionadas</span></div>${tableReservations(items.slice(0, 1000))}</section>`;
    },
    async guests() {
      const d = await api('guests', null, { q: S.guestQuery, page: S.guestPage });
      return heading('Hóspedes', 'Quem passa por aqui tem uma história.', `<button class="btn btn-primary" id="new-guest">${icon('plus')} Novo hóspede</button>`) +
        `<form id="guests-filter" class="toolbar"><div class="search-box">${icon('search')}<input name="q" value="${esc(S.guestQuery)}" placeholder="Nome, documento, e-mail ou telefone"></div><button class="btn btn-small" type="submit">Buscar</button><span class="toolbar-spacer"></span><span class="small muted">${d.total} hóspedes cadastrados</span></form><section class="panel">${d.items.length ? `<div class="table-wrap"><table><thead><tr><th>Hóspede</th><th>Documento</th><th>Contato</th><th>Nacionalidade</th><th></th></tr></thead><tbody>${d.items.map((g, i) => `<tr><td>${person(g, i)}</td><td class="small muted">${esc(g.document || 'Não informado')}</td><td class="small">${esc(g.phone || '—')}<br><span class="muted">${esc(g.email)}</span></td><td class="small muted">${esc(g.nationality)}</td><td class="table-action"><button class="btn btn-small edit-guest" data-id="${g.id}">${icon('edit')} Editar</button></td></tr>`).join('')}</tbody></table></div>` : empty('Vamos conhecer seus hóspedes', 'Cadastre o primeiro hóspede ou ajuste a busca.', '', 'users')}<div class="pagination"><span>Página ${d.page} · ${d.total} registros</span><div class="pagination-actions"><button class="btn btn-small" id="guests-prev" ${S.guestPage <= 1 ? 'disabled' : ''}>Anterior</button><button class="btn btn-small" id="guests-next" ${S.guestPage * 50 >= d.total ? 'disabled' : ''}>Próxima</button></div></div></section>`;
    },
    async housekeeping() {
      const units = await api('units'); unitCache = units;
      const active = units.filter(u => Number(u.active)); const count = (s) => active.filter(u => u.cleaning_status === s).length;
      $('#cleaning-badge').text(count('dirty') + count('cleaning')).prop('hidden', !(count('dirty') + count('cleaning')));
      const visible = active.filter(u => S.cleaningFilter === 'all' || u.cleaning_status === S.cleaningFilter);
      const rooms = Object.groupBy ? Object.groupBy(visible, u => u.room_id) : visible.reduce((acc, u) => { (acc[u.room_id] ||= []).push(u); return acc; }, {});
      return heading('Tudo pronto para acolher', 'Acompanhe a limpeza de cada cama e quarto.') +
        `<div class="filter-chips">${[['all', 'Todas', active.length], ['dirty', 'A limpar', count('dirty')], ['cleaning', 'Em limpeza', count('cleaning')], ['clean', 'Prontas', count('clean')]].map(([s, l, n]) => `<button class="filter-chip ${S.cleaningFilter === s ? 'active' : ''}" data-clean-filter="${s}">${l} · ${n}</button>`).join('')}</div>${visible.length ? `<div class="room-grid">${Object.values(rooms).map(list => `<section class="room-card"><div class="room-card-head"><div><h3>${esc(list[0].room_name)}</h3><small>${esc(roomTypes[list[0].room_type])}</small></div>${icon('bed')}</div>${list.map(u => `<div class="unit-card"><div class="unit-card-top"><strong>${esc(u.code)}</strong>${badge(u.cleaning_status)}</div><p>${esc(u.cleaning_note || (Number(u.occupied_now) ? 'Hóspede na acomodação' : 'Sem observações'))}</p><div class="unit-card-actions">${u.cleaning_status !== 'clean' ? `<button class="btn btn-small clean-unit" data-id="${u.id}" data-status="clean">${icon('check')} Liberar</button>` : `<button class="btn btn-small clean-unit" data-id="${u.id}" data-status="dirty">A limpar</button>`}${u.cleaning_status === 'dirty' ? `<button class="btn btn-small clean-unit" data-id="${u.id}" data-status="cleaning">Iniciar limpeza</button>` : ''}<button class="icon-btn note-unit" data-id="${u.id}" title="Anotar observação" aria-label="Anotar observação">${icon('edit')}</button></div></div>`).join('')}</section>`).join('')}</div>` : `<section class="panel">${empty('Nenhuma acomodação nesta fila', 'A lista acompanha as mudanças na operação.', '', 'sparkles')}</section>`}`;
    },
    async finance() {
      if (!S.financeFilter) S.financeFilter = monthRange();
      const d = await api('finance', null, S.financeFilter); financeCache = d;
      return heading('Financeiro', 'Entradas, saídas e contas de cada estadia.', S.user.role === 'admin' ? `<button class="btn btn-primary" id="new-expense">${icon('plus')} Registrar despesa</button>` : '') +
        dateFilter('finance-filter', S.financeFilter, true) +
        `<div class="metrics">${metric('Recebimentos', money(d.received_cents), 'Pagamentos efetivamente registrados', 'wallet', true)}${metric('Devoluções', money(d.refunded_cents), 'Valores devolvidos aos hóspedes', 'logout', true)}${metric('Despesas pagas', money(d.spent_cents), 'Gastos do hostel no período', 'book', true)}${metric('Saldo do período', money(d.net_cents), 'Recebimentos − devoluções − despesas', 'chart', true)}</div><section class="panel"><div class="panel-header"><h2>Movimentações</h2><button class="link-button" id="export-finance">${icon('download')} Exportar CSV</button></div>${financeTable(d)}</section><p class="form-note">Pix e cartões são registros de pagamentos recebidos. O sistema não cobra nem confirma transações bancárias automaticamente.</p>`;
    },
    async reports() {
      if (!S.reportFilter) S.reportFilter = monthRange();
      const d = await api('reports', null, S.reportFilter); reportsCache = d;
      const allSources = Object.values(d.sources).reduce((a, b) => a + b, 0);
      return heading('Como seu hostel está indo', 'Ocupação e caixa para acompanhar o negócio.') + dateFilter('reports-filter', S.reportFilter) +
        `<div class="metrics">${metric('Ocupação reservada', `${d.occupancy_percent}<small>%</small>`, `${d.occupied_unit_nights} noites de camas / quartos no período`, 'bed')}${metric('Diária média prevista', money(d.average_nightly_cents), 'Diárias brutas / noites de acomodações', 'calendar', true)}${metric('Hospedagem prevista', money(d.scheduled_lodging_cents), 'Diárias brutas alocadas ao período', 'book', true)}${metric('Caixa líquido', money(d.finance.net_cents), 'Pagamentos − devoluções − despesas', 'wallet', true)}</div><div class="dashboard-grid"><section class="panel"><div class="panel-header"><h2>De onde chegam as reservas</h2><span class="small muted">${allSources} reservas ativas / encerradas</span></div>${allSources ? `<div class="source-bars">${Object.entries(d.sources).map(([src, n]) => `<div class="source-row"><span>${esc(sources[src] || src)}</span><div class="source-track"><span style="width:${n * 100 / allSources}%"></span></div><strong>${n}</strong></div>`).join('')}</div>` : empty('Os canais aparecerão aqui', 'Registre a origem ao criar cada reserva.', '', 'chart')}</section><section class="panel"><div class="panel-header"><h2>Entenda os indicadores</h2></div><div class="panel-body"><p class="small muted">A ocupação usa noites de unidades vendáveis: uma cama compartilhada ou um quarto privativo. A capacidade utiliza as acomodações atualmente ativas.</p><p class="small muted" style="margin-top:14px">A previsão inclui reservas pendentes, confirmadas, hospedadas e encerradas. Descontos e consumos ficam na conta da reserva; o caixa considera apenas pagamentos e despesas efetivamente registrados.</p></div></section></div>`;
    },
    async settings() {
      let content;
      if (S.settingsTab === 'property') {
        const cfg = S.settings;
        content = `<div class="settings-grid"><section class="panel"><div class="panel-header"><h2>Dados do hostel</h2></div><div class="panel-body"><form id="settings-form"><div class="form-grid">${field('hostel_name', 'Nome', cfg.hostel_name, 'required maxlength="120"', true)}${field('address', 'Endereço', cfg.address, 'maxlength="255"', true)}${field('phone', 'WhatsApp do hostel', cfg.phone, 'type="tel" maxlength="30"', true)}${field('checkin_time', 'Entrada a partir de', cfg.checkin_time, 'type="time" required')}${field('checkout_time', 'Saída até', cfg.checkout_time, 'type="time" required')}</div><p class="form-error" hidden></p><div class="form-actions"><button class="btn btn-primary" type="submit">Salvar dados</button></div></form></div></section><section class="panel"><div class="panel-header"><h2>Identidade e compartilhamento</h2></div><div class="panel-body"><img src="assets/og-barra163.png" alt="Prévia da imagem de compartilhamento do Hostel Barra 163" style="width:100%;border-radius:10px;border:1px solid var(--line)"><p class="form-note">Endereço do sistema<br><strong>${esc(S.appUrl)}</strong></p><p class="form-note">Imagem para compartilhar<br><strong>${esc(S.appUrl)}/assets/og-barra163.png</strong></p><p class="form-note">A marca foi reproduzida a partir da identificação da fachada. O arquivo oficial pode substituir os recursos atuais.</p></div></section></div>`;
      } else if (S.settingsTab === 'rooms') {
        const [rooms, units, blocks] = await Promise.all([api('rooms'), api('units'), api('blocks')]); unitCache = units; roomsCache = rooms;
        content = `<div class="toolbar"><span class="small muted">${rooms.length} quartos / dormitórios · ${units.length} unidades vendáveis</span><span class="toolbar-spacer"></span><button class="btn btn-primary" id="new-room">${icon('plus')} Cadastrar quarto</button><button class="btn" id="new-block">${icon('lock')} Bloquear</button></div>${rooms.length ? `<div class="room-grid">${rooms.map(r => `<section class="room-card"><div class="room-card-head"><div><h3>${esc(r.name)}</h3><small>${esc(roomTypes[r.type])} · ${esc(r.floor || 'Pavimento não informado')}</small></div>${icon('bed')}</div><div class="room-config-actions">${Number(r.active) && r.type !== 'private' ? `<button class="btn btn-small btn-primary add-room-beds" data-id="${r.id}">${icon('plus')} Adicionar camas</button>` : ''}<button class="btn btn-small edit-room" data-id="${r.id}">${icon('edit')} Editar quarto</button></div>${units.filter(u => Number(u.room_id) === Number(r.id)).map(u => `<div class="unit-card"><div class="unit-card-top"><strong>${esc(u.code)}</strong><span class="pill">${Number(u.active) ? 'Ativa' : 'Desativada'}</span></div><div class="unit-info"><span>Capacidade: ${u.capacity}</span><strong>${money(u.rate_cents)} / noite</strong></div><button class="btn btn-small edit-unit" data-id="${u.id}" style="margin-top:12px">${icon('edit')} Ajustar diária / situação</button></div>`).join('')}</section>`).join('')}</div>` : `<section class="panel">${empty('Cadastre suas acomodações', 'Os quartos reais do hostel devem ser cadastrados antes das reservas.', '<button class="btn btn-primary" id="first-room">Cadastrar primeiro quarto</button>', 'bed')}</section>`}<section class="panel upcoming-panel"><div class="panel-header"><h2>Bloqueios de manutenção / uso interno</h2></div>${blocks.length ? `<div class="table-wrap"><table><thead><tr><th>Acomodação</th><th>Período</th><th>Motivo</th><th></th></tr></thead><tbody>${blocks.map(b => `<tr><td>${esc(b.room_name)} · ${esc(b.code)}</td><td>${shortDate(b.start_date)} → ${shortDate(b.end_date)}</td><td>${esc(b.reason)}</td><td><button class="btn btn-small cancel-block" data-id="${b.id}">Liberar bloqueio</button></td></tr>`).join('')}</tbody></table></div>` : empty('Sem bloqueios ativos', 'Use um bloqueio para retirar uma acomodação da disponibilidade.', '', 'lock')}</section>`;
      } else if (S.settingsTab === 'team') {
        const users = await api('users'); usersCache = users;
        content = `<div class="toolbar"><span class="small muted">Acessos de administração, recepção e limpeza</span><span class="toolbar-spacer"></span><button class="btn btn-primary" id="new-user">${icon('plus')} Novo acesso</button></div><section class="panel"><div class="table-wrap"><table><thead><tr><th>Pessoa</th><th>E-mail</th><th>Perfil</th><th>Situação</th><th></th></tr></thead><tbody>${users.map(u => `<tr><td>${esc(u.name)}</td><td>${esc(u.email)}</td><td>${esc(roles[u.role])}</td><td><span class="pill">${Number(u.active) ? 'Ativo' : 'Desativado'}</span></td><td><button class="btn btn-small edit-user" data-id="${u.id}">Editar acesso</button></td></tr>`).join('')}</tbody></table></div></section><p class="form-note">Novos acessos e senhas redefinidas precisam de troca no primeiro login. A limpeza não acessa documentos, reservas ou financeiro.</p>`;
      } else {
        const items = await api('audit');
        content = `<section class="panel"><div class="panel-header"><h2>Últimas 100 ações</h2><span class="small muted">Registro de alterações</span></div>${items.length ? items.map(a => `<div class="audit-line"><div><strong>${esc(a.actor_name || 'Sistema')}</strong><br><small>${esc(a.action)} · ${esc(a.entity)} #${a.entity_id}</small></div><small>${utcDate(a.created_at)}</small></div>`).join('') : empty('As ações ficam registradas aqui', 'O histórico começa com as primeiras operações.', '', 'book')}</section>`;
      }
      return heading('Configurações', 'Seu hostel, suas acomodações, sua equipe.') + `<div class="settings-tabs">${[['rooms', 'Acomodações'], ['team', 'Equipe'], ['property', 'Dados do hostel'], ['audit', 'Histórico']].map(([id, label]) => `<button class="filter-chip ${S.settingsTab === id ? 'active' : ''}" data-settings-tab="${id}">${label}</button>`).join('')}</div>` + content;
    }
  };
  function dateFilter(id, f, exp = false) {
    return `<form class="toolbar" id="${id}"><label class="field-inline">De <input name="from" type="date" value="${f.from}" required></label><label class="field-inline">até <input name="to_inclusive" type="date" value="${addDays(f.to, -1)}" required></label><button type="submit" class="btn btn-small">Aplicar</button><button type="button" class="btn btn-small month-filter">Este mês</button></form>`;
  }
  function financeTable(d) {
    let items = d.payments.map(p => ({ date: p.paid_at, day: utcDate(p.paid_at), description: `${p.kind === 'refund' ? 'Devolução' : 'Recebimento'} · ${p.guest_name}`, sub: `${p.code} · ${p.operator}`, amount: Number(p.amount_cents) * (p.kind === 'receive' ? 1 : -1), method: p.method, id: p.reservation_id }));
    items = items.concat(d.expenses.map(p => ({ date: p.paid_on + ' 23:59:59', day: fullDate(p.paid_on), description: p.description, sub: `${categories[p.category]} · ${p.operator}`, amount: -Number(p.amount_cents), method: p.method, id: null })));
    items.sort((a, b) => b.date.localeCompare(a.date));
    return items.length ? `<div class="table-wrap"><table><thead><tr><th>Data</th><th>Movimentação</th><th>Forma</th><th>Valor</th><th></th></tr></thead><tbody>${items.slice(0, 5000).map(x => `<tr><td class="small muted mono">${x.day}</td><td><strong class="small">${esc(x.description)}</strong><br><small class="muted">${esc(x.sub)}</small></td><td class="small muted">${esc(methods[x.method])}</td><td class="mono ${x.amount >= 0 ? 'amount-positive' : 'amount-negative'}">${x.amount > 0 ? '+' : ''}${money(x.amount)}</td><td>${x.id ? `<button class="btn btn-small open-reservation" data-id="${x.id}">Ver conta</button>` : ''}</td></tr>`).join('')}</tbody></table></div>${items.length > 5000 ? '<p class="notice">Exibição limitada a 5.000 lançamentos. Reduza o período para conferir os demais.</p>' : ''}` : empty('Nenhum lançamento neste período', 'Recebimentos e despesas aparecerão aqui.', '', 'wallet');
  }
  function bindView(view) {
    if (view === 'publicrequests') $('.public-review').on('click', function () {
      const id = Number(this.dataset.id), version = Number(this.dataset.version), target = this.dataset.target;
      confirmModal(target === 'confirmed' ? 'Confirmar esta solicitação?' : 'Recusar esta solicitação?', target === 'confirmed' ? 'A reserva será confirmada. Depois, entre em contato com o hóspede para informar a confirmação e as condições da estadia.' : 'A reserva será cancelada e as acomodações serão liberadas. O pedido permanecerá no histórico.', async () => {
        await api('reservation.status', { id, version, target }); closeModal(); toast(target === 'confirmed' ? 'Reserva confirmada.' : 'Solicitação recusada.'); await navigate('publicrequests');
      }, target === 'cancelled');
    });
    $('#view .open-reservation').on('click', function () { run(() => detailModal(Number(this.dataset.id))); });
    $('#view a[href^="#"]').on('click', function (ev) { ev.preventDefault(); navigate(this.getAttribute('href').slice(1)); });
    if (view === 'dashboard') $('.reception-tabs .tab').on('click', function () { S.receptionTab = this.dataset.tab; $('.reception-tabs .tab').removeClass('active'); $(this).addClass('active'); $('#reception-list').html(receptionList(dashboardCache[S.receptionTab], S.receptionTab === 'departures')).find('.open-reservation').on('click', function () { run(() => detailModal(Number(this.dataset.id))); }); });
    if (view === 'dashboard') $('#dashboard-more').on('click', function () { S.dashboardMore = !S.dashboardMore; $('#view').toggleClass('dashboard-expanded', S.dashboardMore); $(this).attr('aria-expanded', String(S.dashboardMore)).html((S.dashboardMore ? 'Recolher detalhes' : 'Mais da operação') + ' ' + icon(S.dashboardMore ? 'close' : 'plus')); });
    if (view === 'calendar') {
      $('#calendar-prev').on('click', () => { S.calendarStart = S.calendarMode==='month' ? shiftMonth(S.calendarStart,-1) : addDays(S.calendarStart,-7); navigate('calendar'); });
      $('#calendar-next').on('click', () => { S.calendarStart = S.calendarMode==='month' ? shiftMonth(S.calendarStart,1) : addDays(S.calendarStart,7); navigate('calendar'); });
      $('#calendar-today').on('click', () => { S.calendarStart = S.calendarMode==='month' ? monthStart(S.today) : S.today; navigate('calendar'); });
      $('#calendar-mode').on('change',function(){S.calendarMode=this.value; if(S.calendarMode==='month')S.calendarStart=monthStart(S.calendarStart);navigate('calendar');});
      $('#calendar-month').on('change',function(){if(this.reportValidity()){S.calendarStart=this.value+'-01';navigate('calendar');}});
      $('#calendar-start').on('change', function () { if (this.value) { S.calendarStart = this.value; navigate('calendar'); } });
      $('.new-from-calendar').on('click', function () { run(() => bookingModal(null, this.dataset.date, Number(this.dataset.unit))); });
      $('.view-block').on('click', () => { if (S.user.role === 'admin') { S.settingsTab = 'rooms'; navigate('settings'); } else toast('Abra a lista de bloqueios para liberar a acomodação.'); });
    }
    $('#new-block').on('click', () => run(blockModal));
    $('.cancel-block').on('click', function () { const id = Number(this.dataset.id); confirmModal('Liberar acomodação?', 'O bloqueio será encerrado e a cama ficará disponível para novas reservas.', async () => { await api('block.cancel', { id }); closeModal(); toast('Bloqueio liberado.'); await navigate(); }); });
    if (view === 'reservations') {
      $('#reservations-filter').on('submit', function (ev) { ev.preventDefault(); const f = formData(this); S.reservationFilter = { from: f.from, to: addDays(f.to_inclusive, 1), q: f.q, status: f.status }; navigate('reservations'); });
      $('#export-reservations').on('click', () => window.open(`export.php?${new URLSearchParams({ type: 'reservations', ...S.reservationFilter })}`, '_blank', 'noopener'));
    }
    if (view === 'guests') {
      $('#new-guest').on('click', () => guestModal());
      $('.edit-guest').on('click', function () { run(async () => guestModal(await api('guest', null, { id: this.dataset.id }))); });
      $('#guests-filter').on('submit', function (ev) { ev.preventDefault(); S.guestQuery = formData(this).q; S.guestPage = 1; navigate('guests'); });
      $('#guests-prev').on('click', () => { S.guestPage--; navigate('guests'); });
      $('#guests-next').on('click', () => { S.guestPage++; navigate('guests'); });
    }
    if (view === 'housekeeping') {
      $('[data-clean-filter]').on('click', function () { S.cleaningFilter = this.dataset.cleanFilter; navigate('housekeeping'); });
      $('.clean-unit').on('click', function () {
        const btn = this; const u = unitCache.find(x => Number(x.id) === Number(btn.dataset.id));
        run(async () => { btn.disabled = true; try { await api('unit.cleaning', { id: u.id, status: btn.dataset.status, note: btn.dataset.status === 'clean' ? '' : u.cleaning_note }); toast(btn.dataset.status === 'clean' ? 'Acomodação liberada.' : 'Fila de limpeza atualizada.'); await navigate('housekeeping', true); } finally { btn.disabled = false; } });
      });
      $('.note-unit').on('click', function () { noteModal(unitCache.find(u => Number(u.id) === Number(this.dataset.id))); });
    }
    if (view === 'finance' || view === 'reports') {
      const filter = view === 'finance' ? 'financeFilter' : 'reportFilter';
      $(`#${view === 'finance' ? 'finance' : 'reports'}-filter`).on('submit', function (ev) { ev.preventDefault(); const f = formData(this); S[filter] = { from: f.from, to: addDays(f.to_inclusive, 1) }; navigate(view); });
      $('.month-filter').on('click', () => { S[filter] = monthRange(); navigate(view); });
      $('#new-expense').on('click', expenseModal);
      $('#export-finance').on('click', () => window.open(`export.php?${new URLSearchParams({ type: 'finance', ...S.financeFilter })}`, '_blank', 'noopener'));
    }
    if (view === 'settings') {
      $('[data-settings-tab]').on('click', function () { S.settingsTab = this.dataset.settingsTab; navigate('settings'); });
      $('#settings-form').on('submit', function (ev) { ev.preventDefault(); submit(this, async () => { S.settings = await api('settings.save', formData(this)); $('.property-label strong').text(S.settings.hostel_name); toast('Dados do hostel salvos.'); }); });
      $('#new-room,#first-room').on('click', roomModal);
      $('.edit-room').on('click', function () { editRoomModal(roomsCache.find(r => Number(r.id) === Number(this.dataset.id))); });
      $('.add-room-beds').on('click', function () { addBedsModal(roomsCache.find(r => Number(r.id) === Number(this.dataset.id))); });
      $('.edit-unit').on('click', function () { unitModal(unitCache.find(u => Number(u.id) === Number(this.dataset.id))); });
      $('#new-user').on('click', () => userModal());
      $('.edit-user').on('click', function () { userModal(usersCache.find(u => Number(u.id) === Number(this.dataset.id))); });
    }
  }
  function guestModal(g = {}, onSave = null, onCancel = null) {
    modal(g.id ? 'Dados do hóspede' : 'Novo hóspede', `<form id="guest-form"><div class="form-grid">${field('name', 'Nome completo', g.name, 'required maxlength="150" autocomplete="name"', true)}${select('document_type', 'Tipo de documento', { cpf: 'CPF', rg: 'RG', passaporte: 'Passaporte', outro: 'Outro' }, g.document_type || 'cpf')}${field('document', 'Documento', g.document, 'maxlength="60"')}${field('birthdate', 'Data de nascimento', g.birthdate, `type="date" max="${S.today}"`)}${select('gender', 'Gênero', { nao_informado: 'Não informado', feminino: 'Feminino', masculino: 'Masculino', outro: 'Outro' }, g.gender || 'nao_informado')}${field('nationality', 'Nacionalidade', g.nationality || 'Brasil', 'maxlength="80"')}${field('phone', 'Telefone / WhatsApp', g.phone, 'type="tel" maxlength="30" autocomplete="tel"')}${field('email', 'E-mail', g.email, 'type="email" maxlength="190" autocomplete="email"', true)}${field('address', 'Endereço', g.address, 'maxlength="255"', true)}<label class="full">Observações<textarea name="notes" maxlength="2000">${esc(g.notes)}</textarea></label></div><p class="form-note">O documento e o vínculo de todos os hóspedes serão conferidos antes do check-in.</p><p class="form-error" hidden></p><div class="form-actions"><button type="button" class="btn" id="guest-cancel">${onCancel ? 'Voltar à reserva' : 'Cancelar'}</button><button type="submit" class="btn btn-primary">Salvar hóspede</button></div></form>`, 'CADASTRO DE HÓSPEDES');
    $('#guest-cancel').on('click', () => onCancel ? run(onCancel) : closeModal());
    $('#guest-form').on('submit', function (ev) { ev.preventDefault(); submit(this, async () => {
      const data = formData(this); if (g.id) data.id = g.id;
      const saved = await api('guest.save', data); toast('Hóspede salvo.');
      if (onSave) await onSave(saved); else { closeModal(); await navigate(); }
    }); });
  }
  let availabilitySequence = 0, guestSearchTimer = null;
  function bookingDraft() {
    const form = document.getElementById('booking-form');
    const d = formData(form);
    d.units = $('#inventory-picker .inventory-option.selected').map((_, el) => ({ unit_id: Number(el.dataset.id), nightly_cents: cents($(el).find('.unit-price').val()) })).get();
    d.selectedGuest = S.selectedGuest; d.party = [...S.party];
    return d;
  }
  async function bookingModal(r = null, date = S.today, unit = null, draft = null) {
    S.editingReservation = r;
    S.selectedGuest = draft?.selectedGuest || (r ? r.guests.find(g => Number(g.id) === Number(r.guest_id)) : null);
    S.party = draft?.party || (r ? [...r.guests] : []);
    const v = draft || r || { checkin: date, checkout: addDays(date, 1), pax: 1, source: 'direto', status: 'confirmed', discount_cents: 0, notes: '' };
    modal(r ? 'Editar reserva' : 'Nova reserva', `<form id="booking-form"><div class="form-grid three">${field('checkin', 'Entrada', v.checkin, 'type="date" required')}${field('checkout', 'Saída', v.checkout, 'type="date" required')}${field('pax', 'Número de hóspedes', v.pax, 'type="number" min="1" max="100" required')}</div><div class="section-label">Hóspede responsável</div><div id="selected-guest"></div><div class="guest-picker-toolbar"><input id="booking-guest-search" type="search" autocomplete="off" placeholder="Buscar hóspede por nome ou documento" style="border:1px solid var(--line);border-radius:8px;padding:10px 12px;min-height:42px;font-size:12px"><button type="button" class="btn btn-small" id="booking-new-guest">${icon('plus')} Cadastrar</button></div><div id="booking-guest-results"></div><div id="party-list" class="party-list"></div><p class="form-note">Selecione o responsável. Para grupos, adicione os demais hóspedes pela busca. Todos precisam estar vinculados para fazer o check-in.</p><div class="section-label">Camas / quartos disponíveis</div><div id="inventory-picker" class="inventory-picker"><p class="muted small">Conferindo disponibilidade…</p></div><div class="form-grid" style="margin-top:17px">${select('source', 'Origem da reserva', sources, v.source)}${select('status', 'Situação inicial', { confirmed: 'Confirmada', pending: 'Pendente' }, v.status === 'in_house' ? 'confirmed' : v.status)}${field('discount', 'Desconto total (R$)', draft ? draft.discount : moneyInput(v.discount_cents), 'inputmode="decimal" required')}<label>Observações<textarea name="notes" maxlength="3000" style="min-height:42px">${esc(v.notes)}</textarea></label></div><div class="booking-summary"><span id="booking-nights">—</span><strong id="booking-total">R$ 0,00</strong></div><p class="form-error" hidden></p><div class="form-actions"><button type="button" class="btn" id="booking-cancel">Cancelar</button><button type="submit" class="btn btn-primary">${r ? 'Salvar alterações' : 'Criar reserva'}</button></div></form>`, r ? r.code : 'NOVA ESTADIA', 'wide');
    renderSelectedGuest();
    $('#booking-cancel').on('click', () => r ? run(() => detailModal(Number(r.id))) : closeModal());
    $('#booking-form input[name=checkin],#booking-form input[name=checkout]').on('change', () => run(() => loadAvailability()));
    $('#booking-form input[name=discount]').on('input', updateBookingTotal);
    $('#booking-guest-search').on('input', function () { const q = this.value; clearTimeout(guestSearchTimer); guestSearchTimer = setTimeout(() => run(() => searchGuests(q)), 240); });
    $('#booking-new-guest').on('click', () => run(async () => {
      const snapshot = bookingDraft();
      guestModal({}, async g => {
        if (!snapshot.selectedGuest) snapshot.selectedGuest = g;
        if (!snapshot.party.some(p => Number(p.id) === Number(g.id))) snapshot.party.push(g);
        snapshot.pax = Math.max(Number(snapshot.pax), snapshot.party.length);
        await bookingModal(r, snapshot.checkin, null, snapshot);
      }, () => bookingModal(r, snapshot.checkin, null, snapshot));
    }));
    $('#booking-form').on('submit', function (ev) { ev.preventDefault(); submit(this, async () => {
      const d = formData(this);
      if (!S.selectedGuest) throw new Error('Selecione o hóspede responsável.');
      const selected = bookingDraft().units;
      if (!selected.length) throw new Error('Selecione pelo menos uma cama ou um quarto.');
      const data = { checkin: d.checkin, checkout: d.checkout, pax: d.pax, source: d.source, status: d.status, discount_cents: cents(d.discount), notes: d.notes,
        guest_id: S.selectedGuest.id, guest_ids: S.party.map(g => g.id), units: selected };
      if (r) Object.assign(data, { id: r.id, version: r.version });
      const saved = await api('reservation.save', data);
      toast(r ? 'Reserva atualizada.' : 'Reserva criada.'); await detailModal(Number(saved.id)); await navigate(S.view, true);
    }); });
    await loadAvailability(draft?.units || r?.units || (unit ? [{ unit_id: unit }] : []));
  }
  function renderSelectedGuest() {
    const g = S.selectedGuest;
    $('#selected-guest').html(g ? `<div class="selected-guest"><div><strong>${esc(g.name)}</strong><br><small>${esc(g.document || 'Documento pendente')}</small></div><button class="icon-btn" type="button" id="change-main-guest" title="Trocar responsável" aria-label="Trocar responsável">${icon('edit')}</button></div>` : '');
    $('#change-main-guest').on('click', () => { S.selectedGuest = null; renderSelectedGuest(); $('#booking-guest-search').trigger('focus'); });
    $('#party-list').html(S.party.map(p => `<span class="party-item">${esc(p.name)} ${g && Number(p.id) === Number(g.id) ? '<small>responsável</small>' : `<button type="button" data-remove-guest="${p.id}" aria-label="Remover ${esc(p.name)}">${icon('close')}</button>`}</span>`).join(''));
    $('[data-remove-guest]').on('click', function () { S.party = S.party.filter(p => Number(p.id) !== Number(this.dataset.removeGuest)); renderSelectedGuest(); });
  }
  async function searchGuests(q) {
    if (!document.getElementById('booking-guest-search')) return;
    if (q.trim().length < 2) { $('#booking-guest-results').empty(); return; }
    const d = await api('guests', null, { q, page: 1 });
    if ($('#booking-guest-search').val() !== q) return;
    $('#booking-guest-results').html(`<div class="guest-search-results">${d.items.length ? d.items.map(g => `<button type="button" class="guest-result" data-id="${g.id}"><span>${esc(g.name)}</span><small>${esc(g.document || 'Sem documento')}</small></button>`).join('') : '<p class="form-note" style="padding:0 10px">Nenhum hóspede encontrado. Use Cadastrar.</p>'}</div>`);
    $('.guest-result').on('click', function () {
      const g = d.items.find(x => Number(x.id) === Number(this.dataset.id));
      if (!S.selectedGuest) S.selectedGuest = g;
      if (!S.party.some(p => Number(p.id) === Number(g.id))) S.party.push(g);
      const pax = $('#booking-form input[name=pax]'); if (Number(pax.val()) < S.party.length) pax.val(S.party.length);
      renderSelectedGuest(); $('#booking-guest-results').empty(); $('#booking-guest-search').val('');
    });
  }
  async function loadAvailability(initial = null) {
    const seq = ++availabilitySequence;
    const form = document.getElementById('booking-form'); if (!form) return;
    const values = formData(form); const nights = nightsBetween(values.checkin, values.checkout);
    if (!values.checkin || !values.checkout || nights < 1 || nights > 366) { $('#inventory-picker').html('<p class="form-note">Informe entrada e saída válidas para ver a disponibilidade.</p>'); updateBookingTotal(); return; }
    let previous = initial;
    if (!previous) {
      previous = $('#inventory-picker .inventory-option.selected').map((_, el) => ({ unit_id: Number(el.dataset.id), nightly_cents: cents($(el).find('.unit-price').val()) })).get();
    }
    const d = await api('availability', null, { checkin: values.checkin, checkout: values.checkout, exclude: S.editingReservation?.id || 0 });
    if (seq !== availabilitySequence || !document.getElementById('booking-form')) return;
    S.availability = d;
    $('#inventory-picker').html(d.length ? d.map(u => {
      const prior = previous.find(x => Number(x.unit_id) === Number(u.id)); const selected = Boolean(prior && u.available);
      const price = prior?.nightly_cents ?? u.rate_cents;
      return `<label class="inventory-option ${selected ? 'selected' : ''} ${u.available ? '' : 'unavailable'}" data-id="${u.id}" title="${esc(u.unavailable_reason || roomTypes[u.room_type])}"><input type="checkbox" ${selected ? 'checked' : ''} ${u.available ? '' : 'disabled'} aria-label="Selecionar ${esc(u.room_name)} ${esc(u.code)}"><span class="inventory-info"><strong>${esc(u.room_name)} · ${esc(u.code)}</strong><small>${esc(roomTypes[u.room_type])} · ${u.capacity} pessoa(s)${u.available ? '' : ' · Indisponível'}</small></span><input class="unit-price" type="text" inputmode="decimal" value="${moneyInput(price)}" aria-label="Diária de ${esc(u.room_name)} ${esc(u.code)}" ${selected ? '' : 'disabled'}></label>`;
    }).join('') : '<p class="form-note">Cadastre as acomodações nas configurações antes de criar reservas.</p>');
    $('#inventory-picker input[type=checkbox]').on('change', function () { const p = $(this).closest('.inventory-option'); p.toggleClass('selected', this.checked); p.find('.unit-price').prop('disabled', !this.checked); updateBookingTotal(); });
    $('#inventory-picker .unit-price').on('input', updateBookingTotal).on('click', ev => ev.stopPropagation());
    updateBookingTotal();
  }
  function updateBookingTotal() {
    const form = document.getElementById('booking-form'); if (!form) return;
    const d = formData(form); const n = nightsBetween(d.checkin, d.checkout);
    const selected = $('#inventory-picker .inventory-option.selected');
    $('#booking-nights').text(`${n > 0 ? n : 0} noite(s) · ${selected.length} acomodação(ões)`);
    try {
      const sum = selected.toArray().reduce((a, el) => a + cents($(el).find('.unit-price').val()), 0);
      $('#booking-total').text(money(sum * Math.max(0, n) - cents(d.discount || '0')));
    } catch { $('#booking-total').text('Conferir valores'); }
  }
  async function detailModal(id) {
    const r = await api('reservation', null, { id }); S.currentReservation = r;
    const active = ['pending', 'confirmed', 'in_house'].includes(r.status);
    const mayRefund = !['checked_out'].includes(r.status) && Number(r.paid_cents) > 0;
    const canReview = r.status !== 'pending' || !Number(r.public_owner_id) || Number(r.public_owner_id) === Number(S.user.id);
    const actionButtons = [
      r.status === 'pending' && canReview ? `<button class="btn btn-primary reservation-transition" data-target="confirmed">${icon('check')} Confirmar reserva</button>` : '',
      r.status === 'confirmed' ? `<button class="btn btn-primary reservation-transition" data-target="in_house">${icon('login')} Fazer check-in</button>` : '',
      r.status === 'in_house' ? `<button class="btn btn-primary reservation-transition" data-target="checked_out">${icon('logout')} Concluir checkout</button>` : '',
      active && canReview ? `<button class="btn" id="edit-booking">${icon('edit')} Editar / prorrogar</button>` : '',
      `<a class="btn" href="print.php?id=${r.id}" target="_blank" rel="noopener">${icon('print')} Ficha / conta</a>`,
      r.guest_phone ? '<button class="btn" id="share-whatsapp">' + icon('whatsapp') + ' WhatsApp</button>' : '',
      canReview && ['pending', 'confirmed'].includes(r.status) ? '<button class="btn btn-danger reservation-transition" data-target="cancelled">Cancelar reserva</button>' : '',
      canReview && ['pending', 'confirmed'].includes(r.status) && r.checkin <= S.today ? '<button class="btn reservation-transition" data-target="no_show">Não compareceu</button>' : ''
    ].join('');
    const lines = [
      ...r.units.map(u => `<div class="account-line"><div>${esc(u.room_name)} · ${esc(u.code)}<br><small>${u.nights} noite(s) × ${money(u.nightly_cents)}</small></div><strong>${money(Number(u.nightly_cents) * Number(u.nights))}</strong></div>`),
      ...r.charges.map(c => `<div class="account-line"><span>${esc(c.description)}</span><strong>${money(c.amount_cents)}</strong></div>`),
      Number(r.discount_cents) ? `<div class="account-line"><span>Desconto</span><strong class="amount-positive">− ${money(r.discount_cents)}</strong></div>` : ''
    ].join('');
    const payments = r.payments.length ? r.payments.map(p => `<div class="account-line"><div>${p.kind === 'refund' ? 'Devolução' : 'Recebimento'} · ${esc(methods[p.method])}<br><small>${utcDate(p.paid_at)} · ${esc(p.operator)} ${p.note ? '· ' + esc(p.note) : ''}</small></div><strong class="${p.kind === 'refund' ? 'amount-negative' : 'amount-positive'}">${p.kind === 'refund' ? '−' : '+'} ${money(p.amount_cents)}</strong></div>`).join('') : '<p class="form-note">Nenhum pagamento registrado.</p>';
    modal('Detalhes da reserva', `<div class="detail-top"><div><h3>${esc(r.guest_name)}</h3><p>${esc(r.code)} · ${r.pax} hóspede(s) · ${esc(sources[r.source])}</p></div>${badge(r.status)}</div><dl class="detail-info"><div><dt>ENTRADA</dt><dd>${fullDate(r.checkin)} · ${esc(S.settings.checkin_time)}</dd></div><div><dt>SAÍDA</dt><dd>${fullDate(r.checkout)} · ${esc(S.settings.checkout_time)}</dd></div><div><dt>CONTATO</dt><dd>${esc(r.guest_phone || r.guest_email || 'Não informado')}</dd></div><div><dt>HÓSPEDES VINCULADOS</dt><dd>${r.guests.map(g => esc(g.name)).join(', ')}</dd></div>${r.notes ? `<div><dt>OBSERVAÇÕES</dt><dd>${esc(r.notes)}</dd></div>` : ''}</dl><div class="detail-actions">${actionButtons}</div>${['cancelled', 'no_show'].includes(r.status) ? '<p class="notice">Reserva encerrada sem estadia. Os valores originais permanecem no histórico; confira eventuais devoluções.</p>' : ''}<div class="account-summary"><div><span>TOTAL DA CONTA</span><strong>${money(r.total_cents)}</strong></div><div><span>RECEBIDO LÍQUIDO</span><strong>${money(r.paid_cents)}</strong></div><div class="balance"><span>${Number(r.balance_cents) < 0 ? 'CRÉDITO DO HÓSPEDE' : 'SALDO'}</span><strong>${money(Math.abs(Number(r.balance_cents)))}</strong></div></div><div class="section-label">Diárias e consumos</div><div class="account-lines">${lines}</div><div class="section-label">Pagamentos e devoluções</div><div class="account-lines">${payments}</div>${active || mayRefund ? `<div class="detail-forms">${active ? `<form id="charge-form" class="mini-form"><h4>Adicionar consumo / serviço</h4><label>Descrição<input name="description" placeholder="Lavanderia, bebida, passeio…" required maxlength="180"></label><label>Valor (R$)<input name="amount" inputmode="decimal" placeholder="0,00" required></label><p class="form-error" hidden></p><button class="btn" type="submit">Adicionar à conta</button></form>` : ''}<form id="payment-form" class="mini-form"><h4>${active ? 'Registrar pagamento' : 'Registrar devolução'}</h4><label>Operação<select name="kind">${active ? '<option value="receive">Receber pagamento</option>' : ''}${mayRefund ? '<option value="refund">Devolver ao hóspede</option>' : ''}</select></label><label>Valor (R$)<input name="amount" inputmode="decimal" value="${moneyInput(active ? Math.max(0, Number(r.balance_cents)) : Number(r.paid_cents))}" required></label><label>Forma<select name="method">${options(methods, 'pix')}</select></label><label>Observação<input name="note" maxlength="180" placeholder="Referência do comprovante (opcional)"></label><p class="form-error" hidden></p><button class="btn btn-primary" type="submit">Salvar lançamento</button></form></div>` : ''}<p class="form-note">A ficha e a conta são documentos internos. Para emitir documento fiscal, use o procedimento fiscal do hostel.</p>`, 'ESTADIA E CONTA', 'wide');
    $('#edit-booking').on('click', () => run(() => bookingModal(r)));
    $('.reservation-transition').on('click', function () {
      const target = this.dataset.target;
      const labels = { confirmed: ['Confirmar a reserva?', 'A reserva passará a confirmada.'], in_house: ['Fazer check-in?', 'Todos os hóspedes devem estar vinculados. As acomodações precisam estar prontas.'], checked_out: ['Concluir o checkout?', 'A conta precisa estar quitada. As camas irão para a fila de limpeza.'], cancelled: ['Cancelar a reserva?', 'As acomodações serão liberadas. Os pagamentos ficam no histórico para conferência e eventual devolução.'], no_show: ['Registrar não comparecimento?', 'A reserva será encerrada e as acomodações liberadas.'] };
      confirmModal(labels[target][0], labels[target][1], async () => {
        const saved = await api('reservation.status', { id: r.id, version: r.version, target });
        toast('Status da reserva atualizado.'); await detailModal(Number(saved.id)); await navigate(S.view, true);
      }, ['cancelled', 'no_show'].includes(target));
      $('#confirm-cancel').off('click').on('click', () => run(() => detailModal(Number(r.id))));
    });
    $('#charge-form').on('submit', function (ev) { ev.preventDefault(); submit(this, async () => { const d = formData(this); await api('charge.add', { reservation_id: r.id, description: d.description, amount_cents: cents(d.amount) }); toast('Consumo adicionado.'); await detailModal(Number(r.id)); await navigate(S.view, true); }); });
    const key = newId();
    $('#payment-form').on('submit', function (ev) { ev.preventDefault(); submit(this, async () => { const d = formData(this); await api('payment.add', { reservation_id: r.id, kind: d.kind, amount_cents: cents(d.amount), method: d.method, note: d.note, idempotency_key: key }); toast('Lançamento registrado.'); await detailModal(Number(r.id)); await navigate(S.view, true); }); });
    $('#payment-form select[name=kind]').on('change', function () { $('#payment-form input[name=amount]').val(moneyInput(this.value === 'refund' ? Number(r.paid_cents) : Math.max(0, Number(r.balance_cents)))); });
    $('#share-whatsapp').on('click', () => shareWhatsApp(r));
  }
  function newId() { const a = new Uint8Array(20); crypto.getRandomValues(a); return Array.from(a, n => n.toString(16).padStart(2, '0')).join(''); }
  function shareWhatsApp(r) {
    let phone = String(r.guest_phone).replace(/\D/g, '');
    if (phone.length === 10 || phone.length === 11) phone = '55' + phone;
    if (phone.length < 10 || phone.length > 15) { toast('Confira o telefone do hóspede antes de abrir o WhatsApp.', true); return; }
    const text = `Olá, ${r.guest_name}! Aqui é do ${S.settings.hostel_name}.\n\nReserva: ${r.code}\nSituação: ${statusNames[r.status]}\nEntrada: ${fullDate(r.checkin)}, a partir das ${S.settings.checkin_time}\nSaída: ${fullDate(r.checkout)}, até ${S.settings.checkout_time}\nAcomodação: ${r.unit_names}\nHóspedes: ${r.pax}\nTotal: ${money(r.total_cents)}\nSaldo: ${money(r.balance_cents)}\n\n${S.settings.address}\nEstamos à disposição!`;
    window.open(`https://wa.me/${phone}?text=${encodeURIComponent(text)}`, '_blank', 'noopener,noreferrer');
  }
  function noteModal(u) {
    modal('Observação da limpeza', `<form id="note-form" class="form-stack"><label>${esc(u.room_name)} · ${esc(u.code)}<textarea name="note" maxlength="255" rows="3">${esc(u.cleaning_note)}</textarea></label><p class="form-error" hidden></p><div class="form-actions"><button type="submit" class="btn btn-primary">Salvar observação</button></div></form>`, 'CUIDADO COM A ACOMODAÇÃO', 'narrow');
    $('#note-form').on('submit', function (ev) { ev.preventDefault(); submit(this, async () => { await api('unit.cleaning', { id: u.id, status: u.cleaning_status, note: formData(this).note }); closeModal(); toast('Observação salva.'); await navigate(); }); });
  }
  function roomModal() {
    modal('Cadastrar quarto', `<form id="room-form"><div class="form-grid">${field('name', 'Nome do quarto / dormitório', '', 'placeholder="Ex.: Dormitório 01" required maxlength="100"', true)}${select('type', 'Tipo de acomodação', roomTypes, 'dorm_mixed')}${field('floor', 'Pavimento / localização', '', 'placeholder="Ex.: Térreo" maxlength="60"')}${field('quantity', 'Quantidade de camas', '6', 'type="number" min="1" max="40" required')}${field('capacity', 'Capacidade do quarto privativo', '2', 'type="number" min="1" max="20"')}${field('rate', 'Diária padrão (R$)', '85,00', 'inputmode="decimal" required')}${field('notes', 'Observações', '', 'maxlength="255"')}</div><p class="form-note">Dormitórios são vendidos cama a cama. Quartos privativos são vendidos inteiros, com a capacidade informada. Os nomes e valores acima são exemplos; use os dados reais do hostel.</p><p class="form-error" hidden></p><div class="form-actions"><button type="submit" class="btn btn-primary">Cadastrar acomodações</button></div></form>`, 'ESTRUTURA DO HOSTEL');
    function toggle() { const priv = $('#room-form select[name=type]').val() === 'private'; $('#room-form input[name=quantity]').prop('disabled', priv).closest('label').prop('hidden', priv); $('#room-form input[name=capacity]').prop('disabled', !priv).closest('label').prop('hidden', !priv); }
    $('#room-form select[name=type]').on('change', toggle); toggle();
    $('#room-form').on('submit', function (ev) { ev.preventDefault(); submit(this, async () => { const d = formData(this); d.rate_cents = cents(d.rate); await api('room.create', d); closeModal(); toast('Quarto e acomodações cadastrados.'); await navigate(); }); });
  }
  function editRoomModal(room) {
    if (!room) return;
    modal('Editar quarto / dormitório', `<form id="edit-room-form"><div class="form-grid">${field('name','Nome do quarto / dormitório',room.name,'required maxlength="100" autocomplete="off"',true)}${field('floor','Pavimento / localização',room.floor,'maxlength="60" placeholder="Ex.: Térreo ou 1º andar"')}${select('type','Tipo de acomodação',roomTypes,room.type,'required')}<label class="full">Observações<textarea name="notes" rows="3" maxlength="255">${esc(room.notes || '')}</textarea></label></div><p class="form-note">As camas, diárias e reservas permanecem vinculadas ao mesmo quarto. Dormitórios mistos, femininos e masculinos podem ser alterados entre si.</p><p class="form-note" id="room-type-note" hidden></p><p class="form-error" hidden></p><div class="form-actions"><button type="button" class="btn" id="cancel-edit-room">Cancelar</button><button type="submit" class="btn btn-primary">Salvar quarto</button></div></form>`, 'ACOMODAÇÕES');
    const note=()=>{
      const cross=(room.type==='private')!==($('#edit-room-form select[name=type]').val()==='private');
      $('#room-type-note').prop('hidden',!cross).text(Number(room.unit_count)!==1 ? 'Este quarto possui várias unidades. A conversão entre dormitório e privativo exige reorganizar as camas e não pode ser feita neste formulário.' : 'A conversão só é permitida com capacidade de uma pessoa e sem reserva aberta. Camas e capacidade não serão alteradas.');
    };
    $('#edit-room-form select[name=type]').on('change',note);note();
    $('#cancel-edit-room').on('click',closeModal);
    $('#edit-room-form').on('submit', function(ev) { ev.preventDefault(); submit(this,async () => { await api('room.update',{id:room.id,...formData(this)}); closeModal(); toast('Dados do quarto atualizados.'); await navigate('settings'); }); });
  }
  function addBedsModal(room) {
    if (!room) return;
    modal('Adicionar camas', `<form id="add-beds-form"><p class="form-note">${esc(room.name)} · ${room.unit_count} camas cadastradas. As novas camas terão capacidade de um hóspede cada.</p><div class="form-grid">${field('quantity','Qtde.','1','type="number" min="1" max="40" required')}${field('rate','Diária das novas camas (R$)','','inputmode="decimal" required placeholder="Informe o valor"')}</div><p class="form-note">As camas existentes, suas diárias e reservas serão preservadas. Com diária zero, as novas camas ficam fora da reserva online até configurar um valor.</p><p class="form-error" hidden></p><div class="form-actions"><button type="button" class="btn" id="cancel-add-beds">Cancelar</button><button type="submit" class="btn btn-primary">Adicionar camas</button></div></form>`, 'ACOMODAÇÕES', 'narrow');
    $('#cancel-add-beds').on('click', closeModal);
    $('#add-beds-form').on('submit', function(ev) { ev.preventDefault(); submit(this, async () => { const d=formData(this); const result=await api('room.addBeds',{room_id:room.id,quantity:d.quantity,rate_cents:cents(d.rate)}); closeModal(); toast(`${result.added} cama(s) adicionada(s).`); await navigate('settings'); }); });
  }
  function unitModal(u) {
    modal('Ajustar acomodação', `<form id="unit-form"><p class="form-note">${esc(u.room_name)} · ${esc(u.code)} · capacidade ${u.capacity}</p><div class="form-grid">${field('rate', 'Diária padrão (R$)', moneyInput(u.rate_cents), 'inputmode="decimal" required')}${select('active', 'Situação', { '1': 'Ativa para reservas', '0': 'Desativada' }, String(u.active))}</div><p class="form-note">A diária padrão vale para novas reservas. Valores de reservas já criadas permanecem na conta. Para desativar, transfira ou encerre as reservas abertas primeiro.</p><p class="form-error" hidden></p><div class="form-actions"><button class="btn btn-primary" type="submit">Salvar acomodação</button></div></form>`, 'ACOMODAÇÃO', 'narrow');
    $('#unit-form').on('submit', function (ev) { ev.preventDefault(); submit(this, async () => { const d = formData(this); await api('unit.save', { id: u.id, rate_cents: cents(d.rate), active: d.active }); closeModal(); toast('Acomodação atualizada.'); await navigate(); }); });
  }
  async function blockModal() {
    const units = await api('units'); const active = units.filter(u => Number(u.active));
    if (!active.length) throw new Error('Cadastre as acomodações antes de bloquear.');
    modal('Bloquear acomodação', `<form id="block-form"><div class="form-grid"><label class="full">Cama / quarto<select name="unit_id">${active.map(u => `<option value="${u.id}">${esc(u.room_name)} · ${esc(u.code)}</option>`).join('')}</select></label>${field('start_date', 'A partir de', S.today, 'type="date" required')}${field('end_date', 'Liberar em', addDays(S.today, 1), 'type="date" required')}${field('reason', 'Motivo', '', 'placeholder="Ex.: Manutenção, pintura ou uso interno" required maxlength="180"', true)}</div><p class="form-note">O dia da liberação fica disponível para uma nova reserva. Não é possível bloquear um período com reservas ativas.</p><p class="form-error" hidden></p><div class="form-actions"><button type="submit" class="btn btn-primary">Criar bloqueio</button></div></form>`, 'DISPONIBILIDADE');
    $('#block-form').on('submit', function (ev) { ev.preventDefault(); submit(this, async () => { await api('block.create', formData(this)); closeModal(); toast('Acomodação bloqueada.'); await navigate(); }); });
  }
  function expenseModal() {
    modal('Registrar despesa', `<form id="expense-form"><div class="form-grid">${field('description', 'Descrição', '', 'required maxlength="180" placeholder="Ex.: Compra de material de limpeza"', true)}${select('category', 'Categoria', categories, 'limpeza')}${field('amount', 'Valor pago (R$)', '', 'inputmode="decimal" placeholder="0,00" required')}${select('method', 'Forma de pagamento', methods, 'pix')}${field('paid_on', 'Data do pagamento', S.today, 'type="date" required')}</div><p class="form-error" hidden></p><div class="form-actions"><button type="submit" class="btn btn-primary">Registrar despesa</button></div></form>`, 'SAÍDA DO CAIXA');
    $('#expense-form').on('submit', function (ev) { ev.preventDefault(); submit(this, async () => { const d = formData(this); d.amount_cents = cents(d.amount); await api('expense.add', d); closeModal(); toast('Despesa registrada.'); await navigate(); }); });
  }
  function userModal(u = {}) {
    modal(u.id ? 'Editar acesso' : 'Novo acesso', `<form id="user-form"><div class="form-grid">${field('name', 'Nome', u.name, 'required maxlength="120"', true)}${field('email', 'E-mail de acesso', u.email, 'type="email" required maxlength="190"', true)}${select('role', 'Perfil', roles, u.role || 'recepcao')}${select('active', 'Situação', { '1': 'Ativo', '0': 'Desativado' }, String(u.active ?? 1))}${field('password', u.id ? 'Nova senha provisória (opcional)' : 'Senha provisória', '', `type="password" autocomplete="new-password" minlength="12" maxlength="72" ${u.id ? '' : 'required'}`, true)}</div><p class="form-note">Use pelo menos 12 caracteres. A pessoa deverá definir uma nova senha no primeiro acesso. Deixe a senha vazia para manter a atual.</p><p class="form-error" hidden></p><div class="form-actions"><button type="submit" class="btn btn-primary">Salvar acesso</button></div></form>`, 'EQUIPE DO HOSTEL');
    $('#user-form').on('submit', function (ev) { ev.preventDefault(); submit(this, async () => { const d = formData(this); if (u.id) d.id = u.id; await api('user.save', d); closeModal(); toast('Acesso salvo.'); await navigate(); }); });
  }
  function passwordModal(required = false) {
    modal(required ? 'Defina sua nova senha' : 'Trocar senha', `<form id="password-form" class="form-stack"><p class="form-note">${required ? 'Seu acesso foi criado com uma senha provisória. Escolha uma senha pessoal para continuar.' : 'A nova senha encerra os outros acessos abertos com sua conta.'}</p><label>Senha atual<input type="password" name="current_password" autocomplete="current-password" required maxlength="72"></label><label>Nova senha<input type="password" name="new_password" autocomplete="new-password" required minlength="12" maxlength="72"></label><label>Confirmar nova senha<input type="password" name="confirmation" autocomplete="new-password" required minlength="12" maxlength="72"></label><p class="form-note">Use pelo menos 12 caracteres.</p><p class="form-error" hidden></p><div class="form-actions"><button type="button" class="btn" data-logout>${icon("logout")} Sair</button><button type="submit" class="btn btn-primary">Salvar nova senha</button></div></form>`, 'SEU ACESSO', 'narrow');
    $('#modal-close').prop('hidden', required);
    $('#modal').off('cancel.password').on('cancel.password', ev => { if (required) ev.preventDefault(); });
    $('#password-form').on('submit', function (ev) { ev.preventDefault(); submit(this, async () => { const d = formData(this); if (d.new_password !== d.confirmation) throw new Error('A confirmação não confere com a nova senha.'); await api('password', d); S.user.must_change_password = 0; $('#modal-close').prop('hidden', false); $('#modal').off('cancel.password'); closeModal(); toast('Senha alterada.'); await enterApp(); }); });
  }
  $(async function () {
    fillIcons();
    $(document).ajaxStart(() => $('body').addClass('is-busy')).ajaxStop(() => $('body').removeClass('is-busy'));
    $('#modal-close').on('click', closeModal);
    $('#modal').on('close', () => { availabilitySequence++; clearTimeout(guestSearchTimer); $('#modal-close').prop('hidden', false); });
    $('#menu-toggle').on('click', () => { const open = $('#sidebar').toggleClass('open').hasClass('open'); $('#sidebar-backdrop').prop('hidden', !open); $('#menu-toggle').attr('aria-expanded', String(open)); });
    $('#sidebar-backdrop').on('click', hideMenu);
    $('#main-nav a,.settings-link,.sidebar-brand').on('click', function (ev) { ev.preventDefault(); navigate(this.getAttribute('href').slice(1)); });
    $(window).on('hashchange', () => { if (S.user) navigate(location.hash.slice(1)); });
    $('#new-reservation-top').on('click', () => run(() => bookingModal()));
    $('#refresh-button').on('click', () => navigate());
    $('.password-toggle').on('click', function () { const input = $('#login-form input[name=password]'); const shown = input.attr('type') === 'text'; input.attr('type', shown ? 'password' : 'text'); $(this).text(shown ? 'Ver' : 'Ocultar').attr('aria-label', shown ? 'Mostrar senha' : 'Ocultar senha'); });
    $('#login-form').on('submit', function (ev) { ev.preventDefault(); submit(this, async () => { const d = await api('login', formData(this)); S.csrf = d.csrf; S.user = d.user; this.reset(); await enterApp(); }); });
    $(document).on('click', '[data-logout]', () => run(logout));
    $('#account-button').on('click', () => {
      modal('Minha conta', `<p class="muted">${esc(S.user.name)}</p><p class="form-note">${esc(S.user.email)} · ${esc(roles[S.user.role])}</p><div class="form-actions"><button class="btn" id="change-password">Trocar senha</button><button class="btn btn-danger" id="logout" data-logout>${icon('logout')} Sair</button></div>`, 'ACESSO AO HOSTEL', 'narrow');
      $('#change-password').on('click', () => passwordModal());

    });
    try {
      const d = await api('session'); S.csrf = d.csrf; S.user = d.user;
      if (d.user) await enterApp(); else showLogin();
    } catch (e) { showLogin(); $('#login-error').text(e.message).prop('hidden', false); }
    // Poll only visible, idle panels. Editing forms retain their values and versions.
    setInterval(() => {
      if (!S.user || document.hidden || document.getElementById('modal').open || Number(S.user.must_change_password) || $('body').hasClass('is-busy')) return;
      if (['dashboard', 'calendar', 'housekeeping', 'publicrequests'].includes(S.view)) navigate(S.view, true);
      if (Number(S.publicBooking?.owner_id) === Number(S.user.id)) run(async () => {
        const d = await api('public.count'); $('#public-requests-badge').text(d.count).prop('hidden', !d.count);
      });
    }, 60000);
  });
})();
