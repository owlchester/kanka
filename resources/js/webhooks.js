const initWebhooksForm = () => {
    let selector = document.getElementById('webhook-selector');
    if (!selector || selector.dataset.loaded === '1') {
        return false;
    }
    selector.dataset.loaded = '1';
    selector.addEventListener('change', function (e) {
        e.preventDefault();
        let selected = this.options[this.selectedIndex];
        document.querySelector('.webhook-subform').classList.add('hidden');
        document.querySelector(selected.dataset.target)?.classList.remove('hidden');
    });
};
initWebhooksForm();

window.onEvent(initWebhooksForm);
