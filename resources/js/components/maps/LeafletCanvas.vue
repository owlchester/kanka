<template>
    <div ref="mapEl" :class="props.embedded ? 'w-full h-full' : 'w-full h-screen'"></div>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import L from 'leaflet'
import 'leaflet.markercluster'
import 'leaflet.markercluster.layersupport'
import 'leaflet-editable'
import 'leaflet.path.drag'
import '../../leaflet/ruler.js'
import { sortGroups } from '../../maps/groupTree.js'
import { svgIconDataUrl } from '../../maps/markerIcons.js'
import { layerBounds } from '../../maps/layerBounds.js'
import { hasZoomConstraint, isLayerVisibleAtZoom } from '../../maps/layerZoom.js'

const props = defineProps({
    map: { type: Object, required: true },
    layers: { type: Array, default: () => [] },
    groups: { type: Array, default: () => [] },
    baseLayerName: { type: String, default: '' },
    groupsLabel: { type: String, default: '' },
    showLayerControl: { type: Boolean, default: true },
    overlayOrder: Array,
    pins: { type: Array, default: () => [] },
    centerPin: { type: Object, default: null },
    centerNonce: { type: Number, default: 0 },
    activeMode: { type: String, default: null },
    draftPin: { type: Object, default: null },
    editingPin: { type: Object, default: null },
    positioningLayer: { type: Object, default: null },
    previewCenter: { type: Array, default: null },
    canEdit: { type: Boolean, default: false },
    remoteCursors: { type: Object, default: () => ({}) },
    legacyPins: { type: Boolean, default: false },
    embedded: { type: Boolean, default: false },
    defaultPolygonStyle: {
        type: Object,
        default: () => ({ colour: '#93c5fd', opacity: 50, stroke: '#93c5fd', 'stroke-width': 1 }),
    },
})

const emit = defineEmits(['pin-click', 'map-click', 'polygon-change', 'polygon-finish', 'circle-change', 'circle-finish', 'path-change', 'path-finish', 'measure-change', 'pin-moved', 'cursor-move', 'draft-move', 'edit-move', 'edit-polygon-change', 'edit-circle-change', 'edit-path-change', 'position-layer-change', 'zoom-change', 'visibility-change'])

const mapEl = ref(null)
let leafletMap = null
let pinLayer = null
let draftMarker = null
let draftPolygon = null
let polygonEditing = false
let draftCircle = null
let circleEditing = false
let draftPath = null
let pathEditing = false
let rulerControl = null
let gridLayer = null
let editMarker = null
let editCircle = null
let editPolygon = null
let editPath = null
let baseMapLayer = null
let positioningOverlay = null
let cleanupPositioningDrag = null
let draggingPositionLayer = false
const renderedPins = new Map()

function updatePinSelection(layer, id, shape) {
    const selectedId = props.editingPin?.id ?? props.centerPin?.id
    const selected = selectedId != null && id === selectedId
    const element = shape === 'label' ? layer.getTooltip()?.getElement() : layer.getElement()

    element?.classList.toggle('map-pin-selected', selected)
}

function trackPinSelection(layer, pin) {
    const update = () => updatePinSelection(layer, pin.id, pin.shape)
    // Clustered markers and hidden groups can receive a new DOM element when shown again.
    layer.on('add tooltipopen', update)
    update()
}

function updateSelectedPin() {
    renderedPins.forEach(({ layer, pin }) => updatePinSelection(layer, pin.id, pin.shape))

    if (props.editingPin) {
        const layer = editMarker || editCircle || editPolygon || editPath
        if (layer) {
            updatePinSelection(layer, props.editingPin.id, props.editingPin.shape)
        }
    }
}

function bindPinName(layer, pin) {
    if (pin.shape === 'label' || !pin.name || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        return
    }

    // Leaflet treats string tooltip content as HTML; pin names must stay plain text.
    const content = document.createElement('span')
    content.textContent = pin.name
    layer.bindTooltip(content, {
        direction: 'top',
        className: 'map-pin-name',
        // Point markers are anchored at their tip or center. Clear the whole icon,
        // using the same size-aware offset as popups (including legacy pins).
        offset: layer instanceof L.Marker ? layer.options.icon.options.popupAnchor : [0, 0],
    })
}

function buildGrid() {
    if (gridLayer) {
        leafletMap.removeLayer(gridLayer)
        gridLayer = null
    }

    const grid = props.map.settings?.grid
    if (! grid) {
        return
    }

    gridLayer = L.layerGroup()

    // Same colour-resolution gotcha as buildRuler(): Leaflet's SVG renderer sets
    // stroke via a raw attribute, so a var(--custom-property) reference isn't
    // reliably resolved there — resolve it to a literal first.
    const gridColor = resolveCssColor('hsl(var(--pc) / 1)')
    const style = { color: gridColor, weight: 1, opacity: 0.2 }

    const verticalLines = []
    for (let i = grid; i <= props.map.height; i += grid) {
        verticalLines.push([[i, 0], [i, props.map.width]])
    }

    const horizontalLines = []
    for (let i = grid; i <= props.map.width; i += grid) {
        horizontalLines.push([[0, i], [props.map.height, i]])
    }

    L.polyline(verticalLines, style).addTo(gridLayer)
    L.polyline(horizontalLines, style).addTo(gridLayer)

    gridLayer.addTo(leafletMap)
}

let cursorLayer = null

function cursorIcon(colour) {
    return L.divIcon({
        html: `<svg width="18" height="18" viewBox="0 0 18 18" xmlns="http://www.w3.org/2000/svg">
            <polygon points="1,1 1,15 5,11.5 7.5,17 10,16 7.5,10.5 13,10.5" fill="${colour}" stroke="white" stroke-width="1.5" stroke-linejoin="round" />
        </svg>`,
        iconSize: [18, 18],
        iconAnchor: [1, 1],
        className: 'remote-cursor-icon',
    })
}

function buildCursors() {
    if (cursorLayer) {
        leafletMap.removeLayer(cursorLayer)
    }

    cursorLayer = L.layerGroup()

    Object.values(props.remoteCursors).forEach((cursor) => {
        L.marker([cursor.lat, cursor.lng], {
            icon: cursorIcon(cursor.colour),
            interactive: false,
        }).addTo(cursorLayer)
    })

    cursorLayer.addTo(leafletMap)
}

