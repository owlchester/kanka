<template>
    <div class="flex flex-col gap-3 w-full" :class="!embedded ? 'pb-20' : ''">
        <!-- Loading -->
        <div v-if="loading" class="bg-base-100 rounded-xl p-8 text-center text-2xl text-neutral-content">
            <i class="fa-solid fa-spinner fa-spin" aria-label="Loading"></i>
        </div>

        <!-- Error -->
        <div v-else-if="loadError" class="bg-base-100 rounded-xl p-6 text-center text-error-content">
            {{ loadError }}
        </div>

        <!-- Workspace -->
        <template v-else>
            <!-- Smart Summary Bar (full workspace only) -->
            <div
                v-if="items.length > 0 && !embedded"
                class="bg-base-100 rounded-xl px-4 py-2.5 shadow-xs flex flex-wrap items-center justify-between gap-3"
            >
                <div class="flex flex-wrap items-center gap-4 text-xs sm:text-sm">
                    <div class="flex items-center gap-1.5">
                        <span class="text-neutral-content">{{ t('workspace.summary.stacks') }}:</span>
                        <span class="font-semibold">{{ summary.stacks }}</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-neutral-content">{{ t('workspace.summary.total_qty') }}:</span>
                        <span class="font-semibold">{{ summary.totalQty }}</span>
                    </div>
                    <div class="flex items-center gap-1.5">
                        <span class="text-neutral-content">{{ t('workspace.summary.equipped') }}:</span>
                        <span class="font-semibold">{{ summary.equippedCount }}</span>
                    </div>
                    <div v-if="summary.weight.formatted" class="flex items-center gap-1.5">
                        <i class="fa-duotone fa-weight-hanging text-accent" aria-hidden="true"></i>
                        <span class="text-neutral-content">{{ t('workspace.summary.weight') }}:</span>
                        <span class="font-semibold">{{ summary.weight.formatted }}</span>
                    </div>
                    <div v-if="summary.value.formatted" class="flex items-center gap-1.5">
                        <i class="fa-duotone fa-coins text-accent" aria-hidden="true"></i>
                        <span class="text-neutral-content">{{ t('workspace.summary.value') }}:</span>
                        <span class="font-semibold">{{ summary.value.formatted }}</span>
                    </div>
                </div>

                <label v-if="summary.equippedCount > 0" class="flex items-center gap-1.5 text-xs text-neutral-content cursor-pointer">
                    <input
                        type="checkbox"
                        :checked="prefs.equippedSummaryOnly"
                        @change="togglePref('equippedSummaryOnly')"
                    />
                    <span>{{ t('workspace.summary.equipped_only') }}</span>
                </label>
            </div>

            <!-- Minimal Embedded Toolbar (when inside a custom post) -->
            <EmbeddedToolbar
                v-if="embedded && items.length > 0"
                :filters="filters"
                :prefs="prefs"
                :t="t"
                @update:sort="v => (filters.sort = v)"
                @toggle-pref="togglePref"
                @set-view="setView"
            />

            <!-- Empty State -->
            <div
                v-if="sections.length === 0"
                class="bg-base-100 rounded-xl p-8 text-center flex flex-col items-center gap-3"
            >
                <i class="fa-regular fa-treasure-chest text-4xl text-neutral-content/40" aria-hidden="true"></i>
                <p class="text-base font-semibold">
                    {{ hasActiveFilters ? t('workspace.empty.no_matches') : t('workspace.empty.title') }}
                </p>
                <p v-if="!hasActiveFilters" class="text-sm text-neutral-content max-w-md">
                    {{ t('workspace.empty.subtitle', { name: meta.entity_name }) }}
                </p>
                <a
                    v-if="!hasActiveFilters && urls.docs"
                    :href="urls.docs"
                    target="_blank"
                    rel="noopener"
                    class="text-sm text-link hover:underline inline-flex items-center gap-1.5"
                >
                    <i class="fa-regular fa-book" aria-hidden="true"></i>
                    <span>{{ t('learn_more') }}</span>
                </a>
                <button
                    v-if="hasActiveFilters"
                    type="button"
                    class="btn2 btn-outline btn-sm"
                    @click="resetFilters"
                >
                    {{ t('workspace.reset_filters') }}
                </button>
            </div>

            <!-- Sections -->
            <div v-else class="flex flex-col gap-3">
                <InventorySection
                    v-for="section in sections"
                    :key="section.key"
                    :section="section"
                    :collapsed="isSectionCollapsed(section.key)"
                    :prefs="prefs"
                    :selected-ids="selectedIds"
                    :can-manage="meta.can_manage"
                    :selectable="!embedded && meta.can_manage"
                    :embedded="embedded"
                    :can-drag="meta.can_manage && filters.sort === 'manual' && !hasActiveFilters"
                    :is-authenticated="meta.is_authenticated"
                    :t="t"
                    @toggle-collapse="toggleSectionCollapsed"
                    @add-to-section="openAddForSection"
                    @rename-section="renameSection"
                    @delete-section="deleteSection"
                    @inspect="openInspector"
                    @step-amount="stepAmount"
                    @set-amount="setAmount"
                    @toggle-equipped="toggleEquipped"
                    @step-charges="stepItemCharges"
                    @toggle-select="toggleSelected"
                    @toggle-select-all="toggleSelectSection"
                    @transfer="item => openTransfer([item])"
                    @reorder="commitDragOrder"
                />
            </div>

            <!-- Floating Bottom Dock (full inventory page only) -->
            <InventoryDock
                v-if="!embedded"
                :entity-id="entityId"
                :filters="filters"
                :prefs="prefs"
                :active-filter-count="activeFilterCount"
                :visibilities="meta.visibilities"
                :available-tags="availableTags"
                :positions="allKnownPositions"
                :selected-count="selectedIds.length"
                :can-manage="meta.can_manage"
                :urls="urls"
                :on-create="handleCreate"
                :preset-position="quickAddPresetPosition"
                :open-add-signal="openAddSignal"
                :t="t"
                @update:q="v => (filters.q = v)"
                @update:equipped="v => (filters.equipped = v)"
                @update:source="v => (filters.source = v)"
                @update:visibility="v => (filters.visibility = v)"
                @update:tagId="v => (filters.tagId = v)"
                @update:sort="v => (filters.sort = v)"
                @reset-filters="resetFilters"
                @toggle-pref="togglePref"
                @set-view="setView"
                @new-section="addVirtualSection"
                @open-generate="generateOpen = true"
                @open-copy="copyOpen = true"
                @clear-selection="clearSelection"
                @bulk-move="pos => bulkAction('move', { position: pos })"
                @bulk-transfer="openBulkTransfer"
                @bulk-equip="bulkAction('equip')"
                @bulk-unequip="bulkAction('unequip')"
                @bulk-visibility="vis => bulkAction('visibility', { visibility_id: vis })"
                @bulk-delete="bulkAction('delete')"
            />

            <!-- Slide-over Inspector -->
            <InventoryInspector
                :item="inspectedItem"
                :positions="allKnownPositions"
                :visibilities="meta.visibilities"
                :urls="urls"
                :can-manage="meta.can_manage"
                :can-create-item="meta.can_create_item"
                :loading-detail="loadingDetail"
                :on-update="updateItem"
                :on-promote="promoteItem"
                :t="t"
                @close="inspectedId = null"
                @delete="handleDeleteFromInspector"
                @transfer="item => openTransfer([item])"
            />

            <!-- Transfer Modal -->
            <TransferModal
                :open="transferOpen"
                :items="transferTargets"
                :entity-id="entityId"
                :search-url="urls.search_entities"
                :on-submit="handleTransferSubmit"
                :t="t"
                @close="transferOpen = false"
            />

            <!-- Generate Modal -->
            <GenerateModal
                :open="generateOpen"
                :search-tags-url="urls.search_tags"
                :on-preview="generatePreview"
                :on-commit="generateCommit"
                :t="t"
                @close="generateOpen = false"
            />

            <!-- Copy Modal -->
            <CopyModal
                :open="copyOpen"
                :entity-id="entityId"
                :search-url="urls.search_entities"
                :on-copy="copyFromEntity"
                :t="t"
                @close="copyOpen = false"
            />
        </template>
    </div>
