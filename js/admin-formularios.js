/* =====================================================================
   Formulários do painel: Times, Jogadores e Jogos
   - prévia ao vivo do que está sendo cadastrado
   - escolha de imagem com prévia (clique ou arrastar)
   - cores do time, sigla sugerida e aviso de times iguais
   ===================================================================== */
(() => {
  'use strict';
  const raiz = document.querySelector('[data-fx-form]');
  if (!raiz) return;
  const form = raiz.querySelector('form');
  const tipo = raiz.dataset.fxForm;

  const valor = (nome) => {
    const campos = form.querySelectorAll(`[name="${nome}"]`);
    if (!campos.length) return '';
    if (campos[0].type === 'radio') {
      const marcado = [...campos].find((c) => c.checked);
      return marcado ? marcado.value : '';
    }
    return campos[0].value.trim();
  };

  const formatar = (el, texto) => {
    if (!texto) return el.dataset.fxVazio ?? '';
    if (el.dataset.fxTipo === 'data') {
      const d = new Date(texto);
      if (Number.isNaN(d.getTime())) return el.dataset.fxVazio ?? '';
      const dia = d.toLocaleDateString('pt-BR', { weekday: 'short', day: '2-digit', month: '2-digit', year: 'numeric' });
      const hora = d.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
      return `${dia.replace('.', '')} · ${hora}`;
    }
    if (el.dataset.fxTipo === 'idade') {
      const n = new Date(`${texto}T12:00:00`);
      if (Number.isNaN(n.getTime())) return el.dataset.fxVazio ?? '';
      const hoje = new Date();
      let idade = hoje.getFullYear() - n.getFullYear();
      if (hoje < new Date(hoje.getFullYear(), n.getMonth(), n.getDate())) idade -= 1;
      return idade >= 0 ? `${idade} anos` : (el.dataset.fxVazio ?? '');
    }
    return (el.dataset.fxPrefixo ?? '') + texto;
  };

  const iniciais = (nome) => {
    const partes = nome.trim().split(/\s+/).filter(Boolean);
    if (!partes.length) return '?';
    return (partes[0][0] + (partes.length > 1 ? partes[partes.length - 1][0] : '')).toUpperCase();
  };

  /* ---------- textos da prévia ---------- */
  const atualizarTextos = () => {
    raiz.querySelectorAll('[data-fx-prev]').forEach((el) => {
      // "apelido|nome": usa o primeiro que estiver preenchido
      const nomes = el.dataset.fxPrev.split('|');
      let texto = '';
      for (const n of nomes) { texto = valor(n); if (texto) break; }
      // nome completo embaixo só quando há apelido (senão ele já é o título)
      if (tipo === 'jogador' && el.classList.contains('fx-player-nome')) texto = valor('apelido') ? valor('nome') : '';
      el.textContent = formatar(el, texto);
    });
    const ini = raiz.querySelector('[data-fx-iniciais]');
    if (ini) ini.textContent = iniciais(valor('apelido') || valor('nome'));
  };

  /* ---------- cores (time) ---------- */
  const aplicarCores = (c1, c2) => {
    raiz.querySelectorAll('[data-fx-cores]').forEach((el) => {
      if (c1) el.style.setProperty('--fx-c1', c1);
      if (c2) el.style.setProperty('--fx-c2', c2);
    });
  };
  form.querySelectorAll('[data-fx-cor]').forEach((input) => {
    const amostra = input.parentElement.querySelector('.fx-cor-amostra');
    const hex = raiz.querySelector(`[data-fx-hex="${input.dataset.fxCor}"]`);
    const pintar = () => {
      amostra.style.background = input.value;
      if (hex) hex.textContent = input.value.toUpperCase();
      aplicarCores(input.dataset.fxCor === '1' ? input.value : null, input.dataset.fxCor === '2' ? input.value : null);
    };
    input.addEventListener('input', pintar);
    pintar();
  });
  const cartaoJog = raiz.querySelector('.fx-player[data-fx-c1]');
  if (cartaoJog) aplicarCores(cartaoJog.dataset.fxC1, cartaoJog.dataset.fxC2);

  /* ---------- sigla sugerida a partir do nome ---------- */
  const sigla = form.querySelector('[data-fx-sigla-auto]');
  if (sigla) {
    let automatica = sigla.dataset.fxSiglaAuto === '1';
    sigla.addEventListener('input', () => { automatica = sigla.value === ''; sigla.value = sigla.value.toUpperCase(); });
    form.querySelector('[name="nome"]').addEventListener('input', (e) => {
      if (!automatica) return;
      const ignorar = ['de', 'da', 'do', 'dos', 'das', 'e', 'fc', 'ec', 'sc'];
      const palavras = e.target.value.normalize('NFD').replace(/[̀-ͯ]/g, '').split(/\s+/).filter(Boolean);
      const uteis = palavras.filter((p) => !ignorar.includes(p.toLowerCase()));
      let s = uteis.length > 1 ? uteis.map((p) => p[0]).join('') : (uteis[0] || '').slice(0, 3);
      sigla.value = s.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 3);
      atualizarTextos();
    });
  }

  /* ---------- escolha de time (jogador e jogo) ---------- */
  const lerTime = (select) => {
    const op = select.selectedOptions[0];
    return op && op.value ? { ...op.dataset, id: op.value } : null;
  };
  const pintarLado = (lado, t) => {
    const caixa = raiz.querySelector(`[data-fx-lado="${lado}"]`);
    if (!caixa) return;
    const img = caixa.querySelector('img');
    const sig = caixa.querySelector('b');
    img.hidden = !(t && t.escudo);
    if (t && t.escudo) img.src = t.escudo;
    sig.hidden = !img.hidden;
    sig.textContent = t ? t.sigla : '?';
    caixa.querySelector('strong').textContent = t ? t.nome : (lado === 'casa' ? 'Time da casa' : 'Visitante');
    caixa.style.setProperty('--fx-c1', t ? t.cor1 : '');
  };
  const selects = [...form.querySelectorAll('[data-fx-time]')];
  const atualizarTimes = () => {
    selects.forEach((sel) => {
      const t = lerTime(sel);
      if (sel.dataset.fxTime === 'prev') {
        aplicarCores(t ? t.cor1 : '#1b1c1d', t ? t.cor2 : '#d8b548');
        const img = raiz.querySelector('[data-fx-prev-time-escudo]');
        img.hidden = !(t && t.escudo);
        if (t && t.escudo) img.src = t.escudo;
        raiz.querySelector('[data-fx-prev-time]').textContent = t ? t.nome : 'Sem time';
      } else {
        pintarLado(sel.dataset.fxTime, t);
      }
    });
    // jogo: o mesmo time não pode jogar contra ele mesmo
    const casa = form.querySelector('[data-fx-time="casa"]');
    const fora = form.querySelector('[data-fx-time="fora"]');
    if (casa && fora) {
      [...casa.options].forEach((o) => { o.disabled = !!o.value && o.value === fora.value; });
      [...fora.options].forEach((o) => { o.disabled = !!o.value && o.value === casa.value; });
      const igual = casa.value && casa.value === fora.value;
      raiz.querySelector('[data-fx-mesmo-time]').hidden = !igual;
      fora.setCustomValidity(igual ? 'Escolha dois times diferentes.' : '');
    }
  };
  selects.forEach((s) => s.addEventListener('change', atualizarTimes));

  /* ---------- imagem: clique ou arraste ---------- */
  raiz.querySelectorAll('[data-fx-drop]').forEach((zona) => {
    const input = zona.querySelector('input[type=file]');
    const img = zona.querySelector('[data-fx-drop-img]');
    const icone = zona.querySelector('.fx-drop-img i');
    const nome = zona.querySelector('[data-fx-drop-nome]');
    const ajuda = zona.querySelector('[data-fx-drop-ajuda]');
    const ajudaOriginal = ajuda.textContent;
    const max = Number(zona.dataset.fxMax || 0);
    const prevGrande = raiz.querySelector('[data-fx-prev-escudo], [data-fx-prev-foto]');
    const mostrar = (arquivo) => {
      zona.classList.remove('com-erro');
      ajuda.textContent = ajudaOriginal;
      if (!arquivo) return;
      if (!/^image\/(png|jpe?g|webp)$/.test(arquivo.type)) {
        zona.classList.add('com-erro'); ajuda.textContent = 'Use uma imagem JPG, PNG ou WEBP.'; input.value = ''; return;
      }
      if (max && arquivo.size > max) {
        zona.classList.add('com-erro'); ajuda.textContent = `A imagem passa de ${Math.round(max / 1048576)} MB. Escolha uma menor.`; input.value = ''; return;
      }
      const url = URL.createObjectURL(arquivo);
      img.src = url; img.hidden = false; if (icone) icone.hidden = true;
      zona.classList.add('tem-imagem');
      nome.textContent = arquivo.name;
      ajuda.textContent = 'Clique para trocar';
      if (prevGrande) {
        prevGrande.src = url; prevGrande.hidden = false;
        const irmao = prevGrande.nextElementSibling; if (irmao) irmao.hidden = true;
      }
    };
    input.addEventListener('change', () => mostrar(input.files[0]));
    ['dragenter', 'dragover'].forEach((ev) => zona.addEventListener(ev, (e) => { e.preventDefault(); zona.classList.add('arrastando'); }));
    ['dragleave', 'drop'].forEach((ev) => zona.addEventListener(ev, () => zona.classList.remove('arrastando')));
    zona.addEventListener('drop', (e) => {
      e.preventDefault();
      if (!e.dataTransfer.files.length) return;
      const dt = new DataTransfer(); dt.items.add(e.dataTransfer.files[0]);
      input.files = dt.files;
      mostrar(input.files[0]);
    });
  });

  form.addEventListener('input', atualizarTextos);
  form.addEventListener('change', atualizarTextos);
  atualizarTextos();
  atualizarTimes();
})();
