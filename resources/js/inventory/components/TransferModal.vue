<template>
    <Teleport to="body">
        <InventoryDialog
            v-if="open"
            class="[--dialog-max-w:36rem]"
            :title="t('workspace.transfer_modal.title')"
            :close-label="t('workspace.dock.close')"
            :busy="submitting"
            @close="$emit('close')"
        >
            <form class="overflow-y-auto! px-4 pb-4 md:px-6 md:pb-6" @submit.prevent="submit">
                <fieldset class="flex min-w-0 flex-col gap-4" :disabled="submitting">
                    <div class="grid grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-3 rounded-xl bg-base-200/70 p-3">
                        <template v-for="(party, index) in parties" :key="party.label">
                            <i v-if="index" class="fa-solid fa-arrow-right text-neutral-content" aria-hidden="true"></i>
                            <div class="flex min-w-0 items-center gap-2">
                                <img v-if="party.entity?.image" :src="party.entity.image" alt="" class="size-9 shrink-0 rounded-lg object-cover" />
                                <span v-else class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-base-300 text-neutral-content">
                                    <i class="fa-solid fa-user" aria-hidden="true"></i>
                                </span>
                                <div class="min-w-0">
                                    <div class="text-xs text-neutral-content">{{ party.label }}</div>
                                    <div class="truncate text-sm font-semibold">{{ party.entity?.name || '—' }}</div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="flex flex-col gap-1" v-click-outside="() => (dropdownOpen = false)">
                        <label :for="targetInputId" class="text-xs font-semibold text-neutral-content">
                            {{ t('workspace.transfer_modal.target_entity') }}
                        </label>
                        <input
                            :id="targetInputId"
                            v-model="targetQuery"
                            type="search"
                            class="w-full"
                            autocomplete="off"
                            :placeholder="t('workspace.transfer_modal.target_placeholder')"
                            @input="changeTarget"
                            @focus="onTargetFocus"
                            @keydown.esc="onTargetEscape"
                        />
                        <div
                            v-if="!targetEntity && (searchingTargets || (dropdownOpen && hasSearchedTargets))"
                            class="rounded-xl bg-base-200/70 max-h-48 overflow-y-auto p-1 flex flex-col gap-0.5"
                        >
                            <div v-if="searchingTargets" role="status" class="px-2.5 py-1.5 text-xs text-neutral-content flex items-center gap-2">
                                <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                <span>{{ t('workspace.loading') }}</span>
                            </div>
                            <template v-else-if="results.length">
                                <button
                                    v-for="entity in results"
                                    :key="entity.id"
                                    type="button"
                                    class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-sm hover:bg-base-100 cursor-pointer"
                                    @click="pickTarget(entity)"
                                >
                                    <img v-if="entity.image" :src="entity.image" alt="" class="size-8 shrink-0 rounded-lg object-cover" />
                                    <span class="min-w-0 flex-1 truncate font-medium">{{ entity.name }}</span>
                                    <span class="text-xs text-neutral-content">{{ entity.type }}</span>
                                </button>
                            </template>
                            <p v-else class="px-2.5 py-1.5 text-xs text-neutral-content">
                                {{ t('workspace.search_no_results') }}
                            </p>
                        </div>
                    </div>

                    <div v-if="!targetEntity && !targetQuery.trim() && recentRecipients.length" class="flex flex-col gap-1">
                        <span class="text-xs font-semibold text-neutral-content">{{ t('workspace.transfer_modal.recent') }}</span>
                        <div class="flex flex-wrap gap-1.5">
                            <button
                                v-for="entity in recentRecipients"
                                :key="entity.id"
                                type="button"
                                class="btn2 btn-outline btn-xs max-w-full"
                                @click="pickTarget(entity)"
                            >
                                <img v-if="entity.image" :src="entity.image" alt="" class="size-5 rounded object-cover" />
                                <span class="truncate">{{ entity.name }}</span>
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1">
                        <label :for="positionInputId" class="text-xs font-semibold text-neutral-content">
                            {{ t('workspace.transfer_modal.target_position') }}
                        </label>
                        <input
                            :id="positionInputId"
                            v-model="targetPosition"
                            :list="positions.length ? positionListId : undefined"
                            type="text"
                            maxlength="191"
                            class="w-full"
                            autocomplete="off"
                            :placeholder="t('placeholders.position')"
                        />
                        <datalist :id="positionListId">
                            <option v-for="position in positions" :key="position" :value="position"></option>
                        </datalist>
                        <div v-if="positions.length" class="flex flex-wrap items-center gap-1.5">
                            <span class="text-xs text-neutral-content">{{ t('workspace.transfer_modal.existing_sections') }}</span>
                            <button v-for="position in positions.slice(0, 6)" :key="position" type="button" class="btn2 btn-ghost btn-xs" @click="targetPosition = position">
                                {{ position }}
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2">
                        <div
                            v-for="entry in entries"
                            :key="entry.id"
                            class="flex flex-col gap-2 rounded-xl bg-base-200/70 px-3 py-2"
                        >
                            <div class="flex items-center justify-between gap-3">
                                <label :for="entry.inputId" class="min-w-0 flex-1 truncate text-sm font-medium">{{ entry.name }}</label>
                                <div class="flex shrink-0 items-center gap-1.5">
                                    <input
                                        :id="entry.inputId"
                                        v-model.number="entry.amount"
                                        type="number"
                                        :min="entry.max === 0 ? 0 : 1"
                                        :max="entry.max"
                                        :readonly="entry.max === 0"
                                        class="w-20 text-center"
                                        required
                                    />
                                    <span class="text-xs text-neutral-content">/ {{ previewItems[entry.id]?.source_amount ?? entry.max }}</span>
                                </div>
                            </div>
                            <dl v-if="previewItems[entry.id]" class="grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <dt class="text-neutral-content">{{ t('workspace.transfer_modal.source_quantity') }}</dt>
                                    <dd class="font-medium">
                                        {{ t('workspace.transfer_modal.quantity_change', {
                                            before: previewItems[entry.id].source_amount,
                                            after: previewItems[entry.id].source_removed ? t('workspace.transfer_modal.removed') : previewItems[entry.id].source_remaining,
                                        }) }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-neutral-content">{{ t('workspace.transfer_modal.target_quantity') }}</dt>
                                    <dd class="font-medium">
                                        {{ t('workspace.transfer_modal.quantity_change', {
                                            before: previewItems[entry.id].target_before,
                                            after: previewItems[entry.id].target_after,
                                        }) }}
                                        <span v-if="previewItems[entry.id].merged" class="ml-1 text-neutral-content">{{ t('workspace.transfer_modal.merge') }}</span>
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </div>

                    <div v-if="invalidQuantityError" class="text-xs text-error-content" role="alert">{{ invalidQuantityError }}</div>
                    <div v-if="loadingPreview" class="text-xs text-neutral-content" role="status">{{ t('workspace.transfer_modal.loading') }}</div>
                    <div v-if="previewError || submitError" class="flex items-center gap-2 text-xs text-error-content" role="alert">
                        <span>{{ previewError || submitError }}</span>
                        <button v-if="previewError" type="button" class="btn2 btn-outline btn-xs" @click="previewAttempt++">{{ t('workspace.transfer_modal.retry') }}</button>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="btn2 btn-outline btn-sm" @click="close">
                            {{ t('workspace.transfer_modal.cancel') }}
                        </button>
                        <button type="submit" class="btn2 btn-primary btn-sm" :disabled="!previewReady">
                            <i v-if="submitting" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                            <span>{{ t('workspace.transfer_modal.submit') }}</span>
                        </button>
                    </div>
                </fieldset>
            </form>
        </InventoryDialog>
    </Teleport>
</template>

<script setup>
import InventoryDialog from './InventoryDialog.vue';
import { computed, ref, useId, watch } from 'vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    items: { type: Array, default: () => [] },
    entityId: { type: Number, required: true },
    campaignId: { type: Number, required: true },
    userId: { type: Number, default: null },
    source: { type: Object, required: true },
    searchUrl: { type: String, default: '' },
    previewUrl: { type: String, default: '' },
    onSubmit: { type: Function, required: true },
    t: { type: Function, required: true },
});

