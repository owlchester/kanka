import { computed, reactive, ref } from 'vue';
import { aggregateMetrics, numericMetricValue, stepCharges } from '../utils/metrics.js';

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
        showCharges: stored.showCharges ?? true,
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
                const isMobile = typeof window !== 'undefined' && typeof window.innerWidth === 'number' && window.innerWidth < 768;
                prefs.view = (!isMobile && (meta.value.is_location || items.value.length > 12)) ? 'table' : 'grid';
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
        const map = new Map();
        const add = (value) => {
            const trimmed = (value || '').trim();
            if (!trimmed) return;
            const key = trimmed.toLocaleLowerCase();
            if (!map.has(key)) {
                map.set(key, trimmed);
            }
        };
        for (const item of items.value) {
            add(item.position);
        }
        for (const sec of extraSections.value) {
            add(sec);
        }
        for (const p of positions.value) {
            add(p);
        }
        return Array.from(map.values()).sort((a, b) => a.localeCompare(b));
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
        return copy.sort((a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0) || a.display_name.localeCompare(b.display_name) || a.id - b.id);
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
                label: key || t('default_position'),
                items: sorted,
                weightSummary: aggregateMetrics(sorted, 'effective_weight'),
                priceSummary: aggregateMetrics(sorted, 'effective_price'),
            };
        });
    });

    const summary = computed(() => {
        const equipped = items.value.filter(i => i.is_equipped);
        const pool = prefs.equippedSummaryOnly && equipped.length ? equipped : items.value;

        return {
            stacks: pool.length,
            totalQty: pool.reduce((sum, i) => sum + Math.max(0, Number(i.amount ?? 0)), 0),
            equippedCount: equipped.length,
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

    // Serialize writes for each stack, but keep rapid taps visible while requests are pending.
    const writes = new Map();
    const feedback = ref(null);
    const currentItem = id => items.value.find(row => row.id === id);

    async function updateItem(id, patch, { onError } = {}) {
        const current = currentItem(id);
        if (!current) return null;
        if (feedback.value?.undo?.id === id) feedback.value = null;

        const queue = writes.get(id) || { confirmed: current, pending: [], tail: Promise.resolve() };
        writes.set(id, queue);
        queue.pending.push(patch);
        replaceItemInState({ ...current, ...patch });

        queue.tail = queue.tail.then(async () => {
            try {
                const { data } = await window.axios.patch(`${urls.value.base}/${id}`, patch);
                queue.confirmed = data.data;
                return data.data;
            } catch (err) {
                const message = err?.response?.data?.message || t('workspace.errors.save');
                if (typeof onError === 'function') {
                    onError(message);
                } else {
                    notify(message, 'error');
                }
                return null;
            } finally {
                queue.pending.shift();
                if (currentItem(id)) {
                    replaceItemInState(Object.assign({}, queue.confirmed, ...queue.pending));
                }
                if (!queue.pending.length) writes.delete(id);
            }
        });
        return queue.tail;
    }

    async function waitForChanges(ids) {
        await Promise.all(ids.map(id => writes.get(id)?.tail));
    }

    let latestUse = 0;

    async function stepAmount(item, delta) {
        const current = currentItem(item.id);
        if (!current) return;
        const next = Math.max(0, current.amount + delta);
        if (next === current.amount) return;
        const use = ++latestUse;
        const updated = await updateItem(item.id, { amount: next });
        if (delta === -1 && use === latestUse && updated && currentItem(item.id)?.amount === next) {
            feedback.value = {
                message: t('workspace.used', { name: current.display_name, count: next }),
                undo: { id: item.id, remaining: next },
            };
        }
    }

    async function undoUse() {
        const undo = feedback.value?.undo;
        feedback.value = null;
        if (!undo) return;
        const row = currentItem(undo.id);
        if (row?.amount === undo.remaining) await stepAmount(row, 1);
    }

    async function setAmount(item, amount) {
        const parsed = Math.min(1_000_000_000, Math.max(0, parseInt(amount, 10) || 0));
        if (parsed === Number(item.amount ?? 1)) return;
        await updateItem(item.id, { amount: parsed });
    }

    async function toggleEquipped(item) {
        await updateItem(item.id, { is_equipped: !currentItem(item.id).is_equipped });
    }

    async function stepItemCharges(item, delta) {
        const charges = currentItem(item.id)?.charges;
        const next = stepCharges(charges, delta);
        if (next === null || next === charges) return;
        await updateItem(item.id, { charges: next });
    }

    async function createItem(payload) {
        const { data } = await window.axios.post(urls.value.base, payload);
        return appendRows(data.data || []);
    }

    async function pasteItems(payload) {
        const { data } = await window.axios.post(urls.value.paste, payload);
        return appendRows(data.data.items);
    }

    function appendRows(created) {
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
        await waitForChanges([id]);
        const snapshot = currentItem(id);
        if (!snapshot) return;
        const { data } = await window.axios.get(`${urls.value.base}/${id}`);
        if (currentItem(id) === snapshot) replaceItemInState(data.data);
        return data.data;
    }

    async function deleteItem(id) {
        await waitForChanges([id]);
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

        await waitForChanges(payload.map((entry) => entry.id));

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
        if (selectedIds.value.length === 0) return null;
        const ids = [...selectedIds.value];
        await waitForChanges(ids);
        try {
            const { data } = await window.axios.post(urls.value.bulk, {
                action,
                ids,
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
        } catch (err) {
            notify(err?.response?.data?.message || t('workspace.errors.save'), 'error');
            return null;
        }
    }

    async function transferItems(targetEntityId, targetPosition, entries, previewVersion) {
        const { data } = await window.axios.post(urls.value.transfer, {
            target_entity_id: targetEntityId,
            target_position: targetPosition || null,
            items: entries,
            preview_version: previewVersion,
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
        clearSelection();
        feedback.value = {
            message: t('workspace.transfer_modal.success', {
                target: result.target?.name || '',
            }),
            url: result.target?.url,
        };
        return result;
    }

    async function promoteItem(id, includeDescription) {
        await waitForChanges([id]);
        const { data } = await window.axios.post(`${urls.value.base}/${id}/promote`, {
            include_description: includeDescription,
        });
        replaceItemInState(data.data);
        notify(t('workspace.inspector.promoted'));
        return data.data;
    }

    async function renameSection(from, to) {
        const normalizedFrom = (from || '').trim();
        const trimmedTo = (to || '').trim();
        const hasItems = items.value.some((i) => (i.position || '').trim() === normalizedFrom);
        let finalTo = trimmedTo;

        if (hasItems) {
            try {
                const { data } = await window.axios.patch(urls.value.sections_rename, {
                    from: normalizedFrom || null,
                    to: trimmedTo || null,
                });
                if (typeof data?.data?.to === 'string') {
                    finalTo = data.data.to;
                }
            } catch (err) {
                notify(err?.response?.data?.message || t('workspace.errors.save'), 'error');
                return false;
            }
        }

        for (const item of items.value) {
            if ((item.position || '').trim() === normalizedFrom) {
                item.position = finalTo;
            }
        }
        extraSections.value = extraSections.value
            .map((s) => (s === normalizedFrom ? finalTo : s))
            .filter(Boolean);
        if (finalTo && !positions.value.includes(finalTo)) {
            positions.value.push(finalTo);
        }
        return true;
    }

    async function deleteSection(position) {
        const normalized = (position || '').trim();
        const matchingItems = items.value.filter((i) => (i.position || '').trim() === normalized);
        if (matchingItems.length > 0) {
            try {
                await window.axios.delete(urls.value.sections_delete, {
                    data: { position: normalized || null },
                });
            } catch (err) {
                notify(err?.response?.data?.message || t('workspace.errors.save'), 'error');
                return false;
            }
            const removedIds = new Set(matchingItems.map((i) => i.id));
            items.value = items.value.filter((i) => !removedIds.has(i.id));
            selectedIds.value = selectedIds.value.filter((id) => !removedIds.has(id));
        }
        extraSections.value = extraSections.value.filter((s) => s !== normalized);
        return true;
    }

    async function generatePreview(options) {
        const { data } = await window.axios.post(urls.value.generate, {
            ...options,
            preview: true,
        });
        return data.data.preview || [];
    }

    function applyImport(result) {
        if (result.replaced) {
            clearSelection();
            feedback.value = null;
            items.value = [];
        }
        return appendRows(result.items || []);
    }

    async function generateCommit(options) {
        const { data } = await window.axios.post(urls.value.generate, {
            ...options,
            preview: false,
        });
        const result = data.data;
        return applyImport(result);
    }

    async function copyFromEntity(sourceEntityId, replace = false) {
        const { data } = await window.axios.post(urls.value.copy, {
            entity_id: sourceEntityId,
            replace,
        });
        const result = data.data;
        return applyImport(result);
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
        pasteItems,
        feedback,
        undoUse,
        waitForChanges,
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
