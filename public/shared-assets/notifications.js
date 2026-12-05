const hostSelector = '[data-notification-host]';

export function showNotification(message, tone = 'notice') {
    const host = document.querySelector(`dialog[open] ${hostSelector}`) ?? document.querySelector(`body > ${hostSelector}`);
    if (!host || !message) return;

    const notification = document.createElement('div');
    notification.className = 'bookverse-notification';
    notification.dataset.tone = tone;
    notification.setAttribute('role', tone === 'error' ? 'alert' : 'status');
    notification.textContent = message;
    host.append(notification);
}

document.addEventListener('animationend', (event) => {
    if (event.animationName === 'bookverse-notification-exit') event.target.remove();
});

document.addEventListener('bookverse:notify', (event) => {
    showNotification(event.detail.message, event.detail.tone);
});
