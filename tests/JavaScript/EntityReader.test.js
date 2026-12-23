import assert from 'node:assert/strict';
import { test } from 'node:test';
import {
    collectSections,
    collectTimelineGroups,
    findTimelineElement,
    isTimelineElement,
    postIdFromHash,
    readHash,
    resolveHashTarget,
    scrollToSection,
    sectionSlug,
} from '../../resources/js/entities/reader/navigation.js';

test('only exact post anchors can trigger post loading', () => {
    assert.equal(postIdFromHash('#post-42'), '42');
    assert.equal(postIdFromHash('#post%2D42'), '42');
    for (const hash of ['', '#post-0', '#post--1', '#post-2-extra', '#early-years-42', '#entity-details-42', '#reader-section-post-42-age-12', '#timeline-element-42', '#%E0%A4%A']) {
        assert.equal(postIdFromHash(hash), null, hash);
    }
});

test('heading hashes support Unicode and fail safely on malformed escaping', () => {
    assert.equal(readHash('#%E5%87%BA%E7%94%9F'), '出生');
    assert.equal(readHash('#early%20years'), 'early years');
    assert.equal(readHash('#%E0%A4%A'), '');
});

test('generated section names are deterministic and support international headings', () => {
    assert.equal(sectionSlug('  Éarly years & adventures! '), 'early-years-adventures');
    assert.equal(sectionSlug('出生'), '出生');
    assert.equal(sectionSlug('!!!'), 'section');
    assert.equal(sectionSlug('a'.repeat(100)).length, 64);
});

// Minimal document fixtures keep outline logic testable without a browser dependency.
const outlineFixture = () => {
    const elements = new Map();
    const document = { getElementById: (id) => elements.get(id) };
    const heading = (text, { id = '', embedded = false } = {}) => {
        const node = {
            textContent: text,
            ownerDocument: document,
            closest: () => embedded ? {} : null,
            get id() { return id; },
            set id(value) {
                id = value;
                elements.set(value, node);
            },
        };
        if (id) {
            elements.set(id, node);
        }
        return node;
    };
    const block = (id, label, headings = []) => ({
        id,
        classList: { contains: () => id.startsWith('post-') },
        querySelector: (selector) => selector === '.post-title'
            ? { textContent: label }
            : { querySelectorAll: () => headings },
    });
    const blocks = [];
    const story = { querySelectorAll: () => blocks };
    return { heading, block, blocks, story };
};

test('the outline follows document order even when posts precede the story', () => {
    const { heading, block, blocks, story } = outlineFixture();
    blocks.push(
        block('post-1', 'Before the story'),
        block('entity-entry-2', '', [heading('Early years')]),
        block('post-3', 'After the story', [heading('Travels')]),
    );
    assert.deepEqual(collectSections(story, 'Story'), [
        { id: 'post-1', label: 'Before the story', nested: false },
        { id: 'entity-entry-2', label: 'Story', nested: false },
        { id: 'reader-section-entity-entry-2-early-years', label: 'Early years', nested: true },
        { id: 'post-3', label: 'After the story', nested: false },
        { id: 'reader-section-post-3-travels', label: 'Travels', nested: true },
    ]);
});

test('existing anchors are preserved and generated anchors avoid collisions', () => {
    const { heading, block, blocks, story } = outlineFixture();
    const authored = heading('Authored', { id: 'reader-section-post-1-travels' });
    const first = heading('Travels');
    const second = heading('Travels');
    blocks.push(block('post-1', 'Journal', [authored, first, second]));

    const sections = collectSections(story, 'Story');
    assert.deepEqual(sections.map(({ id }) => id), [
        'post-1',
        'reader-section-post-1-travels',
        'reader-section-post-1-travels-2',
        'reader-section-post-1-travels-3',
    ]);
    assert.deepEqual(collectSections(story, 'Story'), sections);
});

