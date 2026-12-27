import test from 'node:test'
import assert from 'node:assert/strict'
import { canDrop, layerOrder, pinOrder } from './legendOrder.js'

const groups = [
    { id: 1, name: 'Towns', position: 1 },
    { id: 2, name: 'Wilds', position: 2 },
    { id: 3, name: 'Campsites', parent_id: 2, position: 3 },
]
const pins = [
    { id: 1, name: 'Harbour', group_id: 1, position: 1 },
    { id: 2, name: 'Inn', group_id: 1, position: 2 },
    { id: 3, name: 'Cave', group_id: null },
]
const inside = (key, targetKey) => ({ key, targetKey, where: 'inside' })
const visible = (order, search = '', collapsed = new Set()) =>
    order.visible(search, collapsed, true).map(row => row.key)

test('search reveals collapsed matches and empty groups without changing the saved expansion state', () => {
    const order = pinOrder(groups, pins)
    const collapsed = new Set(['group-1', 'group-2'])
    assert.deepEqual(visible(order, 'HAR', collapsed), ['group-1', 'pin-1'])
    assert.deepEqual(visible(order, 'camp', collapsed), ['group-2', 'group-3'])
    assert.deepEqual(visible(order, 'town', collapsed), ['group-1', 'pin-1', 'pin-2'])
    assert.deepEqual(visible(order, '', collapsed), ['group-1', 'group-2', 'ungrouped', 'pin-3'])
})

test('moves into an empty nested group, updates ancestor counts, and undoes without mutating inputs', () => {
    const moves = [inside('pin-1', 'group-3')]
    const order = pinOrder(groups, pins, moves)
    assert.equal(order.rows.get('group-2').count, 1)
    assert.equal(order.rows.get('group-3').count, 1)
    assert.equal(order.rows.get('group-1').count, 1)
    assert.deepEqual(order.payload().pins, [
        { id: 2, group_id: 1, position: 1 },
        { id: 1, group_id: 3, position: 1 },
        { id: 3, group_id: null, position: 1 },
    ])
    moves.pop()
    assert.equal(pinOrder(groups, pins, moves).rows.get('group-1').count, 2)
    assert.equal(pins[0].group_id, 1)
})

test('allows before, after and ungrouped moves even when a search hides other pins', () => {
    const order = pinOrder(groups, pins, [
        { key: 'pin-3', targetKey: 'pin-1', where: 'before' },
        { key: 'pin-2', targetKey: 'pin-3', where: 'after' },
        inside('pin-1', 'ungrouped'),
    ])
    assert.deepEqual(visible(order, 'Cave'), ['group-1', 'pin-3'])
    assert.deepEqual(order.payload().pins, [
        { id: 3, group_id: 1, position: 1 },
        { id: 2, group_id: 1, position: 2 },
        { id: 1, group_id: null, position: 1 },
    ])
})

test('moves subtrees and blocks cycles against the current draft hierarchy', () => {
    const moves = [inside('group-2', 'group-1')]
    const { rows } = pinOrder(groups, pins, moves)
    for (const where of ['before', 'after', 'inside']) {
        assert.equal(canDrop(rows.get('group-1'), rows.get('group-3'), where), false)
    }
    assert.equal(canDrop(rows.get('group-2'), rows.get('ungrouped'), 'inside'), false)
    assert.equal(canDrop(rows.get('pin-1'), rows.get('group-1'), 'before'), false)
    moves.push(inside('group-1', 'group-3'), inside('group-3', 'root'))
    assert.deepEqual(pinOrder(groups, pins, moves).payload().groups, [
        { id: 1, parent_id: null, position: 1 },
        { id: 2, parent_id: 1, position: 2 },
        { id: 3, parent_id: null, position: 3 },
    ])
})

test('replays moves on the latest visible pins without restoring removed data', () => {
    const moves = [inside('pin-1', 'group-3'), inside('pin-2', 'group-2')]
    const latest = [pins[1], { id: 4, name: 'New', group_id: 1 }]
    const order = pinOrder(groups, latest, moves)
    assert.deepEqual(order.payload().pins, [
        { id: 4, group_id: 1, position: 1 },
        { id: 2, group_id: 2, position: 1 },
    ])
})

test('orders base maps and overlays independently using the existing single list payload', () => {
    const layers = [0, 1, 0, 2].map((type_id, i) => ({ id: i + 1, position: i + 1, type_id }))
    const moves = [{ key: 'overlay-2', targetKey: 'overlay-4', where: 'after' }]
    const order = layerOrder(layers, moves)
    assert.deepEqual(order.payload().layers, [1, 4, 3, 2])
    assert.equal(canDrop(order.rows.get('base-1'), order.rows.get('overlay-2'), 'after'), false)
    moves.push({ key: 'base-3', targetKey: 'base-1', where: 'before' })
    assert.deepEqual(layerOrder(layers, moves).payload().layers, [3, 4, 1, 2])
    assert.deepEqual(layers.map(l => l.id), [1, 2, 3, 4])
})
