<template>
    <Teleport to="body">
        <InventoryDialog
            v-if="open"
            class="[--dialog-max-w:48rem]"
            :title="t('workspace.generate_modal.title')"
            :close-label="t('workspace.dock.close')"
            :busy="busy"
            @close="$emit('close')"
        >
            <article class="px-4 md:px-6 flex flex-col gap-4">
                <fieldset class="flex flex-col gap-4 min-w-0" :disabled="busy || confirming">
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <label class="col-span-2 sm:col-span-1 flex flex-col gap-1">
                            <span class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                                {{ t('workspace.generate_modal.item_amount') }}
                            </span>
                            <input
                                v-model.number="itemAmount"
                                type="number"
                                min="1"
                                max="100"
                                class="w-full"
                            />
                        </label>
                        <label class="flex flex-col gap-1">
                            <span class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                                {{ t('workspace.generate_modal.qty_min') }}
                            </span>
                            <input
                                v-model.number="amountMin"
                                type="number"
                                min="1"
                                max="1000000"
                                class="w-full"
                            />
                        </label>
                        <label class="flex flex-col gap-1">
                            <span class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                                {{ t('workspace.generate_modal.qty_max') }}
                            </span>
                            <input
                                v-model.number="amountMax"
                                type="number"
                                :min="amountMin"
                                max="1000000"
                                class="w-full"
                            />
                        </label>
                    </div>

                    <!-- Tag Filter -->
                    <div class="flex flex-col gap-1.5" v-click-outside="() => (tagDropdown = false)">
                        <label :for="tagInputId" class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                            {{ t('workspace.generate_modal.tags') }}
                        </label>
                        <div v-if="selectedTags.length > 0" class="flex flex-wrap gap-1.5">
                            <span
                                v-for="tag in selectedTags"
                                :key="tag.id"
                                class="inline-flex items-center gap-1 rounded-full bg-primary/15 text-primary px-2.5 py-0.5 text-xs font-medium"
                            >
                                {{ tag.name }}
                                <button type="button" @click="removeTag(tag.id)" :aria-label="t('workspace.generate_modal.remove_named', { name: tag.name })">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                </button>
                            </span>
                        </div>
                        <input
                            :id="tagInputId"
                            v-model="tagQuery"
                            type="text"
                            class="w-full"
                            :placeholder="t('workspace.generate_modal.tags_placeholder')"
                            @input="searchTags"
                        />
                        <div
                            v-if="searchingTags || tagDropdown"
                            class="rounded-xl bg-base-200/70 max-h-40 overflow-y-auto p-1 flex flex-col gap-0.5"
                        >
                            <div v-if="searchingTags" role="status" class="px-2.5 py-1.5 text-xs text-neutral-content flex items-center gap-2">
                                <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                <span>{{ t('workspace.loading') }}</span>
                            </div>
                            <template v-else-if="tagResults.length > 0">
                                <button
                                    v-for="tag in tagResults"
                                    :key="tag.id"
                                    type="button"
                                    class="w-full text-left px-2.5 py-1.5 rounded-lg hover:bg-base-100 text-sm cursor-pointer"
                                    @click="addTag(tag)"
                                >
                                    {{ tag.name }}
                                </button>
                            </template>
                            <p v-else class="px-2.5 py-1.5 text-xs text-neutral-content">
                                {{ t('workspace.search_no_results') }}
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                        <label class="flex flex-col gap-1">
                            <span class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                                {{ t('workspace.generate_modal.position') }}
                            </span>
                            <input
                                v-model="position"
                                type="text"
                                maxlength="191"
                                class="w-full"
                                :placeholder="t('placeholders.position')"
                            />
                        </label>

                        <div class="flex flex-col gap-1.5 pb-1">
                            <label class="flex items-center gap-2 text-sm cursor-pointer">
                                <input type="checkbox" v-model="matchAll" />
                                <span>{{ t('workspace.generate_modal.match_all') }}</span>
                            </label>
                            <label class="flex items-center gap-2 text-sm cursor-pointer">
                                <input type="checkbox" v-model="replace" />
                                <span>{{ t('workspace.generate_modal.replace') }}</span>
                            </label>
                        </div>
                    </div>
                </fieldset>

                <div v-if="hasPreviewed" ref="resultsPanel" class="bg-base-200/60 rounded-xl p-3 flex flex-col gap-3">
                    <p v-if="!previewItems.length" class="text-sm text-center py-2" role="status">
                        {{ t(`workspace.generate_modal.${removedAll ? 'removed_all' : 'no_results'}`) }}
                    </p>
                    <template v-else>
                        <div class="flex flex-wrap items-baseline justify-between gap-2">
                            <h4 class="text-sm font-semibold">{{ t('workspace.generate_modal.results') }}</h4>
                            <p class="text-xs" aria-live="polite">{{ t('workspace.generate_modal.total_quantity', { count: quantity }) }}</p>
                        </div>
                        <ul class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <li
                                v-for="entry in previewItems"
                                :key="entry.item_id"
                                class="flex items-start gap-3 text-sm bg-base-100 rounded-lg p-2.5"
                                :class="{ 'ring-1 ring-primary': entry.locked }"
                            >
                                <InventoryArt :item="entry" class="w-12 h-12 rounded-lg text-2xl" />
                                <div class="min-w-0 grow flex flex-col gap-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <p class="font-semibold break-words min-w-0">{{ entry.name }}</p>
                                        <span class="shrink-0 font-semibold tabular-nums">×{{ entry.amount }}</span>
                                    </div>
                                    <div v-if="entry.price || entry.weight || entry.size" class="flex flex-wrap gap-x-2 text-xs text-neutral-content">
                                        <span v-if="entry.price">{{ t('workspace.fields.price') }} {{ entry.price }}</span>
                                        <span v-if="entry.weight">{{ t('workspace.fields.weight') }} {{ entry.weight }}</span>
                                        <span v-if="entry.size">{{ t('workspace.fields.size') }} {{ entry.size }}</span>
                                    </div>
                                    <div class="flex flex-wrap gap-1.5 mt-1">
                                        <button type="button" class="btn2 btn-xs btn-ghost px-1.5" :class="{ 'text-primary': entry.locked }" :disabled="busy || confirming" :aria-pressed="entry.locked" :aria-label="t('workspace.generate_modal.lock_named', { name: entry.name })" @click="entry.locked = !entry.locked">
                                            <i class="fa-solid" :class="entry.locked ? 'fa-lock' : 'fa-lock-open'" aria-hidden="true"></i>
                                            {{ t(`workspace.generate_modal.${entry.locked ? 'locked' : 'lock'}`) }}
                                        </button>
                                        <button type="button" class="btn2 btn-xs btn-ghost px-1.5" :disabled="busy || confirming" :aria-label="t('workspace.generate_modal.remove_named', { name: entry.name })" @click="removeEntry(entry.item_id)">
                                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                            {{ t('workspace.inspector.delete') }}
                                        </button>
                                    </div>
                                </div>
                            </li>
                        </ul>
                        <p v-if="price.formatted || weight.formatted" class="flex flex-wrap gap-x-4 gap-y-1 text-xs" aria-live="polite">
                            <span v-if="price.formatted"><strong>{{ t('workspace.summary.value') }}</strong> {{ price.formatted }}</span>
                            <span v-if="weight.formatted"><strong>{{ t('workspace.summary.weight') }}</strong> {{ weight.formatted }}</span>
                        </p>
                        <p v-if="price.unparsedCount || weight.unparsedCount" class="text-xs text-neutral-content">{{ t('workspace.generate_modal.partial_totals') }}</p>
                    </template>
                </div>

                <p v-if="settingsChanged" class="text-sm" role="status">{{ t('workspace.generate_modal.settings_changed') }}</p>
                <p v-if="error" class="text-sm text-error-content" role="alert">{{ error }}</p>
            </article>

            <footer class="p-4 md:p-6 flex flex-col gap-3">
                <p v-if="confirming" class="rounded-lg bg-error/10 p-3 text-sm" role="status">{{ t('workspace.generate_modal.confirm_replace') }}</p>
                <div v-if="confirming" class="flex flex-wrap justify-end gap-2">
                    <button type="button" class="btn2 btn-ghost btn-sm" :disabled="busy" @click="confirming = false">
                        {{ t('workspace.generate_modal.back') }}
                    </button>
                    <button type="button" class="btn2 btn-error btn-sm" :disabled="!canCommit" @click="commit">
                        <i v-if="committing" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                        {{ t('workspace.generate_modal.replace') }}
                    </button>
                </div>
                <div v-else class="flex flex-wrap justify-end gap-2">
                    <button type="button" class="btn2 btn-ghost btn-sm" :disabled="busy" @click="close">
                        {{ t('workspace.generate_modal.cancel') }}
                    </button>
                    <button type="button" class="btn2 btn-outline btn-sm" :disabled="busy || rollCount === 0" @click="rollPreview">
                        <i v-if="rolling" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                        <i v-else class="fa-regular fa-dice" aria-hidden="true"></i>
                        <span>{{ t(`workspace.generate_modal.${previewItems.length ? 'reroll' : 'preview'}`) }}</span>
                    </button>
                    <button type="button" class="btn2 btn-primary btn-sm" :disabled="!canCommit" @click="replace ? confirming = true : commit()">
                        <i v-if="committing" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                        <span>{{ t(`workspace.generate_modal.${replace ? 'replace' : 'commit'}`) }}</span>
                    </button>
                </div>
            </footer>
        </InventoryDialog>
    </Teleport>
