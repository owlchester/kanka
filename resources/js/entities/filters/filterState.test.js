import test from 'node:test'
import assert from 'node:assert/strict'
import { activeValues, clearUrl, defaultOperator, filterParams, filtersFromUrl, initialOperator, isCleanUrl, listingUrl } from './filterState.js'

const fields = [
    { field: 'name' }, { field: 'has_image' }, { field: 'parent_id' },
    { field: 'tags', multiple: true }, { field: 'locations', multiple: true },
    { field: 'attribute_name', secondary: 'attribute_value' },
    { field: 'connection_target', secondary: 'connection_name' },
]
const active = values => activeValues(fields, values)

test('omits blank values and default operators while retaining zero and repeated IDs', () => {
    const values = active({
        name: ' ', type: null, status_id: [], has_image: 0,
        tags: ['', '4', 4, '9'], tags_option: 'all',
        locations: [12], locations_option: 'any', parent_id_option: 'exclude',
    })
    assert.deepEqual(values, { has_image: '0', tags: ['4', '9'], locations: ['12'] })
    assert.deepEqual(filterParams(values).getAll('tags[]'), ['4', '9'])
    assert.deepEqual(active({ has_image: '', tags: [], tags_option: 'all' }), {})
})

test('presence checks replace IDs and non-default matching modes survive', () => {
    assert.deepEqual(active({ tags: [1], tags_option: 'none', locations_option: 'not_empty' }),
        { tags_option: 'none', locations_option: 'not_empty' })
    assert.deepEqual(active({ tags: [1, 2], tags_option: 'any', locations: [3], locations_option: 'all' }),
        { tags: ['1', '2'], tags_option: 'any', locations: ['3'], locations_option: 'all' })
})

test('keeps attribute pairs and standalone relation names intact while dropping invalid dependent values', () => {
    assert.deepEqual(active({ attribute_name: 'HP', attribute_value: '0' }), { attribute_name: 'HP', attribute_value: '0' })
    assert.deepEqual(active({ attribute_name: '', attribute_value: '7', connection_name: 'friend' }), { connection_name: 'friend' })
    assert.deepEqual(active({ attribute_name: '!HP', attribute_value: '7' }), { attribute_name: '!HP' })
})

test('ignores unsupported legacy option-only family and race filters while matching canonical keys', () => {
    assert.deepEqual(active({ race_id_option: 'none', family_id_option: 'exclude' }), {})
    assert.deepEqual(active({ races_option: 'none', families_option: 'exclude' }), { races_option: 'none', families_option: 'exclude' })
    assert.deepEqual(active({ family_id: 4, race_id_option: 'none' }), { families: ['4'] })
    assert.deepEqual(active({ family_id: ['7', '8'], family_id_option: 'exclude' }),
        { families: ['7', '8'], families_option: 'exclude' })
})

test('replaces session filters and resets pagination without dropping bookmark or display context', () => {
    const url = listingUrl('https://example.test/w/1/t/1?tags[0]=1&name=old&page=3&reset-filter=true&bookmark=7&_from=bookmark&pp=50&order=name&desc=1&m=grid&n=0',
        active({ name: ' A & B + C ' }))
    assert.deepEqual(Object.fromEntries(url.searchParams), {
        _clean: '1', bookmark: '7', _from: 'bookmark', pp: '50', order: 'name', desc: '1', m: 'grid', n: '0', name: 'A & B + C',
    })
    assert.equal(listingUrl('https://example.test/?has_image=1', {}).search, '?_clean=1')
})

test('clearUrl strips bookmark and _from while preserving display and sort context', () => {
    const url = clearUrl('https://example.test/w/1/t/1?_clean=1&_from=bookmark&bookmark=7&tags[]=1&page=2&pp=50&order=clear&m=table&n=0')
    assert.deepEqual(Object.fromEntries(url.searchParams), {
        _clean: '1', m: 'table', n: '0', pp: '50', order: 'clear',
    })
})

test('filtersFromUrl restores historical filter snapshot synchronously without navigation params', () => {
    const restored = filtersFromUrl('?_clean=1&tags[]=4&tags[]=9&tag_id=11&name=Rowan&m=grid&pp=50&page=2&order=clear&bookmark=7&_from=bookmark&parent_id=12')
    assert.deepEqual(restored, { tags: ['4', '9', '11'], name: 'Rowan' })

    const withParentFilter = filtersFromUrl('?_clean=1&parent_id=12&parent_id_option=exclude')
    assert.deepEqual(withParentFilter, { parent_id: '12', parent_id_option: 'exclude' })
})

test('isCleanUrl matches server truthiness for _clean parameter', () => {
    assert.equal(isCleanUrl('?_clean=1'), true)
    assert.equal(isCleanUrl('?_clean=true'), true)
    assert.equal(isCleanUrl('?_clean=0'), false)
    assert.equal(isCleanUrl('?_clean=false'), false)
    assert.equal(isCleanUrl('?_clean='), false)
    assert.equal(isCleanUrl('?type=Ranger'), false)
})

test('distinguishes nested navigation from filtering by a parent', () => {
    const nested = 'https://example.test/?parent_id=12'
    assert.equal(listingUrl(nested, {}).searchParams.get('parent_id'), '12')
    const filtered = listingUrl(nested, active({ parent_id: 19 }))
    assert.equal(filtered.searchParams.get('parent_id_option'), 'include')
    assert.equal(listingUrl(filtered, {}).searchParams.has('parent_id'), false)
    assert.equal(listingUrl(nested, active({ parent_id_option: 'none' })).searchParams.has('parent_id'), false)
})

test('initialOperator defaults tags to any while keeping defaultOperator aligned with server', () => {
    const tags = { field: 'tags', multiple: true }
    const creators = { field: 'creators', multiple: true }
    const locations = { field: 'locations', multiple: true }
    const parent = { field: 'parent_id' }

    assert.equal(initialOperator(tags), 'any')
    assert.equal(defaultOperator(tags), 'all')
    assert.equal(initialOperator(creators), 'all')
    assert.equal(defaultOperator(creators), 'all')
    assert.equal(initialOperator(locations), 'any')
    assert.equal(defaultOperator(locations), 'any')
    assert.equal(initialOperator(parent), 'include')
    assert.equal(defaultOperator(parent), 'include')
})
