<template>
    <Teleport to="body">
        <div
            ref="dockRootRef"
            class="fixed bottom-[calc(var(--mobile-navigation-height,0px)+0.75rem)] md:bottom-5 left-1/2 -translate-x-1/2 z-50 flex flex-col items-center gap-2 max-w-[95vw] pointer-events-none"
        >
            <!-- MODE A: Bulk Selection Mode -->
            <template v-if="selectedCount > 0 && canManage">
                <!-- Upward Move Popover -->
                <form
                    v-if="moveOpen"
                    data-dock-surface
                    class="pointer-events-auto w-72 bg-base-100 rounded-2xl shadow-2xl p-3.5 flex flex-col gap-2.5"
                    @submit.prevent="submitBulkMove"
                >
                    <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                        {{ t('workspace.bulk.move') }}
                    </label>
                    <input
                        v-model="moveTarget"
                        type="text"
                        maxlength="191"
                        class="w-full"
                        :placeholder="t('workspace.quick_add.position')"
                    />
                    <div v-if="positions.length > 0" class="flex flex-wrap gap-1 max-h-28 overflow-y-auto">
                        <button
                            v-for="pos in positions"
                            :key="pos"
                            type="button"
                            class="btn2 btn-outline btn-xs"
                            @click="moveTarget = pos"
                        >
                            {{ pos }}
                        </button>
                    </div>
                    <div class="flex justify-end gap-1.5">
                        <button type="button" class="btn2 btn-outline btn-xs" @click="moveOpen = false">{{ t('workspace.bulk.clear') }}</button>
                        <button type="submit" class="btn2 btn-primary btn-xs">{{ t('workspace.bulk.move') }}</button>
                    </div>
                </form>

                <!-- Upward More Popover (Equip / Unequip / Visibility) -->
                <div
                    v-if="moreOpen"
                    data-dock-surface
                    class="pointer-events-auto w-60 bg-base-100 rounded-2xl shadow-2xl p-2 flex flex-col gap-1 text-sm"
                >
                    <button
                        type="button"
                        class="btn2 btn-ghost btn-sm justify-start w-full"
                        @click="moreOpen = false; $emit('bulk-equip')"
                    >
                        <i class="fa-regular fa-backpack w-4 text-center" aria-hidden="true"></i>
                        <span>{{ t('workspace.bulk.equip') }}</span>
                    </button>
                    <button
                        type="button"
                        class="btn2 btn-ghost btn-sm justify-start w-full"
                        @click="moreOpen = false; $emit('bulk-unequip')"
                    >
                        <i class="fa-regular fa-box-open w-4 text-center" aria-hidden="true"></i>
                        <span>{{ t('workspace.bulk.unequip') }}</span>
                    </button>

                    <div v-if="visibilities.length > 0" class="pt-1 mt-1 flex flex-col gap-1 px-2 pb-1">
                        <label class="text-[11px] font-semibold uppercase tracking-wide text-neutral-content">
                            {{ t('workspace.bulk.visibility') }}
                        </label>
                        <select
                            class="w-full"
                            @change="onBulkVisibilityChange"
                        >
                            <option value="">{{ t('workspace.bulk.visibility') }}…</option>
                            <option v-for="v in visibilities" :key="v.value" :value="v.value">{{ v.label }}</option>
                        </select>
                    </div>
                </div>

                <!-- Bulk Dock Pill -->
                <div data-dock-surface class="pointer-events-auto bg-base-100 rounded-2xl shadow-2xl px-3 py-2 flex items-center gap-1.5 flex-wrap justify-center">
                    <span class="rounded-full bg-primary text-primary-content px-2.5 py-0.5 text-xs font-semibold tabular-nums">
                        {{ t('workspace.bulk.selected', { count: selectedCount }) }}
                    </span>

                    <button type="button" class="btn2 btn-outline btn-sm" @click="closeAllPopovers(); $emit('bulk-transfer')">
                        <i class="fa-regular fa-right-left" aria-hidden="true"></i>
                        <span>{{ t('workspace.bulk.transfer') }}</span>
                    </button>

                    <button
                        type="button"
                        class="btn2 btn-outline btn-sm"
                        :class="moveOpen ? 'btn-primary' : ''"
                        @click="moveOpen = !moveOpen; moreOpen = false"
                    >
                        <i class="fa-regular fa-folder-arrow-up" aria-hidden="true"></i>
                        <span>{{ t('workspace.bulk.move') }}</span>
                    </button>

                    <button
                        type="button"
                        class="btn2 btn-outline btn-sm"
                        :class="moreOpen ? 'btn-primary' : ''"
                        @click="moreOpen = !moreOpen; moveOpen = false"
                    >
                        <i class="fa-regular fa-ellipsis" aria-hidden="true"></i>
                    </button>

                    <button
                        type="button"
                        class="btn2 btn-outline btn-error btn-sm"
                        v-tippy="t('workspace.bulk.delete')"
                        :aria-label="t('workspace.bulk.delete')"
                        @click="confirmBulkDelete"
                    >
                        <i class="fa-regular fa-trash" aria-hidden="true"></i>
                    </button>

                    <button
                        type="button"
                        class="btn2 btn-outline btn-sm"
                        v-tippy="t('workspace.bulk.clear')"
                        :aria-label="t('workspace.bulk.clear')"
                        @click="$emit('clear-selection')"
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
            </template>

            <!-- MODE B: Default Dock Mode -->
            <template v-else>
                <!-- Upward View, Sort & Filters Popover -->
                <div
                    v-if="controlsOpen"
                    data-dock-surface
                    class="pointer-events-auto w-[min(92vw,22rem)] bg-base-100 rounded-2xl shadow-2xl p-4 flex flex-col gap-3 text-sm max-h-[70vh] overflow-y-auto"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                            {{ t('workspace.filters') }} & {{ t('workspace.sort.label') }}
                        </span>
                        <button
                            v-if="activeFilterCount > 0"
                            type="button"
                            class="btn2 btn-ghost btn-xs"
                            @click="$emit('reset-filters')"
                        >
                            {{ t('workspace.reset_filters') }}
                        </button>
                    </div>

                    <!-- Sort -->
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold text-neutral-content">{{ t('workspace.sort.label') }}</label>
                        <select
                            class="w-full"
                            :value="filters.sort"
                            @change="$emit('update:sort', $event.target.value)"
                        >
                            <option value="manual">{{ t('workspace.sort.manual') }}</option>
                            <option value="name">{{ t('workspace.sort.name') }}</option>
                            <option value="amount">{{ t('workspace.sort.amount') }}</option>
                            <option value="price">{{ t('workspace.sort.price') }}</option>
                            <option value="weight">{{ t('workspace.sort.weight') }}</option>
                        </select>
                    </div>

                    <!-- Filters -->
                    <div class="grid grid-cols-2 gap-2">
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-semibold text-neutral-content">{{ t('fields.is_equipped') }}</label>
                            <select
                                class="w-full"
                                :value="filters.equipped"
                                @change="$emit('update:equipped', $event.target.value)"
                            >
                                <option value="all">{{ t('workspace.filter_equipped.all') }}</option>
                                <option value="equipped">{{ t('workspace.filter_equipped.equipped') }}</option>
                                <option value="unequipped">{{ t('workspace.filter_equipped.unequipped') }}</option>
                            </select>
                        </div>

                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-semibold text-neutral-content">{{ t('workspace.fields.linked_object') }}</label>
                            <select
                                class="w-full"
                                :value="filters.source"
                                @change="$emit('update:source', $event.target.value)"
                            >
                                <option value="all">{{ t('workspace.filter_source.all') }}</option>
                                <option value="linked">{{ t('workspace.filter_source.linked') }}</option>
                                <option value="custom">{{ t('workspace.filter_source.custom') }}</option>
                            </select>
                        </div>

                        <div v-if="visibilities.length > 0" class="flex flex-col gap-1">
                            <label class="text-xs font-semibold text-neutral-content">{{ t('workspace.bulk.visibility') }}</label>
                            <select
                                class="w-full"
                                :value="filters.visibility"
                                @change="$emit('update:visibility', $event.target.value)"
                            >
                                <option value="all">{{ t('workspace.filter_visibility') }}</option>
                                <option v-for="v in visibilities" :key="v.value" :value="String(v.value)">{{ v.label }}</option>
                            </select>
                        </div>

                        <div v-if="availableTags.length > 0" class="flex flex-col gap-1">
                            <label class="text-xs font-semibold text-neutral-content">{{ t('workspace.filter_tag') }}</label>
                            <select
                                class="w-full"
                                :value="filters.tagId"
                                @change="$emit('update:tagId', $event.target.value)"
                            >
                                <option value="all">{{ t('workspace.filter_tag') }}</option>
                                <option v-for="tag in availableTags" :key="tag.id" :value="String(tag.id)">{{ tag.name }}</option>
                            </select>
                        </div>
                    </div>

                    <!-- Display Columns -->
                    <div class="flex flex-col gap-1.5 pt-1">
                        <span class="text-xs font-semibold text-neutral-content">{{ t('workspace.columns') }}</span>
                        <div class="flex flex-wrap gap-3">
                            <label class="inline-flex items-center gap-1.5 text-xs cursor-pointer">
                                <input type="checkbox" :checked="prefs.showQuantity" @change="$emit('toggle-pref', 'showQuantity')" />
                                <span>{{ t('fields.amount') }}</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 text-xs cursor-pointer">
                                <input type="checkbox" :checked="prefs.showPrice" @change="$emit('toggle-pref', 'showPrice')" />
                                <span>{{ t('workspace.fields.price') }}</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 text-xs cursor-pointer">
                                <input type="checkbox" :checked="prefs.showWeight" @change="$emit('toggle-pref', 'showWeight')" />
                                <span>{{ t('workspace.fields.weight') }}</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 text-xs cursor-pointer">
                                <input type="checkbox" :checked="prefs.showSize" @change="$emit('toggle-pref', 'showSize')" />
                                <span>{{ t('workspace.fields.size') }}</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 text-xs cursor-pointer">
                                <input type="checkbox" :checked="prefs.showCharges" @change="$emit('toggle-pref', 'showCharges')" />
                                <span>{{ t('workspace.fields.charges') }}</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Upward Add Popover -->
                <div
                    v-if="addOpen && canManage"
                    data-dock-surface
                    class="pointer-events-auto w-[min(92vw,36rem)] bg-base-100 rounded-2xl shadow-2xl p-4 flex flex-col gap-3 max-h-[75vh] overflow-y-auto"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                            {{ t('create.title') }}
                        </span>
                        <button type="button" class="btn2 btn-ghost btn-xs" @click="addOpen = false" aria-label="Close">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </div>

                    <form class="flex flex-col gap-2.5" @submit.prevent="submitQuickAdd">
                        <!-- Name / Object Search -->
                        <div class="flex flex-col gap-1.5">
                            <input
                                ref="addNameInput"
                                v-model="addQuery"
                                type="text"
                                maxlength="45"
                                class="w-full"
                                :placeholder="t('workspace.quick_add.placeholder')"
                                @input="onAddQueryInput"
                                @keydown.escape="searchResults = []"
                            />
                            <div v-if="selectedObject || addQuery.trim()" class="flex items-center gap-1.5 text-[11px]">
                                <span
                                    v-if="selectedObject"
                                    class="inline-flex items-center gap-1 rounded-full bg-primary/15 text-primary px-2 py-0.5 font-medium"
                                >
                                    <i class="fa-regular fa-link" aria-hidden="true"></i>
                                    {{ t('workspace.quick_add.linked_badge') }}
                                    <button type="button" class="hover:text-error cursor-pointer" @click="clearSelectedObject" aria-label="Clear">
                                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    </button>
                                </span>
                                <span
                                    v-else
                                    class="rounded-full bg-base-200 text-neutral-content px-2 py-0.5"
                                >
                                    {{ t('workspace.quick_add.custom_badge') }}
                                </span>
                            </div>
                        </div>

                        <!-- In-flow Typeahead Results (never clipped) -->
                        <div
                            v-if="searchingObjects || searchResults.length > 0"
                            class="rounded-xl bg-base-200/70 max-h-40 overflow-y-auto p-1 flex flex-col gap-0.5"
                        >
                            <div v-if="searchingObjects" class="px-2.5 py-1.5 text-xs text-neutral-content flex items-center gap-2">
                                <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                <span>…</span>
                            </div>
                            <button
                                v-for="obj in searchResults"
                                :key="obj.id"
                                type="button"
                                class="w-full text-left px-2.5 py-1.5 rounded-lg hover:bg-base-100 flex items-center gap-2 text-sm cursor-pointer"
                                @click="pickObject(obj)"
                            >
                                <img v-if="obj.image" :src="obj.image" :alt="obj.name" class="w-5 h-5 rounded-full object-cover shrink-0" />
                                <span class="truncate font-medium flex-1">{{ obj.name }}</span>
                                <span class="text-[11px] text-neutral-content">{{ t('workspace.quick_add.linked_badge') }}</span>
                            </button>
                        </div>

                        <!-- Row 2: Qty + Section + Equipped + Add -->
                        <div class="flex items-center gap-2">
                            <input
                                v-model.number="addAmount"
                                type="number"
                                min="0"
                                max="1000000000"
                                class="w-20 text-center shrink-0"
                                v-tippy="t('fields.amount')"
                                :aria-label="t('fields.amount')"
                            />

                            <input
                                v-model="addPosition"
                                type="text"
                                maxlength="191"
                                :list="`dock-positions-${entityId}`"
                                class="flex-1 min-w-0"
                                :placeholder="t('workspace.quick_add.position')"
                                :aria-label="t('workspace.quick_add.position')"
                            />
                            <datalist :id="`dock-positions-${entityId}`">
                                <option v-for="pos in positions" :key="pos" :value="pos" />
                            </datalist>

                            <button
                                type="button"
                                class="btn2 shrink-0"
                                :class="addEquipped ? 'btn-primary' : 'btn-outline'"
                                v-tippy="t('workspace.quick_add.equip_toggle')"
                                :aria-label="t('workspace.quick_add.equip_toggle')"
                                @click="addEquipped = !addEquipped"
                            >
                                <i class="fa-regular fa-backpack" aria-hidden="true"></i>
                            </button>

                            <button
                                type="submit"
                                class="btn2 btn-primary shrink-0"
                                :disabled="submittingAdd || (!selectedObject && !addQuery.trim())"
                            >
                                <i v-if="submittingAdd" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                <span>{{ t('workspace.quick_add.add') }}</span>
                            </button>
                        </div>
                    </form>

                    <!-- Inline New Section form (when toggled) -->
                    <form v-if="creatingSection" class="flex items-center gap-2 pt-1" @submit.prevent="submitNewSection">
                        <input
                            ref="newSectionInput"
                            v-model="newSectionName"
                            type="text"
                            maxlength="191"
                            class="flex-1"
                            :placeholder="t('workspace.new_section_prompt')"
                        />
                        <button type="submit" class="btn2 btn-primary btn-sm">{{ t('workspace.quick_add.add') }}</button>
                        <button type="button" class="btn2 btn-outline btn-sm" @click="creatingSection = false; newSectionName = ''">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </form>

                    <!-- Secondary Tools Row -->
                    <div class="flex flex-wrap items-center gap-1.5 pt-1">
                        <button type="button" class="btn2 btn-outline btn-xs" @click="toggleNewSection">
                            <i class="fa-regular fa-folder-plus" aria-hidden="true"></i>
                            <span>{{ t('workspace.new_section') }}</span>
                        </button>
                        <button type="button" class="btn2 btn-outline btn-xs" @click="addOpen = false; $emit('open-generate')">
                            <i class="fa-regular fa-dice" aria-hidden="true"></i>
                            <span>{{ t('actions.generate') }}</span>
                        </button>
                        <button type="button" class="btn2 btn-outline btn-xs" @click="addOpen = false; $emit('open-copy')">
                            <i class="fa-regular fa-copy" aria-hidden="true"></i>
                            <span>{{ t('copy_action') }}</span>
                        </button>
                        <a
                            v-if="urls.legacy_create"
                            :href="urls.legacy_create"
                            class="btn2 btn-outline btn-xs"
                            data-toggle="dialog"
                            :data-url="urls.legacy_create"
                            @click="addOpen = false"
                        >
                            <i class="fa-regular fa-layer-plus" aria-hidden="true"></i>
                            <span>{{ t('actions.multiple') }}</span>
                        </a>
                        <a
                            v-if="urls.docs"
                            :href="urls.docs"
                            target="_blank"
                            rel="noopener"
                            class="btn2 btn-ghost btn-xs ml-auto text-neutral-content"
                            v-tippy="t('learn_more')"
                        >
                            <i class="fa-regular fa-book" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>

                <!-- Main Condensed Floating Dock Pill -->
                <div data-dock-surface class="pointer-events-auto bg-base-100 rounded-2xl shadow-2xl px-2.5 py-2 flex items-center gap-1.5">
                    <!-- Search -->
                    <input
                        type="search"
                        :value="filters.q"
                        @input="$emit('update:q', $event.target.value)"
                        class="w-40 sm:w-56"
                        :placeholder="t('workspace.search_placeholder')"
                        :aria-label="t('workspace.search_placeholder')"
                    />

                    <!-- Filters / Sort / Display Popover Toggle -->
                    <button
                        type="button"
                        class="btn2 btn-outline whitespace-nowrap"
                        :class="(controlsOpen || activeFilterCount > 0) ? 'btn-primary' : ''"
                        v-tippy="t('workspace.filters')"
                        @click="controlsOpen = !controlsOpen; addOpen = false"
                    >
                        <i class="fa-regular fa-sliders" aria-hidden="true"></i>
                        <span v-if="activeFilterCount > 0" class="rounded-full bg-primary text-primary-content px-1.5 text-[11px] font-bold leading-4">
                            {{ activeFilterCount }}
                        </span>
                    </button>

                    <!-- Table / Cards Segmented Toggle -->
                    <div class="join shrink-0">
                        <button
                            type="button"
                            class="btn2 join-item"
                            :class="prefs.view === 'table' ? 'btn-primary' : 'btn-outline'"
                            v-tippy="t('workspace.view_table')"
                            :aria-label="t('workspace.view_table')"
                            @click="$emit('set-view', 'table')"
                        >
                            <i class="fa-regular fa-table-list" aria-hidden="true"></i>
                        </button>
                        <button
                            type="button"
                            class="btn2 join-item"
                            :class="prefs.view === 'grid' ? 'btn-primary' : 'btn-outline'"
                            v-tippy="t('workspace.view_grid')"
                            :aria-label="t('workspace.view_grid')"
                            @click="$emit('set-view', 'grid')"
                        >
                            <i class="fa-regular fa-grid-2" aria-hidden="true"></i>
                        </button>
                    </div>

                    <!-- Add Primary Button -->
                    <template v-if="canManage">
                        <button
                            type="button"
                            class="btn2 btn-primary whitespace-nowrap"
                            @click="toggleAddPopover()"
                        >
                            <i class="fa-regular fa-plus" aria-hidden="true"></i>
                            <span>{{ t('workspace.quick_add.add') }}</span>
                        </button>
                    </template>
                </div>
            </template>
        </div>
    </Teleport>
