export const isPresence = (operator) => ['none', 'not_empty'].includes(operator)

export const defaultOperator = (field) => {
    if (['tags', 'creators'].includes(field.field)) return 'all'
    return field.multiple ? 'any' : 'include'
}

export const initialOperator = (field) => {
    if (field.field === 'tags') return 'any'
    return defaultOperator(field)
}

export const fieldKeys = ({ field, secondary }) => [field, field + '_option', secondary].filter(Boolean)

export function filterValues(values) {
    const result = {}
    for (const [key, value] of Object.entries(values)) {
        if (Array.isArray(value)) {
            const items = value.filter(v => v != null && typeof v !== 'object' && v !== '').map(String)
            if (items.length) result[key] = [...new Set(items)]
        } else if (value != null && typeof value !== 'object' && String(value).trim() !== '') {
            result[key] = String(value).trim()
        }
    }
    for (const [legacy, key] of [['family_id', 'families'], ['race_id', 'races']]) {
        if (legacy in result) {
            result[key] ??= [].concat(result[legacy])
            if (result[legacy + '_option']) result[key + '_option'] ??= result[legacy + '_option']
        }
        delete result[legacy]
        delete result[legacy + '_option']
    }
    return result
}

// A lookup and its matching mode are one condition. Only presence checks stand alone.
export function activeValues(fields, values) {
    const result = filterValues(values)
    for (const field of fields) {
        const key = field.field
        const option = key + '_option'
        if (isPresence(result[option])) {
            delete result[key]
        } else if (!result[key]) {
            delete result[option]
        } else if (key === 'parent_id') {
            // A bare parent_id means tree navigation.
            result[option] ||= 'include'
        } else if (result[option] === defaultOperator(field) || result[option] === 'include') {
            delete result[option]
        }
    }
    if (!result.attribute_name || String(result.attribute_name).startsWith('!')) delete result.attribute_value
    return result
}

export function filterParams(active) {
    const params = new URLSearchParams()
    for (const [key, value] of Object.entries(active)) {
        if (Array.isArray(value)) value.forEach(id => params.append(key + '[]', id))
        else params.set(key, value)
    }
    return params
}

export function listingUrl(href, active) {
    const url = new URL(href)
    const previous = url.searchParams
    const params = new URLSearchParams({ _clean: '1' })
    for (const key of ['m', 'n', 'pp', 'order', 'desc', 'search', '_from', 'bookmark']) {
        if (previous.has(key) && previous.get(key) !== '') params.set(key, previous.get(key))
    }
    if (previous.has('parent_id') && !previous.has('parent_id_option') &&
        !active.parent_id && !active.parent_id_option) {
        params.set('parent_id', previous.get('parent_id'))
    }
    filterParams(active).forEach((value, key) => params.append(key, value))
    url.search = params.toString()
    return url
}

export function isCleanUrl(search) {
    const params = search instanceof URLSearchParams ? search : new URLSearchParams(search)
    const value = params.get('_clean')
    return value !== null && ['1', 'true'].includes(value.trim().toLowerCase())
}

export function clearUrl(href) {
    const url = listingUrl(href, {})
    url.searchParams.delete('_from')
    url.searchParams.delete('bookmark')
    return url
}

const NON_FILTER_PARAMS = new Set(['_clean', 'm', 'n', 'pp', 'order', 'desc', 'search', '_from', 'bookmark', 'page'])

export function filtersFromUrl(search) {
    const params = search instanceof URLSearchParams ? search : new URLSearchParams(search)
    const raw = {}
    const hasParentOption = params.has('parent_id_option')
    for (const [key, value] of params.entries()) {
        if (NON_FILTER_PARAMS.has(key)) continue
        if (key === 'parent_id' && !hasParentOption) continue
        if (/\[\d*\]$/.test(key)) {
            const name = key.replace(/\[\d*\]$/, '')
            raw[name] ??= []
            raw[name].push(value)
        } else {
            raw[key] = value
        }
    }
    if ('tag_id' in raw) {
        raw.tags = [...(Array.isArray(raw.tags) ? raw.tags : []), String(raw.tag_id)]
        delete raw.tag_id
    }
    return filterValues(raw)
}
