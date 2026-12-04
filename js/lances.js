/**
 * PRINCES CUP NEWS — js/lances.js
 * Modal "Gol do time": mostra os jogadores certos, preenche o minuto pelo relógio
 * e confere tudo antes de enviar.
 */
(() => {
  const modal = document.getElementById('modalGol');
  const form = document.getElementById('formGol');
  if (!modal || !form) return;

  const campoTime = document.getElementById('golTime');
  const nomeTime = document.getElementById('golTimeNome');
  const minuto = document.getElementById('golMinuto');
  const erro = document.getElementById('golErro');
  const resumo = document.getElementById('golResumo');
  const campoAssist = document.getElementById('campoAssist');
  const avisoContra = document.getElementById('avisoContra');
  const avisoContraTime = document.getElementById('avisoContraTime');
  const numMinuto = document.getElementById('numMinuto');
  const minutoAuto = document.getElementById('golMinutoAuto'); // partida ao vivo: minuto automático
  const clock = document.querySelector('[data-match-clock]');
  const listasAutor = [...form.querySelectorAll('[data-lista-autor]')];
  const listasAssist = [...form.querySelectorAll('[data-lista-assist]')];
  const nomesTimes = {};
  document.querySelectorAll('.lc-goal-btn').forEach(b => { nomesTimes[b.dataset.time] = b.dataset.timeNome; });

  let timeGol = '';
  const adversario = () => Object.keys(nomesTimes).find(t => t !== timeGol);
  const tipo = () => form.querySelector('input[name=tipo]:checked')?.value || 'normal';

  const minutoAtual = () => {
    if (!clock) return '';
    const inicio = Number(clock.dataset.clockStart);
    const fim = Number(clock.dataset.clockEnd) || Math.floor(Date.now() / 1000);
    // No intervalo o relógio está parado no fim do 1º tempo: o gol entra nesse minuto
    if (clock.dataset.clockIntervalo === '1') return Math.min(150, Math.max(1, Math.round((fim - inicio) / 60)));
    return Math.min(150, Math.max(1, Math.floor((fim - inicio) / 60) + 1));
  };

  const nomeDe = (input) => input ? input.closest('label').innerText.trim().replace(/^\d+\s*/, '') : '';

  const atualizar = () => {
    const contra = tipo() === 'contra';
    const semAssist = tipo() !== 'normal'; // pênalti, falta e gol contra não têm assistência
    const timeAutor = contra ? adversario() : timeGol;
    listasAutor.forEach(l => {
      const visivel = l.dataset.listaAutor === timeAutor;
      l.hidden = !visivel;
      l.querySelectorAll('input').forEach(i => { i.disabled = !visivel; if (!visivel) i.checked = false; });
    });
    listasAssist.forEach(l => {
      const visivel = !semAssist && l.dataset.listaAssist === timeGol;
      l.hidden = !visivel;
      // desativado = não é enviado; não mexe no "checked" porque os dois times dividem o mesmo grupo de rádio
      l.querySelectorAll('input').forEach(i => { i.disabled = !visivel; });
    });
    campoAssist.hidden = semAssist;
    if (numMinuto) numMinuto.textContent = semAssist ? '3' : '4';
    const min = minuto ? minuto.value : String(minutoAtual());
    if (minutoAuto) minutoAuto.textContent = `${min}′`;
    avisoContra.hidden = !contra;
    avisoContraTime.textContent = nomesTimes[adversario()] || '';

    // O autor não pode dar a assistência para si mesmo
    const autor = form.querySelector('input[name=autor]:checked');
    listasAssist.forEach(l => l.querySelectorAll('input[name=assistente]').forEach(i => {
      const mesmo = autor && i.value === autor.value;
      i.closest('label').classList.toggle('is-disabled', mesmo);
      if (mesmo && i.checked) { i.checked = false; l.querySelector('input[value=""]').checked = true; }
      if (!l.hidden) i.disabled = mesmo;
    }));

    // Garante "Sem assistência" marcado na lista visível quando nada estiver escolhido nela
    listasAssist.forEach(l => {
      if (!l.hidden && !l.querySelector('input:checked')) l.querySelector('input[value=""]').checked = true;
    });
    const assist = form.querySelector('input[name=assistente]:checked:not([value=""])');
    const partes = [];
    if (autor) partes.push(`<b>${nomeDe(autor)}</b>`);
    if (tipo() !== 'normal') partes.push(form.querySelector('input[name=tipo]:checked').closest('label').innerText.toLowerCase());
    if (assist && !semAssist) partes.push(`passe de ${nomeDe(assist)}`);
    if (min !== '') partes.push(`${min}′`);
    resumo.innerHTML = autor ? '<i class="bi pc-ico-bola" aria-hidden="true"></i> ' + partes.join(' · ') : '<span>Escolha quem marcou</span>';
  };

  modal.addEventListener('show.bs.modal', (e) => {
    const btn = e.relatedTarget;
    timeGol = btn?.dataset.time || '';
    campoTime.value = timeGol;
    nomeTime.textContent = btn?.dataset.timeNome || '';
    form.querySelector('input[name=tipo][value=normal]').checked = true;
    form.querySelectorAll('input[name=autor]').forEach(i => { i.checked = false; });
    form.querySelectorAll('input[name=assistente][value=""]').forEach(i => { i.checked = true; });
    if (minuto) minuto.value = minutoAtual();
    erro.hidden = true;
    atualizar();
  });

  form.addEventListener('change', atualizar);
  minuto?.addEventListener('input', atualizar);
  // Com o modal aberto, o minuto automático acompanha o relógio
  if (minutoAuto) setInterval(() => { if (modal.classList.contains('show')) atualizar(); }, 1000);
  form.querySelectorAll('[data-min]').forEach(b => b.addEventListener('click', () => {
    minuto.value = Math.min(150, Math.max(0, (Number(minuto.value) || 0) + Number(b.dataset.min)));
    atualizar();
  }));

  form.addEventListener('submit', (e) => {
    const falta = [];
    if (!form.querySelector('input[name=autor]:checked')) falta.push('escolha quem marcou o gol');
    if (minuto) {
      const m = Number(minuto.value);
      if (minuto.value === '' || !Number.isInteger(m) || m < 0 || m > 150) falta.push('informe o minuto (0 a 150)');
    }
    if (falta.length) {
      e.preventDefault();
      erro.textContent = 'Falta pouco: ' + falta.join(' e ') + '.';
      erro.hidden = false;
      return;
    }
    const enviar = form.querySelector('button[type=submit]');
    enviar.disabled = true;
    enviar.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Salvando…';
  });
})();