</template>

<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';

const props = defineProps({
    entityId: { type: Number, required: true },
    filters: { type: Object, required: true },
    prefs: { type: Object, required: true },
    activeFilterCount: { type: Number, default: 0 },
    visibilities: { type: Array, default: () => [] },
    availableTags: { type: Array, default: () => [] },
    positions: { type: Array, default: () => [] },
    selectedCount: { type: Number, default: 0 },
    canManage: { type: Boolean, default: false },
    urls: { type: Object, default: () => ({}) },
    onCreate: { type: Function, required: true },
    presetPosition: { type: String, default: '' },
    openAddSignal: { type: Number, default: 0 },
    t: { type: Function, required: true },
});

const emit = defineEmits([
    'update:q',
    'update:equipped',
    'update:source',
    'update:visibility',
    'update:tagId',
    'update:sort',
    'reset-filters',
    'toggle-pref',
    'set-view',
    'new-section',
    'open-generate',
    'open-copy',
    'clear-selection',
    'bulk-move',
    'bulk-transfer',
    'bulk-equip',
    'bulk-unequip',
    'bulk-visibility',
    'bulk-delete',
]);

const dockRootRef = ref(null);
const controlsOpen = ref(false);
const addOpen = ref(false);
const moveOpen = ref(false);
const moreOpen = ref(false);

