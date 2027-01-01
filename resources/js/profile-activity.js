import { delegate } from 'tippy.js';
import 'tippy.js/dist/tippy.css';

export function initProfileActivity(activity) {
    const days = Array.from(activity.querySelectorAll('button'));
    let current;
    delegate(activity, {
        target: 'button',
        trigger: 'mouseenter focus click',
        content: day => day.getAttribute('aria-label'),
        aria: { content: null },
        theme: 'kanka',
        delay: 0,
        duration: [75, 0],
        // Anchor from the top on the front layout, where the body can exceed the viewport.
        popperOptions: {
            modifiers: [{ name: 'computeStyles', options: { adaptive: false } }],
        },
        onShow(instance) {
            current?.hide();
            current = instance;
        },
    });

    activity.addEventListener('focusin', event => {
        activity.querySelector('[tabindex="0"]').tabIndex = -1;
        event.target.tabIndex = 0;
    });
    activity.addEventListener('keydown', event => {
        if (event.key === 'Escape') {
            current?.hide();
            return;
        }
        const step = { ArrowLeft: -7, ArrowRight: 7, ArrowUp: -1, ArrowDown: 1 }[event.key];
        if (!step) return;
        event.preventDefault();
        days[days.indexOf(event.target) + step]?.focus();
    });
}
