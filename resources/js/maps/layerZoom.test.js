import { test } from 'node:test'
import assert from 'node:assert/strict'
import { formatZoomBadge, hasZoomConstraint, isLayerVisibleAtZoom } from './layerZoom.js'

test('standard layers never have zoom constraints', () => {
    const layer = { type_id: 0, min_zoom: 2, max_zoom: 5 }

    assert.equal(hasZoomConstraint(layer), false)
    assert.equal(isLayerVisibleAtZoom(layer, 0), true)
    assert.equal(formatZoomBadge(layer), null)
})

test('overlay without min/max zoom has no zoom constraint', () => {
    const layer = { type_id: 2, min_zoom: null, max_zoom: null }

    assert.equal(hasZoomConstraint(layer), false)
    assert.equal(isLayerVisibleAtZoom(layer, -2), true)
    assert.equal(formatZoomBadge(layer), null)
})

test('overlay with min_zoom shows at or above min_zoom', () => {
    const layer = { type_id: 1, min_zoom: 2, max_zoom: null }

    assert.equal(hasZoomConstraint(layer), true)
    assert.equal(isLayerVisibleAtZoom(layer, 1.5), false)
    assert.equal(isLayerVisibleAtZoom(layer, 2), true)
    assert.equal(isLayerVisibleAtZoom(layer, 4), true)
    assert.equal(formatZoomBadge(layer), 'z ≥ 2')
})

test('overlay with max_zoom shows at or below max_zoom', () => {
    const layer = { type_id: 2, min_zoom: null, max_zoom: 3 }

    assert.equal(isLayerVisibleAtZoom(layer, 3), true)
    assert.equal(isLayerVisibleAtZoom(layer, 3.5), false)
    assert.equal(formatZoomBadge(layer), 'z ≤ 3')
})

test('overlay with both min_zoom and max_zoom shows only inside inclusive range', () => {
    const layer = { type_id: 1, min_zoom: 1, max_zoom: 4 }

    assert.equal(isLayerVisibleAtZoom(layer, 0), false)
    assert.equal(isLayerVisibleAtZoom(layer, 1), true)
    assert.equal(isLayerVisibleAtZoom(layer, 2.5), true)
    assert.equal(isLayerVisibleAtZoom(layer, 4), true)
    assert.equal(isLayerVisibleAtZoom(layer, 5), false)
    assert.equal(formatZoomBadge(layer), 'z 1–4')
})
