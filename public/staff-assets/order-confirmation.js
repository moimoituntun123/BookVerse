import { setupBookScanner } from './book-scanner.js';

const form = document.querySelector('[data-order-verification]');
const inputs = [...(form?.querySelectorAll('[data-book-code]') ?? [])];

if (inputs.length > 0) {
    const submit = form.querySelector('button[type="submit"]');
    const progress = form.querySelector('[data-verification-progress]');
    let submitting = false;

    const updateProgress = () => {
        const filled = inputs.filter(input => input.value.trim()).length;
        submit.disabled = submitting || filled < inputs.length;
        progress.textContent = `Đã nhập ${filled}/${inputs.length} sản phẩm`;
    };

    setupBookScanner(form, {
        onRead: () => {
            updateProgress();
            const next = inputs.find(input => !input.value.trim());
            if (next) {
                next.focus();
            } else if (!submitting) {
                form.requestSubmit();
            }
        },
    });

    inputs.forEach(input => input.addEventListener('input', updateProgress));
    form.addEventListener('submit', event => {
        if (submitting) {
            event.preventDefault();
            return;
        }
        submitting = true;
        updateProgress();
    });

    updateProgress();
    form.querySelector('[aria-invalid="true"]')?.focus();
}