</template>

<script setup>
import InventoryDialog from './InventoryDialog.vue';
import { computed, nextTick, onBeforeUnmount, ref, useId, watch } from 'vue';
import { aggregateMetrics } from '../utils/metrics';
import InventoryArt from './InventoryArt.vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    searchTagsUrl: { type: String, default: '' },
    onPreview: { type: Function, required: true },
    onCommit: { type: Function, required: true },
    t: { type: Function, required: true },
});

const emit = defineEmits(['close']);
const tagInputId = useId();

const itemAmount = ref(5);
const amountMin = ref(1);
const amountMax = ref(1);
const position = ref('');
const matchAll = ref(false);
const replace = ref(false);

const selectedTags = ref([]);
const tagQuery = ref('');
const tagResults = ref([]);
const tagDropdown = ref(false);
const searchingTags = ref(false);

const resultsPanel = ref(null);
const previewItems = ref([]);
const lastRollSettings = ref(null);
const removedAll = ref(false);
const rolling = ref(false);
const committing = ref(false);
const confirming = ref(false);
const error = ref('');

const busy = computed(() => rolling.value || committing.value);
const hasPreviewed = computed(() => lastRollSettings.value !== null);
const lockedEntries = computed(() => previewItems.value.filter((entry) => entry.locked));
const quantity = computed(() => previewItems.value.reduce((total, entry) => total + entry.amount, 0).toLocaleString());
const price = computed(() => aggregateMetrics(previewItems.value, 'price'));
const weight = computed(() => aggregateMetrics(previewItems.value, 'weight'));

