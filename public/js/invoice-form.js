// Adds and removes invoice lines on the "Erstellen" page. No framework needed.
(function () {
    'use strict';

    const body = document.querySelector('#lines tbody');
    const template = document.getElementById('line-template');
    const addButton = document.getElementById('add-line');
    if (!body || !template || !addButton) {
        return;
    }

    const max = Number(addButton.dataset.max || 20);
    let nextIndex = body.querySelectorAll('tr.line-row').length;

    function renumber() {
        const rows = body.querySelectorAll('tr.line-row');
        rows.forEach(function (row, position) {
            row.querySelector('.line-number').textContent = String(position + 1);
            row.querySelector('.remove-line').disabled = rows.length === 1;
        });
        addButton.disabled = rows.length >= max;
    }

    addButton.addEventListener('click', function () {
        const html = template.innerHTML.replaceAll('__INDEX__', String(nextIndex++));
        body.insertAdjacentHTML('beforeend', html);
        renumber();
        body.lastElementChild.querySelector('input').focus();
    });

    body.addEventListener('click', function (event) {
        const button = event.target.closest('.remove-line');
        if (!button || body.querySelectorAll('tr.line-row').length === 1) {
            return;
        }
        button.closest('tr').remove();
        renumber();
    });

    renumber();
})();
