(function () {
    const pad = (value) => String(value).padStart(2, '0');

    document.querySelectorAll('[data-default-now]').forEach((input) => {
        if (input.value) return;

        const now = new Date();
        input.value = [
            now.getFullYear(),
            pad(now.getMonth() + 1),
            pad(now.getDate()),
        ].join('-') + 'T' + [pad(now.getHours()), pad(now.getMinutes())].join(':');
    });

    document.querySelectorAll('[data-auto-submit]').forEach((select) => {
        select.addEventListener('change', () => {
            select.form?.requestSubmit();
        });
    });

    document.querySelectorAll('[data-set-credit-row]').forEach((row) => {
        const hiddenInput = row.querySelector('[data-set-credit-input]');
        const presetButtons = row.querySelectorAll('[data-set-credit-option]');
        const customButton = row.querySelector('[data-set-credit-custom-toggle]');
        const customWrap = row.querySelector('[data-set-credit-custom-wrap]');
        const customInput = row.querySelector('[data-set-credit-custom]');
        const checkbox = row.querySelector('[data-set-credit-checkbox]');

        if (!hiddenInput || !customButton || !customWrap || !customInput) return;

        const setActiveButton = (activeButton) => {
            [...presetButtons, customButton].forEach((button) => {
                const isActive = button === activeButton;
                button.classList.toggle('is-active', isActive);
                button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
            });
        };

        const selectPreset = (button) => {
            hiddenInput.value = button.dataset.setCreditOption || '1';
            customWrap.classList.add('is-hidden');
            setActiveButton(button);
        };

        const selectCustom = () => {
            const value = customInput.value || hiddenInput.value || '1';
            hiddenInput.value = value;
            customInput.value = value;
            customWrap.classList.remove('is-hidden');
            setActiveButton(customButton);
            customInput.focus();
        };

        presetButtons.forEach((button) => {
            button.addEventListener('click', () => selectPreset(button));
        });

        customButton.addEventListener('click', selectCustom);

        customInput.addEventListener('input', () => {
            hiddenInput.value = customInput.value;
        });

        checkbox?.addEventListener('change', () => {
            row.classList.toggle('is-selected', checkbox.checked);
        });
    });

    document.querySelectorAll('[data-goal-estimate-option]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.querySelector('[data-goal-current-value]');
            const value = button.dataset.goalEstimateValue;

            if (!input || !value) return;

            input.value = value;
            document.querySelectorAll('[data-goal-estimate-option]').forEach((option) => {
                option.classList.toggle('is-active', option === button);
            });
        });
    });



    document.querySelectorAll('[data-recent-log-select]').forEach((select) => {
        const form = select.closest('form');
        const picker = form?.querySelector('[data-recent-log-picker]');
        const status = picker?.querySelector('[data-recent-log-status]');
        const options = picker?.querySelector('[data-recent-log-options]');
        let requestToken = 0;

        if (!form || !picker || !status || !options) return;

        const setStatus = (message) => {
            status.textContent = message;
        };

        const clearOptions = () => {
            options.replaceChildren();
        };

        const input = (name) => form.querySelector(`[name="${name}"]`);

        const fillFromLog = (log, button) => {
            const sets = input('sets');
            const reps = input('reps');
            const weight = input('weight');
            const rpe = input('rpe');
            const countsTowardGoals = form.querySelector('input[name="counts_toward_goals"][type="checkbox"]');

            if (sets) sets.value = log.sets || '';
            if (reps) reps.value = log.reps || '';
            if (weight) weight.value = log.weight || '';
            if (rpe) rpe.value = log.rpe || '';
            if (countsTowardGoals) countsTowardGoals.checked = Boolean(log.counts_toward_goals);

            options.querySelectorAll('[data-recent-log-option]').forEach((option) => {
                option.classList.toggle('is-active', option === button);
            });
        };

        const renderLogs = (logs) => {
            clearOptions();

            if (!logs.length) {
                setStatus('No recent entries yet.');
                return;
            }

            setStatus('Tap a previous entry to fill sets, reps, weight, and RPE.');

            logs.forEach((log) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'estimate-option recent-log-option';
                button.dataset.recentLogOption = 'true';

                const main = document.createElement('span');
                main.className = 'estimate-option-main';

                const date = document.createElement('strong');
                date.textContent = log.display_date || 'Recent entry';

                const work = document.createElement('span');
                work.textContent = log.display_work || '';

                const result = document.createElement('span');
                result.className = 'estimate-option-result';
                result.textContent = log.display_time || '';

                main.append(date, work);
                button.append(main, result);
                button.addEventListener('click', () => fillFromLog(log, button));
                options.append(button);
            });
        };

        const loadLogs = async () => {
            const exerciseId = select.value;
            requestToken += 1;
            const token = requestToken;

            clearOptions();

            if (!exerciseId) {
                setStatus('Choose an exercise to see recent entries.');
                return;
            }

            setStatus('Loading recent entries…');

            try {
                const params = new URLSearchParams();
                const excludeLogId = picker.dataset.recentLogExcludeId || '';
                if (excludeLogId) {
                    params.set('exclude_log_id', excludeLogId);
                }

                const query = params.toString();
                const response = await fetch(`/exercises/${encodeURIComponent(exerciseId)}/recent-logs${query ? `?${query}` : ''}`, {
                    headers: {
                        'Accept': 'application/json',
                    },
                });

                if (!response.ok) {
                    throw new Error('Could not load recent logs.');
                }

                const data = await response.json();
                if (token !== requestToken) return;

                renderLogs(Array.isArray(data.logs) ? data.logs : []);
            } catch (error) {
                if (token !== requestToken) return;
                clearOptions();
                setStatus('Could not load recent entries.');
            }
        };

        select.addEventListener('change', loadLogs);
        loadLogs();
    });

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.dataset.confirm || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

})();
