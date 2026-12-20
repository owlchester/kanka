<template>
    <Teleport to="body">
        <InventoryDialog
            v-if="item"
            drawer
            :title="t('workspace.inspector.title')"
            :close-label="t('workspace.dock.close')"
            :busy="promoting"
            @close="$emit('close')"
        >
            <template #status>
                <i v-if="saving" class="fa-solid fa-spinner fa-spin text-primary text-xs" aria-hidden="true"></i>
                <span v-else-if="saved" class="text-xs bg-success text-success-content rounded-lg px-2 py-1 flex items-center gap-1">
                    <i class="fa-regular fa-check-double" aria-hidden="true"></i>
                    {{ t('workspace.inspector.saved') }}
                </span>
            </template>

            <!-- Scrollable Body -->
            <div class="flex-1 overflow-y-auto p-4 flex flex-col gap-4">
                <!-- Top Preview + Quick Stats -->
                <div class="flex items-center gap-4">
                    <InventoryArt :item="item" class="size-20 rounded-2xl text-3xl" />

                    <div class="flex flex-col gap-1 min-w-0 flex-1">
                        <h2 class="text-lg font-bold truncate">{{ item.display_name }}</h2>
                        <div class="flex flex-wrap items-center gap-2 text-xs text-neutral-content">
                            <span v-if="item.effective_price" class="inline-flex items-center gap-1">
                                <i class="fa-duotone fa-coins text-accent" aria-hidden="true"></i>
                                {{ item.effective_price }}
                            </span>
                            <span v-if="item.effective_weight" class="inline-flex items-center gap-1">
                                <i class="fa-duotone fa-weight-hanging text-accent" aria-hidden="true"></i>
                                {{ item.effective_weight }}
                            </span>
                            <span v-if="item.effective_size" class="inline-flex items-center gap-1">
                                <i class="fa-duotone fa-up-right-and-down-left-from-center text-accent" aria-hidden="true"></i>
                                {{ item.effective_size }}
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-sm">
                            <span class="tabular-nums">{{ t('fields.amount') }} ×{{ item.amount }}</span>
                            <button v-if="canManage" type="button" class="btn2 btn-outline btn-xs"
                                :disabled="item.amount <= 0 || saving" @click="$emit('use-one', item)">
                                {{ t('workspace.consume') }}
                            </button>
                        </div>
                        <div v-if="item.charges" class="text-sm">
                            <span class="sr-only">{{ t('workspace.fields.charges') }}</span>
                            <ChargeMeter :charges="item.charges" />
                        </div>
                        <div v-if="item.item" class="flex items-center gap-2 mt-1">
                            <a :href="item.item.url" class="text-xs text-link hover:underline inline-flex items-center gap-1">
                                <i class="fa-regular fa-arrow-up-right-from-square" aria-hidden="true"></i>
                                {{ t('workspace.inspector.open_object') }}
                            </a>
                        </div>
                        <div v-else class="text-xs text-neutral-content">
                            {{ t('workspace.inspector.unlinked_hint') }}
                        </div>
                    </div>
                </div>

                <!-- Tags -->
                <div v-if="item.item?.tags?.length" class="flex flex-wrap gap-1.5">
                    <a
                        v-for="tag in item.item.tags"
                        :key="tag.id"
                        :href="tag.url"
                        :class="'tag rounded-full text-xs badge ' + (tag.colour || '')"
                        :style="tag.colour_style || ''"
                    >
                        {{ tag.name }}
                    </a>
                </div>

                <!-- Inline error (visible inside dialog top layer) -->
                <p v-if="saveError" role="alert" class="text-sm text-error-content">{{ saveError }}</p>

                <!-- Editable Form (canManage) -->
                <template v-if="canManage">
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">{{ t('fields.name') }}</label>
                        <input
                            v-model="form.name"
                            type="text"
                            maxlength="45"
                            class="w-full"
                            :placeholder="item.item?.name || t('placeholders.name')"
                            @change="savePatch({ name: form.name })"
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">{{ t('fields.amount') }}</label>
                            <input
                                v-model.number="form.amount"
                                type="number"
                                min="0"
                                max="1000000000"
                                class="w-full"
                                @change="savePatch({ amount: Math.max(0, Number(form.amount || 0)) })"
                            />
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">{{ t('workspace.fields.charges') }}</label>
                            <input
                                v-model="form.charges"
                                type="text"
                                maxlength="45"
                                placeholder="3/5"
                                class="w-full"
                                @change="savePatch({ charges: form.charges })"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">{{ t('fields.position') }}</label>
                            <input
                                v-model="form.position"
                                type="text"
                                maxlength="191"
                                :list="`inspector-positions-${item.id}`"
                                class="w-full"
                                :placeholder="t('placeholders.position')"
                                @change="savePatch({ position: form.position })"
                            />
                            <datalist :id="`inspector-positions-${item.id}`">
                                <option v-for="pos in positions" :key="pos" :value="pos" />
                            </datalist>
                        </div>

                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">{{ t('workspace.bulk.visibility') }}</label>
                            <select
                                v-model.number="form.visibility_id"
                                class="w-full"
                                :disabled="visibilityOptions.length <= 1"
                                @change="savePatch({ visibility_id: form.visibility_id })"
                            >
                                <option v-for="opt in visibilityOptions" :key="opt.value" :value="opt.value">
                                    {{ opt.label }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">{{ t('workspace.fields.price_override') }}</label>
                            <input
                                v-model="form.price"
                                type="text"
                                maxlength="45"
                                class="w-full"
                                :placeholder="item.item?.price || '50 gp'"
                                @change="savePatch({ price: form.price })"
                            />
                        </div>
                        <div class="flex flex-col gap-1">
                            <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">{{ t('workspace.fields.weight_override') }}</label>
                            <input
                                v-model="form.weight"
                                type="text"
                                maxlength="45"
                                class="w-full"
                                :placeholder="item.item?.weight || '2 lb'"
                                @change="savePatch({ weight: form.weight })"
                            />
                        </div>
                    </div>

                    <!-- Linked object picker -->
                    <div class="flex flex-col gap-1 relative" v-click-outside="() => (objectDropdown = false)">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">{{ t('workspace.fields.linked_object') }}</label>
                            <button
                                v-if="item.item_id"
                                type="button"
                                class="text-[11px] text-link hover:underline cursor-pointer"
                                @click="unlinkObject"
                            >
                                {{ t('workspace.inspector.clear') }}
                            </button>
                        </div>
                        <input
                            v-model="objectQuery"
                            type="text"
                            class="w-full"
                            :placeholder="t('workspace.inspector.search_object')"
                            @input="searchObjects"
                        />
                        <div
                            v-if="objectDropdown && objectResults.length > 0"
                            class="absolute left-0 right-0 top-full mt-1 z-30 rounded-xl bg-base-100 shadow-xl max-h-44 overflow-y-auto p-1"
                        >
                            <button
                                v-for="obj in objectResults"
                                :key="obj.id"
                                type="button"
                                class="w-full text-left px-2.5 py-1.5 rounded-lg hover:bg-base-200 flex items-center gap-2 text-sm cursor-pointer"
                                @click="linkObject(obj)"
                            >
                                <img v-if="obj.image" :src="obj.image" class="w-5 h-5 rounded-full object-cover" alt="" />
                                <span class="truncate">{{ obj.name }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Custom Image picker -->
                    <div class="flex flex-col gap-1 relative" v-click-outside="() => (imageDropdown = false)">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">{{ t('workspace.fields.image') }}</label>
                            <button
                                v-if="item.image_uuid"
                                type="button"
                                class="text-[11px] text-link hover:underline cursor-pointer"
                                @click="savePatch({ image_uuid: null })"
                            >
                                {{ t('workspace.inspector.clear') }}
                            </button>
                        </div>
                        <input
                            v-model="imageQuery"
                            type="text"
                            class="w-full"
                            :placeholder="t('workspace.inspector.search_image')"
                            @input="searchImages"
                        />
                        <div
                            v-if="imageDropdown && imageResults.length > 0"
                            class="absolute left-0 right-0 top-full mt-1 z-30 rounded-xl bg-base-100 shadow-xl max-h-44 overflow-y-auto p-1"
                        >
                            <button
                                v-for="img in imageResults"
                                :key="img.id"
                                type="button"
                                class="w-full text-left px-2.5 py-1.5 rounded-lg hover:bg-base-200 flex items-center gap-2 text-sm cursor-pointer"
                                @click="pickImage(img)"
                            >
                                <img v-if="img.image" :src="img.image" class="w-6 h-6 rounded object-cover" alt="" />
                                <span class="truncate">{{ img.text }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Checkboxes -->
                    <div class="flex flex-col gap-2">
                        <label class="flex items-center gap-2 text-sm cursor-pointer">
                            <input
                                type="checkbox"
                                v-model="form.is_equipped"
                                @change="savePatch({ is_equipped: form.is_equipped })"
                            />
                            <span>{{ t('helpers.is_equipped') }}</span>
                        </label>

                        <label v-if="item.item_id" class="flex items-center gap-2 text-sm cursor-pointer">
                            <input
                                type="checkbox"
                                v-model="form.copy_item_entry"
                                @change="savePatch({ copy_item_entry: form.copy_item_entry })"
                            />
                            <span>{{ t('helpers.copy_entity_entry_v2') }}</span>
                        </label>
                    </div>

                    <!-- Description -->
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">{{ t('workspace.fields.notes') }}</label>
                        <textarea
                            v-model="form.description"
                            rows="4"
                            maxlength="2000"
                            class="w-full"
                            :placeholder="t('placeholders.description')"
                            @change="savePatch({ description: form.description })"
                        ></textarea>
                    </div>
                </template>

                <!-- Read-only details -->
                <template v-else>
                    <div v-if="item.description && !item.copy_item_entry" class="text-sm whitespace-pre-line">
                        {{ item.description }}
                    </div>
                </template>

                <!-- Linked Object Parsed Entry -->
                <div v-if="item.item && (loadingDetail || (hasVisibleParsedEntry && (item.copy_item_entry || !canManage)))" class="bg-base-200/50 rounded-xl p-3 flex flex-col gap-2">
                    <div v-if="loadingDetail" class="text-xs text-neutral-content flex items-center gap-2">
                        <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                        <span>...</span>
                    </div>
                    <div v-else-if="item.parsed_entry" class="prose prose-sm max-w-none" v-html="item.parsed_entry"></div>
                </div>
            </div>

            <!-- Footer -->
            <form v-if="confirming" class="p-4 flex flex-col gap-3 text-sm overflow-y-auto!" @submit.prevent="confirmPromote">
                <strong>{{ t('workspace.inspector.promote_confirm', { name: item.display_name }) }}</strong>
                <p>{{ t(item.promote_private ? 'workspace.inspector.promote_private' : 'workspace.inspector.promote_standard') }}</p>
                <label v-if="item.description" class="flex items-center gap-2">
                    <input v-model="includeDescription" type="checkbox" />
                    {{ t('workspace.inspector.promote_notes') }}
                </label>
                <p v-if="promotionError" role="alert" class="text-error-content">{{ promotionError }}</p>
                <div class="flex justify-end gap-2">
                    <button type="button" class="btn2 btn-outline btn-sm" :disabled="promoting" @click="confirming = false">{{ t('workspace.inspector.cancel') }}</button>
                    <button type="submit" class="btn2 btn-primary btn-sm" :disabled="promoting || saving">{{ t('workspace.inspector.promote') }}</button>
                </div>
            </form>
            <div v-else-if="canManage" class="px-4 py-3 flex flex-wrap items-center justify-between gap-2 shrink-0">
                <div class="flex items-center gap-2">
                    <button type="button" class="btn2 btn-outline btn-sm" @click="$emit('transfer', item)">
                        <i class="fa-regular fa-right-left" aria-hidden="true"></i>
                        <span>{{ t('workspace.inspector.transfer') }}</span>
                    </button>
                    <button
                        v-if="!item.item_id && canCreateItem"
                        type="button"
                        class="btn2 btn-outline btn-sm"
                        :disabled="promoting || saving || loadingDetail"
                        @click="includeDescription = false; promotionError = ''; confirming = true"
                    >
                        <i v-if="promoting" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                        <i v-else class="fa-regular fa-wand-magic-sparkles" aria-hidden="true"></i>
                        <span>{{ t('workspace.inspector.promote') }}</span>
                    </button>
                </div>

                <button type="button" class="btn2 btn-outline btn-error btn-sm" @click="confirmDelete">
                    <i class="fa-regular fa-trash" aria-hidden="true"></i>
                    <span>{{ t('workspace.inspector.delete') }}</span>
                </button>
            </div>
        </InventoryDialog>
    </Teleport>
</template>

<script setup>
import InventoryDialog from './InventoryDialog.vue';
import { computed, reactive, ref, watch } from 'vue';
import InventoryArt from './InventoryArt.vue';
import ChargeMeter from './ChargeMeter.vue';

const props = defineProps({
    item: { type: Object, default: null },
    positions: { type: Array, default: () => [] },
    visibilities: { type: Array, default: () => [] },
    urls: { type: Object, default: () => ({}) },
    canManage: { type: Boolean, default: false },
    canCreateItem: { type: Boolean, default: false },
    loadingDetail: { type: Boolean, default: false },
    onUpdate: { type: Function, required: true },
    onPromote: { type: Function, required: true },
    t: { type: Function, required: true },
});

const emit = defineEmits(['close', 'delete', 'transfer', 'use-one']);

const saving = ref(false);
const saved = ref(false);
const saveError = ref('');
const promoting = ref(false);
const confirming = ref(false);
const includeDescription = ref(false);
const promotionError = ref('');

watch(() => props.item?.id, () => {
    confirming.value = false;
    saved.value = false;
    saveError.value = '';
});

const form = reactive({
    name: '',
    amount: 1,
    charges: '',
    position: '',
    visibility_id: 1,
    price: '',
    weight: '',
    is_equipped: false,
    copy_item_entry: false,
    description: '',
});

const objectQuery = ref('');
const objectResults = ref([]);
const objectDropdown = ref(false);

const imageQuery = ref('');
const imageResults = ref([]);
const imageDropdown = ref(false);

let savedTimer = null;
let objectTimer = null;
let imageTimer = null;

watch(
    () => props.item,
    (next, previous) => {
        if (!next) return;
        const changedItem = previous?.id !== next.id;
        for (const field of Object.keys(form)) {
            if (changedItem || previous[field] !== next[field]) {
                form[field] = next[field] ?? '';
            }
        }
        if (changedItem || previous.item_id !== next.item_id) objectQuery.value = next.item?.name || '';
        if (changedItem || previous.image_uuid !== next.image_uuid) imageQuery.value = '';
    },
    { immediate: true }
);

const visibilityOptions = computed(() => {
    if (props.item?.visibility_options?.length) {
        return props.item.visibility_options;
    }
    return props.visibilities;
});

const hasVisibleParsedEntry = computed(() => {
    const raw = props.item?.parsed_entry;
    if (!raw || typeof raw !== 'string') return false;
    return raw.replace(/<[^>]*>/g, '').trim().length > 0 || /<(img|table|hr|iframe|svg)\b/i.test(raw);
});

async function savePatch(patch) {
    if (!props.item) return;
    saving.value = true;
    saved.value = false;
    saveError.value = '';
    try {
        const ok = await props.onUpdate(props.item.id, patch, {
            onError: (msg) => {
                saveError.value = msg;
            },
        });
        if (ok) {
            saved.value = true;
            clearTimeout(savedTimer);
            savedTimer = setTimeout(() => {
                saved.value = false;
            }, 1800);
        }
    } finally {
        saving.value = false;
    }
}

function searchObjects() {
    clearTimeout(objectTimer);
    const term = objectQuery.value.trim();
    if (!term || !props.urls.search_items) {
        objectResults.value = [];
        objectDropdown.value = false;
        return;
    }
    objectTimer = setTimeout(async () => {
        try {
            const { data } = await window.axios.get(props.urls.search_items, { params: { q: term } });
            objectResults.value = Array.isArray(data?.results) ? data.results : (Array.isArray(data) ? data : []);
            objectDropdown.value = true;
        } catch {
            objectResults.value = [];
        }
    }, 200);
}

async function linkObject(obj) {
    objectDropdown.value = false;
    objectQuery.value = obj.name;
    await savePatch({ item_id: obj.id });
}

async function unlinkObject() {
    const fallbackName = form.name.trim() || props.item.display_name;
    objectQuery.value = '';
    await savePatch({ item_id: null, name: fallbackName.slice(0, 45) });
}

function searchImages() {
    clearTimeout(imageTimer);
    const term = imageQuery.value.trim();
    if (!term || !props.urls.search_images) {
        imageResults.value = [];
        imageDropdown.value = false;
        return;
    }
    imageTimer = setTimeout(async () => {
        try {
            const { data } = await window.axios.get(props.urls.search_images, { params: { q: term } });
            imageResults.value = Array.isArray(data?.results) ? data.results : (Array.isArray(data) ? data : []);
            imageDropdown.value = true;
        } catch {
            imageResults.value = [];
        }
    }, 200);
}

async function pickImage(img) {
    imageDropdown.value = false;
    imageQuery.value = img.text;
    await savePatch({ image_uuid: img.id });
}

async function confirmPromote() {
    if (!props.item || promoting.value) return;
    promoting.value = true;
    try {
        await props.onPromote(props.item.id, includeDescription.value);
        confirming.value = false;
    } catch (err) {
        promotionError.value = err?.response?.data?.message || props.t('workspace.errors.save');
    } finally {
        promoting.value = false;
    }
}

function confirmDelete() {
    if (!props.item) return;
    if (window.confirm(props.t('workspace.inspector.delete_confirm', { name: props.item.display_name }))) {
        emit('delete', props.item.id);
    }
}
</script>
