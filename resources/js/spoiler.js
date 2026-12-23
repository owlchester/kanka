const revealSpoiler = (el) => {
    el.classList.add('spoiler-revealed');
    el.setAttribute('aria-expanded', 'true');
    el.removeAttribute('tabindex');
};

export const initSpoilers = (root = document) => {
    root.querySelectorAll('.spoiler:not(.spoiler-revealed)').forEach((el) => {
        if (el.closest('[contenteditable="true"]')) {
            return;
        }
        if (!el.hasAttribute('role')) {
            el.setAttribute('role', 'button');
        }
        if (!el.hasAttribute('tabindex')) {
            el.setAttribute('tabindex', '0');
        }
        if (!el.hasAttribute('aria-expanded')) {
            el.setAttribute('aria-expanded', 'false');
        }
    });
};

if (typeof document !== 'undefined') {
    document.addEventListener('click', (event) => {
        const spoiler = event.target?.closest?.('.spoiler:not(.spoiler-revealed)');
        if (!spoiler || spoiler.closest('[contenteditable="true"]')) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();
        revealSpoiler(spoiler);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Enter' && event.key !== ' ') {
            return;
        }

        const spoiler = event.target?.closest?.('.spoiler:not(.spoiler-revealed)');
        if (!spoiler || spoiler.closest('[contenteditable="true"]')) {
            return;
        }

        event.preventDefault();
        revealSpoiler(spoiler);
    });
}
