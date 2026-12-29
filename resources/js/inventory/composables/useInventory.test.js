import test from 'node:test';
import assert from 'node:assert/strict';
import { useInventory } from './useInventory.js';
import { inventoryIcon } from '../utils/art.js';

function workspace(context, patch) {
    const previous = globalThis.window;
    context.after(() => { globalThis.window = previous; });
    globalThis.window = { axios: { patch } };
    const inventory = useInventory('/inventory', 1);
    inventory.items.value = [{ id: 1, display_name: 'Potion', amount: 3, charges: '3/5', is_equipped: false }];
    return inventory;
}

test('consecutive uses save in order, with no stale flash, and undo restores only the latest use', async context => {
    const requests = [];
    const inventory = workspace(context, (_, patch) => new Promise(resolve => {
        requests.push({ patch, resolve: () => resolve({ data: { data: { id: 1, ...patch } } }) });
    }));
    const item = inventory.items.value[0];
    const first = inventory.stepAmount(item, -1);
    const second = inventory.stepAmount(item, -1);
    assert.equal(inventory.items.value[0].amount, 1);
    await Promise.resolve();
    assert.equal(requests.length, 1);
    requests[0].resolve();
    await first;
    assert.equal(inventory.items.value[0].amount, 1);
    requests[1].resolve();
    await second;
    const undo = inventory.undoUse();
    await Promise.resolve();
    requests[2].resolve();
    await undo;
    assert.deepEqual(requests.map(request => request.patch.amount), [2, 1, 2]);
    assert.equal(inventory.items.value[0].amount, 2);
    assert.equal(inventory.feedback.value, null);
});

test('a failed edit restores the last confirmed state and leaves other entries alone', async context => {
    const inventory = workspace(context, async (_, patch) => {
        if (patch.amount === 1) throw new Error('Offline');
        return { data: { data: { id: 1, ...patch } } };
    });
    const item = inventory.items.value[0];
    await inventory.stepAmount(item, -1);
    assert.equal(inventory.feedback.value.undo.remaining, 2);
    const second = inventory.stepAmount(item, -1);
    inventory.items.value.unshift({ id: 2, amount: 5 });
    await second;
    assert.deepEqual(inventory.items.value.map(row => row.amount), [5, 2]);
    assert.equal(inventory.feedback.value, null);
});

test('equipped totals fall back to the full inventory when nothing is equipped', context => {
    const inventory = workspace(context);
    inventory.prefs.equippedSummaryOnly = true;
    assert.equal(inventory.summary.value.totalQty, 3);
    inventory.items.value.push({ id: 2, amount: 1, is_equipped: true });
    assert.equal(inventory.summary.value.totalQty, 1);
});

test('icons prefer Object metadata and fall back to the item name', () => {
    assert.match(inventoryIcon({ display_name: 'Potion of healing' }), /bubbling-potion/);
    assert.match(inventoryIcon({ item: { type: 'Sword' }, display_name: 'Golden Ring' }), /ra-sword/);
    assert.match(inventoryIcon({ item: { tags: [{ name: 'Scrolls' }] } }), /scroll-unfurled/);
    assert.match(inventoryIcon({ name: 'Spring' }), /treasure-chest/);
});

test('deleteSection clears removed ids from selectedIds and renameSection skips API for empty virtual sections', async context => {
    const previous = globalThis.window;
    context.after(() => { globalThis.window = previous; });
    const calls = [];
    globalThis.window = {
        axios: {
            delete: async (url, config) => {
                calls.push({ method: 'delete', url, config });
                return { data: { data: { deleted: 1 } } };
            },
            patch: async (url, payload) => {
                calls.push({ method: 'patch', url, payload });
                return { data: { data: { updated: 0, to: payload.to } } };
            },
        },
    };

    const inventory = useInventory('/inventory', 1);
    inventory.urls.value = { sections_delete: '/sections', sections_rename: '/sections/rename' };
    inventory.items.value = [
        { id: 10, display_name: 'Torch', amount: 1, position: 'Pack' },
        { id: 11, display_name: 'Rope', amount: 1, position: 'Belt' },
    ];
    inventory.selectedIds.value = [10, 11];

    inventory.addVirtualSection('Empty Pouch');
    const renamed = await inventory.renameSection('Empty Pouch', 'Spare Pouch');
    assert.equal(renamed, true);
    assert.equal(calls.length, 0);

    const deleted = await inventory.deleteSection('Pack');
    assert.equal(deleted, true);
    assert.deepEqual(inventory.selectedIds.value, [11]);
    assert.deepEqual(inventory.items.value.map(i => i.id), [11]);
});

test('bulkAction notifies and returns null on failure instead of throwing', async context => {
    const previous = globalThis.window;
    context.after(() => { globalThis.window = previous; });
    const toasts = [];
    globalThis.window = {
        showToast: (msg, type) => toasts.push({ msg, type }),
        axios: {
            post: async () => {
                throw { response: { data: { message: 'Forbidden' } } };
            },
        },
    };

    const inventory = useInventory('/inventory', 1);
    inventory.urls.value = { bulk: '/bulk' };
    inventory.selectedIds.value = [1];

    const result = await inventory.bulkAction('delete');
    assert.equal(result, null);
    assert.deepEqual(toasts, [{ msg: 'Forbidden', type: 'error' }]);
});

test('allKnownPositions deduplicates case-insensitively and prefers current entity section casing', context => {
    const inventory = workspace(context);
    inventory.positions.value = ['Left hand', 'Belt', 'belt'];
    inventory.items.value = [
        { id: 1, display_name: 'Shield+1', amount: 1, position: 'Left Hand' },
    ];
    inventory.addVirtualSection('Right Hand');
    inventory.positions.value.push('right hand');

    assert.deepEqual(inventory.allKnownPositions.value, ['Belt', 'Left Hand', 'Right Hand']);
});
