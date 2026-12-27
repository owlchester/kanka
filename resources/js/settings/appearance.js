const normalizeUrl = (url) => {
    try {
        return new URL(url, window.location.origin).href;
    } catch {
        return url;
    }
};

const initAppearanceSettings = () => {
    const form = document.querySelector('[data-appearance-settings]');
    if (!form) {
        return;
    }

    const updateUrl = form.getAttribute('action');
    const savingLabel = form.dataset.savingLabel || 'Saving...';
    const savedLabel = form.dataset.savedLabel || 'Saved';
    const errorMessage = form.dataset.errorMessage || 'Unable to save setting. Please try again.';
    const reloadMessage = form.dataset.reloadMessage || 'Reload the page for this to take effect.';

    let themeUrls = {};
    try {
        themeUrls = JSON.parse(form.dataset.themeUrls || '{}');
    } catch {
        themeUrls = {};
    }

    const knownThemeUrls = new Set(
        Object.values(themeUrls)
            .filter(Boolean)
            .map(normalizeUrl),
    );

    const previousValues = new Map();
    const requestTokens = new Map();
    const statusTimers = new WeakMap();
    let themeSwapToken = 0;

    form.querySelectorAll('input[type="radio"]').forEach((radio) => {
        if (radio.checked) {
            previousValues.set(radio.name, radio.value);
        }
    });

    const setRadioValue = (name, value) => {
        form.querySelectorAll(`input[type="radio"][name="${CSS.escape(name)}"]`).forEach((radio) => {
            radio.checked = radio.value === value;
        });
    };

    const setSectionStatus = (section, text, autoClear = false) => {
        const badge = section?.querySelector('[data-setting-status]');
        if (!badge) {
            return;
        }

        const existingTimer = statusTimers.get(badge);
        if (existingTimer) {
            clearTimeout(existingTimer);
            statusTimers.delete(badge);
        }

        if (!text) {
            badge.textContent = '';
            badge.classList.add('hidden');
            return;
        }

        badge.textContent = text;
        badge.classList.remove('hidden');

        if (autoClear) {
            const timer = setTimeout(() => {
                badge.textContent = '';
                badge.classList.add('hidden');
                statusTimers.delete(badge);
            }, 2000);
            statusTimers.set(badge, timer);
        }
    };

    const applyTheme = (themeKey, colorScheme = null) => {
        const nextUrl = themeUrls[themeKey];
        if (!nextUrl) {
            return false;
        }

        const syncBodyTheme = () => {
            document.body.dataset.theme = themeKey;
            if (colorScheme) {
                document.body.dataset.colorScheme = colorScheme;
            }
        };

        const normalizedNext = normalizeUrl(nextUrl);
        const token = ++themeSwapToken;

        const existingMatch = Array.from(document.head.querySelectorAll('link[rel="stylesheet"]')).find(
            (link) => normalizeUrl(link.href) === normalizedNext,
        );

        const removeOtherThemeLinks = (keepLink) => {
            document.head.querySelectorAll('link[rel="stylesheet"]').forEach((link) => {
                if (link === keepLink) {
                    return;
                }
                if (link.hasAttribute('data-dynamic-theme') || knownThemeUrls.has(normalizeUrl(link.href))) {
                    link.remove();
                }
            });
        };

        if (existingMatch) {
            removeOtherThemeLinks(existingMatch);
            syncBodyTheme();
            return true;
        }

        const nextLink = document.createElement('link');
        nextLink.rel = 'stylesheet';
        nextLink.href = nextUrl;
        nextLink.dataset.dynamicTheme = themeKey;

        nextLink.addEventListener('load', () => {
            if (token !== themeSwapToken) {
                nextLink.remove();
                return;
            }
            removeOtherThemeLinks(nextLink);
            syncBodyTheme();
        }, { once: true });

        nextLink.addEventListener('error', () => {
            nextLink.remove();
        }, { once: true });

        document.head.appendChild(nextLink);
        return true;
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
    });

    form.addEventListener('change', async (event) => {
        const target = event.target;
        if (!(target instanceof HTMLInputElement) || target.type !== 'radio') {
            return;
        }

        const name = target.name;
        const rawValue = target.value;
        const payloadValue = rawValue === '' ? null : rawValue;
        const section = target.closest('[data-setting-section]');
        const previousValue = previousValues.get(name) ?? '';
        const token = (requestTokens.get(name) ?? 0) + 1;
        requestTokens.set(name, token);

        setSectionStatus(section, savingLabel);

        let needsReload = false;
        if (name === 'theme') {
            needsReload = !applyTheme(rawValue || 'light', target.dataset.colorScheme || null);
        }

        try {
            const response = await window.axios.patch(
                updateUrl,
                { [name]: payloadValue },
                { headers: { Accept: 'application/json' } },
            );

            if (requestTokens.get(name) !== token) {
                return;
            }

            previousValues.set(name, rawValue);
            setSectionStatus(section, savedLabel, true);
            window.showToast?.(needsReload ? reloadMessage : (response.data?.message || savedLabel));
        } catch (error) {
            if (requestTokens.get(name) !== token) {
                return;
            }

            setRadioValue(name, previousValue);
            if (name === 'theme') {
                const previousRadio = form.querySelector(`input[type="radio"][name="theme"][value="${CSS.escape(previousValue)}"]`);
                applyTheme(previousValue || 'light', previousRadio?.dataset?.colorScheme || null);
            }

            setSectionStatus(section, '');
            window.showToast?.(error.response?.data?.message || errorMessage, 'error');
        }
    });
};

initAppearanceSettings();
