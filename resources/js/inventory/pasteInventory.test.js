import { deepStrictEqual } from 'node:assert';
import { test } from 'node:test';
import { parseInventoryList, pasteItemLimit } from './pasteInventory.js';

test('parses quantity prefixes, suffixes, and Markdown list markers', () => {
    deepStrictEqual(parseInventoryList('  3 Healing potions\r\n\r\n- Rope x2\n1. 4× Torch\r• Map (0)\n- [ ] Rations\n10-Foot Pole'), {
        items: [
            { name: 'Healing potions', amount: 3 },
            { name: 'Rope', amount: 2 },
            { name: 'Torch', amount: 4 },
            { name: 'Map', amount: 0 },
            { name: 'Rations', amount: 1 },
            { name: '10-Foot Pole', amount: 1 },
        ],
    });
});

test('preserves every pasted row and ignores blank lines', () => {
    deepStrictEqual(parseInventoryList('  \nRope\n\nRope x2'), {
        items: [{ name: 'Rope', amount: 1 }, { name: 'Rope', amount: 2 }],
    });
    deepStrictEqual(parseInventoryList(' \n\t'), { items: [] });
});

test('reports the original line for invalid quantities and names', () => {
    for (const input of ['-2 Rope', 'Rope x2.5', '1000000001 Rope']) {
        deepStrictEqual(parseInventoryList(`Torch\n\n${input}`), { error: 'invalid_quantity', line: 3 });
    }
    deepStrictEqual(parseInventoryList('🧰'.repeat(192)), { error: 'long_name', line: 1 });
    deepStrictEqual(parseInventoryList(Array(pasteItemLimit + 1).fill('Torch').join('\n')), {
        error: 'too_many',
        line: pasteItemLimit + 1,
    });
});
