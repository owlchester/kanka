<template>
    <dialog
        ref="dialogRef"
        id="map-layer-modal"
        class="dialog rounded-2xl bg-base-100 text-base-content w-full md:w-[34rem]"
        aria-modal="true"
        @close="dialogOpen = false"
        @click.self="closeDialog"
    >
        <header class="flex gap-4 items-center p-4 md:p-6 justify-between">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-10 h-10 rounded-lg bg-base-200 flex items-center justify-center flex-none overflow-hidden"
                >
                    <img
                        v-if="previewUrl"
                        :src="previewUrl"
                        alt=""
                        class="w-full h-full object-cover"
                    />
                    <i v-else class="fa-regular fa-layer-group text-neutral-content" aria-hidden="true" />
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                        {{ isEdit ? i18n.layer.edit : i18n.layer.new }}
                    </p>
                    <h2 class="text-lg font-semibold truncate">{{ name || i18n.layer.untitled }}</h2>
                </div>
            </div>
            <button type="button" class="btn2 btn-default btn-sm flex-none" @click="closeDialog">
                <i class="fa-solid fa-xmark" aria-hidden="true" />
            </button>
        </header>

        <article v-if="showPremiumCta" class="p-4 md:p-6 flex flex-col gap-3 w-full overflow-x-hidden">
            <div class="flex flex-col items-center gap-3 text-center">
                <i class="fa-regular fa-gem text-3xl text-primary" aria-hidden="true" />
                <p class="font-semibold">{{ i18n.layer.limit_reached }}</p>
                <p class="text-sm text-neutral-content">{{ i18n.layer.limit_upgrade }}</p>
            </div>
        </article>

        <article v-else class="p-4 md:p-6 flex flex-col gap-4 w-full overflow-x-hidden max-h-[70vh] overflow-y-auto">
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                    {{ i18n.name }}
                </label>
                <input
                    ref="nameInputRef"
                    v-model="name"
                    type="text"
                    maxlength="191"
                    class="input input-bordered w-full"
                    :placeholder="i18n.layer.name_placeholder"
                />
            </div>

            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                    {{ i18n.layer.type }}
                </label>
                <select v-model.number="typeId" class="select select-bordered w-full">
                    <option :value="0">{{ i18n.layer.types[0] }}</option>
                    <option :value="1">{{ i18n.layer.types[1] }}</option>
                    <option :value="2">{{ i18n.layer.types[2] }}</option>
                </select>
            </div>

            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                    {{ i18n.layer.image }}
                </label>
                <GalleryImagePicker
                    :image-uuid="imageUuid"
                    :preview-url="previewUrl"
                    :selected-name="imageName"
                    :dimensions="imageDimensions"
                    :gallery-url="galleryUrl"
                    :gallery-upload-url="galleryUploadUrl"
                    :i18n="i18n.layer"
                    @select="onImageSelected"
                />
            </div>

            <template v-if="isOverlay">
                <div class="flex flex-col gap-2 p-3 rounded-xl bg-base-200/40 border border-base-300">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                            {{ i18n.layer.offset }}
                        </span>
                        <span class="text-xs text-neutral-content tabular-nums">
                            X: {{ formatCoord(offsetX) }}, Y: {{ formatCoord(offsetY) }}
                        </span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            class="btn2 btn-default btn-sm"
                            :disabled="!imageUrl"
                            @click="startPositioning"
                        >
                            <i class="fa-regular fa-up-down-left-right" aria-hidden="true" />
                            <span>{{ i18n.layer.position_on_map }}</span>
                        </button>
                        <button
                            v-if="offsetX !== 0 || offsetY !== 0"
                            type="button"
                            class="btn2 btn-default btn-sm"
                            @click="resetOffset"
                        >
                            {{ i18n.layer.reset_position }}
                        </button>
                    </div>
                </div>

                <div class="flex flex-col gap-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                            {{ i18n.layer.min_zoom }} / {{ i18n.layer.max_zoom }}
                        </span>
                        <span v-if="currentZoom != null" class="text-xs text-neutral-content tabular-nums">
                            {{ i18n.layer.current_zoom.replace(':zoom', formatZoom(currentZoom)) }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div class="flex flex-col gap-1">
                            <div class="flex items-center justify-between gap-1">
                                <label class="text-xs text-neutral-content">{{ i18n.layer.min_zoom }}</label>
                                <button
                                    v-if="currentZoom != null"
                                    type="button"
                                    class="text-xs text-link cursor-pointer"
                                    @click="minZoom = formatZoomNumber(currentZoom)"
                                >
                                    {{ i18n.layer.use_current_zoom }}
                                </button>
                            </div>
                            <input
                                v-model="minZoom"
                                type="number"
                                step="any"
                                min="-20"
                                max="25"
                                class="input input-bordered w-full"
                            />
                        </div>

                        <div class="flex flex-col gap-1">
                            <div class="flex items-center justify-between gap-1">
                                <label class="text-xs text-neutral-content">{{ i18n.layer.max_zoom }}</label>
                                <button
                                    v-if="currentZoom != null"
                                    type="button"
                                    class="text-xs text-link cursor-pointer"
                                    @click="maxZoom = formatZoomNumber(currentZoom)"
                                >
                                    {{ i18n.layer.use_current_zoom }}
                                </button>
                            </div>
                            <input
                                v-model="maxZoom"
                                type="number"
                                step="any"
                                min="-20"
                                max="25"
                                class="input input-bordered w-full"
                            />
                        </div>
                    </div>

                    <p class="text-xs text-neutral-content">{{ i18n.layer.zoom_help }}</p>
                </div>
            </template>

            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                    {{ i18n.visibility }}
                </label>
                <select class="select select-bordered w-full" :value="visibilityId" @change="onVisibilityChange">
                    <option v-for="option in visibilities" :key="option.id" :value="option.id">
                        {{ option.name }}
                    </option>
                </select>
            </div>

            <p v-if="error" class="text-sm text-error-content">{{ error }}</p>
        </article>

        <footer class="p-4 md:px-6">
            <menu class="flex justify-between gap-3">
                <button
                    v-if="isEdit"
                    type="button"
                    class="btn2 btn-error btn-outline"
                    :disabled="saving || deleting"
                    @click="handleDelete"
                >
                    {{ confirmingDelete ? i18n.delete_confirm : i18n.layer.delete }}
                </button>
                <div v-else />

                <div class="flex gap-3">
                    <button
                        type="button"
                        class="btn2 btn-default"
                        :disabled="saving || deleting"
                        @click="closeDialog"
                    >
                        {{ i18n.cancel }}
                    </button>
                    <a
                        v-if="showPremiumCta"
                        :href="upgradeUrl"
                        class="btn2 btn-primary"
                    >
                        {{ i18n.unlock_premium }}
                    </a>
                    <button
                        v-else
                        type="button"
                        class="btn2 btn-primary"
                        :disabled="saving || deleting"
                        @click="submit"
                    >
                        {{ isEdit ? i18n.save_changes : i18n.layer.create }}
                    </button>
                </div>
            </menu>
        </footer>
    </dialog>
</template>

<script setup>
import { computed, nextTick, ref } from "vue";
import GalleryImagePicker from "./GalleryImagePicker.vue";

const props = defineProps({
    i18n: { type: Object, required: true },
    layers: { type: Array, default: () => [] },
    visibilities: { type: Array, default: () => [] },
    layerStoreUrl: { type: String, default: null },
    galleryUrl: { type: String, default: "" },
    galleryUploadUrl: { type: String, default: "" },
    boosted: { type: Boolean, default: false },
    layerLimit: { type: Number, default: 1 },
    upgradeUrl: { type: String, default: null },
    currentZoom: { type: Number, default: null },
});

const emit = defineEmits(["created", "updated", "deleted", "start-position"]);

const dialogRef = ref(null);
const nameInputRef = ref(null);
const dialogOpen = ref(false);
const saving = ref(false);
const deleting = ref(false);
const confirmingDelete = ref(false);
const error = ref(null);
const editingLayer = ref(null);
const openedAtLimit = ref(false);
const layerLimitReached = ref(false);

const name = ref("");
const typeId = ref(2);
const imageUuid = ref(null);
const imageUrl = ref(null);
const previewUrl = ref(null);
const imageName = ref("");
const imageDimensions = ref(null);
const visibilityId = ref(null);
const offsetX = ref(0);
const offsetY = ref(0);
const minZoom = ref("");
const maxZoom = ref("");

const isEdit = computed(() => !!editingLayer.value);
const isOverlay = computed(() => Number(typeId.value) >= 1);

const showPremiumCta = computed(
    () => !isEdit.value && !props.boosted && (openedAtLimit.value || layerLimitReached.value),
);

function parseOptionalNumber(val) {
    if (val === "" || val === null || val === undefined) {
        return null;
    }
    const num = Number(val);

    return Number.isFinite(num) ? num : null;
}

function formatCoord(val) {
    return Number(val || 0).toFixed(1);
}

function formatZoomNumber(val) {
    return Math.round(Number(val) * 100) / 100;
}

function formatZoom(val) {
    return String(formatZoomNumber(val));
}

function resetFlags() {
    error.value = null;
    saving.value = false;
    deleting.value = false;
    confirmingDelete.value = false;
    layerLimitReached.value = false;
}

async function open(defaultVisibilityId) {
    editingLayer.value = null;
    name.value = "";
    typeId.value = 2;
    imageUuid.value = null;
    imageUrl.value = null;
    previewUrl.value = null;
    imageName.value = "";
    imageDimensions.value = null;
    visibilityId.value = defaultVisibilityId ?? props.visibilities[0]?.id ?? null;
    offsetX.value = 0;
    offsetY.value = 0;
    minZoom.value = "";
    maxZoom.value = "";
    openedAtLimit.value = !props.boosted && props.layers.length >= props.layerLimit;
    resetFlags();

    dialogOpen.value = true;
    dialogRef.value?.showModal();

    await nextTick();
    nameInputRef.value?.focus();
}

async function openEdit(layer) {
    editingLayer.value = layer;
    name.value = layer.name || "";
    typeId.value = Number(layer.type_id ?? 0);
    imageUuid.value = layer.image_uuid || null;
    imageUrl.value = layer.image || null;
    previewUrl.value = layer.thumbnail || layer.image || null;
    imageName.value = layer.name || "";
    imageDimensions.value = layer.width && layer.height ? { width: layer.width, height: layer.height } : null;
    visibilityId.value = layer.visibility_id ?? props.visibilities[0]?.id ?? null;
    offsetX.value = Number(layer.offset_x ?? 0);
    offsetY.value = Number(layer.offset_y ?? 0);
    minZoom.value = layer.min_zoom != null ? String(layer.min_zoom) : "";
    maxZoom.value = layer.max_zoom != null ? String(layer.max_zoom) : "";
    openedAtLimit.value = false;
    resetFlags();

    dialogOpen.value = true;
    dialogRef.value?.showModal();

    await nextTick();
    nameInputRef.value?.focus();
}

function closeDialog() {
    dialogRef.value?.close();
}

function onImageSelected(selected) {
    imageUuid.value = selected.image_uuid;
    imageUrl.value = selected.image;
    previewUrl.value = selected.thumbnail || selected.image;
    imageName.value = selected.name || "";
    imageDimensions.value = selected.width && selected.height
        ? { width: selected.width, height: selected.height }
        : null;
    error.value = null;
}

function onVisibilityChange(event) {
    visibilityId.value = Number(event.target.value);
}

function resetOffset() {
    offsetX.value = 0;
    offsetY.value = 0;
}

function startPositioning() {
    if (!imageUrl.value || !isOverlay.value) {
        return;
    }

    dialogRef.value?.close();
    emit("start-position", {
        id: editingLayer.value?.id ?? "draft",
        name: name.value || props.i18n.layer.untitled,
        image: imageUrl.value,
        width: imageDimensions.value?.width || null,
        height: imageDimensions.value?.height || null,
        type_id: Number(typeId.value),
        offset_x: Number(offsetX.value || 0),
        offset_y: Number(offsetY.value || 0),
        fromModal: true,
    });
}

function resumeWithPosition({ offset_x, offset_y }) {
    offsetX.value = Number(offset_x || 0);
    offsetY.value = Number(offset_y || 0);
    dialogOpen.value = true;
    dialogRef.value?.showModal();
}

function resumeCancelledPosition() {
    dialogOpen.value = true;
    dialogRef.value?.showModal();
}

async function submit() {
    if (!name.value.trim()) {
        error.value = props.i18n.layer.error_name_required;

        return;
    }

    if (!isEdit.value && !imageUuid.value) {
        error.value = props.i18n.layer.error_image_required;

        return;
    }

    const parsedMinZoom = isOverlay.value ? parseOptionalNumber(minZoom.value) : null;
    const parsedMaxZoom = isOverlay.value ? parseOptionalNumber(maxZoom.value) : null;

    if (parsedMinZoom !== null && parsedMaxZoom !== null && parsedMaxZoom < parsedMinZoom) {
        error.value = props.i18n.layer.error_zoom_range;

        return;
    }

    saving.value = true;
    error.value = null;

    try {
        const payload = {
            name: name.value.trim(),
            type_id: Number(typeId.value),
            visibility_id: visibilityId.value,
            offset_x: isOverlay.value ? Number(offsetX.value || 0) : null,
            offset_y: isOverlay.value ? Number(offsetY.value || 0) : null,
            min_zoom: parsedMinZoom,
            max_zoom: parsedMaxZoom,
        };

        if (imageUuid.value) {
            payload.image_uuid = imageUuid.value;
        }

        const res = isEdit.value
            ? await axios.patch(editingLayer.value.update_url, payload)
            : await axios.post(props.layerStoreUrl, payload);

        closeDialog();
        emit(isEdit.value ? "updated" : "created", res.data);
    } catch (e) {
        if (!isEdit.value && !props.boosted && e.response?.status === 403) {
            layerLimitReached.value = true;

            return;
        }
        error.value = props.i18n.layer.error_save;
    } finally {
        saving.value = false;
    }
}

async function handleDelete() {
    if (!confirmingDelete.value) {
        confirmingDelete.value = true;
        error.value = null;

        return;
    }

    deleting.value = true;
    try {
        const res = await axios.delete(editingLayer.value.destroy_url);
        if (res.status === 204) {
            emit("deleted", editingLayer.value);
            closeDialog();
        }
    } catch (e) {
        confirmingDelete.value = false;
        error.value = props.i18n.layer.error_delete;
    } finally {
        deleting.value = false;
    }
}

defineExpose({ open, openEdit, resumeWithPosition, resumeCancelledPosition });
</script>
