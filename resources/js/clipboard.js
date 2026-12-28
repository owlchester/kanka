import { copyToClipboard } from "./utility/copyToClipboard.js";

/**
 * Handler for copying content to the clipboard
 */
const initCopyToClipboard = () => {
    const elements = document.querySelectorAll('[data-clipboard]');
    elements.forEach((el) => {
        el.addEventListener('click', clickToastHandler, false);
    });
};

async function clickToastHandler (e) {
    e.preventDefault();
    const copied = await copyToClipboard(this.dataset.clipboard, this);
    const labels = document.querySelector('.toast-container')?.dataset;
    if (!copied) {
        window.showToast?.(this.dataset.copyError || labels?.copyError, 'error');
        return;
    }
    window.showToast?.(this.dataset.toast || labels?.copied);
}

initCopyToClipboard();
window.onEvent(function() {
    initCopyToClipboard();
});