// Leaflet's SVG renderer sets path colours via path.setAttribute('stroke', ...)
// (a raw SVG presentation attribute), not a CSS style property — a
// var(--custom-property) reference placed there is not reliably resolved by
// the browser the way it would be in an actual CSS declaration. Resolve the
// custom property to a concrete computed colour (e.g. "rgb(...)") by applying
// it to a real CSS property on a throwaway element first, then hand Leaflet
// that literal value instead.
function resolveCssColor(value) {
    const probe = document.createElement('span')
    probe.style.color = value
    document.body.appendChild(probe)
    const resolved = getComputedStyle(probe).color
    document.body.removeChild(probe)

    return resolved
}

function buildRuler() {
    if (rulerControl) {
        leafletMap.removeControl(rulerControl)
        rulerControl = null
    }

    if (! props.map.has_distance_unit || props.embedded) {
        return
    }

    const rulerColor = resolveCssColor('var(--map-ruler-color)')

    rulerControl = L.control.ruler({
        // Leaflet's control default is 'topright', which sits directly under
        // DetailPanel/MarkerPanel (fixed top-4 right-4 bottom-4) and becomes
        // fully hidden and unclickable whenever a pin is selected or a draft
        // is open. 'bottomleft' keeps it reachable, stacked with the zoom
        // control which was placed there for the same reason.
        position: 'bottomleft',
        circleMarker: {
            color: rulerColor,
            radius: 2,
        },
        lineStyle: {
            color: rulerColor,
            dashArray: '1,6',
        },
        lengthUnit: {
            factor: props.map.distance_measure,
            display: props.map.distance_name,
            decimal: 2,
        },
        onToggle: (active) => emit('measure-change', active),
    }).addTo(leafletMap)
}

function bounds() {
    return [[0, 0], [props.map.height, props.map.width]]
}

function tiledCrs() {
    const tileMaxZoom = props.map.tile_max_zoom

    return L.extend({}, L.CRS.Simple, {
        // Existing image-map coordinates use [0, 0] as the bottom-left corner, while Google tile
        // rows start at the top-left. Translate the inverted Y axis by the image height so tile
        // row zero lines up with latitude `height` instead of extending below latitude zero.
        transformation: new L.Transformation(1, 0, -1, props.map.height),
        // The highest generated tile level represents the source image at 1:1 scale. Lower
        // pyramid levels must therefore scale the app's source-pixel coordinates down too.
        scale(zoom) {
            return 2 ** (zoom - tileMaxZoom)
        },
        zoom(scale) {
            return Math.log(scale) / Math.LN2 + tileMaxZoom
        },
    })
}

function buildBaseLayer() {
    if (props.map.is_real) {
        baseMapLayer = L.tileLayer(props.map.tile_url, {
            attribution: '&copy; OpenStreetMap contributors',
        })

    } else if (props.map.is_tiled) {
        baseMapLayer = L.tileLayer(props.map.tiles_url, {
            attribution: '&copy; Kanka',
            errorTileUrl: '/images/map_chunks/transparent.png',
            bounds: bounds(),
            minNativeZoom: props.map.tile_min_zoom,
            maxNativeZoom: props.map.tile_max_zoom,
            noWrap: true,
        })
    } else {
        baseMapLayer = L.imageOverlay(props.map.image, bounds())
    }

    baseMapLayer.addTo(leafletMap)
}

let layerControl = null
const standardLayers = new Map()
const overlayLayers = new Map()
const groupLayers = new Map()
const overlayOverrides = new Map()
let activeBaseId = null

function reportVisibility() {
    if (props.showLayerControl) return
    const visible = layers => new Set([...layers]
        .filter(([, entry]) => leafletMap.hasLayer(entry.leafletLayer))
        .map(([id]) => id))
    emit('visibility-change', {
        base: activeBaseId,
        overlays: visible(overlayLayers),
        groups: visible(groupLayers),
    })
}

function selectBase(id) {
    const previous = standardLayers.get(activeBaseId)?.leafletLayer ?? baseMapLayer
    activeBaseId = standardLayers.has(id) ? id : null
    const next = standardLayers.get(activeBaseId)?.leafletLayer ?? baseMapLayer
    if (previous !== next) leafletMap.removeLayer(previous)
    if (!leafletMap.hasLayer(next)) next.addTo(leafletMap)
}

function changeVisibility({ kind, id }) {
    if (kind === 'base') {
        selectBase(id)
    } else {
        const layers = kind === 'group' ? groupLayers : overlayLayers
        const entry = layers.get(id)
        if (!entry) return
        const show = !leafletMap.hasLayer(entry.leafletLayer)
        if (show) entry.leafletLayer.addTo(leafletMap)
        else leafletMap.removeLayer(entry.leafletLayer)
        if (kind === 'overlay') overlayOverrides.set(id, show)
    }
    reportVisibility()
}

// Preview stacking without reloading images. The base map stays below all overlays.
function syncOverlayOrder() {
    if (props.showLayerControl) return
    const ids = props.overlayOrder ?? [...overlayLayers.keys()]
    ids.forEach((id, index) => overlayLayers.get(id)?.leafletLayer.setZIndex(index + 2))
}

watch(() => props.overlayOrder, syncOverlayOrder)

function buildLayers() {
    standardLayers.forEach(({ leafletLayer }) => {
        leafletMap.removeLayer(leafletLayer)
    })
    standardLayers.clear()

    overlayLayers.forEach(({ leafletLayer }) => {
        leafletMap.removeLayer(leafletLayer)
    })
    overlayLayers.clear()

    const currentZoom = leafletMap.getZoom()
    const layers = [...props.layers].sort((first, second) => first.position - second.position)
    layers.forEach((layer) => {
        const leafletLayer = L.imageOverlay(layer.image, layerBounds(layer, props.map))

        if (layer.type_id < 1) {
            standardLayers.set(layer.id, { layer, leafletLayer })
            return
        }
        overlayLayers.set(layer.id, { layer, leafletLayer })

        if (props.positioningLayer?.id === layer.id) {
            return
        }

        const byDefault = hasZoomConstraint(layer) ? isLayerVisibleAtZoom(layer, currentZoom) : layer.type_id === 2
        if (overlayOverrides.get(layer.id) ?? byDefault) leafletLayer.addTo(leafletMap)
    })

    if (!props.showLayerControl) selectBase(activeBaseId)
    syncOverlayOrder()
    for (const id of overlayOverrides.keys()) {
        if (!overlayLayers.has(id)) overlayOverrides.delete(id)
    }
    buildLayerControl()
}