test('loading more posts extends the outline without changing existing anchors', () => {
    const { heading, block, blocks, story } = outlineFixture();
    blocks.push(block('post-1', 'First', [heading('Travels')]));
    const initial = collectSections(story, 'Story');
    blocks.push(block('post-2', 'Second', [heading('Travels')]));
    const updated = collectSections(story, 'Story');

    assert.deepEqual(updated.slice(0, initial.length), initial);
    assert.equal(updated.at(-1).id, 'reader-section-post-2-travels');
});

test('empty headings and embedded component headings do not clutter the outline', () => {
    const { heading, block, blocks, story } = outlineFixture();
    blocks.push(block('entity-entry-2', '', [
        heading('  '),
        heading('Map controls', { embedded: true }),
        heading('  Early\n years  '),
    ]));
    assert.deepEqual(collectSections(story, 'Story').map(({ label }) => label), ['Story', 'Early years']);
});

test('pages without story content have no jump navigation', () => {
    assert.deepEqual(collectSections(null, 'Story'), []);
});

test('jumping reveals collapsed content, focuses the target, and clears both fixed navigation bars', (context) => {
    const previousDocument = globalThis.document;
    const previousWindow = globalThis.window;
    context.after(() => {
        globalThis.document = previousDocument;
        globalThis.window = previousWindow;
    });
    const removed = [];
    const post = {
        querySelector: (selector) => ({ classList: { remove: (name) => removed.push([selector, name]) } }),
    };
    const details = { tagName: 'DETAILS', open: false, parentElement: null };
    let focused = false;
    let tabindex;
    let scrolled;
    const target = {
        closest: (selector) => selector === '.post-block'
            ? post
            : { querySelector: () => ({ getBoundingClientRect: () => ({ height: 100 }) }) },
        parentElement: details,
        hasAttribute: () => false,
        setAttribute: (name, value) => { tabindex = [name, value]; },
        focus: (options) => { focused = options.preventScroll; },
        getBoundingClientRect: () => ({ top: 400 }),
    };
    globalThis.document = { getElementById: () => ({ getBoundingClientRect: () => ({ height: 52 }) }) };
    globalThis.window = {
        scrollY: 200,
        matchMedia: () => ({ matches: true }),
        scrollTo: (options) => { scrolled = options; },
    };

    scrollToSection(target);

    assert.equal(details.open, true);
    assert.equal(focused, true);
    assert.deepEqual(tabindex, ['tabindex', '-1']);
    assert.deepEqual(removed, [
        ['.entity-content', 'hidden'],
        ['.element-toggle', 'animate-collapsed'],
        ['.post-title', 'collapsed'],
    ]);
    assert.deepEqual(scrolled, { top: 432, behavior: 'instant' });
});

test('collapse controls bind once after pagination and expose their expanded state', async (context) => {
    const previousDocument = globalThis.document;
    const previousWindow = globalThis.window;
    context.after(() => {
        globalThis.document = previousDocument;
        globalThis.window = previousWindow;
    });
    const classList = () => {
        const classes = new Set();
        return {
            contains: (name) => classes.has(name),
            toggle: (name) => classes.has(name) ? classes.delete(name) : classes.add(name),
        };
    };
    const handlers = [];
    const body = { classList: classList() };
    const attributes = new Map([['aria-expanded', 'true']]);
    const control = {
        dataset: { target: '#body' },
        classList: classList(),
        addEventListener: (type, handler) => handlers.push(handler),
        hasAttribute: (name) => attributes.has(name),
        setAttribute: (name, value) => attributes.set(name, value),
    };
    let reinitialize;
    globalThis.document = {
        querySelectorAll: (selector) => selector === '[data-animate="collapse"]'
            ? [control]
            : selector === '#body' ? [body] : [],
    };
    globalThis.window = { onEvent: (callback) => { reinitialize = callback; } };
    await import('../../resources/js/animations.js');
    reinitialize();
    reinitialize();

    assert.equal(handlers.length, 1);
    const event = { target: { type: 'button', closest: () => null }, preventDefault() {} };
    handlers[0].call(control, event);
    assert.equal(body.classList.contains('hidden'), true);
    assert.equal(attributes.get('aria-expanded'), 'false');
    handlers[0].call(control, event);
    assert.equal(body.classList.contains('hidden'), false);
    assert.equal(attributes.get('aria-expanded'), 'true');
});

