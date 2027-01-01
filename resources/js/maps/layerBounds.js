export function layerBounds(layer, map) {
    const height = layer.height || map.height
    const width = layer.width || map.width
    const isOverlay = (layer.type_id ?? 0) >= 1
    const offsetY = isOverlay ? Number(layer.offset_y ?? 0) : 0
    const offsetX = isOverlay ? Number(layer.offset_x ?? 0) : 0

    return [[offsetY, offsetX], [offsetY + height, offsetX + width]]
}
