// Atualiza sozinho o status e o placar dos jogos na página jogos.php.
// A cada 5 segundos o navegador pergunta ao servidor (jogos-dados.php) como estão os jogos.
(() => {
    // Mensagem de aviso que fica acima da lista (<p id="jogos-conexao" data-url="...">).
    const aviso = document.getElementById('jogos-conexao');
    // Se a página não tem esse aviso, não há o que atualizar: o script para aqui.
    if (!aviso || !aviso.dataset.url) return;

    // Monta o placar de um jogo: "2 — 1" se já tem placar, ou "VS" se ainda não começou.
    const montarPlacar = (jogo) => {
        const fragmento = document.createDocumentFragment();
        const temPlacar = jogo.status === 'em_andamento' || jogo.status === 'finalizado';

        if (!temPlacar) {
            const vs = document.createElement('span');
            vs.className = 'match-vs-pro';
            vs.textContent = 'VS';
            fragmento.appendChild(vs);
            return fragmento;
        }

        const casa = document.createElement('strong');
        casa.textContent = String(jogo.gols_casa);
        const traco = document.createElement('span');
        traco.textContent = '—';
        const fora = document.createElement('strong');
        fora.textContent = String(jogo.gols_fora);
        fragmento.append(casa, traco, fora);
        return fragmento;
    };

    // Atualiza um cartão de jogo na tela com os dados novos vindos do servidor.
    const atualizarCartao = (jogo) => {
        // Procura o cartão que tem data-partida igual ao id do jogo.
        const cartao = document.querySelector(`[data-partida="${Number(jogo.id)}"]`);
        if (!cartao) return;

        // Troca a classe de status do cartão (ex.: "agendado" vira "em_andamento").
        ['agendado', 'em_andamento', 'finalizado', 'adiado', 'cancelado'].forEach((s) => cartao.classList.remove(s));
        cartao.classList.add(jogo.status);

        // Troca a etiqueta de status (AO VIVO, Finalizado...). O HTML dela vem pronto do servidor.
        const etiqueta = cartao.querySelector('.status-badge');
        if (etiqueta && typeof jogo.status_html === 'string') {
            etiqueta.outerHTML = jogo.status_html;
        }

        // Troca o placar, mas só mexe na tela se o texto realmente mudou.
        const placar = cartao.querySelector('.match-score-pro');
        if (placar) {
            const novo = montarPlacar(jogo);
            const textoNovo = novo.textContent;
            if (placar.textContent !== textoNovo) {
                placar.replaceChildren(novo);
            }
        }
    };

    // Busca os dados no servidor e atualiza todos os cartões.
    const atualizar = async () => {
        try {
            const resposta = await fetch(aviso.dataset.url, {
                headers: { Accept: 'application/json' },
                cache: 'no-store'
            });
            // Se o servidor respondeu com erro (ex.: 401 sem login), cai no "catch" abaixo.
            if (!resposta.ok) throw new Error(`HTTP ${resposta.status}`);

            const dados = await resposta.json();
            if (!Array.isArray(dados.jogos)) throw new Error('Resposta de atualização inválida.');

            dados.jogos.forEach(atualizarCartao);
            aviso.textContent = 'Placares atualizados automaticamente.';
        } catch (erro) {
            aviso.textContent = 'Não foi possível atualizar os placares agora. Tentaremos novamente.';
            console.error('Falha ao atualizar os jogos:', erro);
        }
    };

    // Repete a atualização a cada 5 segundos (5000 milissegundos).
    window.setInterval(atualizar, 5000);
})();