function syncZoomLayers() {
    if (! leafletMap) {
        return
    }

    const zoom = leafletMap.getZoom()
    overlayLayers.forEach(({ layer, leafletLayer }) => {
        if (! hasZoomConstraint(layer) || props.positioningLayer?.id === layer.id) {
            return
        }

        overlayOverrides.delete(layer.id)
        const shouldShow = isLayerVisibleAtZoom(layer, zoom)
        const isShown = leafletMap.hasLayer(leafletLayer)

        if (shouldShow && ! isShown) {
            leafletLayer.addTo(leafletMap)
        } else if (! shouldShow && isShown) {
            leafletMap.removeLayer(leafletLayer)
        }
    })
    reportVisibility()
}

function clearPositioningLayer() {
    if (cleanupPositioningDrag) {
        cleanupPositioningDrag()
        cleanupPositioningDrag = null
    }

    if (positioningOverlay) {
        leafletMap?.removeLayer(positioningOverlay)
        positioningOverlay = null
    }

    draggingPositionLayer = false
}

function buildPositioningLayer() {
    clearPositioningLayer()

    const layer = props.positioningLayer
    if (! leafletMap || ! layer || ! layer.image) {
        return
    }

    if (! leafletMap.getPane('layerPositionPane')) {
        const pane = leafletMap.createPane('layerPositionPane')
        pane.style.zIndex = '650'
    }

    const initialBounds = layerBounds(layer, props.map)
    positioningOverlay = L.imageOverlay(layer.image, initialBounds, {
        pane: 'layerPositionPane',
        opacity: layer.opacity ?? 0.85,
        interactive: true,
        className: 'map-layer-drag-overlay',
    }).addTo(leafletMap)

    const latLngBounds = L.latLngBounds(initialBounds)
    if (! leafletMap.getBounds().intersects(latLngBounds)) {
        leafletMap.panTo(latLngBounds.getCenter())
    }

    const el = positioningOverlay.getElement()
    if (! el) {
        return
    }

    el.setAttribute('draggable', 'false')
    el.style.touchAction = 'none'

    let startLatLng = null
    let startOffsetX = 0
    let startOffsetY = 0
    let activePointerId = null

    const onPointerMove = (moveEvent) => {
        if (! draggingPositionLayer || moveEvent.pointerId !== activePointerId || ! leafletMap || ! props.positioningLayer) {
            return
        }

        moveEvent.preventDefault()
        const curLatLng = leafletMap.mouseEventToLatLng(moveEvent)
        const nextOffsetX = Math.round((startOffsetX + (curLatLng.lng - startLatLng.lng)) * 1000) / 1000
        const nextOffsetY = Math.round((startOffsetY + (curLatLng.lat - startLatLng.lat)) * 1000) / 1000
        const nextBounds = layerBounds({
            ...props.positioningLayer,
            offset_x: nextOffsetX,
            offset_y: nextOffsetY,
        }, props.map)

        positioningOverlay?.setBounds(nextBounds)
        emit('position-layer-change', { offset_x: nextOffsetX, offset_y: nextOffsetY })
    }

    const stopDragging = (upEvent) => {
        if (upEvent && activePointerId !== null && upEvent.pointerId !== activePointerId) {
            return
        }

        window.removeEventListener('pointermove', onPointerMove)
        window.removeEventListener('pointerup', stopDragging)
        window.removeEventListener('pointercancel', stopDragging)
        draggingPositionLayer = false
        activePointerId = null
        leafletMap?.dragging?.enable()
    }

    const onPointerDown = (downEvent) => {
        if (downEvent.pointerType === 'mouse' && downEvent.button !== 0) {
            return
        }
        if (! leafletMap || ! props.positioningLayer) {
            return
        }

        downEvent.preventDefault()
        downEvent.stopPropagation()

        draggingPositionLayer = true
        activePointerId = downEvent.pointerId
        startLatLng = leafletMap.mouseEventToLatLng(downEvent)
        startOffsetX = Number(props.positioningLayer.offset_x ?? 0)
        startOffsetY = Number(props.positioningLayer.offset_y ?? 0)

        leafletMap.dragging?.disable()

        window.addEventListener('pointermove', onPointerMove)
        window.addEventListener('pointerup', stopDragging)
        window.addEventListener('pointercancel', stopDragging)
    }

    const stopNativeEvent = (event) => {
        L.DomEvent.stopPropagation(event)
    }

    el.addEventListener('pointerdown', onPointerDown)
    el.addEventListener('mousedown', stopNativeEvent)
    el.addEventListener('touchstart', stopNativeEvent)

    cleanupPositioningDrag = () => {
        stopDragging()
        el.removeEventListener('pointerdown', onPointerDown)
        el.removeEventListener('mousedown', stopNativeEvent)
        el.removeEventListener('touchstart', stopNativeEvent)
    }
}

function buildLayerControl() {
    if (!leafletMap || !baseMapLayer) return
    if (!props.showLayerControl) return reportVisibility()

    if (layerControl) {
        leafletMap.removeControl(layerControl)
    }

    const baseLayers = [
        ...[...standardLayers.values()].map(({ layer, leafletLayer }) => ({
            label: layer.name,
            layer: leafletLayer,
        })),
        { label: props.baseLayerName, layer: baseMapLayer },
    ]

    if (baseLayers.length === 1 && ! overlayLayers.size && ! groupLayers.size) {
        layerControl = null

        return
    }

    const overlays = [
        ...[...overlayLayers.values()].map(({ layer, leafletLayer }) => ({
            label: layer.name,
            layer: leafletLayer,
        })),
        ...groupLayerTree(),
    ]

    if (L.control.layers.tree) {
        layerControl = L.control.layers.tree(baseLayers, {
            label: props.groupsLabel,
            selectAllCheckbox: true,
            children: overlays,
        }, {
            collapsed: true,
            position: 'topright',
        }).addTo(leafletMap)

        return
    }

    layerControl = L.control.layers(Object.fromEntries(baseLayers.map(({ label, layer }) => [label, layer])), null, {
        collapsed: true,
        position: 'topright',
    }).addTo(leafletMap)

    overlays.forEach(({ label, layer }) => {
        layerControl.addOverlay(layer, label)
    })
}

function groupLayerTree(parentId = null) {
    const groupIds = new Set(props.groups.map((group) => group.id))

    return sortGroups(props.groups.filter((group) => {
        const resolvedParentId = groupIds.has(group.parent_id) ? group.parent_id : null

        return resolvedParentId === parentId
    })).map((group) => ({
        label: group.name,
        layer: groupLayers.get(group.id)?.leafletLayer,
        children: groupLayerTree(group.id),
    }))
}

watch(
    () => props.layers,
    () => {
        if (leafletMap) {
            buildLayers()
        }
    },
)

watch(
    [
        () => props.positioningLayer?.id,
        () => props.positioningLayer?.image,
        () => props.positioningLayer?.width,
        () => props.positioningLayer?.height,
    ],
    () => {
        if (leafletMap) {
            buildLayers()
            buildPositioningLayer()
        }
    },
)