const rollSettings = computed(() => {
    const min = boundedInteger(amountMin.value, 1, 1000000);
    return {
        item_amount: boundedInteger(itemAmount.value, 1, 100),
        tags: selectedTags.value.map((tag) => tag.id),
        match_all: matchAll.value,
        amount_min: min,
        amount_max: boundedInteger(amountMax.value, min, 1000000),
    };
});
const currentRollSettings = computed(() => JSON.stringify(rollSettings.value));
const settingsChanged = computed(() => hasPreviewed.value && lastRollSettings.value !== currentRollSettings.value);
const rollCount = computed(() => {
    if (!previewItems.value.length || settingsChanged.value) {
        return Math.max(0, rollSettings.value.item_amount - lockedEntries.value.length);
    }

    return previewItems.value.length - lockedEntries.value.length;
});
const canCommit = computed(() => !busy.value && previewItems.value.length > 0);

let tagTimer = null;
let tagAbort = null;

function clearTagSearch() {
    clearTimeout(tagTimer);
    tagAbort?.abort();
    tagAbort = null;
    searchingTags.value = false;
    tagResults.value = [];
    tagDropdown.value = false;
}

onBeforeUnmount(() => clearTagSearch());

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            clearTagSearch();
            return;
        }
        previewItems.value = [];
        lastRollSettings.value = null;
        removedAll.value = false;
        confirming.value = false;
        replace.value = false;
        error.value = '';
        clearTagSearch();
    }
);

