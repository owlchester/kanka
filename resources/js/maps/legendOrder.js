import { buildGroupTree, filterGroupTree, flattenLegendOrder, sortGroups } from './groupTree.js'

// Rows point at the lists in a fresh tree. Only the moves are retained between renders,
// so changes from other map editors don't get replaced by stale copies of pins.
function indexRows() {
    const rows = new Map()
    function add(kind, item, siblings, parent = null) {
        const key = item.id == null ? kind : kind + '-' + item.id
        const row = { key, kind, item, siblings, parent }
        rows.set(key, row)

        return row
    }
    return { rows, add }
}

export function canDrop(source, target, where) {
    if (!source || !target || source.key === target.key || !source.siblings) return false
    if (where === 'inside') {
        if (source.kind === 'pin') return target.kind === 'group' || target.kind === 'ungrouped'
        if (source.kind !== 'group' || !['group', 'root'].includes(target.kind)) return false
    } else if (source.kind !== target.kind || !['before', 'after'].includes(where)) {
        return false
    }

    for (let ancestor = target; ancestor; ancestor = ancestor.parent) {
        if (ancestor.key === source.key) return false
    }
    return true
}

function applyMoves(rows, moves) {
    for (const { key, targetKey, where } of moves) {
        const source = rows.get(key)
        const target = rows.get(targetKey)
        if (!canDrop(source, target, where)) continue

        source.siblings.splice(source.siblings.indexOf(source.item), 1)
        if (where === 'inside') {
            source.parent = target
            source.siblings = source.kind === 'pin' ? target.item.pins : target.item.children
            source.siblings.push(source.item)
        } else {
            source.parent = target.parent
            source.siblings = target.siblings
            const index = source.siblings.indexOf(target.item)
            source.siblings.splice(index + (where === 'after' ? 1 : 0), 0, source.item)
        }
    }
}

export function pinOrder(groups, pins, moves = []) {
    const tree = buildGroupTree(sortGroups(groups), pins)
    const { rows, add } = indexRows()
    const root = add('root', { id: null, children: tree.groups })
    const ungrouped = add('ungrouped', { id: null, pins: tree.uncategorised })

    function index(parent) {
        const { children = [], pins = [] } = parent.item
        for (const group of children) index(add('group', group, children, parent))
        for (const pin of pins) add('pin', pin, pins, parent)
    }
    index(root)
    index(ungrouped)
    applyMoves(rows, moves)

    function count(group) {
        const total = group.pins.length + group.children.reduce((sum, child) => sum + count(child), 0)
        rows.get('group-' + group.id).count = total
        return total
    }
    tree.groups.forEach(count)
    ungrouped.count = tree.uncategorised.length

    function visible(query, collapsed, editing) {
        const filtered = filterGroupTree(tree, query)
        const result = []
        function visit(row, node, depth) {
            const expanded = !!query || !collapsed.has(row.key)
            result.push({ ...row, expanded, depth })
            if (!expanded) return
            for (const pin of node.pins) result.push({ ...rows.get('pin-' + pin.id), depth: depth + 1 })
            for (const child of node.children || []) visit(rows.get('group-' + child.id), child, depth + 1)
        }
        for (const group of filtered.groups) visit(rows.get('group-' + group.id), group, 0)
        if (filtered.uncategorised.length || (editing && !query)) {
            visit(ungrouped, { pins: filtered.uncategorised }, 0)
        }
        return result
    }

    return { rows, visible, payload: () => flattenLegendOrder(tree) }
}

export function layerOrder(layers, moves = []) {
    const { rows, add } = indexRows()
    const sorted = [...layers].sort((a, b) => a.position - b.position || a.name.localeCompare(b.name))
    const base = sorted.filter(layer => !layer.type_id)
    const overlays = sorted.filter(layer => layer.type_id)
    for (const layer of base) add('base', layer, base)
    for (const layer of overlays) add('overlay', layer, overlays)
    applyMoves(rows, moves)

    // The API uses one ordered list. Preserve the slots belonging to the other section.
    function payload() {
        let b = 0
        let o = 0
        return { layers: sorted.map(layer => layer.type_id ? overlays[o++].id : base[b++].id) }
    }
    return {
        rows, payload,
        base: base.map(layer => rows.get('base-' + layer.id)),
        overlays: overlays.map(layer => rows.get('overlay-' + layer.id)),
    }
}