watch(
    () => props.positioningLayer?.opacity,
    (opacity) => {
        if (positioningOverlay && opacity != null) {
            positioningOverlay.setOpacity(opacity)
        }
    },
)

watch(
    [() => props.positioningLayer?.offset_x, () => props.positioningLayer?.offset_y],
    () => {
        if (! leafletMap || ! props.positioningLayer || draggingPositionLayer || ! positioningOverlay) {
            return
        }

        const nextBounds = layerBounds(props.positioningLayer, props.map)
        positioningOverlay.setBounds(nextBounds)
    },
)

function relativeLuminance(hex) {
    const value = hex.replace('#', '')
    const channels = [0, 2, 4].map((i) => parseInt(value.substring(i, i + 2), 16) / 255)
    const [r, g, b] = channels.map((c) => (c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4))

    return 0.2126 * r + 0.7152 * g + 0.0722 * b
}

function contrastTextColour(hex) {
    return relativeLuminance(hex) > 0.179 ? '#000' : '#fff'
}

const DEFAULT_MARKER_SIZE = 24
const LEGACY_MARKER_SIZE = 40
const DEFAULT_PIN_ICON = 'fa-solid fa-map-pin'

function isDefaultPinIcon(icon) {
    return !icon || (icon.type === 'fa' && icon.value === DEFAULT_PIN_ICON)
}

function pinClassName(pin) {
    return pin.css ? `marker marker-${pin.id} ${pin.css}` : `marker marker-${pin.id}`
}

function markerBorderColour(pin) {
    return pin.font_colour || pin.fontColour || pin.colour || '#ccc'
}

function legacyPinIcon(pin) {
    const size = Math.max(10, Number(pin.pin_size) || LEGACY_MARKER_SIZE)
    let inner = `<i class="${DEFAULT_PIN_ICON}"></i>`
    let style = `--pin-size: ${size}px; background-color: ${pin.colour || '#ccc'};`

    if (pin.icon?.type === 'fa') {
        inner = `<i class="${pin.icon.value}" aria-hidden="true"></i>`
    } else if (pin.icon?.type === 'html') {
        inner = pin.icon.value
    } else if (pin.icon?.type === 'svg') {
        const source = svgIconDataUrl(pin.icon.value)
        inner = source
            ? `<img src="${source}" class="marker-image" style="width: ${size}px; height: ${size}px;" />`
            : inner
    } else if (pin.icon?.type === 'avatar') {
        inner = ''
        // The avatar image is painted on ::after (counter-rotated), not this div (rotated -45deg),
        // so the image itself renders upright instead of tilted.
        style = `--pin-size: ${size}px; background-color: ${markerBorderColour(pin)}; --pin-avatar: url('${pin.icon.value}');`
    }

    return L.divIcon({
        html: `<div class="marker-pin" style="${style}"></div>${inner}`,
        iconSize: [size, size],
        iconAnchor: [size / 2, size + size / 4],
        popupAnchor: [0, -(size + size / 4)],
        className: pinClassName(pin),
    })
}

function modernPinIcon(pin) {
    const size = DEFAULT_MARKER_SIZE
    const colour = pin.colour || '#ccc'
    const icon = pin.icon

    if (icon?.type === 'avatar') {
        const borderColour = markerBorderColour(pin)

        return L.divIcon({
            html: `<img src="${icon.value}" class="marker-avatar" style="width: ${size}px; height: ${size}px; --pin-colour: ${colour}; --pin-border-colour: ${borderColour};" />`,
            iconSize: [size, size],
            iconAnchor: [size / 2, size / 2],
            popupAnchor: [0, -(size / 2)],
            className: pinClassName(pin),
        })
    }

    if (icon?.type === 'svg') {
        const source = svgIconDataUrl(icon.value)
        if (! source) {
            return L.divIcon({
                html: `<div class="marker-icon" style="--pin-colour: ${colour}; color: ${colour}; font-size: ${size}px;"><i class="${DEFAULT_PIN_ICON}" aria-hidden="true"></i></div>`,
                iconSize: [size, size],
                iconAnchor: [size / 2, size],
                popupAnchor: [0, -size],
                className: pinClassName(pin),
            })
        }

        return L.divIcon({
            html: `<img src="${source}" class="marker-image" style="width: ${size}px; height: ${size}px; --pin-colour: ${colour};" />`,
            iconSize: [size, size],
            iconAnchor: [size / 2, size / 2],
            popupAnchor: [0, -(size / 2)],
            className: pinClassName(pin),
        })
    }

    const isPin = isDefaultPinIcon(icon)
    const inner = icon?.type === 'html'
        ? icon.value
        : `<i class="${isPin ? 'fa-solid fa-location-pin' : (icon?.value || 'fa-solid fa-location-pin')}" aria-hidden="true"></i>`

    // The default pin keeps its tip anchored to the point, like a map pin; every
    // other shape/custom icon is anchored on its center, like a generic marker.
    const anchor = isPin ? size : size / 2

    return L.divIcon({
        html: `<div class="marker-icon" style="--pin-colour: ${colour}; color: ${colour}; font-size: ${size}px;">${inner}</div>`,
        iconSize: [size, size],
        iconAnchor: [size / 2, anchor],
        popupAnchor: [0, -anchor],
        className: pinClassName(pin),
    })
}

function pinIcon(pin) {
    return props.legacyPins ? legacyPinIcon(pin) : modernPinIcon(pin)
}

function movePinTo(pin, layer) {
    const { lat, lng } = layer.getLatLng()

    axios.post(pin.move_url, { latitude: lat, longitude: lng })
        .then(() => {
            emit('pin-moved', { id: pin.id, latitude: lat, longitude: lng })
        })
        .catch(() => {
            layer.setLatLng([pin.latitude, pin.longitude])
        })
}

function polygonStrokeStyle(style, fallbackColour, showWhenCleared = false) {
    const strokeCleared = Object.prototype.hasOwnProperty.call(style, 'stroke') && ! style.stroke

    return {
        color: strokeCleared
            ? (showWhenCleared ? '#ccc' : fallbackColour)
            : (style.stroke || fallbackColour),
        stroke: ! strokeCleared || showWhenCleared,
        weight: style['stroke-width'] || 1,
    }
}

