<template>
    <Teleport to="body">
        <div v-if="item" class="fixed inset-0 z-[1100] flex justify-end">
            <div class="fixed inset-0 bg-black/30 lg:bg-black/20" @click="$emit('close')"></div>

            <aside class="relative z-10 w-full sm:w-[440px] h-full bg-base-100 text-base-content shadow-2xl flex flex-col">
                <!-- Header -->
                <div class="flex items-center justify-between gap-2 px-4 py-3 shrink-0">
                    <div class="flex items-center gap-2 min-w-0">
                        <i v-if="saving" class="fa-solid fa-spinner fa-spin text-primary text-xs" aria-hidden="true"></i>
                        <i v-else class="fa-regular fa-treasure-chest text-neutral-content text-xs" aria-hidden="true"></i>
                        <span class="text-xs font-semibold uppercase tracking-wide">{{ t('workspace.inspector.title') }}</span>
                        <span v-if="saved" class="text-xs text-success flex items-center gap-1 ml-1">
                            <i class="fa-regular fa-check-double" aria-hidden="true"></i>
                            {{ t('workspace.inspector.saved') }}
                        </span>
                    </div>
                    <button type="button" class="btn2 btn-ghost btn-xs" @click="$emit('close')" aria-label="Close">
                        <i class="fa-solid fa-xmark text-base" aria-hidden="true"></i>
                    </button>
                </div>

                <!-- Scrollable Body -->
                <div class="flex-1 overflow-y-auto p-4 flex flex-col gap-4">
                    <!-- Top Preview + Quick Stats -->
                    <div class="flex items-center gap-4">
                        <div class="w-20 h-20 rounded-2xl bg-base-200 overflow-hidden flex items-center justify-center shrink-0">
                            <img
                                v-if="item.image_url"
                                :src="item.image_url"
                                :alt="item.display_name"
                                class="w-full h-full object-cover"
                            />
                            <i v-else class="fa-regular fa-treasure-chest text-3xl text-neutral-content/50" aria-hidden="true"></i>
                        </div>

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
                            <span>…</span>
                        </div>
                        <div v-else-if="item.parsed_entry" class="prose prose-sm max-w-none" v-html="item.parsed_entry"></div>
                    </div>
                </div>

                <!-- Footer -->
                <div v-if="canManage" class="px-4 py-3 flex flex-wrap items-center justify-between gap-2 shrink-0">
                    <div class="flex items-center gap-2">
                        <button type="button" class="btn2 btn-outline btn-sm" @click="$emit('transfer', item)">
                            <i class="fa-regular fa-right-left" aria-hidden="true"></i>
                            <span>{{ t('workspace.inspector.transfer') }}</span>
                        </button>
                        <button
                            v-if="!item.item_id && canCreateItem"
                            type="button"
                            class="btn2 btn-outline btn-sm"
                            :disabled="promoting"
                            @click="confirmPromote"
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
            </aside>
        </div>
    </Teleport>
</template>

<script setup>
import { computed, reactive, ref, watch } from 'vue';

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

const emit = defineEmits(['close', 'delete', 'transfer']);

const saving = ref(false);
const saved = ref(false);
const promoting = ref(false);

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
    (next) => {
        if (!next) return;
        form.name = next.name || '';
        form.amount = next.amount ?? 1;
        form.charges = next.charges || '';
        form.position = next.position || '';
        form.visibility_id = next.visibility_id ?? 1;
        form.price = next.price || '';
        form.weight = next.weight || '';
        form.is_equipped = Boolean(next.is_equipped);
        form.copy_item_entry = Boolean(next.copy_item_entry);
        form.description = next.description || '';
        objectQuery.value = next.item?.name || '';
        imageQuery.value = '';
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
    try {
        const ok = await props.onUpdate(props.item.id, patch);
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
    if (!window.confirm(props.t('workspace.inspector.promote_confirm', { name: props.item.display_name }))) {
        return;
    }
    promoting.value = true;
    try {
        await props.onPromote(props.item.id);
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
