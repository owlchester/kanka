import test from 'node:test';
import assert from 'node:assert/strict';
import { extractElementProps, parseBoundValue } from '../../resources/js/utility/extractElementProps.js';

function fakeElement(attrs) {
    return {
        attributes: Object.entries(attrs).map(([name, value]) => ({ name, value })),
    };
}

test('parseBoundValue handles primitives, numbers, single-quoted strings, and JSON', () => {
    assert.equal(parseBoundValue(' true '), true);
    assert.equal(parseBoundValue('false'), false);
    assert.equal(parseBoundValue('null'), null);
    assert.equal(parseBoundValue('undefined'), undefined);
    assert.equal(parseBoundValue('0'), 0);
    assert.equal(parseBoundValue('1'), 1);
    assert.equal(parseBoundValue('42.5'), 42.5);
    assert.equal(parseBoundValue("'only_relations'"), 'only_relations');
    assert.deepEqual(parseBoundValue('{"a":1,"b":"ok"}'), { a: 1, b: 'ok' });
});

test('extractElementProps converts kebab-case, preserves declared snake_case, and skips DOM attrs', () => {
    const NavSwitcher = {
        props: {
            user_id: String,
            has_alerts: Boolean,
            campaign_id: undefined,
            impersonation: Object,
        },
    };

    const el = fakeElement({
        class: 'foo bar',
        id: 'switcher',
        style: 'color: red',
        'data-test': 'ignored',
        user_id: '7',
        'navigation-label': 'Toggle navigation',
        ':has_alerts': 'true',
        ':impersonation': '{"label":"Acting as Mira"}',
    });

    assert.deepEqual(extractElementProps(el, NavSwitcher), {
        user_id: '7',
        navigationLabel: 'Toggle navigation',
        has_alerts: true,
        impersonation: { label: 'Acting as Mira' },
    });
});

test('extractElementProps coerces Boolean props for 0/1 and empty strings', () => {
    const Whiteboard = {
        props: {
            readonly: Boolean,
            creator: Boolean,
            user: Boolean,
            whiteboard: Number,
        },
    };

    const el = fakeElement({
        ':readonly': '0',
        ':creator': '1',
        user: '',
        ':whiteboard': '99',
    });

    assert.deepEqual(extractElementProps(el, Whiteboard), {
        readonly: false,
        creator: true,
        user: false,
        whiteboard: 99,
    });
});
