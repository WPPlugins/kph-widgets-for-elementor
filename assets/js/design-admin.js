(() => {
    const list = document.querySelector('[data-kph-variations]');
    const addButtons = document.querySelectorAll('[data-kph-font-template]');

    if (!list) {
        return;
    }

    addButtons.forEach((button) => {
        const template = document.getElementById(button.dataset.kphFontTemplate);
        button.hidden = false;
        button.addEventListener('click', () => {
            const row = template.content.cloneNode(true);
            const weight = row.querySelector('[name="font_weight[]"]');
            const initial = list.firstElementChild;
            if (list.childElementCount === 1 && button.dataset.kphFontTemplate === 'kph-variable-font-variation' &&
                !initial.classList.contains('kph-design-variation--variable') && !initial.querySelector('input[type="file"]').files.length) {
                initial.remove();
            }
            list.append(row);
            weight.focus();
        });
    });

    list.addEventListener('click', ({ target }) => {
        const button = target.closest('[data-kph-remove-variation]');
        if (button && list.childElementCount > 1) {
            button.closest('.kph-design-variation').remove();
            addButtons[0].focus();
        }
    });
})();