function buildPin(pin) {
    if (pin.shape === 'poly') {
        const latlngs = pin.custom_shape || pin.customShape || []
        const style = pin.polygon_style || pin.polygonStyle || {}

        return L.polygon(latlngs, {
            ...polygonStrokeStyle(style, pin.colour || '#ccc'),
            fillColor: pin.colour || '#ccc',
            fillOpacity: (pin.opacity ?? 100) / 100,
            className: pin.css || '',
        })
    }

    if (pin.shape === 'path') {
        const latlngs = pin.custom_shape || pin.customShape || []
        const style = pin.polygon_style || pin.polygonStyle || {}

        return L.polyline(latlngs, {
            color: pin.colour || '#ccc',
            weight: style['stroke-width'] || 1,
            opacity: (pin.opacity ?? 100) / 100,
            className: pin.css || '',
        })
    }

    if (pin.shape === 'circle') {
        const draggable = props.canEdit && pin.is_draggable
        const circle = L.circle([pin.latitude, pin.longitude], {
            radius: pin.circle_radius || 50,
            fillColor: pin.colour || '#ccc',
            stroke: false,
            fillOpacity: (pin.opacity ?? 100) / 100,
            draggable,
            className: pin.css || '',
        })

        if (draggable) {
            circle.on('dragend', (e) => movePinTo(pin, e.target))
        }

        return circle
    }

    if (pin.shape === 'label') {
        const draggable = props.canEdit && (
            pin.is_draggable
            || pin.isDraggable
            || pin.id === 'draft'
            || pin.id === 'editing'
        )

        // Do not inherit Leaflet's default marker icon: its tooltip anchor is offset
        // for a pin-shaped icon, which makes labels drift away from their map point.
        const marker = L.marker([pin.latitude, pin.longitude], {
            icon: L.divIcon({
                html: '',
                iconSize: [0, 0],
                iconAnchor: [0, 0],
                tooltipAnchor: [0, 0],
                className: 'map-label-anchor',
            }),
            opacity: 0,
            draggable,
        })
            .bindTooltip(pin.name, {
                permanent: true,
                direction: 'center',
                // The label is the visible part of this marker. Make the tooltip
                // interactive so clicks anywhere on the text propagate to the marker.
                interactive: !draggable,
                className: pin.css ? `map-label ${pin.css}` : 'map-label',
            })

        marker.on('tooltipopen', () => {
            const el = marker.getTooltip()?.getElement()
            if (!el) {
                return
            }

            el.style.opacity = (pin.opacity ?? 100) / 100

            if (pin.colour) {
                el.style.setProperty('--label-colour', pin.colour)
                el.style.setProperty('--label-text-colour', contrastTextColour(pin.colour))
            }

            if (draggable) {
                const icon = marker.getElement()
                const { offsetWidth, offsetHeight } = el

                // The visible tooltip sits above the marker pane, so give the
                // transparent marker icon the same hit area for native dragging.
                icon.style.width = `${offsetWidth}px`
                icon.style.height = `${offsetHeight}px`
                icon.style.marginLeft = `${-offsetWidth / 2}px`
                icon.style.marginTop = `${-offsetHeight / 2}px`
            }
        })

        if (draggable && pin.move_url) {
            marker.on('dragend', (e) => movePinTo(pin, e.target))
        }

        return marker
    }

    const draggable = props.canEdit && pin.is_draggable
    const marker = L.marker([pin.latitude, pin.longitude], {
        icon: pinIcon(pin),
        opacity: (pin.opacity ?? 100) / 100,
        draggable,
    })

    if (draggable) {
        marker.on('dragend', (e) => movePinTo(pin, e.target))
    }

    return marker
}

function buildPins() {
    // Capture visibility before removing the cluster layer, which can remove its groups too.
    const groupVisibility = new Map([...groupLayers].map(([id, { leafletLayer }]) => [
        id, leafletMap.hasLayer(leafletLayer),
    ]))

    renderedPins.clear()
    if (pinLayer) {
        leafletMap.removeLayer(pinLayer)
    }

    groupLayers.forEach(({ leafletLayer }) => {
        leafletMap.removeLayer(leafletLayer)
    })
    groupLayers.clear()

    pinLayer = props.map.has_clustering ? L.markerClusterGroup.layerSupport() : L.layerGroup()
    props.groups.forEach((group) => {
        groupLayers.set(group.id, {
            group,
            leafletLayer: L.layerGroup(),
        })
    })

    props.pins
        .filter((pin) => pin.id !== props.editingPin?.id)
        .forEach((pin) => {
            const marker = buildPin(pin)
            renderedPins.set(pin.id, { layer: marker, pin })
            trackPinSelection(marker, pin)
            bindPinName(marker, pin)
            marker.on('click', (e) => {
                L.DomEvent.stopPropagation(e)
                emit('pin-click', pin)
            })
            const groupLayer = groupLayers.get(pin.group_id)?.leafletLayer
            if (groupLayer) {
                groupLayer.addLayer(marker)
            } else {
                pinLayer.addLayer(marker)
            }
        })

    pinLayer.addTo(leafletMap)
    groupLayers.forEach(({ group, leafletLayer }) => {
        if (props.map.has_clustering) {
            pinLayer.checkIn(leafletLayer)
        }

        if (groupVisibility.get(group.id) ?? group.is_shown) {
            leafletLayer.addTo(leafletMap)
        }
    })
    buildLayerControl()
}

function buildDraftMarker() {
    if (draftMarker) {
        leafletMap.removeLayer(draftMarker)
        draftMarker = null
    }

    if (! props.draftPin || props.draftPin.shape === 'poly' || props.draftPin.shape === 'circle' || props.draftPin.shape === 'path') {
        return
    }

    draftMarker = buildPin({ ...props.draftPin, id: 'draft' })
    draftMarker.addTo(leafletMap)

    if (props.canEdit) {
        draftMarker.dragging?.enable()
        draftMarker.on('dragend', (e) => {
            const { lat, lng } = e.target.getLatLng()
            emit('draft-move', { lat, lng })
        })
    }
}

function clearEditLayer() {
    if (editMarker) {
        leafletMap.removeLayer(editMarker)
        editMarker = null
    }

    if (editCircle) {
        editCircle.disableEdit()
        leafletMap.removeLayer(editCircle)
        editCircle = null
    }

    if (editPolygon) {
        editPolygon.disableEdit()
        leafletMap.removeLayer(editPolygon)
        editPolygon = null
    }

    if (editPath) {
        editPath.disableEdit()
        leafletMap.removeLayer(editPath)
        editPath = null
    }
}