</template>

<script setup>
import { computed, onMounted, onUpdated, ref } from 'vue';
import { useInventory } from '../composables/useInventory';
import InventoryDock from './InventoryDock.vue';
import EmbeddedToolbar from './EmbeddedToolbar.vue';
import InventorySection from './InventorySection.vue';
import InventoryInspector from './InventoryInspector.vue';
import TransferModal from './TransferModal.vue';
import GenerateModal from './GenerateModal.vue';
import CopyModal from './CopyModal.vue';

const props = defineProps({
    api: { type: String, required: true },
    entityId: { type: Number, required: true },
    embedded: { type: Boolean, default: false },
});

const {
    loading,
    loadError,
    items,
    meta,
    urls,
    prefs,
    filters,
    selectedIds,
    availableTags,
    allKnownPositions,
    hasActiveFilters,
    activeFilterCount,
    sections,
    summary,
    t,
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
} = useInventory(props.api, props.entityId);

const quickAddPresetPosition = ref('');
const openAddSignal = ref(0);
const inspectedId = ref(null);
const loadingDetail = ref(false);
const transferOpen = ref(false);
const transferTargets = ref([]);
const generateOpen = ref(false);
const copyOpen = ref(false);

const inspectedItem = computed(() => {
    if (!inspectedId.value) return null;
    return items.value.find((i) => i.id === inspectedId.value) || null;
});

function togglePref(key) {
    prefs[key] = !prefs[key];
    persistPrefs();
}

function setView(view) {
    prefs.view = view;
    persistPrefs();
}

function openAddForSection(pos) {
    quickAddPresetPosition.value = pos;
    openAddSignal.value++;
}

async function handleCreate(payload) {
    await createItem(payload);
}

async function openInspector(item) {
    inspectedId.value = item.id;
    loadingDetail.value = true;
    try {
        await fetchItemDetail(item.id);
    } finally {
        loadingDetail.value = false;
    }
}

async function handleDeleteFromInspector(id) {
    await deleteItem(id);
    if (inspectedId.value === id) {
        inspectedId.value = null;
    }
}

function openTransfer(targetItems) {
    transferTargets.value = targetItems;
    transferOpen.value = true;
}

function openBulkTransfer() {
    const selected = items.value.filter((i) => selectedIds.value.includes(i.id));
    if (selected.length > 0) {
        openTransfer(selected);
    }
}

async function handleTransferSubmit(targetEntityId, targetPosition, entries) {
    await transferItems(targetEntityId, targetPosition, entries);
    transferOpen.value = false;
    if (inspectedId.value && !items.value.some((i) => i.id === inspectedId.value)) {
        inspectedId.value = null;
    }
}

onMounted(() => {
    fetchInventory();
});

onUpdated(() => {
    if (typeof window.ajaxTooltip === 'function') {
        window.ajaxTooltip();
    }
});
</script>
