(() => {
    const panel = document.getElementById('partida-painel');
    const status = document.getElementById('partida-conexao');
    if (!panel) return;

    const updateClocks = () => {
        panel.querySelectorAll('[data-match-clock]').forEach(clock => {
            const start = Number(clock.dataset.clockStart);
            const end = Number(clock.dataset.clockEnd) || Math.floor(Date.now() / 1000);
            const minute = Math.max(0, Math.floor((end - start) / 60));
            clock.textContent = clock.dataset.clockIntervalo === '1' ? 'Intervalo' : `${String(minute).padStart(2, '0')}′`;
        });
    };

    const refreshPanel = async () => {
        try {
            const response = await fetch(panel.dataset.url, {
                headers: { Accept: 'application/json' },
                cache: 'no-store'
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);

            const payload = await response.json();
            if (typeof payload.html !== 'string' || typeof payload.versao !== 'string') {
                throw new Error('Resposta de atualização inválida.');
            }

            if (panel.dataset.version !== payload.versao) {
                panel.innerHTML = payload.html;
                panel.dataset.version = payload.versao;
                updateClocks();
            }
            if (status) status.textContent = 'Placar, gols e assistências atualizados automaticamente.';
        } catch (error) {
            if (status) status.textContent = 'Não foi possível atualizar a partida agora. Tentaremos novamente.';
            console.error('Falha ao atualizar os dados da partida:', error);
        }
    };

    updateClocks();
    window.setInterval(updateClocks, 1000);
    window.setInterval(refreshPanel, 5000);
})();