// Rebuilds the whole live-editable layer for props.editingPin from scratch on every change
// (a geometry drag or a plain field edit alike), mirroring how buildDraftMarker() already
// tears down and recreates its marker on every draftPin change. Each vertex/handle drag
// completes (dragend) before this runs, so recreating the layer — and re-attaching a fresh
// Leaflet.Editable editor via enableEdit() — between drags is safe.
// Shape -> the toolbar activeMode that actively draws it from scratch via startPolygonDraft()
// et al. Used by buildEditLayer() to tell a duplicated draft pin's already-complete shape
// (render it here) apart from one still being freshly drawn (leave that to draftPolygon/etc).
const DRAWING_MODE_FOR_SHAPE = { poly: 'area', path: 'path', circle: 'circle' }

function buildEditLayer() {
    clearEditLayer()

    // Also renders a duplicated draft pin's pre-filled shape (poly/path/circle) as an
    // immediately draggable/editable layer — buildDraftMarker() only handles point shapes,
    // and startPolygonDraft()/etc only ever start empty, neither of which fit a duplicate
    // that already has a complete customShape/circleRadius. Skip it while the matching
    // toolbar mode is still actively drawing this same draft from scratch.
    const draftShapeMode = props.draftPin && DRAWING_MODE_FOR_SHAPE[props.draftPin.shape]
    const draftIsPrefilledShape = draftShapeMode && props.activeMode !== draftShapeMode
    const pin = props.editingPin ?? (draftIsPrefilledShape ? props.draftPin : null)
    if (! pin) {
        return
    }

    if (pin.shape === 'poly') {
        editPolygon = L.polygon(pin.customShape || [], {
            ...polygonStrokeStyle(pin.polygonStyle || {}, pin.colour || '#ccc', true),
            fillColor: pin.colour || '#ccc',
            fillOpacity: (pin.opacity ?? 100) / 100,
        }).addTo(leafletMap)
        trackPinSelection(editPolygon, pin)
        editPolygon.enableEdit()
        editPolygon.on('editable:vertex:new editable:vertex:dragend editable:dragend editable:vertex:deleted', () => {
            const rings = editPolygon.getLatLngs()
            emit('edit-polygon-change', (rings[0] || []).map((point) => [point.lat, point.lng]))
        })

        return
    }

    if (pin.shape === 'path') {
        editPath = L.polyline(pin.customShape || [], {
            color: pin.colour || '#ccc',
            weight: pin.polygonStyle?.['stroke-width'] || 1,
            opacity: (pin.opacity ?? 100) / 100,
        }).addTo(leafletMap)
        trackPinSelection(editPath, pin)
        editPath.enableEdit()
        editPath.on('editable:vertex:new editable:vertex:dragend editable:dragend editable:vertex:deleted', () => {
            emit('edit-path-change', editPath.getLatLngs().map((point) => [point.lat, point.lng]))
        })

        return
    }

    if (pin.shape === 'circle') {
        editCircle = L.circle([pin.latitude, pin.longitude], {
            radius: pin.circleRadius || 50,
            fillColor: pin.colour || '#ccc',
            stroke: false,
            fillOpacity: (pin.opacity ?? 100) / 100,
        }).addTo(leafletMap)
        trackPinSelection(editCircle, pin)
        editCircle.enableEdit()
        editCircle.on('editable:vertex:dragend editable:dragend', () => {
            const center = editCircle.getLatLng()
            emit('edit-circle-change', { lat: center.lat, lng: center.lng, radius: editCircle.getRadius() })
        })

        return
    }

    editMarker = buildPin({ ...pin, id: 'editing' })
    trackPinSelection(editMarker, pin)
    editMarker.addTo(leafletMap)
    editMarker.dragging?.enable()
    editMarker.on('dragend', (e) => {
        const { lat, lng } = e.target.getLatLng()
        emit('edit-move', { lat, lng })
    })
}

function polygonLatLngs() {
    if (! draftPolygon) {
        return []
    }

    const rings = draftPolygon.getLatLngs()

    return (rings[0] || []).map((point) => [point.lat, point.lng])
}

function styleDraftPolygon() {
    if (! draftPolygon || ! props.draftPin) {
        return
    }

    const style = props.draftPin.polygonStyle || {}

    draftPolygon.setStyle({
        ...polygonStrokeStyle(style, props.draftPin.colour || '#ccc', true),
        fillColor: props.draftPin.colour || '#ccc',
        fillOpacity: (props.draftPin.opacity ?? 100) / 100,
    })
}

function startPolygonDraft() {
    const style = props.defaultPolygonStyle

    draftPolygon = leafletMap.editTools.startPolygon(undefined, {
        color: style.stroke,
        weight: style['stroke-width'],
        fillColor: style.colour,
        fillOpacity: style.opacity / 100,
    })
    polygonEditing = false

    leafletMap.doubleClickZoom.disable()

    draftPolygon.on('editable:vertex:new editable:vertex:dragend editable:dragend editable:vertex:deleted', () => {
        emit('polygon-change', polygonLatLngs())
    })

    draftPolygon.on('editable:drawing:commit', () => {
        polygonEditing = true
        emit('polygon-finish', polygonLatLngs())
    })
}

function stopPolygonDraft() {
    if (! draftPolygon) {
        return
    }

    draftPolygon.disableEdit()
    leafletMap.removeLayer(draftPolygon)
    draftPolygon = null
    polygonEditing = false
    leafletMap.doubleClickZoom.enable()
}

function circleLatLngRadius() {
    if (! draftCircle) {
        return null
    }

    const center = draftCircle.getLatLng()

    return { lat: center.lat, lng: center.lng, radius: draftCircle.getRadius() }
}

function styleDraftCircle() {
    if (! draftCircle || ! props.draftPin) {
        return
    }

    draftCircle.setStyle({
        fillColor: props.draftPin.colour || '#ccc',
        fillOpacity: (props.draftPin.opacity ?? 100) / 100,
    })
}

function startCircleDraft() {
    const style = props.defaultPolygonStyle

    draftCircle = leafletMap.editTools.startCircle(undefined, {
        fillColor: style.colour,
        fillOpacity: style.opacity / 100,
        stroke: false,
    })
    circleEditing = false

    draftCircle.on('editable:vertex:dragend editable:dragend', () => {
        emit('circle-change', circleLatLngRadius())
    })

    draftCircle.on('editable:drawing:commit', () => {
        circleEditing = true
        emit('circle-finish', circleLatLngRadius())
    })
}

function stopCircleDraft() {
    if (! draftCircle) {
        return
    }

    draftCircle.disableEdit()
    leafletMap.removeLayer(draftCircle)
    draftCircle = null
    circleEditing = false
}

function pathLatLngs() {
    if (! draftPath) {
        return []
    }

    return draftPath.getLatLngs().map((point) => [point.lat, point.lng])
}