const timelineFixture = ({ marked = true, eraFallback = 'Era', elementFallback = 'Timeline element' } = {}) => {
    const byId = new Map();
    const classList = (initial = []) => {
        const classes = new Set(initial);
        return {
            contains: (name) => classes.has(name),
            add: (name) => classes.add(name),
            remove: (name) => classes.delete(name),
        };
    };

    const document = { getElementById: (id) => byId.get(id) ?? null };
    const storyAttrs = new Map();
    if (marked) {
        storyAttrs.set('data-reader-timeline', '');
        storyAttrs.set('data-reader-era-fallback', eraFallback);
        storyAttrs.set('data-reader-element-fallback', elementFallback);
    }

    const story = {
        ownerDocument: document,
        children: [],
        hasAttribute: (name) => storyAttrs.has(name),
        getAttribute: (name) => storyAttrs.get(name) ?? null,
        contains: (node) => Boolean(node && node._story === story),
    };

    const addEra = (id, eraText, { abbreviation = null, collapsed = false, withHeading = true, ariaExpanded = null } = {}) => {
        const eraTitleNode = withHeading ? { textContent: eraText } : null;
        const eraAbbrNode = withHeading && abbreviation !== null ? { textContent: `(${abbreviation})` } : null;
        const eraLabel = withHeading ? {
            id: `reader-era-name-${id}`,
            textContent: abbreviation ? `${eraText} (${abbreviation})` : eraText,
            _story: story,
            closest: () => null,
            querySelector: (sel) => {
                if (sel === '[data-reader-era-title]') {
                    return eraTitleNode;
                }
                if (sel === '[data-reader-era-abbr]') {
                    return eraAbbrNode;
                }
                return null;
            },
        } : null;
        if (eraLabel) {
            byId.set(eraLabel.id, eraLabel);
        }

        const eraTriggerAttrs = new Map([['data-target', `#era-items-${id}`]]);
        if (ariaExpanded !== null) {
            eraTriggerAttrs.set('aria-expanded', ariaExpanded);
        }
        const eraTrigger = {
            classList: classList(collapsed ? ['element-toggle', 'animate-collapsed'] : ['element-toggle']),
            dataset: { target: `#era-items-${id}` },
            hasAttribute: (name) => eraTriggerAttrs.has(name),
            getAttribute: (name) => eraTriggerAttrs.get(name) ?? null,
            setAttribute: (name, value) => eraTriggerAttrs.set(name, value),
            closest: () => null,
        };
        const decoyEraTrigger = {
            classList: classList(['element-toggle', 'animate-collapsed']),
            dataset: { target: `#era-items-${id}` },
            closest: (sel) => sel === '.timeline-era-body' ? {} : null,
        };

        const eraBox = {
            id: `era${id}`,
            _story: story,
            querySelector: (sel) => sel === '[data-reader-era-name]' ? eraLabel : null,
            querySelectorAll: (sel) => sel === '[data-animate="collapse"]' ? [decoyEraTrigger, eraTrigger] : [],
        };

        const list = {
            id: `era-items-${id}`,
            tagName: 'UL',
            classList: classList(collapsed ? ['timeline', 'hidden'] : ['timeline']),
            children: [],
            parentElement: story,
            previousElementSibling: eraBox,
            getAttribute: (name) => name === 'aria-labelledby' && eraLabel ? eraLabel.id : null,
        };
        byId.set(list.id, list);
        story.children.push(eraBox, list);

        const addElement = (elId, { title = '', date = null, collapsed: elCollapsed = false, rawId = null, ariaExpanded: elAriaExpanded = null, bodyLookalike = false } = {}) => {
            const actualId = rawId ?? `timeline-element-${elId}`;
            const titleNode = title !== null ? { textContent: title, closest: () => null } : null;
            const dateNode = date !== null ? { textContent: date, closest: () => null } : null;
            const body = {
                id: `timeline-element-body-${elId}`,
                classList: classList(elCollapsed ? ['timeline-item-body', 'hidden'] : ['timeline-item-body']),
            };
            byId.set(body.id, body);

            const elTriggerAttrs = new Map([['data-target', `#${body.id}`]]);
            if (elAriaExpanded !== null) {
                elTriggerAttrs.set('aria-expanded', elAriaExpanded);
            }
            const elTrigger = {
                classList: classList(elCollapsed ? ['element-toggle', 'animate-collapsed'] : ['element-toggle']),
                dataset: { target: `#${body.id}` },
                hasAttribute: (name) => elTriggerAttrs.has(name),
                getAttribute: (name) => elTriggerAttrs.get(name) ?? null,
                setAttribute: (name, value) => elTriggerAttrs.set(name, value),
                closest: () => null,
            };
            const head = {
                querySelector: (sel) => {
                    if (sel === '[data-reader-element-title]') {
                        return titleNode;
                    }
                    if (sel === '[data-reader-element-date]') {
                        return dateNode;
                    }
                    return null;
                },
            };

            const itemAttrs = new Map();
            const item = {
                id: actualId,
                tagName: 'LI',
                parentElement: list,
                _story: story,
                hasAttribute: (name) => itemAttrs.has(name),
                setAttribute: (name, value) => itemAttrs.set(name, value),
                getAttribute: (name) => itemAttrs.get(name) ?? null,
                focus: () => {},
                getBoundingClientRect: () => ({ top: 0 }),
                contains: (node) => node === body,
                closest: (sel) => sel === '.entity-grid'
                    ? { querySelector: () => ({ getBoundingClientRect: () => ({ height: 80 }) }) }
                    : null,
                querySelector: (sel) => {
                    if (sel === '.timeline-item-head') {
                        return head;
                    }
                    if (sel === `#${body.id}`) {
                        return body;
                    }
                    if (bodyLookalike && (sel === '[data-reader-element-title]' || sel === '[data-reader-element-date]')) {
                        return { textContent: 'Lookalike', closest: () => ({}) };
                    }
                    return null;
                },
                querySelectorAll: (sel) => sel === '[data-animate="collapse"]' ? [elTrigger] : [],
            };
            byId.set(actualId, item);
            list.children.push(item);

            return { item, body, elTrigger };
        };

        return { eraBox, eraTrigger, decoyEraTrigger, eraLabel, list, addElement };
    };

    return { story, document, addEra };
};

