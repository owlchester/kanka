<template>
    <div class="flex flex-col gap-3 w-full text-base-content" :class="!embedded ? 'pb-20' : ''">
        <!-- Loading -->
        <div v-if="loading" class="bg-base-100 rounded-xl p-8 text-center text-2xl text-neutral-content">
            <i class="fa-solid fa-spinner fa-spin" :aria-label="t('workspace.loading')"></i>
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
                <p v-if="!hasActiveFilters && meta.can_manage && !embedded" class="text-sm text-neutral-content max-w-md">
                    {{ t('workspace.empty.subtitle', { name: meta.entity_name }) }}
                </p>
                <div v-if="!hasActiveFilters && meta.can_manage && !embedded" class="flex flex-wrap gap-2 justify-center">
                    <button type="button" class="btn2 btn-primary" @click="openAddForSection('')">
                        <i class="fa-regular fa-plus" aria-hidden="true"></i>{{ t('create.title') }}
                    </button>
                    <button type="button" class="btn2 btn-outline" @click="generateOpen = true">
                        <i class="fa-regular fa-dice" aria-hidden="true"></i>{{ t('actions.generate') }}
                    </button>
                    <button type="button" class="btn2 btn-outline" @click="copyOpen = true">
                        <i class="fa-regular fa-copy" aria-hidden="true"></i>{{ t('actions.copy_inventory') }}
                    </button>
                </div>
                <div v-if="!hasActiveFilters && embedded && urls.inventory_url" class="flex flex-wrap gap-2 justify-center">
                    <a :href="urls.inventory_url" class="btn2 btn-outline btn-sm">
                        <i class="fa-regular fa-treasure-chest" aria-hidden="true"></i>
                        <span>{{ t('workspace.open_inventory') }}</span>
                    </a>
                </div>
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
                    :on-delete-section="deleteSection"
                    :t="t"
                    @toggle-collapse="toggleSectionCollapsed"
                    @add-to-section="openAddForSection"
                    @rename-section="renameSection"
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

            <Teleport to="body">
                <div
                    v-if="feedback"
                    role="status"
                    class="fixed z-810 left-1/2 -translate-x-1/2 flex items-center gap-3 w-max max-w-[92vw] px-4 py-2 rounded-xl shadow-xl bg-base-100 text-base-content text-sm"
                    :class="embedded ? 'bottom-[calc(var(--mobile-navigation-height,0px)+1rem)] md:bottom-6' : 'bottom-[calc(var(--mobile-navigation-height,0px)+6rem)] md:bottom-24'"
                >
                    <span class="min-w-0 break-words">{{ feedback.message }}</span>
                    <button v-if="feedback.undo" class="btn2 btn-primary btn-sm" type="button" @click="undoUse">{{ t('workspace.undo') }}</button>
                    <a v-if="feedback.url" class="text-link hover:underline" :href="feedback.url">{{ t('workspace.transfer_modal.open_recipient') }}</a>
                    <button type="button" class="btn2 btn-ghost btn-xs" @click="feedback = null" :aria-label="t('workspace.dock.close')">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
            </Teleport>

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
                :on-paste="pasteItems"
                :on-bulk-delete="() => bulkAction('delete')"
                :preset-position="quickAddPresetPosition"
                :open-add-signal="openAddSignal"
                :t="t"
                @open-popover="feedback = null"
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
                @use-one="item => { inspectedId = null; stepAmount(item, -1); }"
                :on-update="updateItem"
                :on-promote="promoteItem"
                :on-delete="handleDeleteFromInspector"
                :t="t"
                @close="inspectedId = null"
                @transfer="item => openTransfer([item])"
            />

            <!-- Transfer Modal -->
            <TransferModal
                :open="transferOpen"
                :items="transferTargets"
                :entity-id="entityId"
                :search-url="urls.search_entities"
                :preview-url="urls.transfer_preview"
                :campaign-id="meta.campaign_id"
                :user-id="meta.user_id"
                :source="{ id: meta.entity_id, name: meta.entity_name, image: meta.entity_image }"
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
import { computed, onMounted, onUpdated, ref, watch } from 'vue';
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
} = useInventory(props.api, props.entityId);

const quickAddPresetPosition = ref('');
const openAddSignal = ref(0);
const inspectedId = ref(null);
const loadingDetail = ref(false);
const transferOpen = ref(false);
const transferTargets = ref([]);
const generateOpen = ref(false);
const copyOpen = ref(false);

watch(feedback, (notice, previous, onCleanup) => {
    if (!notice) return;
    const timer = setTimeout(() => { feedback.value = null; }, 8000);
    onCleanup(() => clearTimeout(timer));
});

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

let detailRequest = 0;

async function openInspector(item) {
    const requestId = ++detailRequest;
    inspectedId.value = item.id;
    loadingDetail.value = true;
    try {
        await fetchItemDetail(item.id);
    } catch (err) {
        if (requestId === detailRequest) {
            notify(err?.response?.data?.message || t('workspace.errors.load'), 'error');
        }
    } finally {
        if (requestId === detailRequest) {
            loadingDetail.value = false;
        }
    }
}

async function handleDeleteFromInspector(id) {
    await deleteItem(id);
    if (inspectedId.value === id) {
        inspectedId.value = null;
    }
}

async function openTransfer(targetItems) {
    const ids = new Set(targetItems.map(item => item.id));
    await waitForChanges([...ids]);
    transferTargets.value = items.value.filter(item => ids.has(item.id));
    transferOpen.value = transferTargets.value.length > 0;
}

function openBulkTransfer() {
    const selected = items.value.filter((i) => selectedIds.value.includes(i.id));
    if (selected.length > 0) {
        openTransfer(selected);
    }
}

async function handleTransferSubmit(targetEntityId, targetPosition, entries, previewVersion) {
    const result = await transferItems(targetEntityId, targetPosition, entries, previewVersion);
    transferOpen.value = false;
    inspectedId.value = null;
    return result;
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