const emit = defineEmits(['close']);
const modalId = useId();
const targetInputId = `${modalId}-target`;
const positionInputId = `${modalId}-position`;
const positionListId = `${modalId}-positions`;

const targetQuery = ref('');
const targetEntity = ref(null);
const targetPosition = ref('');
const positions = ref([]);
const results = ref([]);
const recentRecipients = ref([]);
const dropdownOpen = ref(false);
const searchingTargets = ref(false);
const hasSearchedTargets = ref(false);
const entries = ref([]);
const preview = ref(null);
const previewAttempt = ref(0);
const loadingPreview = ref(false);
const previewError = ref('');
const submitting = ref(false);
const submitError = ref('');

const storageKey = computed(() => `kanka.inventory.transfer-recipients.${props.userId}.${props.campaignId}`);
const parties = computed(() => [
    { label: props.t('workspace.transfer_modal.source'), entity: preview.value?.data.source || props.source },
    { label: props.t('workspace.transfer_modal.recipient'), entity: preview.value?.data.target || targetEntity.value },
]);

const invalidQuantityError = computed(() => {
    const bad = entries.value.find(
        (entry) => !Number.isInteger(entry.amount) || entry.amount > entry.max || entry.amount < (entry.max === 0 ? 0 : 1)
    );
    if (!bad) return '';

    return props.t('workspace.transfer_modal.invalid_quantity', {
        min: bad.max === 0 ? 0 : 1,
        max: bad.max,
    });
});

const previewRequest = computed(() => {
    if (!props.open || !targetEntity.value || !entries.value.length || !props.previewUrl || invalidQuantityError.value) return null;

    return {
        target_entity_id: Number(targetEntity.value.id),
        target_position: targetPosition.value.trim() || null,
        items: entries.value.map(({ id, amount }) => ({ id, amount })),
    };
});