function styleDraftPath() {
    if (! draftPath || ! props.draftPin) {
        return
    }

    const style = props.draftPin.polygonStyle || {}

    draftPath.setStyle({
        color: props.draftPin.colour || '#ccc',
        weight: style['stroke-width'] || 1,
        opacity: (props.draftPin.opacity ?? 100) / 100,
    })
}

function startPathDraft() {
    const style = props.defaultPolygonStyle

    draftPath = leafletMap.editTools.startPolyline(undefined, {
        color: style.stroke,
        weight: style['stroke-width'],
        opacity: style.opacity / 100,
    })
    pathEditing = false

    leafletMap.doubleClickZoom.disable()

    draftPath.on('editable:vertex:new editable:vertex:dragend editable:dragend editable:vertex:deleted', () => {
        emit('path-change', pathLatLngs())
    })

    draftPath.on('editable:drawing:commit', () => {
        pathEditing = true
        emit('path-finish', pathLatLngs())
    })
}

function stopPathDraft() {
    if (! draftPath) {
        return
    }

    draftPath.disableEdit()
    leafletMap.removeLayer(draftPath)
    draftPath = null
    pathEditing = false
    leafletMap.doubleClickZoom.enable()
}

function handlePolygonKeydown(e) {
    if (props.activeMode !== 'area' || ! draftPolygon || polygonEditing) {
        return
    }

    // Escape is handled by MapExplorer's global keydown handler, which cancels the whole
    // draft (sets activeMode to null) rather than just restarting the vertex list.
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') {
        e.preventDefault()
        draftPolygon.editor.pop()
        emit('polygon-change', polygonLatLngs())
    }
}

watch(() => props.centerNonce, () => {
    if (props.centerPin && leafletMap) {
        leafletMap.setView([props.centerPin.latitude, props.centerPin.longitude])
    }
})

watch(() => [props.centerPin?.id, props.editingPin?.id], updateSelectedPin)

watch([() => props.pins, () => props.groups], () => {
    if (leafletMap) {
        buildPins()
    }
})

watch(() => props.legacyPins, () => {
    if (leafletMap) {
        buildPins()
    }
})

watch(() => props.map.settings?.grid, () => {
    if (leafletMap) {
        buildGrid()
    }
})

watch(() => props.remoteCursors, () => {
    if (leafletMap) {
        buildCursors()
    }
})

watch(() => [props.map.min_zoom, props.map.max_zoom], ([min, max]) => {
    if (leafletMap) {
        leafletMap.setMinZoom(min)
        leafletMap.setMaxZoom(max)
    }
})

watch(() => props.previewCenter, (center) => {
    if (leafletMap && center) {
        leafletMap.setView(center)
    }
})

watch(() => [props.map.has_distance_unit, props.map.distance_measure, props.map.distance_name], () => {
    if (leafletMap) {
        buildRuler()
    }
})

watch(() => props.draftPin, (pin) => {
    if (! leafletMap) {
        return
    }

    buildDraftMarker()

    if (pin?.shape === 'poly') {
        styleDraftPolygon()
    }

    if (pin?.shape === 'circle') {
        styleDraftCircle()
    }

    if (pin?.shape === 'path') {
        styleDraftPath()
    }
})

watch(() => props.editingPin?.id, () => {
    if (leafletMap) {
        buildPins()
    }
})

watch(() => [props.editingPin, props.draftPin, props.activeMode], () => {
    if (leafletMap) {
        buildEditLayer()
    }
})

watch(() => [props.activeMode, props.draftPin], () => {
    if (! leafletMap) {
        return
    }

    if (props.activeMode !== 'area') {
        stopPolygonDraft()

        return
    }

    if (! props.draftPin && polygonEditing) {
        stopPolygonDraft()
        startPolygonDraft()

        return
    }

    if (! draftPolygon) {
        startPolygonDraft()
    }
})

watch(() => [props.activeMode, props.draftPin], () => {
    if (! leafletMap) {
        return
    }

    if (props.activeMode !== 'circle') {
        stopCircleDraft()

        return
    }

    if (! props.draftPin && circleEditing) {
        stopCircleDraft()
        startCircleDraft()

        return
    }

    if (! draftCircle) {
        startCircleDraft()
    }
})

watch(() => [props.activeMode, props.draftPin], () => {
    if (! leafletMap) {
        return
    }

    if (props.activeMode !== 'path') {
        stopPathDraft()

        return
    }

    if (! props.draftPin && pathEditing) {
        stopPathDraft()
        startPathDraft()

        return
    }

    if (! draftPath) {
        startPathDraft()
    }
})

watch(() => props.activeMode, (mode) => {
    if (mode && rulerControl) {
        rulerControl.disable()
    }

    if (leafletMap) {
        leafletMap.getContainer().style.cursor = mode === 'center-pick' ? 'crosshair' : ''
    }
})

onMounted(() => {
    const options = {
        zoom: props.map.initial_zoom,
        minZoom: props.map.min_zoom,
        maxZoom: props.map.max_zoom,
        center: props.map.center,
        attributionControl: false,
        zoomControl: false,
        editable: true,
    }

    if (! props.map.is_real) {
        options.crs = props.map.is_tiled ? tiledCrs() : L.CRS.Simple

        // The tiled CRS is normalized to the source image's full-resolution coordinates, so the
        // same bounds safely constrain both plain image overlays and tiled pyramids.
        options.maxBounds = bounds()
    }

    leafletMap = L.map(mapEl.value, options)

    L.control.zoom({ position: 'bottomleft' }).addTo(leafletMap)

    leafletMap.on('click', (e) => {
        if (props.activeMode === 'pin' || props.activeMode === 'text' || props.activeMode === 'center-pick') {
            emit('map-click', { lat: e.latlng.lat, lng: e.latlng.lng })
        }
    })

    buildBaseLayer()
    buildLayers()
    buildPositioningLayer()
    buildPins()
    buildDraftMarker()
    buildEditLayer()
    buildGrid()
    buildRuler()
    buildCursors()

    emit('zoom-change', leafletMap.getZoom())
    leafletMap.on('zoomend', () => {
        emit('zoom-change', leafletMap.getZoom())
        syncZoomLayers()
    })

    let lastCursorSentAt = 0
    leafletMap.on('mousemove', (e) => {
        const now = Date.now()
        if (now - lastCursorSentAt < 100) {
            return
        }
        lastCursorSentAt = now
        emit('cursor-move', { lat: e.latlng.lat, lng: e.latlng.lng })
    })

    document.addEventListener('keydown', handlePolygonKeydown)
})