function close() {
    if (!busy.value) emit('close');
}

function searchTags() {
    clearTagSearch();
    const term = tagQuery.value.trim();
    if (!term || !props.searchTagsUrl) {
        return;
    }
    tagTimer = setTimeout(async () => {
        const controller = new AbortController();
        tagAbort = controller;
        searchingTags.value = true;
        try {
            const { data } = await window.axios.get(props.searchTagsUrl, {
                params: { q: term },
                signal: controller.signal,
            });
            if (controller.signal.aborted || !props.open) return;
            const list = Array.isArray(data?.results) ? data.results : (Array.isArray(data) ? data : []);
            tagResults.value = list.filter((t) => !selectedTags.value.some((s) => s.id === t.id));
            tagDropdown.value = true;
        } catch {
            if (!controller.signal.aborted) {
                tagResults.value = [];
                tagDropdown.value = true;
            }
        } finally {
            if (tagAbort === controller) {
                tagAbort = null;
                searchingTags.value = false;
            }
        }
    }, 200);
}

function addTag(tag) {
    if (!selectedTags.value.some((s) => s.id === tag.id)) {
        selectedTags.value.push(tag);
    }
    tagQuery.value = '';
    clearTagSearch();
}

function removeTag(id) {
    selectedTags.value = selectedTags.value.filter((t) => t.id !== id);
}

function boundedInteger(value, min, max) {
    return Math.max(min, Math.min(max, Math.trunc(Number(value)) || min));
}

function removeEntry(id) {
    previewItems.value = previewItems.value.filter((entry) => entry.item_id !== id);
    removedAll.value = previewItems.value.length === 0;
    error.value = '';
}

async function rollPreview() {
    if (busy.value || rollCount.value === 0) return;
    rolling.value = true;
    error.value = '';
    const settings = currentRollSettings.value;

    try {
        const results = await props.onPreview({
            ...rollSettings.value,
            item_amount: rollCount.value,
            position: position.value.trim() || null,
            exclude_item_ids: lockedEntries.value.map((entry) => entry.item_id),
        });

        const newEntries = results.map((entry) => ({ ...entry, locked: false }));
        const merged = previewItems.value
            .map((entry) => entry.locked ? entry : newEntries.shift())
            .filter(Boolean);
        previewItems.value = [...merged, ...newEntries];
        removedAll.value = false;
        lastRollSettings.value = settings;
        await nextTick();
        const panel = resultsPanel.value;
        if (panel && panel.getBoundingClientRect().bottom > panel.parentElement.getBoundingClientRect().bottom) {
            panel.scrollIntoView({ block: 'start' });
        }
    } catch (failure) {
        error.value = failure?.response?.data?.message || props.t('workspace.generate_modal.roll_error');
    } finally {
        rolling.value = false;
    }
}

async function commit() {
    if (!canCommit.value) return;
    committing.value = true;
    error.value = '';

    try {
        await props.onCommit({
            position: position.value.trim() || null,
            replace: replace.value,
            preview_items: previewItems.value.map(({ item_id, amount }) => ({ item_id, amount })),
        });
        emit('close');
    } catch (failure) {
        confirming.value = false;
        error.value = failure?.response?.data?.message || props.t('workspace.generate_modal.commit_error');
    } finally {
        committing.value = false;
    }
}
</script>
