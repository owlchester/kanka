<template>
    <div class="flex flex-col gap-3">
        <div
            v-if="reordering"
            class="flex flex-col gap-2 p-2.5 rounded-xl bg-base-200/70 border border-base-300"
        >
            <div class="flex items-center justify-end gap-2">
                <button
                    type="button"
                    class="btn2 btn-default btn-sm"
                    :disabled="savingOrder"
                    @click="cancelReorder"
                >
                    {{ i18n.cancel }}
                </button>
                <button
                    type="button"
                    class="btn2 btn-primary btn-sm"
                    :disabled="savingOrder"
                    @click="saveReorder"
                >
                    {{ i18n.legend_reorder_save }}
                </button>
            </div>
            <p v-if="reorderError" class="text-xs text-error-content">{{ reorderError }}</p>
        </div>

        <p v-if="!sortedLayers.length" class="text-sm text-neutral-content py-2">
            {{ i18n.layer.empty }}
        </p>

        <Draggable
            v-else-if="reordering"
            v-model="draftLayers"
            tag="ul"
            item-key="id"
            handle=".layer-drag-handle"
            class="flex flex-col gap-1.5"
        >
            <li
                v-for="layer in draftLayers"
                :key="layer.id"
                class="flex items-center gap-2 p-2 rounded-xl bg-base-200/60 border border-base-300"
            >
                <span class="layer-drag-handle cursor-grab text-neutral-content px-0.5">
                    <i class="fa-solid fa-grip-vertical" aria-hidden="true" />
                </span>
                <img
                    v-if="layer.thumbnail || layer.image"
                    :src="layer.thumbnail || layer.image"
                    alt=""
                    class="w-8 h-8 rounded object-cover flex-none bg-base-200"
                />
                <div class="min-w-0 grow">
                    <p class="text-sm font-medium truncate">{{ layer.name }}</p>
                    <p class="text-xs text-neutral-content truncate">
                        {{ i18n.layer.types[layer.type_id ?? 0] }}
                    </p>
                </div>
            </li>
        </Draggable>

        <ul v-else class="flex flex-col gap-1.5">
            <li
                v-for="layer in sortedLayers"
                :key="layer.id"
                class="flex items-center gap-2 p-2 rounded-xl border border-base-300/70 hover:bg-base-200/40"
                :class="positioningLayerId === layer.id ? 'border-primary bg-primary/10' : ''"
            >
                <img
                    v-if="layer.thumbnail || layer.image"
                    :src="layer.thumbnail || layer.image"
                    alt=""
                    class="w-8 h-8 rounded object-cover flex-none bg-base-200"
                />
                <div class="min-w-0 grow">
                    <p class="text-sm font-medium truncate">{{ layer.name }}</p>
                    <p class="text-xs text-neutral-content flex items-center gap-1.5 flex-wrap">
                        <span>{{ i18n.layer.types[layer.type_id ?? 0] }}</span>
                        <span
                            v-if="formatZoomBadge(layer)"
                            class="px-1.5 py-0.25 rounded bg-base-200 text-[11px] tabular-nums"
                        >
                            {{ formatZoomBadge(layer) }}
                        </span>
                    </p>
                </div>
                <div v-if="canEdit" class="flex items-center gap-1 flex-none">
                    <button
                        v-if="(layer.type_id ?? 0) >= 1"
                        type="button"
                        class="btn2 btn-default btn-xs"
                        v-tippy="i18n.layer.position_on_map"
                        @click="$emit('position-layer', layer)"
                    >
                        <i class="fa-regular fa-up-down-left-right" aria-hidden="true" />
                    </button>
                    <button
                        type="button"
                        class="btn2 btn-default btn-xs"
                        v-tippy="i18n.layer.edit"
                        @click="$emit('edit-layer', layer)"
                    >
                        <i class="fa-regular fa-pen" aria-hidden="true" />
                    </button>
                </div>
            </li>
        </ul>

        <div v-if="canEdit && !reordering" class="flex items-center gap-2">
            <button
                type="button"
                class="btn2 btn-default btn-sm grow"
                @click="$emit('add-layer')"
            >
                <i class="fa-regular fa-plus" aria-hidden="true" />
                <span>{{ i18n.layer.add }}</span>
            </button>
            <button
                v-if="sortedLayers.length > 1"
                type="button"
                class="btn2 btn-default btn-sm flex-none"
                @click="startReorder"
            >
                <i class="fa-regular fa-bars-sort" aria-hidden="true" />
                <span>{{ i18n.legend_reorder }}</span>
            </button>
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from "vue";
import { VueDraggableNext as Draggable } from "vue-draggable-next";
import { formatZoomBadge } from "../../maps/layerZoom.js";

const props = defineProps({
    layers: { type: Array, default: () => [] },
    canEdit: { type: Boolean, default: false },
    i18n: { type: Object, required: true },
    layerReorderUrl: { type: String, default: null },
    positioningLayerId: { type: [Number, String], default: null },
});

const emit = defineEmits(["add-layer", "edit-layer", "position-layer", "reordered"]);

const reordering = ref(false);
const savingOrder = ref(false);
const reorderError = ref(null);
const draftLayers = ref([]);

const sortedLayers = computed(() =>
    [...props.layers].sort((a, b) => {
        const diff = (a.position ?? 0) - (b.position ?? 0);
        if (diff !== 0) {
            return diff;
        }

        return (a.name || "").localeCompare(b.name || "");
    }),
);

function startReorder() {
    draftLayers.value = sortedLayers.value.map((layer) => ({ ...layer }));
    reorderError.value = null;
    reordering.value = true;
}

function cancelReorder() {
    reordering.value = false;
    reorderError.value = null;
    draftLayers.value = [];
}

async function saveReorder() {
    if (!props.layerReorderUrl) {
        return;
    }

    savingOrder.value = true;
    reorderError.value = null;

    try {
        const res = await axios.patch(props.layerReorderUrl, {
            layers: draftLayers.value.map((layer) => layer.id),
        });
        emit("reordered", res.data);
        reordering.value = false;
        draftLayers.value = [];
    } catch (e) {
        reorderError.value = props.i18n.layer.error_reorder;
    } finally {
        savingOrder.value = false;
    }
}
</script>
