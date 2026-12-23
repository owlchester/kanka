export const readHash = (hash) => {
    try {
        return decodeURIComponent(hash.replace(/^#/, ''));
    } catch {
        return '';
    }
};

export const postIdFromHash = (hash) => readHash(hash).match(/^post-([1-9]\d*)$/)?.[1] ?? null;

export const sectionSlug = (text) => text.normalize('NFKD')
    .replace(/\p{M}/gu, '')
    .toLowerCase()
    .replace(/[^\p{L}\p{N}]+/gu, '-')
    .replace(/^-|-$/g, '')
    .slice(0, 64) || 'section';

export const collectSections = (story, storyLabel) => {
    if (!story) {
        return [];
    }

    const sections = [];
    story.querySelectorAll('.box-entity-entry, .post-block').forEach((block) => {
        const isPost = block.classList.contains('post-block');
        const label = isPost ? block.querySelector('.post-title')?.textContent.trim() : storyLabel;
        if (block.id && label) {
            sections.push({ id: block.id, label, nested: false });
        }

        const body = block.querySelector(isPost ? '.post-body' : '.entity-content');
        body?.querySelectorAll('h1, h2, h3, h4, h5, h6').forEach((heading) => {
            // Embedded interactive components aren't part of the author's outline.
            if (heading.closest('.js-map-preview')) {
                return;
            }
            const label = heading.textContent.trim().replace(/\s+/g, ' ');
            if (!label) {
                return;
            }
            if (!heading.id) {
                const base = `reader-section-${block.id}-${sectionSlug(label)}`;
                let id = base;
                let suffix = 2;
                while (heading.ownerDocument.getElementById(id)) {
                    id = `${base}-${suffix++}`;
                }
                heading.id = id;
            }
            sections.push({ id: heading.id, label, nested: true });
        });
    });
    return sections;
};

const TIMELINE_LIST_PATTERN = /^era-items-([1-9]\d*)$/;
const TIMELINE_ELEMENT_PATTERN = /^timeline-element-([1-9]\d*)$/;

const normalizeText = (text) => (typeof text === 'string' ? text.trim().replace(/\s+/g, ' ') : '');

const isTimelineRoot = (story) => Boolean(
    story && (story.hasAttribute ? story.hasAttribute('data-reader-timeline') : story.dataset?.readerTimeline !== undefined),
);

const readFallbackLabel = (story, attr, datasetKey, fallback) => {
    const value = story?.getAttribute?.(attr) ?? story?.dataset?.[datasetKey];
    return normalizeText(value) || fallback;
};

const readEraText = (labelNode, eraId, eraFallback) => {
    if (!labelNode) {
        return `${eraFallback} #${eraId}`;
    }

    const titleNode = labelNode.querySelector?.('[data-reader-era-title]');
    if (titleNode) {
        const name = normalizeText(titleNode.textContent) || `${eraFallback} #${eraId}`;
        const abbrNode = labelNode.querySelector?.('[data-reader-era-abbr]');
        const abbr = normalizeText(abbrNode?.textContent);
        return abbr && !/^\(\s*\)$/.test(abbr) ? `${name} ${abbr}` : name;
    }

    return normalizeText(labelNode.textContent) || `${eraFallback} #${eraId}`;
};

const resolveEraLabel = (story, list, eraId, eraFallback) => {
    const labelledBy = list.getAttribute?.('aria-labelledby')?.trim();
    if (labelledBy) {
        const eraBox = list.previousElementSibling;
        const eraBoxLabel = eraBox?.id === `era${eraId}`
            ? eraBox.querySelector?.('[data-reader-era-name]')
            : null;
        const docLabel = (story.ownerDocument ?? globalThis.document)?.getElementById?.(labelledBy);
        const labelNode = eraBoxLabel?.id === labelledBy
            ? eraBoxLabel
            : (docLabel
                && (!story.contains || story.contains(docLabel))
                && !docLabel.closest?.('.post-block, .box-entity-entry, .timeline-era-body, ul.timeline')
                ? docLabel
                : null);

        if (labelNode) {
            return readEraText(labelNode, eraId, eraFallback);
        }
    }

    return `${eraFallback} #${eraId}`;
};

const findCollapseTrigger = (container, targetSelector, excludedAncestor) => {
    if (!container) {
        return null;
    }

    const triggers = container.querySelectorAll?.('[data-animate="collapse"]') ?? [];
    for (const trigger of triggers) {
        if (excludedAncestor && trigger.closest?.(excludedAncestor)) {
            continue;
        }
        const target = trigger.dataset?.target ?? trigger.getAttribute?.('data-target');
        if (target === targetSelector) {
            return trigger;
        }
    }

    return null;
};

const syncExpandedTrigger = (trigger) => {
    if (!trigger) {
        return;
    }
    trigger.classList?.remove('animate-collapsed');
    if (trigger.hasAttribute?.('aria-expanded')) {
        trigger.setAttribute('aria-expanded', 'true');
    }
};

export const findTimelineElement = (story, id) => {
    if (!isTimelineRoot(story) || !TIMELINE_ELEMENT_PATTERN.test(id ?? '')) {
        return null;
    }

    for (const list of Array.from(story.children ?? story.querySelectorAll?.(':scope > ul.timeline[id^="era-items-"]') ?? [])) {
        if (list.tagName?.toUpperCase() !== 'UL' || !list.classList?.contains?.('timeline') || !TIMELINE_LIST_PATTERN.test(list.id ?? '')) {
            continue;
        }
        for (const item of Array.from(list.children ?? [])) {
            if (item.tagName?.toUpperCase() === 'LI' && item.id === id) {
                return item;
            }
        }
    }

    return null;
};

export const isTimelineElement = (target, story = null) => {
    if (!target || target.tagName?.toUpperCase() !== 'LI' || !TIMELINE_ELEMENT_PATTERN.test(target.id ?? '')) {
        return false;
    }

    const list = target.parentElement;
    if (!list || list.tagName?.toUpperCase() !== 'UL' || !list.classList?.contains?.('timeline') || !TIMELINE_LIST_PATTERN.test(list.id ?? '')) {
        return false;
    }

    const root = list.parentElement;
    if (!isTimelineRoot(root)) {
        return false;
    }

    return !story || root === story;
};

export const resolveHashTarget = (story, id, { kind = null, mobile = false } = {}) => {
    if (!id) {
        return null;
    }
    if (kind === 'timeline') {
        return findTimelineElement(story, id);
    }
    if (kind === 'section') {
        return (story?.ownerDocument ?? globalThis.document)?.getElementById?.(id) ?? null;
    }
    return (mobile ? findTimelineElement(story, id) : null)
        ?? (story?.ownerDocument ?? globalThis.document)?.getElementById?.(id)
        ?? null;
};

const revealTimelineElement = (target) => {
    if (!isTimelineElement(target)) {
        return;
    }

    const elementId = target.id.match(TIMELINE_ELEMENT_PATTERN)[1];
    const list = target.parentElement;
    const eraId = list.id.match(TIMELINE_LIST_PATTERN)[1];

    list.classList.remove('hidden');

    const eraBox = list.previousElementSibling;
    if (eraBox?.id === `era${eraId}`) {
        syncExpandedTrigger(findCollapseTrigger(eraBox, `#era-items-${eraId}`, '.timeline-era-body'));
    }

    const bodyId = `timeline-element-body-${elementId}`;
    const body = target.querySelector?.(`#${bodyId}`)
        ?? (() => {
            const candidate = (target.ownerDocument ?? globalThis.document)?.getElementById?.(bodyId);
            return candidate && (!target.contains || target.contains(candidate)) ? candidate : null;
        })();
    body?.classList?.remove('hidden');
    syncExpandedTrigger(findCollapseTrigger(target, `#${bodyId}`, '.timeline-item-body'));
};

export const collectTimelineGroups = (story) => {
    if (!isTimelineRoot(story)) {
        return [];
    }

    const eraFallback = readFallbackLabel(story, 'data-reader-era-fallback', 'readerEraFallback', 'Era');
    const elementFallback = readFallbackLabel(story, 'data-reader-element-fallback', 'readerElementFallback', 'Timeline element');
    const lists = Array.from(story.children ?? story.querySelectorAll?.(':scope > ul.timeline[id^="era-items-"]') ?? []);
    const groups = [];

    for (const list of lists) {
        if (list.tagName?.toUpperCase() !== 'UL' || !list.classList?.contains?.('timeline')) {
            continue;
        }
        const eraMatch = list.id?.match(TIMELINE_LIST_PATTERN);
        if (!eraMatch) {
            continue;
        }
        const eraId = eraMatch[1];
        const rawElements = [];

        for (const item of Array.from(list.children ?? [])) {
            if (item.tagName?.toUpperCase() !== 'LI') {
                continue;
            }
            const itemMatch = item.id?.match(TIMELINE_ELEMENT_PATTERN);
            if (!itemMatch) {
                continue;
            }
            const elementId = itemMatch[1];
            const head = item.querySelector?.('.timeline-item-head') ?? item;
            const titleNode = head.querySelector?.('[data-reader-element-title]');
            const dateNode = head.querySelector?.('[data-reader-element-date]');
            const rawTitle = titleNode && !titleNode.closest?.('.timeline-item-body')
                ? normalizeText(titleNode.textContent)
                : '';
            const rawDate = dateNode && !dateNode.closest?.('.timeline-item-body')
                ? normalizeText(dateNode.textContent)
                : '';
            const title = rawTitle || `${elementFallback} #${elementId}`;
            const label = rawDate ? `${title} — ${rawDate}` : title;
            rawElements.push({ id: item.id, elementId, label });
        }

        if (rawElements.length === 0) {
            continue;
        }

        const counts = new Map();
        for (const element of rawElements) {
            counts.set(element.label, (counts.get(element.label) ?? 0) + 1);
        }

        const elements = rawElements.map(({ id, elementId, label }) => ({
            id,
            label: counts.get(label) > 1 ? `${label} (#${elementId})` : label,
        }));

        groups.push({
            id: list.id,
            label: resolveEraLabel(story, list, eraId, eraFallback),
            elements,
        });
    }

    return groups;
};

export const scrollToSection = (target, { revealTimeline = true } = {}) => {
    const post = target.closest('.post-block');
    if (post) {
        post.querySelector('.entity-content')?.classList.remove('hidden');
        post.querySelector('.element-toggle')?.classList.remove('animate-collapsed');
        post.querySelector('.post-title')?.classList.remove('collapsed');
    }
    if (revealTimeline) {
        revealTimelineElement(target);
    }
    for (let parent = target.parentElement; parent; parent = parent.parentElement) {
        if (parent.tagName === 'DETAILS') {
            parent.open = true;
        }
    }

    if (!target.hasAttribute('tabindex')) {
        target.setAttribute('tabindex', '-1');
    }
    target.focus({ preventScroll: true });
    const header = document.getElementById('header');
    const navigation = target.closest('.entity-grid')?.querySelector('.entity-mobile-navigation');
    const offset = (header?.getBoundingClientRect().height ?? 0)
        + (navigation?.getBoundingClientRect().height ?? 0) + 16;
    window.scrollTo({
        top: Math.max(0, window.scrollY + target.getBoundingClientRect().top - offset),
        behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
    });
};
