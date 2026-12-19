<template>
    <Teleport to="body">
        <div v-if="open" class="fixed inset-0 z-[1110] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/40" @click="$emit('close')"></div>

            <div class="relative z-10 w-full max-w-xl rounded-2xl bg-base-100 text-base-content shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
                <div class="px-5 py-3.5 flex items-center justify-between">
                    <h3 class="text-base font-bold">{{ t('workspace.generate_modal.title') }}</h3>
                    <button type="button" class="btn2 btn-ghost btn-xs" @click="$emit('close')" aria-label="Close">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="p-5 pt-2 flex flex-col gap-4 overflow-y-auto">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                                {{ t('workspace.generate_modal.item_amount') }}
                            </label>
                            <input
                                v-model.number="itemAmount"
                                type="number"
                                min="1"
                                max="100"
                                class="w-full"
                            />
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                                {{ t('workspace.generate_modal.qty_min') }}
                            </label>
                            <input
                                v-model.number="amountMin"
                                type="number"
                                min="1"
                                max="1000000"
                                class="w-full"
                            />
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                                {{ t('workspace.generate_modal.qty_max') }}
                            </label>
                            <input
                                v-model.number="amountMax"
                                type="number"
                                :min="amountMin"
                                max="1000000"
                                class="w-full"
                            />
                        </div>
                    </div>

                    <!-- Tag Filter -->
                    <div class="flex flex-col gap-1.5 relative" v-click-outside="() => (tagDropdown = false)">
                        <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                            {{ t('workspace.generate_modal.tags') }}
                        </label>
                        <div v-if="selectedTags.length > 0" class="flex flex-wrap gap-1.5">
                            <span
                                v-for="tag in selectedTags"
                                :key="tag.id"
                                class="inline-flex items-center gap-1 rounded-full bg-primary/15 text-primary px-2.5 py-0.5 text-xs font-medium"
                            >
                                {{ tag.name }}
                                <button type="button" @click="removeTag(tag.id)" aria-label="Remove">
                                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                </button>
                            </span>
                        </div>
                        <input
                            v-model="tagQuery"
                            type="text"
                            class="w-full"
                            :placeholder="t('workspace.generate_modal.tags_placeholder')"
                            @input="searchTags"
                        />
                        <div
                            v-if="tagDropdown && tagResults.length > 0"
                            class="absolute left-0 right-0 top-full mt-1 z-30 rounded-xl bg-base-100 shadow-xl max-h-40 overflow-y-auto p-1"
                        >
                            <button
                                v-for="tag in tagResults"
                                :key="tag.id"
                                type="button"
                                class="w-full text-left px-2.5 py-1.5 rounded-lg hover:bg-base-200 text-sm cursor-pointer"
                                @click="addTag(tag)"
                            >
                                {{ tag.name }}
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                                {{ t('workspace.generate_modal.position') }}
                            </label>
                            <input
                                v-model="position"
                                type="text"
                                maxlength="191"
                                class="w-full"
                                :placeholder="t('placeholders.position')"
                            />
                        </div>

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

                    <!-- Preview list -->
                    <div v-if="hasPreviewed" class="bg-base-200/60 rounded-xl p-3 flex flex-col gap-2">
                        <div v-if="previewItems.length === 0" class="text-xs text-neutral-content text-center py-2">
                            {{ t('workspace.generate_modal.no_results') }}
                        </div>
                        <div v-else class="flex flex-col gap-1.5 max-h-48 overflow-y-auto">
                            <div
                                v-for="entry in previewItems"
                                :key="entry.item_id"
                                class="flex items-center justify-between gap-2 text-sm bg-base-100 rounded-lg px-2.5 py-1.5"
                            >
                                <span class="truncate font-medium">{{ entry.name }}</span>
                                <span class="text-xs text-neutral-content shrink-0">×{{ entry.amount }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap justify-end gap-2 pt-2">
                        <button type="button" class="btn2 btn-outline btn-sm" @click="$emit('close')">
                            {{ t('workspace.bulk.clear') }}
                        </button>
                        <button type="button" class="btn2 btn-outline btn-sm" :disabled="rolling" @click="rollPreview">
                            <i v-if="rolling" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                            <i v-else class="fa-regular fa-dice" aria-hidden="true"></i>
                            <span>{{ hasPreviewed ? t('workspace.generate_modal.reroll') : t('workspace.generate_modal.preview') }}</span>
                        </button>
                        <button type="button" class="btn2 btn-primary btn-sm" :disabled="committing" @click="commit">
                            <i v-if="committing" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                            <span>{{ t('workspace.generate_modal.commit') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </Teleport>
</template>

<script setup>
import { ref, watch } from 'vue';

const props = defineProps({
    open: { type: Boolean, default: false },
    searchTagsUrl: { type: String, default: '' },
    onPreview: { type: Function, required: true },
    onCommit: { type: Function, required: true },
    t: { type: Function, required: true },
});

const emit = defineEmits(['close']);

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

const previewItems = ref([]);
const hasPreviewed = ref(false);
const rolling = ref(false);
const committing = ref(false);

let tagTimer = null;

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) return;
        previewItems.value = [];
        hasPreviewed.value = false;
    }
);

function searchTags() {
    clearTimeout(tagTimer);
    const term = tagQuery.value.trim();
    if (!term || !props.searchTagsUrl) {
        tagResults.value = [];
        tagDropdown.value = false;
        return;
    }
    tagTimer = setTimeout(async () => {
        try {
            const { data } = await window.axios.get(props.searchTagsUrl, { params: { q: term } });
            const list = Array.isArray(data?.results) ? data.results : (Array.isArray(data) ? data : []);
            tagResults.value = list.filter((t) => !selectedTags.value.some((s) => s.id === t.id));
            tagDropdown.value = true;
        } catch {
            tagResults.value = [];
        }
    }, 200);
}

function addTag(tag) {
    if (!selectedTags.value.some((s) => s.id === tag.id)) {
        selectedTags.value.push(tag);
    }
    tagQuery.value = '';
    tagDropdown.value = false;
}

function removeTag(id) {
    selectedTags.value = selectedTags.value.filter((t) => t.id !== id);
}

function buildOptions() {
    const min = Math.max(1, Number(amountMin.value || 1));
    const max = Math.max(min, Number(amountMax.value || min));
    return {
        item_amount: Math.max(1, Math.min(100, Number(itemAmount.value || 1))),
        tags: selectedTags.value.map((t) => t.id),
        match_all: matchAll.value,
        amount_min: min,
        amount_max: max,
        position: position.value.trim() || null,
        replace: replace.value,
    };
}

async function rollPreview() {
    rolling.value = true;
    try {
        previewItems.value = await props.onPreview(buildOptions());
        hasPreviewed.value = true;
    } finally {
        rolling.value = false;
    }
}

async function commit() {
    committing.value = true;
    try {
        await props.onCommit(buildOptions());
        emit('close');
    } finally {
        committing.value = false;
    }
}
</script>