test('unmarked or missing story roots return no timeline groups', () => {
    assert.deepEqual(collectTimelineGroups(null), []);
    const { story, addEra } = timelineFixture({ marked: false });
    const era = addEra(1, 'First Age');
    era.addElement(10, { title: 'Founding' });
    assert.deepEqual(collectTimelineGroups(story), []);
});

test('timeline groups read collapsed labels, preserve zero, apply fallbacks, disambiguate duplicates, and skip empty or malformed targets', () => {
    const { story, addEra } = timelineFixture({ eraFallback: 'Époque', elementFallback: 'Élément' });

    // Empty era is omitted
    addEra(1, 'Empty Era');

    // Collapsed era with mixed elements
    const era2 = addEra(2, '  First\n  Age (FA) ', { collapsed: true });
    era2.addElement(10, { title: ' Founding of the city ', date: ' 42 FA ', collapsed: true });
    era2.addElement(11, { title: '0', date: '0' });
    era2.addElement(12, { title: 'Duplicate', date: '5 FA' });
    era2.addElement(13, { title: 'Duplicate', date: '5 FA' });
    era2.addElement(14, { title: '   ', date: null });
    era2.addElement(15, { title: 'Should skip malformed', rawId: 'timeline-element-0' });
    era2.addElement(16, { title: 'Should skip extra', rawId: 'timeline-element-16-extra' });

    // Era with blank name falls back and duplicate in a different era is not suffixed
    const era3 = addEra(3, '   ');
    era3.addElement(20, { title: 'Duplicate', date: '5 FA' });

    // Era with blank name and nonempty abbreviation keeps localized fallback before abbreviation
    const era4 = addEra(4, '   ', { abbreviation: 'AE' });
    era4.addElement(22, { title: 'After blank era', date: '1 AE' });

    // Era with zero name and whitespace-only abbreviation preserves zero and drops empty parens
    const era5 = addEra(5, '0', { abbreviation: '   ' });
    era5.addElement(23, { title: 'Zero era', date: '0' });

    // Era whose Blade sr-only fallback is already in titleNode does not double-prefix
    const era6 = addEra(6, 'Époque #6', { abbreviation: 'AE' });
    era6.addElement(24, { title: 'Pre-filled era fallback', date: null });

    // Nested lookalike list inside a post block and malformed direct list are ignored
    story.children.push(
        {
            tagName: 'ARTICLE',
            classList: { contains: () => false },
            id: 'post-1',
            children: [{
                tagName: 'UL',
                id: 'era-items-999',
                classList: { contains: (c) => c === 'timeline' },
                children: [{ tagName: 'LI', id: 'timeline-element-999' }],
            }],
        },
        {
            tagName: 'UL',
            id: 'era-items-0',
            classList: { contains: (c) => c === 'timeline' },
            children: [{ tagName: 'LI', id: 'timeline-element-998' }],
        },
    );

    const groups = collectTimelineGroups(story);
    assert.deepEqual(groups, [
        {
            id: 'era-items-2',
            label: 'First Age (FA)',
            elements: [
                { id: 'timeline-element-10', label: 'Founding of the city — 42 FA' },
                { id: 'timeline-element-11', label: '0 — 0' },
                { id: 'timeline-element-12', label: 'Duplicate — 5 FA (#12)' },
                { id: 'timeline-element-13', label: 'Duplicate — 5 FA (#13)' },
                { id: 'timeline-element-14', label: 'Élément #14' },
            ],
        },
        {
            id: 'era-items-3',
            label: 'Époque #3',
            elements: [
                { id: 'timeline-element-20', label: 'Duplicate — 5 FA' },
            ],
        },
        {
            id: 'era-items-4',
            label: 'Époque #4 (AE)',
            elements: [
                { id: 'timeline-element-22', label: 'After blank era — 1 AE' },
            ],
        },
        {
            id: 'era-items-5',
            label: '0',
            elements: [
                { id: 'timeline-element-23', label: 'Zero era — 0' },
            ],
        },
        {
            id: 'era-items-6',
            label: 'Époque #6 (AE)',
            elements: [
                { id: 'timeline-element-24', label: 'Pre-filled era fallback' },
            ],
        },
    ]);

    // Refreshing after adding an item updates cleanly without duplicating
    era3.addElement(21, { title: 'Added later', date: '9 SA' });
    const refreshed = collectTimelineGroups(story);
    assert.equal(refreshed.length, 5);
    assert.equal(refreshed[1].elements.length, 2);
    assert.deepEqual(refreshed[1].elements[1], { id: 'timeline-element-21', label: 'Added later — 9 SA' });
});

