import { test } from 'node:test'
import assert from 'node:assert/strict'
import { layerBounds } from './layerBounds.js'

test('layerBounds uses the layer\'s own dimensions when present', () => {
    const bounds = layerBounds({ width: 800, height: 600 }, { width: 2000, height: 1500 })

    assert.deepEqual(bounds, [[0, 0], [600, 800]])
})

test('layerBounds falls back to the map dimensions when the layer has none', () => {
    const bounds = layerBounds({ width: 0, height: null }, { width: 2000, height: 1500 })

    assert.deepEqual(bounds, [[0, 0], [1500, 2000]])
})

test('layerBounds applies offset_x and offset_y for overlay layers', () => {
    const bounds = layerBounds(
        { width: 400, height: 300, type_id: 2, offset_x: 120, offset_y: 80 },
        { width: 2000, height: 1500 },
    )

    assert.deepEqual(bounds, [[80, 120], [380, 520]])
})

test('layerBounds ignores offsets for standard (base) layers', () => {
    const bounds = layerBounds(
        { width: 400, height: 300, type_id: 0, offset_x: 120, offset_y: 80 },
        { width: 2000, height: 1500 },
    )

    assert.deepEqual(bounds, [[0, 0], [300, 400]])
})
