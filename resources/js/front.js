
window.onload = function () {
    const wrapper = document.getElementById('nav-mobile-toggler');
    if (wrapper) {
        wrapper.addEventListener('click', () => {
            wrapper.classList.toggle('open');
        });
    }

    window.initDialogs();
    initRoadmap();
};

const initRoadmap = () => {
    const loadedModal = document.querySelector('[name="open-dialog"]');

    if (loadedModal) {
        window.openDialog(loadedModal.value);
    }
};

import './utility/dialog';
