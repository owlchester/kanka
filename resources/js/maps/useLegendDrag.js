import { onBeforeUnmount, shallowRef } from 'vue'
import { canDrop } from './legendOrder.js'

export function useLegendDrag(rows, move) {
    const drag = shallowRef(null)
    let start = null
    let frame = null

    function begin(event, key) {
        if (event.button !== 0 || !event.isPrimary || start) return
        const handle = event.currentTarget
        handle.setPointerCapture(event.pointerId)
        start = {
            key, id: event.pointerId, x: event.clientX, y: event.clientY,
            list: handle.closest('[data-legend-list]'),
        }
    }

    function update(x, y) {
        const { list, key } = start
        const source = rows.value.get(key)
        if (!source || !list.isConnected) return cancel()
        const bounds = list.getBoundingClientRect()
        const element = document.elementFromPoint(x, y)?.closest('[data-row]')
        const target = list.contains(element) && rows.value.get(element.dataset.row)
        let where = null
        if (target) {
            const rect = element.getBoundingClientRect()
            const fraction = (y - rect.top) / rect.height
            const inside = target.kind === 'group' || target.kind === 'ungrouped'
            if (inside && (source.kind === 'pin' || (fraction > 0.25 && fraction < 0.75))) {
                where = 'inside'
            } else {
                where = fraction < 0.5 ? 'before' : 'after'
            }
            if (!canDrop(source, target, where)) where = null
        }
        drag.value = { key, x, y, name: source.item.name, targetKey: where ? target.key : null, where }

        const dy = y < bounds.top + 28 ? -8 : y > bounds.bottom - 28 ? 8 : 0
        if (dy && x >= bounds.left && x <= bounds.right) {
            const previous = list.scrollTop
            list.scrollTop += dy
            if (previous !== list.scrollTop) frame = requestAnimationFrame(() => update(x, y))
        }
    }

    function track(event) {
        if (event.pointerId !== start?.id) return
        if (!drag.value && Math.hypot(event.clientX - start.x, event.clientY - start.y) < 5) return
        cancelAnimationFrame(frame)
        update(event.clientX, event.clientY)
    }

    function finish(event, openMenu) {
        if (event.pointerId !== start?.id) return
        const key = start.key
        const drop = drag.value
        cancel()
        if (!drop) openMenu()
        else if (drop.where) move(key, drop.targetKey, drop.where)
    }

    function cancel() {
        cancelAnimationFrame(frame)
        drag.value = null
        start = null
    }

    onBeforeUnmount(cancel)
    return { drag, begin, track, finish, cancel }
}
