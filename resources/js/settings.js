/** Included on various settings subpages **/
import './settings/appearance';

const registerBoosters = () => {
    const focusModal = document.getElementById('focus-modal');
    if (focusModal) {
        window.openDialog(focusModal.dataset.target, focusModal.dataset.url);
    }
};
registerBoosters();
