import { setupBookScanner } from './book-scanner.js';

const form = document.querySelector('[data-inventory-form]');
if (form) {
    setupBookScanner(form, { onRead: () => document.getElementById('inventory-quantity').focus() });
}

const dialog = document.querySelector('[data-sku-dialog]');
if (dialog) {
    const skuForm = dialog.querySelector('[data-sku-form]');
    const open = () => {
        dialog.showModal();
        skuForm?.querySelector('[data-book-code]').focus();
    };
    document.querySelector('[data-open-sku-dialog]').addEventListener('click', open);
    dialog.querySelector('[data-close-sku-dialog]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => dialog.querySelector('[data-notification-host]').replaceChildren());
    if (skuForm) {
        const stopCamera = setupBookScanner(skuForm, {
            canScan: () => dialog.open,
            onRead: () => document.getElementById('sku-cover-type').focus(),
        });
        dialog.addEventListener('close', stopCamera);
    }
    if (dialog.hasAttribute('data-reopen')) open();
}
