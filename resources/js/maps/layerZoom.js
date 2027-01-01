export function hasZoomConstraint(layer) {
    if ((layer.type_id ?? 0) < 1) {
        return false
    }

    return layer.min_zoom != null || layer.max_zoom != null
}

export function isLayerVisibleAtZoom(layer, zoom) {
    if (! hasZoomConstraint(layer)) {
        return true
    }

    if (layer.min_zoom != null && zoom < layer.min_zoom) {
        return false
    }

    if (layer.max_zoom != null && zoom > layer.max_zoom) {
        return false
    }

    return true
}

export function formatZoomBadge(layer) {
    if (! hasZoomConstraint(layer)) {
        return null
    }

    const hasMin = layer.min_zoom != null
    const hasMax = layer.max_zoom != null

    if (hasMin && hasMax) {
        return `z ${layer.min_zoom}–${layer.max_zoom}`
    }

    if (hasMin) {
        return `z ≥ ${layer.min_zoom}`
    }

    return `z ≤ ${layer.max_zoom}`
}