const previewReady = computed(() => preview.value?.key === JSON.stringify(previewRequest.value));
const previewItems = computed(() => previewReady.value
    ? Object.fromEntries(preview.value.data.items.map((item) => [item.id, item]))
    : {}
);

watch(
    () => [props.open, props.items],
    () => {
        if (!props.open) return;
        targetQuery.value = '';
        targetEntity.value = null;
        targetPosition.value = '';
        positions.value = [];
        results.value = [];
        dropdownOpen.value = false;
        searchingTargets.value = false;
        hasSearchedTargets.value = false;
        preview.value = null;
        previewError.value = '';
        submitError.value = '';
        entries.value = props.items.map((item) => ({
            id: item.id,
            inputId: `${modalId}-item-${item.id}`,
            name: item.display_name,
            max: Number(item.amount ?? 1),
            amount: Number(item.amount ?? 1),
        }));
        recentRecipients.value = readRecent().filter((entity) => Number(entity.id) !== props.entityId);
    },
    { immediate: true }
);

watch([targetQuery, targetEntity, () => props.open], ([query, picked, open], _previous, onCleanup) => {
    results.value = [];
    searchingTargets.value = false;
    hasSearchedTargets.value = false;
    if (!open || picked || !query.trim() || !props.searchUrl) return;

    const controller = new AbortController();
    const timer = setTimeout(async () => {
        searchingTargets.value = true;
        try {
            const { data } = await window.axios.get(props.searchUrl, {
                params: { q: query.trim(), exclude: String(props.entityId), v2: true },
                signal: controller.signal,
            });
            if (controller.signal.aborted) return;
            const matches = data?.entities || [];
            results.value = [...new Map(matches
                .filter((entity) => Number(entity.id) !== props.entityId)
                .map((entity) => [entity.id, entity])).values()];
            hasSearchedTargets.value = true;
            dropdownOpen.value = true;
        } catch {
            // The query remains available to edit.
        } finally {
            if (!controller.signal.aborted) searchingTargets.value = false;
        }
    }, 200);
    onCleanup(() => {
        clearTimeout(timer);
        controller.abort();
        searchingTargets.value = false;
    });
});

watch([previewRequest, previewAttempt], ([request], _previous, onCleanup) => {
    preview.value = null;
    previewError.value = '';
    loadingPreview.value = Boolean(request);
    if (!request) return;

    const controller = new AbortController();
    const timer = setTimeout(async () => {
        try {
            const { data } = await window.axios.post(props.previewUrl, request, { signal: controller.signal });
            if (controller.signal.aborted) return;
            preview.value = { key: JSON.stringify(request), data: data.data };
            positions.value = data.data.positions;
        } catch (error) {
            if (controller.signal.aborted) return;
            previewError.value = error?.response?.data?.message || props.t('workspace.transfer_modal.preview_error');
        } finally {
            if (!controller.signal.aborted) loadingPreview.value = false;
        }
    }, 180);
    onCleanup(() => {
        clearTimeout(timer);
        controller.abort();
    });
});

function onTargetFocus() {
    if (targetQuery.value.trim() && !targetEntity.value) {
        dropdownOpen.value = true;
    }
}

function onTargetEscape(event) {
    if (dropdownOpen.value && !targetEntity.value) {
        event.preventDefault();
        event.stopPropagation();
        dropdownOpen.value = false;
    }
}

function changeTarget() {
    targetEntity.value = null;
    positions.value = [];
    dropdownOpen.value = true;
    submitError.value = '';
}

function pickTarget(entity) {
    targetEntity.value = entity;
    targetQuery.value = entity.name;
    targetPosition.value = '';
    positions.value = [];
    submitError.value = '';
    dropdownOpen.value = false;
}

function readRecent() {
    if (!props.userId) return [];

    try {
        const stored = JSON.parse(localStorage.getItem(storageKey.value) || '[]');
        return Array.isArray(stored) ? stored : [];
    } catch {
        return [];
    }
}

function rememberRecipient(target) {
    if (!props.userId) return;

    const { id, name, image } = target;
    const recent = readRecent().filter((entity) => entity.id !== id);
    try {
        localStorage.setItem(storageKey.value, JSON.stringify([{ id, name, image }, ...recent].slice(0, 5)));
    } catch {
        // Transfer succeeds if local storage is unavailable.
    }
}

function close() {
    if (!submitting.value) emit('close');
}

async function submit() {
    if (!previewReady.value || submitting.value) return;
    const request = previewRequest.value;
    const { version, target } = preview.value.data;

    submitting.value = true;
    submitError.value = '';
    try {
        const result = await props.onSubmit(request.target_entity_id, request.target_position, request.items, version);
        rememberRecipient(result?.target || target);
    } catch (error) {
        submitError.value = error?.response?.data?.message || props.t('workspace.errors.save');
        if (error?.response?.status === 409) previewAttempt.value++;
    } finally {
        submitting.value = false;
    }
}
</script>
