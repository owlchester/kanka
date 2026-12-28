window.showToast = function (message, type) {
    const container = document.querySelector('.toast-container');
    if (!container) return;

    const error = type === 'error' || !message;
    const toast = container.querySelector('template').content.firstElementChild.cloneNode(true);
    toast.setAttribute('role', error ? 'alert' : 'status');
    toast.querySelector('i').classList.add('fa-solid', error ? 'fa-circle-exclamation' : 'fa-circle-check');
    toast.querySelector('span').textContent = message || container.dataset.requestError;

    const dismiss = () => {
        toast.classList.add('opacity-0');
        setTimeout(() => toast.remove(), 150);
    };
    toast.querySelector('button').addEventListener('click', dismiss, { once: true });
    container.append(toast);
    container.scrollTop = container.scrollHeight;
    if (!error) setTimeout(dismiss, 3000);
};