test('timeline groups collect all 200+ elements in order', () => {
    const { story, addEra } = timelineFixture();
    const era = addEra(1, 'Long Era', { collapsed: true });
    for (let i = 1; i <= 220; i++) {
        era.addElement(i, { title: `Event ${i}`, date: `${i} AE`, collapsed: true });
    }
    const groups = collectTimelineGroups(story);
    assert.equal(groups.length, 1);
    assert.equal(groups[0].elements.length, 220);
    assert.equal(groups[0].elements[0].label, 'Event 1 — 1 AE');
    assert.equal(groups[0].elements[219].label, 'Event 220 — 220 AE');
});

test('jumping to a timeline element reveals only the chosen era and element before focus and measurement, leaving siblings intact', (context) => {
    const previousDocument = globalThis.document;
    const previousWindow = globalThis.window;
    context.after(() => {
        globalThis.document = previousDocument;
        globalThis.window = previousWindow;
    });

    const { story, document, addEra } = timelineFixture();
    const era1 = addEra(1, 'Era One', { collapsed: true, ariaExpanded: 'false' });
    const el1 = era1.addElement(10, { title: 'Target', collapsed: true, ariaExpanded: 'false' });
    const el2 = era1.addElement(11, { title: 'Sibling', collapsed: true, ariaExpanded: 'false' });
    const era2 = addEra(2, 'Era Two', { collapsed: true, ariaExpanded: 'false' });
    const el3 = era2.addElement(20, { title: 'Other Era Item', collapsed: true });

    const events = [];
    el1.item.focus = (opts) => {
        events.push([
            'focus',
            opts.preventScroll,
            era1.list.classList.contains('hidden'),
            el1.body.classList.contains('hidden'),
        ]);
    };
    el1.item.getBoundingClientRect = () => {
        events.push([
            'measure',
            era1.list.classList.contains('hidden'),
            el1.body.classList.contains('hidden'),
        ]);
        return { top: 300 };
    };

    const scrolled = [];
    let reducedMotion = true;
    globalThis.document = {
        getElementById: (id) => id === 'header'
            ? { getBoundingClientRect: () => ({ height: 48 }) }
            : document.getElementById(id),
    };
    globalThis.window = {
        scrollY: 100,
        matchMedia: () => ({ matches: reducedMotion }),
        scrollTo: (opts) => scrolled.push(opts),
    };

    assert.equal(isTimelineElement(el1.item, story), true);
    scrollToSection(el1.item);

    // Reveal happened before focus and geometry measurement
    assert.deepEqual(events, [
        ['focus', true, false, false],
        ['measure', false, false],
    ]);
    assert.equal(el1.item.getAttribute('tabindex'), '-1');
    assert.equal(era1.eraTrigger.classList.contains('animate-collapsed'), false);
    assert.equal(era1.eraTrigger.getAttribute('aria-expanded'), 'true');
    assert.equal(era1.decoyEraTrigger.classList.contains('animate-collapsed'), true);
    assert.equal(el1.elTrigger.classList.contains('animate-collapsed'), false);
    assert.equal(el1.elTrigger.getAttribute('aria-expanded'), 'true');

    // Sibling element and unaffected era stay collapsed
    assert.equal(el2.body.classList.contains('hidden'), true);
    assert.equal(el2.elTrigger.classList.contains('animate-collapsed'), true);
    assert.equal(era2.list.classList.contains('hidden'), true);
    assert.equal(era2.eraTrigger.classList.contains('animate-collapsed'), true);
    assert.equal(el3.body.classList.contains('hidden'), true);

    assert.deepEqual(scrolled[0], { top: 256, behavior: 'instant' });

    // Repeated jump is idempotent and normal motion uses smooth scrolling
    reducedMotion = false;
    scrollToSection(el1.item);
    assert.equal(era1.list.classList.contains('hidden'), false);
    assert.equal(el1.body.classList.contains('hidden'), false);
    assert.deepEqual(scrolled[1], { top: 256, behavior: 'smooth' });

    // Gating revealTimeline: false preserves collapsed state for desktop hash visits
    scrollToSection(el3.item, { revealTimeline: false });
    assert.equal(era2.list.classList.contains('hidden'), true);
    assert.equal(el3.body.classList.contains('hidden'), true);

    // Desktop hash on an open era focuses and scrolls the item while leaving its collapsed body hidden
    const openEraDesktop = addEra(5, 'Open Desktop Era', { collapsed: false });
    const openEraCollapsedEl = openEraDesktop.addElement(50, { title: 'Desktop Open Era Item', collapsed: true });
    let desktopFocused = false;
    openEraCollapsedEl.item.focus = (opts) => { desktopFocused = opts.preventScroll; };
    openEraCollapsedEl.item.getBoundingClientRect = () => ({ top: 450 });
    scrollToSection(openEraCollapsedEl.item, { revealTimeline: false });
    assert.equal(desktopFocused, true);
    assert.equal(openEraCollapsedEl.body.classList.contains('hidden'), true);
    assert.equal(openEraCollapsedEl.elTrigger.classList.contains('animate-collapsed'), true);
    assert.deepEqual(scrolled.at(-1), { top: 406, behavior: 'smooth' });

    // Remaining collapsed/open combinations
    const era3 = addEra(3, 'Era Three', { collapsed: true });
    const el4 = era3.addElement(30, { title: 'Collapsed era, open element', collapsed: false });
    scrollToSection(el4.item);
    assert.equal(era3.list.classList.contains('hidden'), false);
    assert.equal(era3.eraTrigger.classList.contains('animate-collapsed'), false);
    assert.equal(el4.body.classList.contains('hidden'), false);

    const era4 = addEra(4, 'Era Four', { collapsed: false });
    const el5 = era4.addElement(40, { title: 'Open era, collapsed element', collapsed: true });
    scrollToSection(el5.item);
    assert.equal(era4.list.classList.contains('hidden'), false);
    assert.equal(el5.body.classList.contains('hidden'), false);
    assert.equal(el5.elTrigger.classList.contains('animate-collapsed'), false);
});

