/**
 * PRINCES CUP NEWS — js/equipes.js
 * Busca, ordenação e comparador "Mano a mano" da página de times.
 */
(() => {
  const fonte = document.getElementById('tmDados');
  if (!fonte) return;
  const { times, jogos } = JSON.parse(fonte.textContent);
  const grid = document.getElementById('tmGrid');
  const cards = [...grid.querySelectorAll('.tm-card')];
  const busca = document.getElementById('tmBusca');
  const nada = document.getElementById('tmNada');
  const dock = document.getElementById('tmDock');
  const slots = document.getElementById('tmSlots');
  const btnVer = document.getElementById('tmVer');
  const duelo = document.getElementById('tmDuelo');
  let selecionados = [];

  const esc = (s) => String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /* ---------- Busca ---------- */
  busca.addEventListener('input', () => {
    const q = busca.value.trim().toLocaleLowerCase('pt-BR');
    let visiveis = 0;
    cards.forEach(c => { const ok = !q || c.dataset.nome.includes(q); c.hidden = !ok; if (ok) visiveis++; });
    nada.hidden = visiveis > 0;
  });

  /* ---------- Ordenação ---------- */
  document.querySelectorAll('[data-ordem]').forEach(b => b.addEventListener('click', () => {
    document.querySelectorAll('[data-ordem]').forEach(x => { x.classList.toggle('is-on', x === b); x.setAttribute('aria-pressed', x === b); });
    const ordem = b.dataset.ordem;
    const ordenados = [...cards].sort((a, z) => {
      if (ordem === 'nome') return a.dataset.nome.localeCompare(z.dataset.nome, 'pt-BR');
      if (ordem === 'gols') return Number(z.dataset.gols) - Number(a.dataset.gols) || Number(a.dataset.posicao) - Number(z.dataset.posicao);
      return Number(a.dataset.posicao) - Number(z.dataset.posicao);
    });
    ordenados.forEach(c => grid.appendChild(c));
    /* Em "Mais gols" o número grande do cartão mostra os gols; nas outras ordens, os pontos. */
    cards.forEach(c => {
      const caixa = c.querySelector('.tm-pts');
      if (!caixa) return;
      const porGols = ordem === 'gols';
      const valor = Number(porGols ? caixa.dataset.gols : caixa.dataset.pontos);
      caixa.querySelector('strong').textContent = valor;
      caixa.querySelector('small').textContent = porGols ? (valor === 1 ? 'gol' : 'gols') : (valor === 1 ? 'pt' : 'pts');
    });
  }));

  /* ---------- Seleção para comparar ---------- */
  const atualizarSelecao = () => {
    document.querySelectorAll('[data-comparar]').forEach(b => {
      const on = selecionados.includes(Number(b.dataset.comparar));
      b.setAttribute('aria-pressed', on);
      b.closest('.tm-card').classList.toggle('is-picked', on);
      b.querySelector('span').textContent = on ? 'Selecionado' : 'Comparar';
      b.querySelector('i').className = on ? 'bi bi-check-lg' : 'bi bi-plus-lg';
    });
    dock.hidden = selecionados.length === 0;
    slots.innerHTML = [0, 1].map(i => {
      const t = times[selecionados[i]];
      return t ? `<span class="tm-slot">${t.escudo}<b>${esc(t.sigla || t.nome)}</b></span>` : `<span class="tm-slot is-empty">Escolha ${i === 0 ? 'um' : 'outro'} time</span>`;
    }).join('<i class="tm-x">×</i>');
    btnVer.disabled = selecionados.length < 2;
    if (selecionados.length < 2) duelo.hidden = true;
  };

  document.querySelectorAll('[data-comparar]').forEach(b => b.addEventListener('click', () => {
    const id = Number(b.dataset.comparar);
    if (selecionados.includes(id)) selecionados = selecionados.filter(x => x !== id);
    else { selecionados.push(id); if (selecionados.length > 2) selecionados.shift(); }
    atualizarSelecao();
    if (selecionados.length === 2) mostrarDuelo(false);
  }));
  document.getElementById('tmLimpar').addEventListener('click', () => { selecionados = []; atualizarSelecao(); });
  btnVer.addEventListener('click', () => mostrarDuelo(true));

  /* ---------- Duelo ---------- */
  const linhas = [
    ['Pontos', 'pontos', true], ['Vitórias', 'vitorias', true], ['Gols marcados', 'gols_pro', true],
    ['Gols sofridos', 'gols_contra', false], ['Saldo de gols', 'saldo', true], ['Aproveitamento', 'aproveitamento', true, '%'],
  ];

  function mostrarDuelo(rolar) {
    const [a, b] = selecionados.map(id => times[id]);
    if (!a || !b) return;
    let vantagemA = 0, vantagemB = 0;
    const barras = linhas.map(([rotulo, campo, maiorMelhor, sufixo = '']) => {
      const va = a[campo], vb = b[campo];
      const melhorA = maiorMelhor ? va > vb : va < vb;
      const melhorB = maiorMelhor ? vb > va : vb < va;
      if (melhorA) vantagemA++; if (melhorB) vantagemB++;
      const base = Math.max(Math.abs(va), Math.abs(vb), 1);
      return `<div class="tm-row">
        <strong class="${melhorA ? 'win' : ''}">${va > 0 && campo === 'saldo' ? '+' : ''}${va}${sufixo}</strong>
        <div class="tm-bars"><span class="tm-bar a" style="--w:${Math.round(Math.abs(va) / base * 100)}%"></span><em>${rotulo}</em><span class="tm-bar b" style="--w:${Math.round(Math.abs(vb) / base * 100)}%"></span></div>
        <strong class="${melhorB ? 'win' : ''}">${vb > 0 && campo === 'saldo' ? '+' : ''}${vb}${sufixo}</strong>
      </div>`;
    }).join('');

    const diretos = jogos.filter(j => (j.c === a.id && j.f === b.id) || (j.c === b.id && j.f === a.id));
    let va = 0, ve = 0, vb = 0;
    diretos.forEach(j => {
      const ga = j.c === a.id ? j.gc : j.gf, gb = j.c === a.id ? j.gf : j.gc;
      if (ga > gb) va++; else if (ga < gb) vb++; else ve++;
    });
    const nomeDe = (id) => times[id] ? (times[id].sigla || times[id].nome) : '?';
    const confrontos = diretos.length
      ? `<div class="tm-h2h-sum"><span><b>${va}</b> vitória${va === 1 ? '' : 's'} ${esc(a.sigla || a.nome)}</span><span><b>${ve}</b> empate${ve === 1 ? '' : 's'}</span><span><b>${vb}</b> vitória${vb === 1 ? '' : 's'} ${esc(b.sigla || b.nome)}</span></div>
         <ul class="tm-h2h">${diretos.map(j => `<li><a href="jogo.php?id=${j.id}"><small>Rodada ${j.rodada} · ${esc(j.data)}</small><span>${esc(nomeDe(j.c))} <b>${j.gc} × ${j.gf}</b> ${esc(nomeDe(j.f))}</span><i class="bi bi-chevron-right"></i></a></li>`).join('')}</ul>`
      : '<p class="tm-h2h-none"><i class="bi bi-hourglass"></i> Os dois ainda não se enfrentaram nesta temporada.</p>';

    const forma = (t) => t.forma.length ? t.forma.map(r => `<b class="f-${r.toLowerCase()}">${r}</b>`).join('') : '<small>Sem jogos</small>';
    const veredito = vantagemA === vantagemB ? 'Duelo equilibrado nos números.' : `${esc((vantagemA > vantagemB ? a : b).nome)} leva vantagem em ${Math.max(vantagemA, vantagemB)} de ${linhas.length} quesitos.`;

    duelo.innerHTML = `
      <header class="tm-duel-head">
        <h2 id="tmDueloTitulo">Mano a mano</h2>
        <button type="button" class="tm-duel-close" aria-label="Fechar comparação"><i class="bi bi-x-lg"></i></button>
      </header>
      <div class="tm-duel-teams">
        <a href="time.php?id=${a.id}" class="tm-duel-team" style="--team:${a.cor}">${a.escudo}<strong>${esc(a.nome)}</strong><small>${a.posicao ? a.posicao + 'º lugar' : 'Sem posição'}</small><span class="tm-form">${forma(a)}</span></a>
        <span class="tm-duel-vs">VS</span>
        <a href="time.php?id=${b.id}" class="tm-duel-team" style="--team:${b.cor}">${b.escudo}<strong>${esc(b.nome)}</strong><small>${b.posicao ? b.posicao + 'º lugar' : 'Sem posição'}</small><span class="tm-form">${forma(b)}</span></a>
      </div>
      <p class="tm-verdict"><i class="bi bi-lightning-charge-fill"></i> ${veredito}</p>
      <div class="tm-rows" style="--ta:${a.cor};--tb:${b.cor}">${barras}</div>
      <div class="tm-duel-extra">
        <div class="tm-scorers">
          <h3>Artilheiros</h3>
          <p><span>${a.artilheiro ? esc(a.artilheiro.nome) + ' · <b>' + a.artilheiro.gols + '</b>' : '—'}</span><span>${b.artilheiro ? esc(b.artilheiro.nome) + ' · <b>' + b.artilheiro.gols + '</b>' : '—'}</span></p>
        </div>
        <div><h3>Confronto direto</h3>${confrontos}</div>
      </div>`;
    duelo.hidden = false;
    duelo.querySelector('.tm-duel-close').addEventListener('click', () => { selecionados = []; atualizarSelecao(); });
    if (rolar) duelo.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
  }

  atualizarSelecao();
})();
