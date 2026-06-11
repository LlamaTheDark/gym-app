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
})();
