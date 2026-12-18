/* Hostel Barra 163 · reserva pública com confirmação do responsável · v1 */
(() => {
  'use strict';
  const S = { csrf:'', key:'', owner:'Fernando', options:[], selected:null, loading:false, sent:false };
  const esc = v => String(v ?? '').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
  const money = v => new Intl.NumberFormat('pt-BR',{style:'currency',currency:'BRL'}).format(Number(v)/100);
  const date = v => new Date(v+'T12:00:00').toLocaleDateString('pt-BR');
  const addDay = v => { const d = new Date(v+'T12:00:00'); d.setDate(d.getDate()+1); return `${d.getFullYear()}-${String(d.getMonth()+1).padStart(2,'0')}-${String(d.getDate()).padStart(2,'0')}`; };
  async function api(route,data=null,params={}) {
    const result = await $.ajax({url:'public-booking.php?'+new URLSearchParams({r:route,...params}),method:data===null?'GET':'POST',dataType:'json',timeout:20000,cache:false,contentType:data===null?undefined:'application/json; charset=utf-8',headers:data===null?{}:{'X-CSRF-Token':S.csrf},data:data===null?undefined:JSON.stringify(data)});
    if (!result.ok) throw new Error(result.message || 'Não foi possível concluir.');
    return result.data;
  }
  function error(e) {
    const message = e.responseJSON?.message || e.message || 'A conexão demorou. Tente novamente com os mesmos dados; o reenvio não duplica sua solicitação.';
    $('#booking-error').text(message).prop('hidden',false).attr('tabindex','-1').trigger('focus');
    document.getElementById('booking-error').scrollIntoView({block:'center',behavior:'auto'});
  }
  function clearOptions() { S.options=[];S.selected=null;$('#accommodation-options,#contact-fields').prop('hidden',true);$('#availability-options,#booking-summary,#availability-message').empty();$('#availability-message').removeClass('lp-unavailable').attr('role','status'); }
  function summary() {
    const o = S.selected; if (!o) return;
    const pax = Number($('#public-pax').val());
    $('#booking-summary').html(`<div><span>Total da hospedagem</span><small>${S.nights} ${S.nights===1?'noite':'noites'} · ${pax} ${pax===1?'hóspede':'hóspedes'}</small></div><strong>${esc(money(o.total_cents))}</strong>`);
    $('#contact-fields').prop('hidden',false);$('#send-request').prop('disabled',false);
  }
  async function session(initial=false) {
    const d = await api('session');S.csrf=d.csrf;S.key=d.submission_key;S.owner=d.owner_name || 'Fernando';
    $('#public-checkin,#public-checkout').attr({min:d.today,max:d.max_date});
    if (initial) { $('#public-checkin').val(d.today);$('#public-checkout').val(addDay(d.today)); }
    if (d.receipt) receipt(d.receipt,false);
  }
  async function availability() {
    if (S.loading || S.sent) return;
    const a = document.getElementById('public-checkin'), b = document.getElementById('public-checkout');
    if (!a.reportValidity() || !b.reportValidity()) return;
    if (b.value <= a.value) { error(new Error('A saída deve ocorrer após a entrada.'));return; }
    S.loading=true;$('#booking-error').prop('hidden',true);$('#check-availability').prop('disabled',true).text('Consultando suas datas…');
    try {
      const d = await api('availability',null,{checkin:a.value,checkout:b.value,pax:$('#public-pax').val()});
      S.options=d.options;S.nights=d.nights;S.selected=null;
      $('#accommodation-options').prop('hidden',false);$('#contact-fields').prop('hidden',true);
      $('#availability-options').html(d.options.map((o,i)=>`<label class="lp-accommodation"><input type="radio" name="type" value="${esc(o.type)}" required ${i===0?'checked':''}><span><strong>${esc(o.label)}</strong><small>${o.units} ${o.type==='private'?'quarto privativo':o.units===1?'cama':'camas'} · ${d.nights} ${d.nights===1?'noite':'noites'}</small></span><span class="lp-option-price"><strong>${esc(money(o.total_cents))}</strong><small>Total para ${d.pax} ${d.pax===1?'hóspede':'hóspedes'}</small></span></label>`).join(''));
      const notice = $('#availability-message');
      notice.toggleClass('lp-unavailable', !d.options.length).attr('role', d.options.length ? 'status' : 'alert');
      if (d.options.length) notice.text('Valores para o período escolhido. Pedido sujeito à confirmação do hostel.');
      else {
        notice.html(`<strong>Não há acomodação disponível para esse período e quantidade de hóspedes.</strong><p>Entrada: ${esc(date(a.value))} · Saída: ${esc(date(b.value))} · ${esc(d.pax)} ${d.pax===1?'hóspede':'hóspedes'}</p><p>Seu pedido não foi enviado. Escolha outras datas ou fale com o hostel para consultar opções.</p><button type="button" class="lp-change-dates">Escolher outras datas</button>`);
        notice.find('button').on('click', () => { document.getElementById('public-checkin').focus(); });
        notice.trigger('focus'); document.getElementById('availability-message').scrollIntoView({block:'center',behavior:'auto'});
      }
      if (d.options.length) { S.selected=d.options[0];summary(); }
    } catch(e) { clearOptions();error(e); }
    finally { S.loading=false;$('#check-availability').prop('disabled',false).html('Consultar disponibilidade <span aria-hidden="true">→</span>'); }
  }
  function receipt(r,focus=true) {
    S.sent=true;$('#public-reservation').prop('hidden',true);$('#booking-error').prop('hidden',true);$('#booking-success').prop('hidden',false);
    const labels={pending:'Pendente',confirmed:'Confirmada',in_house:'Hospedagem iniciada',checked_out:'Estadia encerrada',cancelled:'Cancelada',no_show:'Não comparecimento'};
    $('#receipt-status').text(r.status==='pending'?'SOLICITAÇÃO RECEBIDA':labels[r.status] || 'SOLICITAÇÃO REGISTRADA');
    $('#receipt-message').text(r.status==='pending'?`Seu pedido está pendente, aguardando a análise de ${S.owner}.`:`Situação atual: ${labels[r.status] || r.status}. Consulte o hostel para conferir os detalhes da sua estadia.`);
    $('#receipt-details').html(`<div><dt>Seu código</dt><dd>${esc(r.code)}</dd></div><div><dt>Situação</dt><dd>${esc(labels[r.status] || r.status)}</dd></div><div><dt>Entrada / Saída</dt><dd>${esc(date(r.checkin))} → ${esc(date(r.checkout))}</dd></div><div><dt>Hóspedes</dt><dd>${esc(r.pax)}</dd></div><div><dt>Total da hospedagem</dt><dd>${esc(money(r.total_cents))}</dd></div>`);
    if (focus) { $('#booking-success').trigger('focus');document.getElementById('booking-success').scrollIntoView({block:'center',behavior:'auto'}); }
  }
  $(async()=>{
    if (!matchMedia('(prefers-reduced-motion: reduce)').matches && 'IntersectionObserver' in window) {
      document.body.classList.add('lp-motion');const io=new IntersectionObserver(entries=>entries.forEach(e=>{if(e.isIntersecting){e.target.classList.add('lp-visible');io.unobserve(e.target)}}),{threshold:.08});document.querySelectorAll('.lp-reveal').forEach(e=>io.observe(e));
    }
    $('#public-responsible-name,#public-responsible-phone').on('input',function(){this.setCustomValidity('');});
    $('#check-availability').on('click',availability);
    $('#public-checkin').on('change',function(){const next=addDay(this.value);if($('#public-checkout').val()<=this.value)$('#public-checkout').val(next);$('#public-checkout').attr('min',next);clearOptions();});
    $('#public-checkout,#public-pax').on('change',clearOptions);
    $('#availability-options').on('change','input[type=radio]',function(){S.selected=S.options.find(o=>o.type===this.value);summary();});
    $('#public-reservation').on('submit',async function(ev){
      ev.preventDefault();if(S.loading||S.sent)return;
      if(!S.selected){error(new Error('Consulte a disponibilidade antes de enviar.'));return;}
      const responsible = document.getElementById('public-responsible-name');
      const telephone = document.getElementById('public-responsible-phone');
      responsible.value = responsible.value.trim();
      responsible.setCustomValidity(responsible.value.length < 3 ? 'Informe o nome completo do hóspede responsável pela reserva.' : '');
      const digits = telephone.value.replace(/\D/g,'');
      telephone.setCustomValidity(digits.length < 10 || digits.length > 15 ? 'Informe um telefone válido com DDD ou código do país.' : '');
      if(!this.reportValidity())return;
      const data=Object.fromEntries(new FormData(this).entries());Object.assign(data,{submission_key:S.key,type:S.selected.type,total_cents:S.selected.total_cents});
      S.loading=true;$('#send-request').prop('disabled',true).text('Enviando sua solicitação…');$('#booking-error').prop('hidden',true);
      try{receipt(await api('request',data));}
      catch(e){if(e.status===419){try{await session(false);}catch(_){} }error(e);if(e.status===409)clearOptions();}
      finally{S.loading=false;$('#send-request').prop('disabled',false).html('Enviar solicitação <span aria-hidden="true">→</span>');}
    });
    $('#new-public-request').on('click',async function(){
      $(this).prop('disabled',true);
      try{const d=await api('new',{});S.key=d.submission_key;S.sent=false;document.getElementById('public-reservation').reset();clearOptions();$('#booking-success').prop('hidden',true);$('#public-reservation').prop('hidden',false);await session(true);$('#public-checkin').trigger('focus');}
      catch(e){error(e);}finally{$(this).prop('disabled',false);}
    });
    $('#check-availability').prop('disabled',true);
    try{await session(true);}catch(e){error(e);}finally{$('#check-availability').prop('disabled',false);}
  });
})();