const addQuery = ref('');
const selectedObject = ref(null);
const addAmount = ref(1);
const addPosition = ref('');
const addEquipped = ref(false);
const searchResults = ref([]);
const searchingObjects = ref(false);
const submittingAdd = ref(false);
const addNameInput = ref(null);

const creatingSection = ref(false);
const newSectionName = ref('');
const newSectionInput = ref(null);

const moveTarget = ref('');

let searchTimer = null;

watch(
    () => props.openAddSignal,
    async (sig) => {
        if (!sig || !props.canManage) return;
        addPosition.value = props.presetPosition || '';
        controlsOpen.value = false;
        addOpen.value = true;
        await nextTick();
        addNameInput.value?.focus();
    }
);

function closeAllPopovers() {
    controlsOpen.value = false;
    addOpen.value = false;
    moveOpen.value = false;
    moreOpen.value = false;
}

function onOutsidePointerDown(event) {
    if (!controlsOpen.value && !addOpen.value && !moveOpen.value && !moreOpen.value) {
        return;
    }
    const target = event.target;
    if (target instanceof Element && target.closest('[data-dock-surface]')) {
        return;
    }
    closeAllPopovers();
}

function onKeyDown(event) {
    if (event.key === 'Escape') {
        closeAllPopovers();
    }
}

