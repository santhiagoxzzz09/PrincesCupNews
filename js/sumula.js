(() => {
    const form = document.getElementById('entry-form');
    if (!form) return;

    const inputs = [...form.querySelectorAll('.entry-number [data-count-input]')];
    const validation = document.getElementById('entry-validation');
    const validationTitle = document.getElementById('entry-validation-title');
    const validationMessage = document.getElementById('entry-validation-message');
    const validationAck = document.getElementById('entry-validation-ack');
    const dirty = document.getElementById('entry-dirty');
    const submitButtons = [...form.querySelectorAll('button[type="submit"]')];
    const initialValues = inputs.map(input => input.value);
    const initialMinuteValues = new Map(
        [...form.querySelectorAll('.entry-event-minutes input')].map(input => [input, input.value])
    );
    let correctionAcknowledged = false;
    let warningAcknowledged = false;
    let hasValidationErrors = false;
    let hasAssistWarnings = false;
    let hadAssistWarning = false;

    const updateMatchClock = () => {
        document.querySelectorAll('[data-match-clock]').forEach(clock => {
            const start = Number(clock.dataset.clockStart);
            const end = Number(clock.dataset.clockEnd) || Math.floor(Date.now() / 1000);
            const minute = Math.max(0, Math.floor((end - start) / 60));
            clock.textContent = clock.dataset.clockIntervalo === '1' ? 'Intervalo' : `${String(minute).padStart(2, '0')}′`;
            if (form) form.dataset.currentMinute = String(Math.min(150, minute));
        });
    };

    const updateEventMinuteInputs = () => {
        form.querySelectorAll('[data-event-minute-field]').forEach(list => {
            const field = list.dataset.eventMinuteField;
            const counter = list.parentElement.querySelector(`[data-count-input][data-field="${field}"]`);
            const count = Math.max(0, Number(counter?.value) || 0);
            const entries = [...list.querySelectorAll('input[type="number"]')];
            entries.slice(count).forEach(input => input.closest('label')?.remove());

            for (let index = entries.length; index < count; index++) {
                const label = document.createElement('label');
                label.append(`${list.dataset.eventLabel} ${index + 1}`);
                const input = document.createElement('input');
                input.type = 'number';
                input.name = `eventos[${list.dataset.playerKey}][${field}][]`;
                input.min = '0';
                input.max = '150';
                input.required = true;
                input.placeholder = 'Min.';
                input.value = form.dataset.currentMinute ?? '';
                input.setAttribute('aria-label', `Minuto do evento ${index + 1} de ${list.dataset.playerName}`);
                label.append(input);
                list.append(label);
            }
        });
    };

    const countFor = (team, field) => {
        let total = 0;
        team.querySelectorAll(`[data-field="${field}"]`).forEach(input => {
            const value = Number(input.value);
            if (Number.isInteger(value) && value >= 0) total += value;
        });
        return total;
    };

    const updateForm = () => {
        updateEventMinuteInputs();
        const teams = [...form.querySelectorAll('.entry-team')];
        const goals = new Map();
        const ownGoals = new Map();
        const assists = new Map();
        const warnings = [];
        const assistWarnings = [];
        const live = form.dataset.live === '1';

        teams.forEach(team => {
            const id = team.dataset.team;
            goals.set(id, countFor(team, 'normal') + countFor(team, 'penalti') + countFor(team, 'falta'));
            ownGoals.set(id, countFor(team, 'contra'));
            assists.set(id, countFor(team, 'assistencias'));
        });

        teams.forEach(team => {
            const id = team.dataset.team;
            const opponent = teams.find(other => other !== team);
            if (!opponent) return;
            const opponentId = opponent.dataset.team;
            const identified = goals.get(id) + ownGoals.get(opponentId);
            const score = live
                ? Number(team.dataset.base) + identified
                : Number(team.dataset.score);
            const progress = team.querySelector('.entry-progress');

            if (progress) progress.textContent = `Gols identificados: ${identified} de ${score}`;
            if (identified > score) {
                warnings.push(`${team.querySelector('h3').textContent}: os gols identificados ultrapassam o placar.`);
            }
            // pênalti, falta e gol contra do adversário não recebem assistência
            const possibleAssists = Math.max(0, score - ownGoals.get(opponentId) - countFor(team, 'penalti') - countFor(team, 'falta'));
            if (assists.get(id) > possibleAssists) {
                const goalLabel = possibleAssists === 1 ? 'gol possível' : 'gols possíveis';
                assistWarnings.push(`${team.querySelector('h3').textContent}: ${assists.get(id)} assistências para ${possibleAssists} ${goalLabel}.`);
            }
            if (live && score > 99) {
                warnings.push(`${team.querySelector('h3').textContent}: o placar máximo é 99 gols.`);
            }
        });

        if (assistWarnings.length > 0 && !hadAssistWarning) {
            correctionAcknowledged = false;
            warningAcknowledged = false;
        }
        if (assistWarnings.length === 0) {
            correctionAcknowledged = false;
            if (warnings.length === 0) warningAcknowledged = false;
        }
        hadAssistWarning = assistWarnings.length > 0;
        hasAssistWarnings = assistWarnings.length > 0;
        hasValidationErrors = warnings.length > 0 || assistWarnings.length > 0;
        const correctionLocked = assistWarnings.length > 0 && !correctionAcknowledged;
        const increasesLocked = assistWarnings.length > 0 && correctionAcknowledged;
        inputs.forEach(input => {
            input.disabled = correctionLocked;
            input.readOnly = increasesLocked;
            const stepButtons = input.closest('.entry-number')?.querySelectorAll('button[data-step]') || [];
            stepButtons.forEach(button => {
                button.disabled = correctionLocked || (increasesLocked && Number(button.dataset.step) > 0);
            });
        });
        submitButtons.forEach(button => {
            button.disabled = hasValidationErrors;
        });

        if (validation) {
            const wasHidden = validation.hidden;
            const hasAssistWarning = assistWarnings.length > 0;
            const messages = [...assistWarnings, ...warnings];
            validation.classList.toggle('entry-validation-urgent', hasAssistWarning);
            validation.classList.toggle('alert-danger', hasAssistWarning);
            validation.classList.toggle('alert-warning', !hasAssistWarning);
            if (validationTitle) {
                validationTitle.textContent = hasAssistWarning
                    ? 'Corrija as assistências antes de salvar'
                    : 'Confira o preenchimento antes de salvar';
                validationTitle.hidden = messages.length === 0;
            }
            if (validationMessage) {
                validationMessage.textContent = hasAssistWarning
                    ? `${assistWarnings.join(' ')} Reduza as assistências ou corrija os gols.`
                    : messages.join(' ');
            }
            validation.hidden = messages.length === 0 || warningAcknowledged;
            document.body.classList.toggle('entry-warning-open', !validation.hidden);
            if (wasHidden && !validation.hidden) validationAck?.focus();
        }
        if (validationAck) {
            validationAck.textContent = correctionLocked
                ? 'Entendi, liberar correções'
                : 'Entendi, continuar';
        }
        if (dirty) {
            const changed = inputs.some((input, index) => input.value !== initialValues[index])
                || [...form.querySelectorAll('.entry-event-minutes input')].some(input =>
                    !initialMinuteValues.has(input) || input.value !== initialMinuteValues.get(input)
                );
            dirty.textContent = changed ? 'Há alterações não salvas.' : 'Confira os números antes de salvar.';
        }
    };

    form.addEventListener('click', event => {
        const button = event.target.closest('button[data-step]');
        if (!button || !form.contains(button)) return;
        const step = Number(button.dataset.step);
        if (button.disabled || (hasAssistWarnings && correctionAcknowledged && step > 0)) return;

        const input = button.closest('.entry-number')?.querySelector('input[type="number"]');
        if (!input) return;

        const min = Number(input.min || 0);
        const max = Number(input.max || 99);
        const current = Number(input.value);
        const value = Number.isInteger(current) ? current : min;
        input.value = String(Math.min(max, Math.max(min, value + step)));
        input.dispatchEvent(new Event('input', { bubbles: true }));
    });

    form.addEventListener('input', updateForm);
    form.addEventListener('change', updateForm);
    form.addEventListener('submit', event => {
        if (!hasValidationErrors) return;
        event.preventDefault();
        warningAcknowledged = false;
        updateForm();
        validation?.focus();
    });
    validationAck?.addEventListener('click', () => {
        warningAcknowledged = true;
        correctionAcknowledged = hasAssistWarnings;
        updateForm();
        inputs.find(input => !input.disabled)?.focus();
    });
    validation?.addEventListener('keydown', event => {
        if (event.key === 'Tab') {
            event.preventDefault();
            validationAck?.focus();
        }
    });

    const search = document.getElementById('entry-search');
    search?.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase();
        form.querySelectorAll('.entry-player').forEach(player => {
            player.hidden = !player.textContent.toLocaleLowerCase().includes(query);
        });
    });

    document.querySelectorAll('[data-match-clock]').forEach(clock => {
        const start = Number(clock.dataset.clockStart);
        const end = Number(clock.dataset.clockEnd);
        clock.textContent = clock.dataset.clockIntervalo === '1' ? 'Intervalo' : `${String(Math.max(0, Math.floor(((end || Math.floor(Date.now() / 1000)) - start) / 60))).padStart(2, '0')}′`;
    });
    updateMatchClock();
    window.setInterval(updateMatchClock, 1000);
    updateForm();
})();
