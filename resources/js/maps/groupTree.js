export function sortPins(pins) {
    return [...pins].sort((a, b) => {
        const aHasPos = a.position != null
        const bHasPos = b.position != null

        if (aHasPos && bHasPos && a.position !== b.position) {
            return a.position - b.position
        }
        if (aHasPos !== bHasPos) {
            return aHasPos ? -1 : 1
        }

        return (a.name || '').localeCompare(b.name || '', undefined, { sensitivity: 'base' })
    })
}

export function buildGroupTree(groups, pins) {
    const byId = new Map(groups.map((group) => [group.id, { ...group, children: [], pins: [] }]))
    const roots = []

    byId.forEach((group) => {
        const parent = group.parent_id ? byId.get(group.parent_id) : null
        if (parent) {
            parent.children.push(group)
        } else {
            roots.push(group)
        }
    })

    const uncategorised = []
    pins.forEach((pin) => {
        const group = pin.group_id ? byId.get(pin.group_id) : null
        if (group) {
            group.pins.push(pin)
        } else {
            uncategorised.push(pin)
        }
    })

    byId.forEach((group) => {
        group.pins = sortPins(group.pins)
    })

    return { groups: roots, uncategorised: sortPins(uncategorised) }
}

export function filterGroupTree(tree, query) {
    const matchedGroupIds = new Set()

    if (! query) {
        return { groups: tree.groups, uncategorised: tree.uncategorised, matchedGroupIds }
    }

    const q = query.toLowerCase()
    const matchesPin = (pin) => (pin.name || '').toLowerCase().includes(q)

    function filterGroup(group) {
        if (group.name?.toLowerCase().includes(q)) {
            matchedGroupIds.add(group.id)
            return group
        }

        const pins = group.pins.filter(matchesPin)
        const children = group.children.map(filterGroup).filter(Boolean)

        if (pins.length === 0 && children.length === 0) {
            return null
        }

        matchedGroupIds.add(group.id)

        return { ...group, pins, children }
    }

    const groups = tree.groups.map(filterGroup).filter(Boolean)
    const uncategorised = tree.uncategorised.filter(matchesPin)

    return { groups, uncategorised, matchedGroupIds }
}

export function insertGroupIntoList(groups, newGroup) {
    if (groups.some((group) => group.id === newGroup.id)) {
        return groups.map((group) => (group.id === newGroup.id ? newGroup : group))
    }

    const shifted = groups.map((group) =>
        (group.position ?? 0) >= newGroup.position
            ? { ...group, position: group.position + 1 }
            : group
    )

    return [...shifted, newGroup]
}

export function sortGroups(groups) {
    return [...groups].sort((a, b) => {
        const positionDiff = (a.position ?? 0) - (b.position ?? 0)
        if (positionDiff !== 0) {
            return positionDiff
        }

        return a.name.localeCompare(b.name)
    })
}

export function descendantGroupIds(groups, rootId) {
    const blocked = new Set([rootId])
    let added = true

    while (added) {
        added = false
        for (const group of groups) {
            if (group.parent_id != null && blocked.has(group.parent_id) && ! blocked.has(group.id)) {
                blocked.add(group.id)
                added = true
            }
        }
    }

    return blocked
}

export function flattenLegendOrder(tree) {
    const groups = []
    const pins = []
    let groupPosition = 1

    function walkGroup(group, parentId) {
        groups.push({
            id: group.id,
            parent_id: parentId,
            position: groupPosition++,
        })

        ;(group.pins || []).forEach((pin, idx) => {
            pins.push({
                id: pin.id,
                group_id: group.id,
                position: idx + 1,
            })
        })

        ;(group.children || []).forEach((child) => {
            walkGroup(child, group.id)
        })
    }

    ;(tree.groups || []).forEach((root) => {
        walkGroup(root, null)
    })

    ;(tree.uncategorised || []).forEach((pin, idx) => {
        pins.push({
            id: pin.id,
            group_id: null,
            position: idx + 1,
        })
    })

    return { groups, pins }
}

export function applyPinReorder(existingPins, reorderedPins, hiddenIds = []) {
    const hidden = new Set(hiddenIds)
    const updates = new Map(reorderedPins.map((pin) => [pin.id, pin]))

    return existingPins
        .filter((pin) => ! hidden.has(pin.id))
        .map((pin) => {
            const patch = updates.get(pin.id)
            if (! patch) {
                return pin
            }

            return {
                ...pin,
                group_id: patch.group_id,
                position: patch.position,
            }
        })
}
