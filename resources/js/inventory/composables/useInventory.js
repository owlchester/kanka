import { computed, reactive, ref } from 'vue';
import { aggregateMetrics, numericMetricValue, stepCharges } from '../utils/metrics';

const PREFS_KEY = 'kanka.inventory.prefs.v1';

function loadPrefs() {
    try {
        const raw = localStorage.getItem(PREFS_KEY);
        return raw ? JSON.parse(raw) : {};
    } catch {
        return {};
    }
}

function savePrefs(prefs) {
    try {
        localStorage.setItem(PREFS_KEY, JSON.stringify(prefs));
    } catch {
        // Ignore storage quota errors
    }
}

export function useInventory(apiUrl, entityId) {
    const loading = ref(true);
    const loadError = ref(null);
    const items = ref([]);
    const positions = ref([]);
    const extraSections = ref([]);
    const meta = ref({
        entity_id: entityId,
        entity_name: '',
        is_location: false,
        can_manage: false,
        can_create_item: false,
        is_authenticated: false,
        visibilities: [],
    });
    const urls = ref({});
    const i18n = ref({});

    const stored = loadPrefs();
    const prefs = reactive({
        view: stored.view || null,
        showPrice: stored.showPrice ?? null,
        showWeight: stored.showWeight ?? false,
        showSize: stored.showSize ?? false,
        showCharges: stored.showCharges ?? false,
        showQuantity: stored.showQuantity ?? true,
        equippedSummaryOnly: stored.equippedSummaryOnly ?? false,
        collapsedSections: stored.collapsedSections || {},
    });

    const filters = reactive({
        q: '',
        equipped: 'all',
        source: 'all',
        visibility: 'all',
        tagId: 'all',
        sort: 'manual',
    });

    const selectedIds = ref([]);

    function persistPrefs() {
        savePrefs({
            view: prefs.view,
            showPrice: prefs.showPrice,
            showWeight: prefs.showWeight,
            showSize: prefs.showSize,
            showCharges: prefs.showCharges,
            showQuantity: prefs.showQuantity,
            equippedSummaryOnly: prefs.equippedSummaryOnly,
            collapsedSections: prefs.collapsedSections,
        });
    }

    function t(path, replacements = {}) {
        const parts = path.split('.');
        let val = i18n.value;
        for (const p of parts) {
            if (val && typeof val === 'object' && p in val) {
                val = val[p];
            } else {
                val = null;
                break;
            }
        }
        if (typeof val !== 'string') {
            return path;
        }
        let out = val;
        for (const [k, v] of Object.entries(replacements)) {
            out = out.replaceAll(`:${k}`, String(v));
        }
        return out;
    }

    function notify(message, type = 'success') {
        if (typeof window.showToast === 'function') {
            window.showToast(message, type === 'error' ? 'error' : undefined);
        }
    }

    async function fetchInventory() {
        loading.value = true;
        loadError.value = null;
        try {
            const { data } = await window.axios.get(apiUrl);
            const payload = data.data;
            items.value = payload.items || [];
            positions.value = payload.positions || [];
            meta.value = payload.meta || meta.value;
            urls.value = payload.urls || {};
            i18n.value = payload.i18n || {};

            if (prefs.view === null) {
                prefs.view = (meta.value.is_location || items.value.length > 12) ? 'table' : 'grid';
            }
            if (prefs.showPrice === null) {
                prefs.showPrice = Boolean(meta.value.is_location);
            }
        } catch (err) {
            loadError.value = err?.response?.data?.message || t('workspace.errors.load');
        } finally {
            loading.value = false;
        }
    }

    const availableTags = computed(() => {
        const map = new Map();
        for (const item of items.value) {
            for (const tag of item.item?.tags || []) {
                if (!map.has(tag.id)) {
                    map.set(tag.id, tag);
                }
            }
        }
        return Array.from(map.values()).sort((a, b) => a.name.localeCompare(b.name));
    });

    const allKnownPositions = computed(() => {
        const set = new Set();
        for (const p of positions.value) {
            if (p && p.trim()) set.add(p.trim());
        }
        for (const item of items.value) {
            if (item.position && item.position.trim()) set.add(item.position.trim());
        }
        for (const sec of extraSections.value) {
            if (sec && sec.trim()) set.add(sec.trim());
        }
        return Array.from(set).sort((a, b) => a.localeCompare(b));
    });

    const hasActiveFilters = computed(() => {
        return (
            filters.q.trim() !== '' ||
            filters.equipped !== 'all' ||
            filters.source !== 'all' ||
            filters.visibility !== 'all' ||
            filters.tagId !== 'all'
        );
    });

    const activeFilterCount = computed(() => {
        let count = 0;
        if (filters.equipped !== 'all') count++;
        if (filters.source !== 'all') count++;
        if (filters.visibility !== 'all') count++;
        if (filters.tagId !== 'all') count++;
        return count;
    });

    function resetFilters() {
        filters.q = '';
        filters.equipped = 'all';
        filters.source = 'all';
        filters.visibility = 'all';
        filters.tagId = 'all';
    }

    const filteredItems = computed(() => {
        const q = filters.q.trim().toLowerCase();

        return items.value.filter((item) => {
            if (filters.equipped === 'equipped' && !item.is_equipped) return false;
            if (filters.equipped === 'unequipped' && item.is_equipped) return false;

            if (filters.source === 'linked' && !item.item_id) return false;
            if (filters.source === 'custom' && item.item_id) return false;

            if (filters.visibility !== 'all' && Number(item.visibility_id) !== Number(filters.visibility)) {
                return false;
            }

            if (filters.tagId !== 'all') {
                const tagIds = (item.item?.tags || []).map((t) => Number(t.id));
                if (!tagIds.includes(Number(filters.tagId))) return false;
            }

            if (q) {
                const haystacks = [
                    item.display_name,
                    item.name,
                    item.description,
                    item.position,
                    item.charges,
                    item.item?.type,
                    ...(item.item?.tags || []).map((t) => t.name),
                ]
                    .filter(Boolean)
                    .join(' ')
                    .toLowerCase();

                if (!haystacks.includes(q)) return false;
            }

            return true;
        });
    });

    function sortItemsList(list) {
        const copy = [...list];
        if (filters.sort === 'name') {
            return copy.sort((a, b) => a.display_name.localeCompare(b.display_name));
        }
        if (filters.sort === 'amount') {
            return copy.sort((a, b) => (b.amount ?? 0) - (a.amount ?? 0) || a.display_name.localeCompare(b.display_name));
        }
        if (filters.sort === 'price') {
            return copy.sort((a, b) => {
                const av = numericMetricValue(a.effective_price);
                const bv = numericMetricValue(b.effective_price);
                if (av === null && bv === null) return a.display_name.localeCompare(b.display_name);
                if (av === null) return 1;
                if (bv === null) return -1;
                return bv - av;
            });
        }
        if (filters.sort === 'weight') {
            return copy.sort((a, b) => {
                const av = numericMetricValue(a.effective_weight);
                const bv = numericMetricValue(b.effective_weight);
                if (av === null && bv === null) return a.display_name.localeCompare(b.display_name);
                if (av === null) return 1;
                if (bv === null) return -1;
                return bv - av;
            });
        }
        return copy.sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0) || a.id - b.id);
    }

    const sections = computed(() => {
        const groups = new Map();

        for (const item of filteredItems.value) {
            const key = (item.position || '').trim();
            if (!groups.has(key)) {
                groups.set(key, []);
            }
            groups.get(key).push(item);
        }

        if (!hasActiveFilters.value) {
            for (const extra of extraSections.value) {
                const key = extra.trim();
                if (key && !groups.has(key)) {
                    groups.set(key, []);
                }
            }
        }

        const keys = Array.from(groups.keys()).sort((a, b) => {
            if (a === '' && b !== '') return 1;
            if (a !== '' && b === '') return -1;
            return a.localeCompare(b);
        });

        return keys.map((key) => {
            const sorted = sortItemsList(groups.get(key));
            return {
                key,
                label: key || t('default_position') || 'Unorganised',
                items: sorted,
                weightSummary: aggregateMetrics(sorted, 'effective_weight'),
                priceSummary: aggregateMetrics(sorted, 'effective_price'),
            };
        });
    });

    const summary = computed(() => {
        const pool = prefs.equippedSummaryOnly
            ? items.value.filter((i) => i.is_equipped)
            : items.value;

        return {
            stacks: pool.length,
            totalQty: pool.reduce((sum, i) => sum + Math.max(0, Number(i.amount ?? 0)), 0),
            equippedCount: items.value.filter((i) => i.is_equipped).length,
            weight: aggregateMetrics(pool, 'effective_weight'),
            value: aggregateMetrics(pool, 'effective_price'),
        };
    });

    function isSectionCollapsed(key) {
        return Boolean(prefs.collapsedSections[`${entityId}:${key}`]);
    }

    function toggleSectionCollapsed(key) {
        const k = `${entityId}:${key}`;
        prefs.collapsedSections[k] = !prefs.collapsedSections[k];
        persistPrefs();
    }

    function addVirtualSection(name) {
        const trimmed = (name || '').trim();
        if (!trimmed) return;
        if (!extraSections.value.includes(trimmed)) {
            extraSections.value.push(trimmed);
        }
        if (!positions.value.includes(trimmed)) {
            positions.value.push(trimmed);
        }
    }

    function replaceItemInState(updated) {
        const idx = items.value.findIndex((i) => i.id === updated.id);
        if (idx !== -1) {
            items.value.splice(idx, 1, updated);
        } else {
            items.value.push(updated);
        }
    }

    async function updateItem(id, patch, { silent = false } = {}) {
        const idx = items.value.findIndex((i) => i.id === id);
        if (idx === -1) return null;
        const snapshot = { ...items.value[idx] };
        items.value.splice(idx, 1, { ...snapshot, ...patch });

        try {
            const { data } = await window.axios.patch(`${urls.value.base}/${id}`, patch);
            replaceItemInState(data.data);
            return data.data;
        } catch (err) {
            items.value.splice(idx, 1, snapshot);
            if (!silent) {
                notify(err?.response?.data?.message || t('workspace.errors.save'), 'error');
            }
            return null;
        }
    }

    async function stepAmount(item, delta) {
        const next = Math.max(0, Number(item.amount ?? 1) + delta);
        if (next === Number(item.amount ?? 1)) return;
        await updateItem(item.id, { amount: next });
    }

    async function setAmount(item, amount) {
        const parsed = Math.max(0, parseInt(amount, 10) || 0);
        if (parsed === Number(item.amount ?? 1)) return;
        await updateItem(item.id, { amount: parsed });
    }

    async function toggleEquipped(item) {
        await updateItem(item.id, { is_equipped: !item.is_equipped });
    }

    async function stepItemCharges(item, delta) {
        const next = stepCharges(item.charges, delta);
        if (next === null || next === item.charges) return;
        await updateItem(item.id, { charges: next });
    }

    async function createItem(payload) {
        const { data } = await window.axios.post(urls.value.base, payload);
        const created = data.data || [];
        for (const row of created) {
            items.value.push(row);
            if (row.position) {
                extraSections.value = extraSections.value.filter((s) => s !== row.position);
                if (!positions.value.includes(row.position)) {
                    positions.value.push(row.position);
                }
            }
        }
        return created;
    }

    async function fetchItemDetail(id) {
        const { data } = await window.axios.get(`${urls.value.base}/${id}`);
        replaceItemInState(data.data);
        return data.data;
    }

    async function deleteItem(id) {
        const idx = items.value.findIndex((i) => i.id === id);
        const snapshot = idx !== -1 ? items.value[idx] : null;
        if (idx !== -1) {
            items.value.splice(idx, 1);
        }
        selectedIds.value = selectedIds.value.filter((sid) => sid !== id);

        try {
            await window.axios.delete(`${urls.value.base}/${id}`);
        } catch (err) {
            if (snapshot && idx !== -1) {
                items.value.splice(idx, 0, snapshot);
            }
            notify(err?.response?.data?.message || t('workspace.errors.save'), 'error');
            throw err;
        }
    }

    async function commitDragOrder(sectionKey, orderedSectionItems) {
        const payload = orderedSectionItems.map((item, index) => ({
            id: item.id,
            position: sectionKey || null,
            sort_order: index + 1,
        }));

        for (const entry of payload) {
            const target = items.value.find((i) => i.id === entry.id);
            if (target) {
                target.position = sectionKey;
                target.sort_order = entry.sort_order;
            }
        }

        if (sectionKey) {
            extraSections.value = extraSections.value.filter((s) => s !== sectionKey);
        }

        try {
            await window.axios.post(urls.value.reorder, { items: payload });
        } catch (err) {
            notify(err?.response?.data?.message || t('workspace.errors.save'), 'error');
            await fetchInventory();
        }
    }

    function toggleSelected(id) {
        if (selectedIds.value.includes(id)) {
            selectedIds.value = selectedIds.value.filter((x) => x !== id);
        } else {
            selectedIds.value = [...selectedIds.value, id];
        }
    }

    function toggleSelectSection(sectionItems) {
        const ids = sectionItems.map((i) => i.id);
        const allSelected = ids.length > 0 && ids.every((id) => selectedIds.value.includes(id));
        if (allSelected) {
            selectedIds.value = selectedIds.value.filter((id) => !ids.includes(id));
        } else {
            const merged = new Set([...selectedIds.value, ...ids]);
            selectedIds.value = Array.from(merged);
        }
    }

    function clearSelection() {
        selectedIds.value = [];
    }

    async function bulkAction(action, extra = {}) {
        if (selectedIds.value.length === 0) return;
        const { data } = await window.axios.post(urls.value.bulk, {
            action,
            ids: selectedIds.value,
            ...extra,
        });
        const result = data.data;
        if (result.deleted_ids?.length) {
            const delSet = new Set(result.deleted_ids);
            items.value = items.value.filter((i) => !delSet.has(i.id));
        }
        if (result.items?.length) {
            for (const updated of result.items) {
                replaceItemInState(updated);
            }
        }
        clearSelection();
        return result;
    }

    async function transferItems(targetEntityId, targetPosition, entries) {
        const { data } = await window.axios.post(urls.value.transfer, {
            target_entity_id: targetEntityId,
            target_position: targetPosition || null,
            items: entries,
        });
        const result = data.data;
        if (result.removed_ids?.length) {
            const remSet = new Set(result.removed_ids);
            items.value = items.value.filter((i) => !remSet.has(i.id));
            selectedIds.value = selectedIds.value.filter((id) => !remSet.has(id));
        }
        if (result.updated?.length) {
            for (const updated of result.updated) {
                replaceItemInState(updated);
            }
        }
        notify(
            t('workspace.transfer_modal.success', {
                count: result.transferred_count,
                target: result.target?.name || '',
            })
        );
        return result;
    }

    async function promoteItem(id) {
        const { data } = await window.axios.post(`${urls.value.base}/${id}/promote`);
        replaceItemInState(data.data);
        notify(t('workspace.inspector.promoted'));
        return data.data;
    }

    async function renameSection(from, to) {
        const trimmedTo = (to || '').trim();
        await window.axios.patch(urls.value.sections_rename, {
            from: from || null,
            to: trimmedTo || null,
        });

        for (const item of items.value) {
            if ((item.position || '').trim() === (from || '').trim()) {
                item.position = trimmedTo;
            }
        }
        extraSections.value = extraSections.value
            .map((s) => (s === from ? trimmedTo : s))
            .filter(Boolean);
        if (trimmedTo && !positions.value.includes(trimmedTo)) {
            positions.value.push(trimmedTo);
        }
    }

    async function deleteSection(position) {
        const normalized = (position || '').trim();
        const hasItems = items.value.some((i) => (i.position || '').trim() === normalized);
        if (hasItems) {
            await window.axios.delete(urls.value.sections_delete, {
                data: { position: normalized || null },
            });
            items.value = items.value.filter((i) => (i.position || '').trim() !== normalized);
        }
        extraSections.value = extraSections.value.filter((s) => s !== normalized);
    }

    async function generatePreview(options) {
        const { data } = await window.axios.post(urls.value.generate, {
            ...options,
            preview: true,
        });
        return data.data.preview || [];
    }

    async function generateCommit(options) {
        const { data } = await window.axios.post(urls.value.generate, {
            ...options,
            preview: false,
        });
        const result = data.data;
        if (result.replaced) {
            items.value = result.items || [];
        } else if (result.items?.length) {
            for (const row of result.items) {
                items.value.push(row);
            }
        }
        return result.items || [];
    }

    async function copyFromEntity(sourceEntityId, replace = false) {
        const { data } = await window.axios.post(urls.value.copy, {
            entity_id: sourceEntityId,
            replace,
        });
        const result = data.data;
        if (result.replaced) {
            items.value = result.items || [];
        } else if (result.items?.length) {
            for (const row of result.items) {
                items.value.push(row);
            }
        }
        return result.items || [];
    }

    return {
        loading,
        loadError,
        items,
        positions,
        meta,
        urls,
        i18n,
        prefs,
        filters,
        selectedIds,
        availableTags,
        allKnownPositions,
        hasActiveFilters,
        activeFilterCount,
        filteredItems,
        sections,
        summary,
        t,
        notify,
        persistPrefs,
        fetchInventory,
        resetFilters,
        isSectionCollapsed,
        toggleSectionCollapsed,
        addVirtualSection,
        updateItem,
        stepAmount,
        setAmount,
        toggleEquipped,
        stepItemCharges,
        createItem,
        fetchItemDetail,
        deleteItem,
        commitDragOrder,
        toggleSelected,
        toggleSelectSection,
        clearSelection,
        bulkAction,
        transferItems,
        promoteItem,
        renameSection,
        deleteSection,
        generatePreview,
        generateCommit,
        copyFromEntity,
    };
}