onMounted(() => {
    document.addEventListener('pointerdown', onOutsidePointerDown, true);
    document.addEventListener('keydown', onKeyDown);
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onOutsidePointerDown, true);
    document.removeEventListener('keydown', onKeyDown);
});

async function toggleAddPopover() {
    controlsOpen.value = false;
    addOpen.value = !addOpen.value;
    if (addOpen.value) {
        await nextTick();
        addNameInput.value?.focus();
    }
}

function onAddQueryInput() {
    selectedObject.value = null;
    clearTimeout(searchTimer);
    const term = addQuery.value.trim();
    if (!term || !props.urls.search_items) {
        searchResults.value = [];
        return;
    }

    searchTimer = setTimeout(async () => {
        searchingObjects.value = true;
        try {
            const { data } = await window.axios.get(props.urls.search_items, { params: { q: term } });
            searchResults.value = Array.isArray(data?.results) ? data.results : (Array.isArray(data) ? data : []);
        } catch {
            searchResults.value = [];
        } finally {
            searchingObjects.value = false;
        }
    }, 200);
}

function pickObject(obj) {
    selectedObject.value = obj;
    addQuery.value = obj.name;
    searchResults.value = [];
}

function clearSelectedObject() {
    selectedObject.value = null;
    addQuery.value = '';
    searchResults.value = [];
    addNameInput.value?.focus();
}

