<template>
    <Teleport to="body">
        <div v-if="open" class="fixed inset-0 z-[1110] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/40" @click="$emit('close')"></div>

            <div class="relative z-10 w-full max-w-lg rounded-2xl bg-base-100 text-base-content shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
                <div class="px-5 py-3.5 flex items-center justify-between">
                    <h3 class="text-base font-bold">{{ t('workspace.transfer_modal.title') }}</h3>
                    <button type="button" class="btn2 btn-ghost btn-xs" @click="$emit('close')" aria-label="Close">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <form class="p-5 pt-2 flex flex-col gap-4 overflow-y-auto" @submit.prevent="submit">
                    <!-- Recipient Entity Picker -->
                    <div class="flex flex-col gap-1 relative" v-click-outside="() => (dropdownOpen = false)">
                        <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                            {{ t('workspace.transfer_modal.target_entity') }}
                        </label>
                        <input
                            v-model="targetQuery"
                            type="text"
                            class="w-full"
                            :placeholder="t('workspace.transfer_modal.target_placeholder')"
                            @input="searchTarget"
                        />
                        <div
                            v-if="dropdownOpen && results.length > 0"
                            class="absolute left-0 right-0 top-full mt-1 z-30 rounded-xl bg-base-100 shadow-xl max-h-48 overflow-y-auto p-1"
                        >
                            <button
                                v-for="ent in results"
                                :key="ent.id"
                                type="button"
                                class="w-full text-left px-2.5 py-1.5 rounded-lg hover:bg-base-200 flex items-center gap-2 text-sm cursor-pointer"
                                @click="pickTarget(ent)"
                            >
                                <span class="truncate font-medium flex-1">{{ ent.text || ent.name }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Destination Section -->
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                            {{ t('workspace.transfer_modal.target_position') }}
                        </label>
                        <input
                            v-model="targetPosition"
                            type="text"
                            maxlength="191"
                            class="w-full"
                            :placeholder="t('placeholders.position')"
                        />
                    </div>

                    <!-- Items & Quantities -->
                    <div class="flex flex-col gap-2">
                        <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                            {{ t('workspace.transfer_modal.quantity') }}
                        </label>
                        <div class="flex flex-col gap-2 max-h-56 overflow-y-auto">
                            <div
                                v-for="entry in entries"
                                :key="entry.id"
                                class="flex items-center justify-between gap-3 bg-base-200/70 rounded-xl px-3 py-2"
                            >
                                <span class="text-sm font-medium truncate flex-1">{{ entry.name }}</span>
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <input
                                        v-model.number="entry.amount"
                                        type="number"
                                        min="1"
                                        :max="entry.max"
                                        class="w-20 text-center"
                                    />
                                    <span class="text-xs text-neutral-content">/ {{ entry.max }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="error" class="text-xs text-error-content">{{ error }}</div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="btn2 btn-outline btn-sm" @click="$emit('close')">
                            {{ t('workspace.bulk.clear') }}
                        </button>
                        <button
                            type="submit"
                            class="btn2 btn-primary btn-sm"
                            :disabled="submitting || !targetEntity || entries.length === 0"
                        >
                            <i v-if="submitting" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                            <span>{{ t('workspace.transfer_modal.submit') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    items: { type: Array, default: () => [] },
    entityId: { type: Number, required: true },
    searchUrl: { type: String, default: '' },
    onSubmit: { type: Function, required: true },
    t: { type: Function, required: true },
});

defineEmits(['close']);

const targetQuery = ref('');
const targetEntity = ref(null);
const targetPosition = ref('');
const results = ref([]);
const dropdownOpen = ref(false);
const entries = ref([]);
const submitting = ref(false);
const error = ref('');

let timer = null;

watch(
    () => [props.open, props.items],
    () => {
        if (!props.open) return;
        targetQuery.value = '';
        targetEntity.value = null;
        targetPosition.value = '';
        results.value = [];
        error.value = '';
        entries.value = props.items.map((item) => ({
            id: item.id,
            name: item.display_name,
            max: Math.max(1, Number(item.amount ?? 1)),
            amount: Math.max(1, Number(item.amount ?? 1)),
        }));
    },
    { immediate: true }
);

function searchTarget() {
    targetEntity.value = null;
    clearTimeout(timer);
    const term = targetQuery.value.trim();
    if (!term || !props.searchUrl) {
        results.value = [];
        dropdownOpen.value = false;
        return;
    }

    timer = setTimeout(async () => {
        try {
            const { data } = await window.axios.get(props.searchUrl, {
                params: { q: term, exclude: props.entityId },
            });
            const list = Array.isArray(data?.results) ? data.results : (Array.isArray(data) ? data : []);
            results.value = list.filter((e) => Number(e.id) !== props.entityId);
            dropdownOpen.value = true;
        } catch {
            results.value = [];
        }
    }, 200);
}

function pickTarget(ent) {
    targetEntity.value = ent;
    targetQuery.value = ent.text || ent.name;
    dropdownOpen.value = false;
}

async function submit() {
    if (!targetEntity.value || submitting.value) return;
    submitting.value = true;
    error.value = '';
    try {
        await props.onSubmit(
            Number(targetEntity.value.id),
            targetPosition.value.trim() || null,
            entries.value.map((e) => ({
                id: e.id,
                amount: Math.max(1, Math.min(e.max, Number(e.amount || 1))),
            }))
        );
    } catch (err) {
        error.value = err?.response?.data?.message || props.t('workspace.errors.save');
    } finally {
        submitting.value = false;
    }
}
</script>
