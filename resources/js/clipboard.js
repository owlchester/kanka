import { copyToClipboard } from "./utility/copyToClipboard.js";

/**
 * Handler for copying content to the clipboard
 */
const initCopyToClipboard = () => {
    const elements = document.querySelectorAll('[data-clipboard]');
    elements.forEach((el) => {
        /*if (el.dataset.loaded == 1) {
            return;
        }
        el.dataset.loaded = 1;*/
        el.addEventListener('click', clickToastHandler, false);
    });
};

async function clickToastHandler (e) {
    e.preventDefault();
    const copied = await copyToClipboard(this.dataset.clipboard, this);
    if (!copied) {
        window.showToast?.(this.dataset.copyError || 'Could not copy to clipboard.', 'error');
        return false;
    }

    let toast = this.dataset.toast;
    if (toast) {
        window.showToast(toast);
        return false;
    }
    return false;
}

initCopyToClipboard();
window.onEvent(function() {
    initCopyToClipboard();
});