async function submitQuickAdd() {
    if (submittingAdd.value) return;
    if (!selectedObject.value && !addQuery.value.trim()) return;

    submittingAdd.value = true;
    try {
        const payload = {
            amount: Math.max(0, Number(addAmount.value ?? 1)),
            position: addPosition.value.trim() || null,
            is_equipped: addEquipped.value,
        };
        if (selectedObject.value) {
            payload.item_id = selectedObject.value.id;
        } else {
            payload.name = addQuery.value.trim();
        }

        await props.onCreate(payload);
        addQuery.value = '';
        selectedObject.value = null;
        addAmount.value = 1;
        addEquipped.value = false;
        searchResults.value = [];
        await nextTick();
        addNameInput.value?.focus();
    } catch (err) {
        if (typeof window.showToast === 'function') {
            window.showToast(err?.response?.data?.message || props.t('workspace.errors.save'), 'error');
        }
    } finally {
        submittingAdd.value = false;
    }
}

async function toggleNewSection() {
    creatingSection.value = !creatingSection.value;
    if (creatingSection.value) {
        await nextTick();
        newSectionInput.value?.focus();
    }
}

function submitNewSection() {
    const trimmed = newSectionName.value.trim();
    if (trimmed) {
        emit('new-section', trimmed);
        addPosition.value = trimmed;
    }
    creatingSection.value = false;
    newSectionName.value = '';
}

function submitBulkMove() {
    emit('bulk-move', moveTarget.value.trim() || null);
    moveTarget.value = '';
    moveOpen.value = false;
}

function onBulkVisibilityChange(event) {
    const val = event.target.value;
    if (val) {
        emit('bulk-visibility', Number(val));
        event.target.value = '';
        moreOpen.value = false;
    }
}

function confirmBulkDelete() {
    if (window.confirm(props.t('workspace.bulk.delete_confirm', { count: props.selectedCount }))) {
        closeAllPopovers();
        emit('bulk-delete');
    }
}
</script>
