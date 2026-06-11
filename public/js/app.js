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

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.dataset.confirm || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

})();
