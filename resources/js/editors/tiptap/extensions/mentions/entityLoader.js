const itemKey = (isPost, id) => `${isPost ? 'post' : 'entity'}:${Number(id)}`

export function createMentionEntityLoader({ getEditor, getEntities, addEntity, fetchEntities }) {
    const pending = new Set()
    const unavailable = new Set()
    let destroyed = false

    const hydrate = () => {
        const editor = getEditor()
        if (destroyed || !editor || editor.isDestroyed) {
            return
        }

        const entitiesById = new Map()
        const postsById = new Map()
        for (const item of getEntities()) {
            const targetMap = item.type === 'post' ? postsById : entitiesById
            targetMap.set(String(item.id), item)
        }

        const tr = editor.state.tr
        editor.state.doc.descendants((node, pos) => {
            if (node.type.name !== 'mention') {
                return
            }

            const isPost = Boolean(node.attrs.mention?.startsWith('post:'))
            const item = (isPost ? postsById : entitiesById).get(String(node.attrs.id))
            if (!item || node.attrs.entity === item) {
                return
            }

            if (isPost) {
                tr.setNodeMarkup(pos, undefined, {
                    ...node.attrs,
                    name: item.name,
                    entity: item,
                    image: null,
                    imageAlt: item.name,
                    url: item.url || null,
                })
                return
            }

            const aliasId = node.attrs.config?.match(/(?:^|\|)alias:(\d+)(?:\||$)/)?.[1]
            const alias = item.aliases?.find(alias => String(alias.id) === aliasId)
            const name = alias?.name || item.name
            tr.setNodeMarkup(pos, undefined, {
                ...node.attrs,
                name,
                entity: item,
                image: item.image || null,
                imageAlt: item.image_alt || name,
                url: item.url || null,
            })
        })

        if (tr.docChanged) {
            // Loading display metadata must not add an extra undo step.
            editor.view.dispatch(tr.setMeta('addToHistory', false))
        }
    }

    return {
        async load() {
            const editor = getEditor()
            if (destroyed || !editor || editor.isDestroyed) {
                return
            }

            const known = new Set(getEntities().map(item => itemKey(item.type === 'post', item.id)))
            const entityIds = new Set()
            const postIds = new Set()
            editor.state.doc.descendants(node => {
                if (node.type.name === 'mention') {
                    const isPost = Boolean(node.attrs.mention?.startsWith('post:'))
                    const id = Number(node.attrs.id)
                    const key = itemKey(isPost, id)
                    if (Number.isSafeInteger(id) && id > 0 && !known.has(key) && !pending.has(key) && !unavailable.has(key)) {
                        (isPost ? postIds : entityIds).add(id)
                    }
                }
            })

            const requestedKeys = [
                ...[...entityIds].map(id => itemKey(false, id)),
                ...[...postIds].map(id => itemKey(true, id)),
            ]
            requestedKeys.forEach(key => pending.add(key))
            hydrate()
            if (!requestedKeys.length) {
                return
            }

            try {
                const items = await fetchEntities([...entityIds], [...postIds])
                if (destroyed) {
                    return
                }
                items.forEach(addEntity)
                // Inaccessible/deleted entities or posts should not be requested on every keystroke.
                const loaded = new Set(items.map(item => itemKey(item.type === 'post', item.id)))
                requestedKeys.forEach(key => {
                    if (!loaded.has(key)) {
                        unavailable.add(key)
                    }
                })
                hydrate()
            } catch {
                // Keep the mention intact; a subsequent edit can retry a failed request.
            } finally {
                requestedKeys.forEach(key => pending.delete(key))
            }
        },
        destroy() {
            destroyed = true
        },
    }
}
