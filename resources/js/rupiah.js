function digitsOnly(value) {
    return String(value ?? '')
        .replace(/\D+/g, '')
        .replace(/^0+(?=\d)/, '');
}

function formatDigits(digits) {
    return digits ? digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
}

function syncInput(input, rawInput, preserveCaret = false) {
    const digitsBefore = preserveCaret
        ? input.value.slice(0, input.selectionStart ?? input.value.length).replace(/\D+/g, '').length
        : 0;
    const raw = digitsOnly(input.value);

    input.value = formatDigits(raw);
    rawInput.value = raw;

    if (preserveCaret && document.activeElement === input) {
        let position = 0;
        let seen = 0;

        while (position < input.value.length && seen < digitsBefore) {
            if (/\d/.test(input.value[position])) {
                seen++;
            }
            position++;
        }

        input.setSelectionRange(position, position);
    }
}

document.addEventListener('input', (event) => {
    const input = event.target.closest?.('[data-rupiah-input]');

    if (! input) {
        return;
    }

    const rawInput = input.closest('.field')?.querySelector('[data-rupiah-value]');

    if (rawInput) {
        syncInput(input, rawInput, true);
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (! (form instanceof HTMLFormElement)) {
        return;
    }

    form.querySelectorAll('[data-rupiah-input]').forEach((input) => {
        const rawInput = input.closest('.field')?.querySelector('[data-rupiah-value]');

        if (rawInput) {
            rawInput.value = digitsOnly(input.value);
        }
    });
});
