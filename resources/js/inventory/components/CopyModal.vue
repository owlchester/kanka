<template>
    <Teleport to="body">
        <div v-if="open" class="fixed inset-0 z-[1110] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/40" @click="$emit('close')"></div>

            <div class="relative z-10 w-full max-w-md rounded-2xl bg-base-100 text-base-content shadow-2xl overflow-hidden flex flex-col">
                <div class="px-5 py-3.5 flex items-center justify-between">
                    <h3 class="text-base font-bold">{{ t('workspace.copy_modal.title') }}</h3>
                    <button type="button" class="btn2 btn-ghost btn-xs" @click="$emit('close')" aria-label="Close">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>

                <form class="p-5 pt-2 flex flex-col gap-4" @submit.prevent="submit">
                    <div class="flex flex-col gap-1 relative" v-click-outside="() => (dropdownOpen = false)">
                        <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                            {{ t('workspace.copy_modal.source_entity') }}
                        </label>
                        <input
                            v-model="query"
                            type="text"
                            class="w-full"
                            :placeholder="t('workspace.copy_modal.source_placeholder')"
                            @input="searchSource"
                        />
                        <div
                            v-if="dropdownOpen && results.length > 0"
                            class="absolute left-0 right-0 top-full mt-1 z-30 rounded-xl bg-base-100 shadow-xl max-h-48 overflow-y-auto p-1"
                        >
                            <button
                                v-for="ent in results"
                                :key="ent.id"
                                type="button"
                                class="w-full text-left px-2.5 py-1.5 rounded-lg hover:bg-base-200 text-sm cursor-pointer"
                                @click="pickSource(ent)"
                            >
                                {{ ent.text || ent.name }}
                            </button>
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-sm cursor-pointer">
                        <input type="checkbox" v-model="replace" />
                        <span>{{ t('workspace.copy_modal.replace') }}</span>
                    </label>

                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" class="btn2 btn-outline btn-sm" @click="$emit('close')">
                            {{ t('workspace.bulk.clear') }}
                        </button>
                        <button type="submit" class="btn2 btn-primary btn-sm" :disabled="submitting || !selectedSource">
                            <i v-if="submitting" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                            <span>{{ t('workspace.copy_modal.submit') }}</span>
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
    entityId: { type: Number, required: true },
    searchUrl: { type: String, default: '' },
    onCopy: { type: Function, required: true },
    t: { type: Function, required: true },
});

const emit = defineEmits(['close']);

const query = ref('');
const selectedSource = ref(null);
const results = ref([]);
const dropdownOpen = ref(false);
const replace = ref(false);
const submitting = ref(false);

let timer = null;

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) return;
        query.value = '';
        selectedSource.value = null;
        results.value = [];
        replace.value = false;
    }
);

function searchSource() {
    selectedSource.value = null;
    clearTimeout(timer);
    const term = query.value.trim();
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

function pickSource(ent) {
    selectedSource.value = ent;
    query.value = ent.text || ent.name;
    dropdownOpen.value = false;
}

async function submit() {
    if (!selectedSource.value || submitting.value) return;
    submitting.value = true;
    try {
        await props.onCopy(Number(selectedSource.value.id), replace.value);
        emit('close');
    } finally {
        submitting.value = false;
    }
}
</script>
