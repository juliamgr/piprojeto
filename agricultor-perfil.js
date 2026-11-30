(() => {
  'use strict';
  const root = document.getElementById('farm-coverage');
  if (!root) return;
  const city = document.getElementById('farm-city');
  const items = [...root.querySelectorAll('.agro-city-option')];
  const boxes = items.map(item => item.querySelector('input'));
  const groups = [...root.querySelectorAll('.agro-coverage-group')];
  const search = document.getElementById('coverage-search');
  const region = document.getElementById('coverage-region');
  const count = document.getElementById('coverage-count');
  const add = document.getElementById('coverage-add');
  const clear = document.getElementById('coverage-clear');
  const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
  const selected = () => boxes.filter(b => b.checked).length;
  const limit = 35;
  let oldHome = '';
  function refresh(message = '') {
    const home = city.value;
    const homeBox = boxes.find(b => b.value === home);
    // Previous origin stays selected; user can uncheck it after changing origin.
    boxes.forEach(b => {
      const isHome = b === homeBox;
      b.disabled = isHome;
      if (isHome) b.checked = true;
      b.closest('label').classList.toggle('is-home', isHome);
      b.closest('label').querySelector('.agro-home-tag').hidden = !isHome;
    });
    if (oldHome !== home && selected() > limit && homeBox) {
      // Do not silently remove another municipality. Ask the user to adjust.
      message = 'Remova um município para respeitar o limite de 35.';
    }
    oldHome = home;
    const opt = city.selectedOptions[0];
    document.getElementById('farm-region').textContent = opt?.dataset.region ? `Região: ${opt.dataset.region}` : '';
    count.textContent = `${selected()} de ${limit} municípios selecionados${message ? ' • ' + message : ''}`;
    city.setCustomValidity(selected() > limit ? 'Selecione até 35 municípios, incluindo a origem.' : '');
    const visible = boxes.filter(b => !b.closest('label').hidden && !b.closest('section').hidden && !b.disabled);
    add.disabled = selected() >= limit || !visible.some(b => !b.checked);
    clear.disabled = !boxes.some(b => b.checked && !b.disabled);
  }
  function filter() {
    const term = normalize(search.value);
    let visible = 0;
    groups.forEach(group => {
      let n = 0;
      group.querySelectorAll('.agro-city-option').forEach(item => {
        item.hidden = (region.value !== '' && group.dataset.region !== region.value) || !normalize(item.dataset.name).includes(term);
        if (!item.hidden) n++;
      });
      group.hidden = n === 0;
      visible += n;
    });
    document.getElementById('coverage-empty').hidden = visible > 0;
    refresh();
  }
  document.getElementById('coverage-tools').hidden = false;
  search.addEventListener('input', filter);
  region.addEventListener('change', filter);
  city.addEventListener('change', () => refresh());
  boxes.forEach(b => b.addEventListener('change', () => {
    if (b.checked && selected() > limit) { b.checked = false; refresh('Limite atingido.'); }
    else refresh();
  }));
  add.addEventListener('click', () => {
    const visible = boxes.filter(b => !b.disabled && !b.checked && !b.closest('label').hidden && !b.closest('section').hidden);
    // All-or-nothing: no arbitrary partial selections.
    if (selected() + visible.length > limit) { refresh('Há muitos resultados. Refine a busca ou a região.'); return; }
    visible.forEach(b => { b.checked = true; }); refresh();
  });
  clear.addEventListener('click', () => { boxes.forEach(b => { if (!b.disabled) b.checked = false; }); refresh(); });
  filter();
  const cep = document.getElementById('farm-cep');
  const button = document.getElementById('farm-cep-button');
  const status = document.getElementById('farm-cep-status');
  cep.addEventListener('input', () => { const digits=cep.value.replace(/\D/g,'').slice(0,8); cep.value=digits.replace(/^(\d{5})(\d)/,'$1-$2'); });
  button.addEventListener('click', async () => {
    const zip = cep.value.replace(/\D/g,'');
    if (zip.length !== 8) { status.textContent='Informe 8 dígitos.'; return; }
    status.textContent='Consultando…'; button.disabled=true;
    const controller = new AbortController(); const timeout = setTimeout(()=>controller.abort(), 10000);
    try {
      const response=await fetch(`https://viacep.com.br/ws/${zip}/json/`, {signal:controller.signal});
      if (!response.ok) throw new Error('Serviço de CEP indisponível. Escolha a cidade manualmente.');
      const data=await response.json();
      if(data.erro || data.uf!=='RS') throw new Error('CEP não encontrado no RS.');
      if (![...city.options].some(o=>o.value===String(data.ibge))) throw new Error('Município ainda não cadastrado no AgroLink.');
      city.value=String(data.ibge); city.dispatchEvent(new Event('change'));
      status.textContent='Município identificado: '+data.localidade;
    } catch(error) { status.textContent=error.name==='AbortError'?'Consulta demorou demais. Escolha a cidade manualmente.':error.message; }
    finally { clearTimeout(timeout); button.disabled=false; }
  });
})();
