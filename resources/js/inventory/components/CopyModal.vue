<template>
    <Teleport to="body">
        <InventoryDialog
            v-if="open"
            class="max-w-md!"
            :title="t('workspace.copy_modal.title')"
            :close-label="t('workspace.dock.close')"
            :busy="submitting"
            @close="$emit('close')"
        >
            <form class="overflow-y-auto! px-4 pb-4 md:px-6 md:pb-6 gap-4" @submit.prevent="submit">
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
                        class="rounded-xl bg-base-200 max-h-48 overflow-y-auto p-1"
                    >
                        <button
                            v-for="ent in results"
                            :key="ent.id"
                            type="button"
                            class="flex w-full items-center gap-2 rounded-lg px-2.5 py-1.5 text-left text-sm hover:bg-base-100 cursor-pointer"
                            @click="pickSource(ent)"
                        >
                            <img v-if="ent.image" :src="ent.image" alt="" class="size-7 shrink-0 rounded-lg object-cover" />
                            <span class="min-w-0 flex-1 truncate font-medium">{{ ent.name || ent.text }}</span>
                            <span v-if="ent.type" class="text-xs text-neutral-content">{{ ent.type }}</span>
                        </button>
                    </div>
                </div>

                <label class="flex items-center gap-2 text-sm cursor-pointer">
                    <input type="checkbox" v-model="replace" />
                    <span>{{ t('workspace.copy_modal.replace') }}</span>
                </label>

                <p v-if="error" role="alert" class="text-sm text-error-content">{{ error }}</p>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" class="btn2 btn-outline btn-sm" :disabled="submitting" @click="$emit('close')">
                        {{ t('workspace.inspector.cancel') }}
                    </button>
                    <button type="submit" class="btn2 btn-primary btn-sm" :disabled="submitting || !selectedSource">
                        <i v-if="submitting" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                        <span>{{ t('workspace.copy_modal.submit') }}</span>
                    </button>
                </div>
            </form>
        </InventoryDialog>
    </Teleport>
</template>

<script setup>
import InventoryDialog from './InventoryDialog.vue';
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
const error = ref('');

let timer = null;

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) return;
        query.value = '';
        selectedSource.value = null;
        results.value = [];
        replace.value = false;
        error.value = '';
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
                params: { q: term, exclude: String(props.entityId), v2: true },
            });
            const list = data?.entities || (Array.isArray(data?.results) ? data.results : (Array.isArray(data) ? data : []));
            results.value = list.filter((e) => Number(e.id) !== props.entityId);
            dropdownOpen.value = true;
        } catch {
            results.value = [];
        }
    }, 200);
}

function pickSource(ent) {
    selectedSource.value = ent;
    query.value = ent.name || ent.text;
    dropdownOpen.value = false;
}

async function submit() {
    if (!selectedSource.value || submitting.value) return;
    if (replace.value && !window.confirm(props.t('workspace.copy_modal.replace_confirm'))) return;
    submitting.value = true;
    try {
        await props.onCopy(Number(selectedSource.value.id), replace.value);
        emit('close');
    } catch (err) {
        error.value = err?.response?.data?.message || props.t('workspace.errors.save');
    } finally {
        submitting.value = false;
    }
}
</script>