onBeforeUnmount(() => {
    renderedPins.clear()
    clearPositioningLayer()
    document.removeEventListener('keydown', handlePolygonKeydown)
    rulerControl = null
    layerControl = null
    leafletMap?.remove()
})

defineExpose({
    changeVisibility,
    // Offsets a lat/lng by a fixed amount of screen pixels at the map's current zoom, rather
    // than a fixed lat/lng delta — the latter would be imperceptible on a real (EPSG3857,
    // degree-scale) map and enormous on a large image (pixel-scale) map. A pixel offset looks
    // like the same small, sensible gap regardless of the map's CRS or current zoom level.
    offsetLatLng(lat, lng, dx, dy) {
        if (! leafletMap) {
            return { lat, lng }
        }

        const point = leafletMap.latLngToContainerPoint([lat, lng])
        const offsetPoint = L.point(point.x + dx, point.y + dy)
        const offsetLatLng = leafletMap.containerPointToLatLng(offsetPoint)

        return { lat: offsetLatLng.lat, lng: offsetLatLng.lng }
    },
})
</script>

<style>
/* This component's page (mounted via explore.js/layouts.rich) never loads
   resources/css/maps/maps.css, where the legacy map view defines this same
   variable — define it here too so ruler/tooltip colouring doesn't silently
   fall back to the inherited body text colour. */
:root {
    --map-ruler-color: hsl(var(--p)/1);
}

.marker {
    color: white;
    background-color: unset;
    text-align: center;
}

.marker-pin {
    width: var(--pin-size, 40px);
    height: var(--pin-size, 40px);
    border-radius: 50% 50% 50% 0;
    position: absolute;
    transform: rotate(-45deg);
    left: 50%;
    top: 50%;
    margin: calc(var(--pin-size, 40px) / -2) 0 0 calc(var(--pin-size, 40px) / -2);
    box-shadow: 0 6px 6px rgba(50, 50, 93, 0.31), 0 1px 3px rgba(0, 0, 0, 0.08);
}

.marker-pin::after {
    content: '';
    width: calc(var(--pin-size, 40px) - 4px);
    height: calc(var(--pin-size, 40px) - 4px);
    margin: 2px 0 0 calc((var(--pin-size, 40px) - 4px) / -2);
    position: absolute;
    border-radius: 50%;
    background-image: var(--pin-avatar, none);
    background-position: 50% 50%;
    background-size: cover;
    background-repeat: no-repeat;
    transform: rotate(45deg);
}

.marker > i {
    font-size: 1.25rem;
    margin: 0;
    position: absolute !important;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
}

.marker-icon {
    display: flex;
    align-items: center;
    justify-content: center;
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    line-height: 1;
    -webkit-text-stroke: 1px hsl(var(--bc));
    filter: drop-shadow(0 1px 2px rgba(0, 0, 0, 0.35));
}

.marker-avatar,
.marker-image {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    object-fit: cover;
    filter: drop-shadow(0 1px 2px rgba(0, 0, 0, 0.35));
}

.marker-avatar {
    border-radius: 50%;
    border: 2px solid var(--pin-border-colour, hsl(var(--bc)));
}

.map-label {
    background-color: var(--label-colour, hsl(var(--b1)/1));
    border-color: var(--label-colour, hsl(var(--b1)/1));
    color: var(--label-text-colour, hsl(var(--bc)/1));
}

.map-pin-name {
    background-color: hsl(var(--b1)/1);
    border-color: hsl(var(--b3)/1);
    color: hsl(var(--bc)/1);
}

.map-pin-name.leaflet-tooltip-top::before {
    border-top-color: hsl(var(--b3)/1);
}

.marker.map-pin-selected .marker-icon,
.marker.map-pin-selected .marker-avatar,
.marker.map-pin-selected .marker-image,
.marker.map-pin-selected .marker-pin,
.map-label.map-pin-selected {
    outline: 2px solid hsl(var(--p)/1);
    outline-offset: 3px;
}

.marker.map-pin-selected .marker-icon,
.marker.map-pin-selected .marker-avatar,
.marker.map-pin-selected .marker-image {
    border-radius: 9999px;
}

path.map-pin-selected {
    stroke: hsl(var(--p)/1);
    stroke-width: 3px;
    stroke-opacity: 1;
}

.marker-draft .marker-icon,
.marker-draft .marker-avatar,
.marker-draft .marker-image {
    outline: 2px dashed var(--pin-colour, white);
    outline-offset: 3px;
    border-radius: 9999px;
}

.marker-draft .marker-pin {
    outline: 2px dashed hsl(var(--p)/1);
    outline-offset: 2px;
}

.remote-cursor-icon {
    background: transparent;
    border: none;
}

.result-tooltip {
    background-color: hsl(var(--b1)/1);
    border-width: medium;
    border-color: var(--map-ruler-color);
    color: hsl(var(--bc)/1);
    font-size: smaller;
}

.moving-tooltip {
    background-color: hsl(var(--b1)/0.7);
    background-clip: padding-box;
    opacity: 0.5;
    border: dotted;
    border-color: var(--map-ruler-color);
    color: hsl(var(--bc)/1);
    font-size: smaller;
}

.leaflet-touch .leaflet-bar {
    background-color: hsl(var(--b1)/1);
    color: hsl(var(--bc)/1);
}
.leaflet-bar {
    border-radius: var(--rounded-btn);
}
.leaflet-touch .leaflet-bar a, .leaflet-touch .leaflet-bar>i {
    width: 30px;
    height: 30px;
    display: flex;
    justify-content: center;
    align-items: center;
    background-color: unset;
    color: hsl(var(--bc)/1);
}
.leaflet-bar a {
    border-bottom: 1px solid hsl(var(--bc)/1);
}
.leaflet-control-layers, .leaflet-touch .leaflet-control-layers, .leaflet-touch .leaflet-bar {
    border: none;
    background-color: hsl(var(--b1)/1);
    color: hsl(var(--bc)/1);
    border-radius: var(--rounded-btn);
}

.leaflet-bar.leaflet-ruler {
    cursor: pointer;
}
.leaflet-bar.leaflet-ruler.leaflet-ruler-clicked {
    background-color: hsl(var(--p)/1);
}
.leaflet-touch .leaflet-bar.leaflet-ruler-clicked a, .leaflet-touch .leaflet-bar.leaflet-ruler-clicked > i {
    color: hsl(var(--pc)/1);
}

.plus-length {
    padding-left: 45px;
}

.map-layer-drag-overlay {
    cursor: move !important;
    pointer-events: auto;
    outline: 2px dashed hsl(var(--p) / 1);
    outline-offset: -2px;
    user-select: none;
    -webkit-user-drag: none;
}
</style>
