<template>
    <InventoryDialog
        class="[--dialog-max-w:42rem]"
        :title="t('workspace.paste.title')"
        :close-label="t('workspace.dock.close')"
        :busy="saving"
        @close="$emit('close')"
    >
        <article class="px-4 pb-4 md:px-6 md:pb-6">
            <form v-if="!rows.length" class="flex flex-col gap-3" @submit.prevent="preview">
                <label :for="`inventory-paste-input-${entityId}`" class="font-medium">{{ t('workspace.paste.list') }}</label>
                <p :id="`inventory-paste-help-${entityId}`" class="text-sm">{{ t('workspace.paste.help') }}</p>
                <textarea
                    :id="`inventory-paste-input-${entityId}`"
                    ref="listInput"
                    autofocus
                    v-model="list"
                    rows="7"
                    class="w-full"
                    :aria-describedby="`inventory-paste-help-${entityId}`"
                    :aria-invalid="!!error"
                    :placeholder="t('workspace.paste.example')"
                    :readonly="loading"
                    @input="error = ''"
                ></textarea>
                <p v-if="error" class="text-sm text-error-content" role="alert">{{ error }}</p>
                <div class="flex justify-end">
                    <button class="btn2 btn-primary" type="submit" :disabled="loading || !list.trim()">
                        {{ t(loading ? 'workspace.paste.loading' : 'workspace.paste.preview') }}
                    </button>
                </div>
            </form>

            <form v-else class="flex flex-col gap-3" @submit.prevent="commit">
                <h3 ref="previewHeading" class="font-medium" tabindex="-1">{{ t('workspace.paste.preview_count', { count: rows.length }) }}</h3>
                <ul class="flex max-h-[40dvh] flex-col gap-2 overflow-y-auto">
                    <li
                        v-for="(row, index) in rows"
                        :key="index"
                        class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-2 rounded-lg bg-base-200 px-3 py-2 sm:grid-cols-[minmax(0,1fr)_4rem_minmax(0,1fr)]"
                    >
                        <span class="break-words font-medium">{{ row.name }}</span>
                        <span class="whitespace-nowrap text-sm tabular-nums">
                            <span class="sr-only">{{ t('fields.amount') }}</span> ×{{ row.amount }}
                        </span>
                        <div class="col-span-2 flex min-w-0 items-center gap-2 sm:col-span-1">
                            <select
                                v-if="row.objects.length"
                                v-model="row.item_id"
                                class="w-full min-w-0"
                                :aria-label="t('workspace.paste.source', { name: row.name })"
                                :disabled="saving"
                                @change="error = ''"
                            >
                                <option :value="null">{{ t('workspace.paste.custom') }}</option>
                                <option v-for="object in row.objects" :key="object.id" :value="object.id">
                                    {{ row.objects.length > 1 ? `${object.name} (#${object.id})` : object.name }}
                                </option>
                            </select>
                            <span v-else class="text-sm">{{ t('workspace.paste.custom') }}</span>
                            <a
                                v-if="row.item_id"
                                :href="row.objects.find((object) => object.id === row.item_id)?.url"
                                target="_blank"
                                rel="noopener"
                                class="btn2 btn-ghost btn-sm shrink-0"
                                :aria-label="t('workspace.inspector.open_object')"
                            >
                                <i class="fa-regular fa-arrow-up-right-from-square" aria-hidden="true"></i>
                            </a>
                        </div>
                    </li>
                </ul>
                <label class="flex flex-col gap-1">
                    <span>{{ t('workspace.quick_add.position') }}</span>
                    <input
                        v-model="position"
                        type="text"
                        maxlength="191"
                        :list="`inventory-paste-positions-${entityId}`"
                        :placeholder="t('default_position')"
                        :readonly="saving"
                    />
                </label>
                <datalist :id="`inventory-paste-positions-${entityId}`">
                    <option v-for="section in positions" :key="section" :value="section" />
                </datalist>
                <p v-if="error" class="text-sm text-error-content" role="alert">{{ error }}</p>
                <div class="flex flex-wrap justify-end gap-2">
                    <button type="button" class="btn2 btn-outline" :disabled="saving" @click="editList">
                        {{ t('workspace.paste.edit') }}
                    </button>
                    <button type="submit" class="btn2 btn-primary" :disabled="saving">
                        {{ t(saving ? 'workspace.paste.saving' : 'workspace.paste.submit') }}
                    </button>
                </div>
            </form>
        </article>
    </InventoryDialog>
</template>

<script setup>
import { nextTick, ref } from 'vue';
import InventoryDialog from './InventoryDialog.vue';
import { parseInventoryList, pasteItemLimit } from '../pasteInventory.js';

const props = defineProps({
    entityId: { type: Number, required: true },
    positions: { type: Array, required: true },
    presetPosition: { type: String, default: '' },
    previewUrl: { type: String, required: true },
    onPaste: { type: Function, required: true },
    t: { type: Function, required: true },
});

const emit = defineEmits(['close', 'saved']);

const listInput = ref(null);
const previewHeading = ref(null);
const list = ref('');
const position = ref(props.presetPosition);
const rows = ref([]);
const error = ref('');
const loading = ref(false);
const saving = ref(false);

async function preview() {
    if (loading.value) return;

    error.value = '';
    const parsed = parseInventoryList(list.value);
    if (parsed.error) {
        error.value = props.t(`workspace.paste.${parsed.error}`, { line: parsed.line, limit: pasteItemLimit });
        return;
    }
    if (!parsed.items.length) {
        error.value = props.t('workspace.paste.empty');
        return;
    }

    loading.value = true;
    try {
        const names = [...new Set(parsed.items.map((item) => item.name))];
        const { data } = await window.axios.post(props.previewUrl, { names });
        const matches = new Map(data.data.matches.map((match) => [match.name, match.objects]));
        rows.value = parsed.items.map((item) => {
            const objects = matches.get(item.name) ?? [];
            return { ...item, objects, item_id: objects.length === 1 ? objects[0].id : null };
        });
        await nextTick();
        previewHeading.value?.focus();
    } catch (err) {
        error.value = err?.response?.data?.message || props.t('workspace.errors.load');
    } finally {
        loading.value = false;
    }
}

async function editList() {
    rows.value = [];
    error.value = '';
    await nextTick();
    listInput.value?.focus();
}

async function commit() {
    if (saving.value) return;

    error.value = '';
    const longCustom = rows.value.find((row) => !row.item_id && [...row.name].length > 45);
    if (longCustom) {
        error.value = props.t('workspace.paste.custom_name_length', { name: longCustom.name });
        return;
    }

    saving.value = true;
    try {
        const items = rows.value.map(({ name, amount, item_id }) => ({ name, amount, item_id }));
        const success = await props.onPaste({ items, position: position.value.trim() || null });
        if (success) {
            emit('close');
            emit('saved');
            return;
        }
        error.value = props.t('workspace.errors.save');
    } catch (err) {
        error.value = err?.response?.data?.message || props.t('workspace.errors.save');
    } finally {
        saving.value = false;
    }
}
</script>
