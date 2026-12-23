<template>
    <Teleport to="body">
        <InventoryDialog
            v-if="open"
            class="[--dialog-max-w:28rem]"
            :title="t('workspace.copy_modal.title')"
            :close-label="t('workspace.dock.close')"
            :busy="submitting"
            @close="$emit('close')"
        >
            <form class="overflow-y-auto! px-4 pb-4 md:px-6 md:pb-6 gap-4" @submit.prevent="handleSubmit">
                <fieldset class="flex min-w-0 flex-col gap-4" :disabled="submitting || confirming">
                    <div class="flex flex-col gap-1" v-click-outside="() => (dropdownOpen = false)">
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
                            v-if="searching || dropdownOpen"
                            class="rounded-xl bg-base-200/70 max-h-48 overflow-y-auto p-1 flex flex-col gap-0.5"
                        >
                            <div v-if="searching" role="status" class="px-2.5 py-1.5 text-xs text-neutral-content flex items-center gap-2">
                                <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                <span>{{ t('workspace.loading') }}</span>
                            </div>
                            <template v-else-if="results.length > 0">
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
                            </template>
                            <p v-else class="px-2.5 py-1.5 text-xs text-neutral-content">
                                {{ t('workspace.search_no_results') }}
                            </p>
                        </div>
                    </div>

                    <label class="flex items-center gap-2 text-sm cursor-pointer">
                        <input type="checkbox" v-model="replace" />
                        <span>{{ t('workspace.copy_modal.replace') }}</span>
                    </label>
                </fieldset>

                <p v-if="confirming" class="rounded-lg bg-error/10 p-3 text-sm" role="status">
                    {{ t('workspace.copy_modal.replace_confirm') }}
                </p>

                <p v-if="error" role="alert" class="text-sm text-error-content">{{ error }}</p>

                <div v-if="confirming" class="flex justify-end gap-2 pt-2">
                    <button type="button" class="btn2 btn-outline btn-sm" :disabled="submitting" @click="confirming = false">
                        {{ t('workspace.generate_modal.back') }}
                    </button>
                    <button type="button" class="btn2 btn-error btn-sm" :disabled="submitting" @click="executeCopy">
                        <i v-if="submitting" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                        <span>{{ t('workspace.copy_modal.submit') }}</span>
                    </button>
                </div>
                <div v-else class="flex justify-end gap-2 pt-2">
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
import { onBeforeUnmount, ref, watch } from 'vue';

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
const searching = ref(false);
const replace = ref(false);
const confirming = ref(false);
const submitting = ref(false);
const error = ref('');

let timer = null;
let abortController = null;

function clearSearch() {
    clearTimeout(timer);
    abortController?.abort();
    abortController = null;
    searching.value = false;
    results.value = [];
    dropdownOpen.value = false;
}

onBeforeUnmount(() => clearSearch());

watch(
    () => props.open,
    (isOpen) => {
        if (!isOpen) {
            clearSearch();
            return;
        }
        query.value = '';
        selectedSource.value = null;
        clearSearch();
        replace.value = false;
        confirming.value = false;
        error.value = '';
    }
);

function searchSource() {
    selectedSource.value = null;
    confirming.value = false;
    error.value = '';
    clearSearch();
    const term = query.value.trim();
    if (!term || !props.searchUrl) {
        return;
    }
    timer = setTimeout(async () => {
        const controller = new AbortController();
        abortController = controller;
        searching.value = true;
        try {
            const { data } = await window.axios.get(props.searchUrl, {
                params: { q: term, exclude: String(props.entityId), v2: true },
                signal: controller.signal,
            });
            if (controller.signal.aborted || !props.open) return;
            const list = data?.entities || (Array.isArray(data?.results) ? data.results : (Array.isArray(data) ? data : []));
            results.value = list.filter((e) => Number(e.id) !== props.entityId);
            dropdownOpen.value = true;
        } catch {
            if (!controller.signal.aborted) {
                results.value = [];
                dropdownOpen.value = true;
            }
        } finally {
            if (abortController === controller) {
                abortController = null;
                searching.value = false;
            }
        }
    }, 200);
}

function pickSource(ent) {
    selectedSource.value = ent;
    query.value = ent.name || ent.text;
    clearSearch();
}

function handleSubmit() {
    if (!selectedSource.value || submitting.value) return;
    error.value = '';
    if (replace.value && !confirming.value) {
        confirming.value = true;
        return;
    }
    executeCopy();
}

async function executeCopy() {
    if (!selectedSource.value || submitting.value) return;
    submitting.value = true;
    error.value = '';
    try {
        await props.onCopy(Number(selectedSource.value.id), replace.value);
        confirming.value = false;
        emit('close');
    } catch (err) {
        confirming.value = false;
        error.value = err?.response?.data?.message || props.t('workspace.errors.save');
    } finally {
        submitting.value = false;
    }
}
</script>