test('findTimelineElement resolves structurally verified timeline rows even when an article heading shares the same ID', () => {
    const { story, addEra } = timelineFixture();
    const era = addEra(1, 'First Age', { collapsed: true });
    const realRow = era.addElement(10, { title: 'Real Element', collapsed: true });

    // Colliding heading inside an entry block precedes the timeline in story.children
    story.children.unshift({
        tagName: 'ARTICLE',
        id: 'entity-entry-1',
        classList: { contains: () => false },
        children: [{ tagName: 'H3', id: 'timeline-element-10' }],
    });

    assert.equal(findTimelineElement(story, 'timeline-element-10'), realRow.item);
    assert.equal(findTimelineElement(story, 'timeline-element-0'), null);
    assert.equal(findTimelineElement(story, 'entity-entry-1'), null);

    // Removing the real row returns null instead of falling back to the colliding article heading
    era.list.children.length = 0;
    assert.equal(findTimelineElement(story, 'timeline-element-10'), null);
});

test('resolveHashTarget respects readerTargetKind on stale timeline history visits without breaking section or desktop visits', () => {
    const { story, document, addEra } = timelineFixture();
    const era = addEra(1, 'First Age', { collapsed: true });
    const realRow = era.addElement(10, { title: 'Real Element', collapsed: true });
    const collidingHeading = { tagName: 'H3', id: 'timeline-element-10' };

    const originalGetById = document.getElementById;
    document.getElementById = (id) => id === 'timeline-element-10' ? collidingHeading : originalGetById(id);
    // Simulate document-wide lookup hitting the earlier H3 while realRow is in era.list
    const docOnlyHeading = {
        ...story,
        ownerDocument: { getElementById: (id) => id === 'timeline-element-10' ? collidingHeading : originalGetById(id) },
    };

    // Live mobile timeline history visit and initial mobile deep link prefer real LI over earlier H3
    assert.equal(resolveHashTarget(docOnlyHeading, 'timeline-element-10', { kind: 'timeline', mobile: true }), realRow.item);
    assert.equal(resolveHashTarget(docOnlyHeading, 'timeline-element-10', { kind: null, mobile: true }), realRow.item);

    // Explicit section history visit and desktop visit without timeline kind hit the article H3
    assert.equal(resolveHashTarget(docOnlyHeading, 'timeline-element-10', { kind: 'section', mobile: true }), collidingHeading);
    assert.equal(resolveHashTarget(docOnlyHeading, 'timeline-element-10', { kind: null, mobile: false }), collidingHeading);

    // Once the real LI is removed, a stale timeline history visit returns null instead of jumping to the colliding H3
    era.list.children.length = 0;
    assert.equal(resolveHashTarget(docOnlyHeading, 'timeline-element-10', { kind: 'timeline', mobile: true }), null);
    assert.equal(resolveHashTarget(docOnlyHeading, 'timeline-element-10', { kind: 'timeline', mobile: false }), null);
});
