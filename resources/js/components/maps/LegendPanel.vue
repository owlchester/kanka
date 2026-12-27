<template>
    <aside
        v-if="open"
        class="fixed inset-0 bg-base-100 shadow-lg z-[1100] overflow-y-auto p-4 flex flex-col gap-3 md:top-20 md:left-4 md:right-auto md:bottom-24 md:w-72 md:rounded-2xl"
    >
        <div class="flex flex-col gap-2">
            <p class="flex items-center justify-between gap-2">
                <span class="font-semibold">{{ i18n.legend_title }}</span>
                <span class="flex items-center gap-2">
                    <button
                        v-if="activeTab === 'pins' && !reordering"
                        v-tippy="allOpen ? i18n.legend_collapse : i18n.legend_expand"
                        class="cursor-pointer"
                        @click="toggleAll"
                    >
                        <i class="fa-regular fa-sort" aria-hidden="true" />
                    </button>
                    <button
                        class="btn2 btn-default btn-sm flex-none"
                        @click="$emit('close')"
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true" />
                    </button>
                </span>
            </p>

            <div v-if="showTabs" class="flex gap-1">
                <button
                    type="button"
                    class="btn2 btn-sm grow"
                    :class="activeTab === 'pins' ? 'btn-primary' : 'btn-default'"
                    :disabled="savingOrder"
                    @click="switchTab('pins')"
                >
                    {{ i18n.legend_tab_pins }}
                </button>
                <button
                    type="button"
                    class="btn2 btn-sm grow"
                    :class="activeTab === 'layers' ? 'btn-primary' : 'btn-default'"
                    :disabled="savingOrder"
                    @click="switchTab('layers')"
                >
                    {{ i18n.legend_tab_layers }}
                </button>
            </div>

            <input
                v-if="activeTab === 'pins' && !reordering"
                v-model="query"
                type="text"
                :placeholder="i18n.legend_search"
                class="input input-bordered w-full"
            />
        </div>

        <template v-if="activeTab === 'pins'">
            <div
                v-if="reordering"
                class="flex flex-col gap-2 p-2.5 rounded-xl bg-base-200/70 border border-base-300"
            >
                <p class="text-xs text-neutral-content">{{ i18n.legend_reorder_hint }}</p>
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

            <template v-if="reordering">
                <div class="flex flex-col gap-2">
                    <Draggable
                        v-model="draftTree.groups"
                        :group="{ name: 'legend-groups' }"
                        tag="ul"
                        item-key="id"
                        handle=".group-drag-handle"
                        class="flex flex-col gap-2"
                    >
                        <LegendGroupNode
                            v-for="group in draftTree.groups"
                            :key="group.id"
                            :group="group"
                            :is-open="() => true"
                            :toggle="toggle"
                            :select="selectPin"
                            :can-edit="canEdit"
                            :reordering="true"
                            :i18n="i18n"
                        />
                    </Draggable>

                    <div class="rounded-xl border border-base-300 bg-base-200/40 p-2">
                        <p class="flex items-center justify-between mb-1.5">
                            <span class="font-semibold text-sm">{{ i18n.ungrouped }}</span>
                            <span class="text-xs text-neutral-content">{{ draftTree.uncategorised.length }}</span>
                        </p>
                        <div class="relative">
                            <Draggable
                                v-model="draftTree.uncategorised"
                                :group="{ name: 'legend-pins' }"
                                tag="ul"
                                item-key="id"
                                handle=".pin-drag-handle"
                                class="flex flex-col gap-1 min-h-[2rem] rounded-lg border border-dashed border-base-300/80 p-1"
                            >
                                <li
                                    v-for="pin in draftTree.uncategorised"
                                    :key="pin.id"
                                    class="flex items-center gap-2 px-1.5 py-1 rounded-lg bg-base-100 text-sm"
                                >
                                    <span class="pin-drag-handle cursor-grab text-neutral-content flex-none">
                                        <i class="fa-solid fa-grip-vertical text-xs" aria-hidden="true" />
                                    </span>
                                    <span
                                        class="inline-block w-2.5 h-2.5 rounded-full flex-none"
                                        :class="!pin.colour ? 'bg-neutral-content' : ''"
                                        :style="pin.colour ? { backgroundColor: pin.colour } : {}"
                                    />
                                    <span class="truncate">{{ pin.name }}</span>
                                </li>
                            </Draggable>
                            <p
                                v-if="!draftTree.uncategorised.length"
                                class="pointer-events-none absolute inset-0 flex items-center justify-center text-xs text-neutral-content/70"
                            >
                                {{ i18n.legend_empty_drop }}
                            </p>
                        </div>
                    </div>
                </div>
            </template>

            <ul v-else class="flex flex-col gap-1">
                <LegendGroupNode
                    v-for="group in filtered.groups"
                    :key="group.id"
                    :group="group"
                    :is-open="isOpen"
                    :toggle="toggle"
                    :select="selectPin"
                    :can-edit="canEdit"
                    :reordering="false"
                    :i18n="i18n"
                    @edit-group="$emit('edit-group', $event)"
                />

                <li v-if="filtered.uncategorised.length">
                    <p class="flex items-center justify-between">
                        <span class="font-semibold">{{ i18n.ungrouped }}</span>
                        <span class="text-xs text-neutral-content">{{
                            filtered.uncategorised.length
                        }}</span>
                    </p>
                    <ul class="pl-3 flex flex-col gap-1 pt-1.5">
                        <li v-for="pin in filtered.uncategorised" :key="pin.id">
                            <button
                                class="flex items-center gap-2 text-left cursor-pointer"
                                @click="selectPin(pin)"
                            >
                                <span
                                    class="inline-block w-2.5 h-2.5 rounded-full flex-none"
                                    :class="!pin.colour ? 'bg-neutral-content' : ''"
                                    :style="
                                        pin.colour
                                            ? { backgroundColor: pin.colour }
                                            : {}
                                    "
                                />
                                <span>{{ pin.name }}</span>
                            </button>
                        </li>
                    </ul>
                </li>
            </ul>

            <div v-if="canEdit && !reordering" class="flex items-center gap-2">
                <button
                    type="button"
                    class="btn2 btn-default btn-sm grow"
                    @click="$emit('add-group')"
                >
                    <i class="fa-regular fa-plus" aria-hidden="true" />
                    <span>{{ i18n.add_group }}</span>
                </button>
                <button
                    v-if="canReorderLegend"
                    type="button"
                    class="btn2 btn-default btn-sm flex-none"
                    @click="startReorder"
                >
                    <i class="fa-regular fa-bars-sort" aria-hidden="true" />
                    <span>{{ i18n.legend_reorder }}</span>
                </button>
            </div>
        </template>

        <LayersTab
            v-else
            :layers="layers"
            :can-edit="canEdit"
            :i18n="i18n"
            :layer-reorder-url="layerReorderUrl"
            :positioning-layer-id="positioningLayerId"
            @add-layer="$emit('add-layer')"
            @edit-layer="$emit('edit-layer', $event)"
            @position-layer="$emit('position-layer', $event)"
            @reordered="$emit('layers-reordered', $event)"
        />
    </aside>
</template>

<script setup>
import { computed, onMounted, reactive, ref, watch } from "vue";
import { VueDraggableNext as Draggable } from "vue-draggable-next";
import {
    buildGroupTree,
    filterGroupTree,
    flattenLegendOrder,
    sortGroups,
} from "../../maps/groupTree.js";
import LayersTab from "./LayersTab.vue";
import LegendGroupNode from "./LegendGroupNode.vue";

const props = defineProps({
    open: { type: Boolean, default: false },
    groups: { type: Array, default: () => [] },
    pins: { type: Array, default: () => [] },
    layers: { type: Array, default: () => [] },
    canEdit: { type: Boolean, default: false },
    i18n: { type: Object, required: true },
    layerReorderUrl: { type: String, default: null },
    legendReorderUrl: { type: String, default: null },
    positioningLayerId: { type: [Number, String], default: null },
});

const emit = defineEmits([
    "select",
    "close",
    "add-group",
    "edit-group",
    "add-layer",
    "edit-layer",
    "position-layer",
    "layers-reordered",
    "legend-reordered",
]);

const activeTab = ref("pins");
const query = ref("");
const reordering = ref(false);
const savingOrder = ref(false);
const reorderError = ref(null);
const draftTree = ref({ groups: [], uncategorised: [] });

const showTabs = computed(() => props.canEdit || props.layers.length > 0);
const canReorderLegend = computed(() => props.groups.length > 0 || props.pins.length > 1);

const tree = computed(() => buildGroupTree(sortGroups(props.groups), props.pins));
const filtered = computed(() => filterGroupTree(tree.value, query.value));
const openIds = reactive(new Set());

onMounted(() => {
    props.groups.forEach((group) => openIds.add(group.id));
});

watch(
    () => props.groups,
    (nextGroups, prevGroups) => {
        const prevIds = new Set((prevGroups || []).map((g) => g.id));
        nextGroups.forEach((group) => {
            if (!prevIds.has(group.id)) {
                openIds.add(group.id);
            }
        });
    },
);

function cloneGroupNode(node) {
    return {
        ...node,
        pins: node.pins.map((pin) => ({ ...pin })),
        children: node.children.map(cloneGroupNode),
    };
}

function startReorder() {
    query.value = "";
    reorderError.value = null;
    draftTree.value = {
        groups: tree.value.groups.map(cloneGroupNode),
        uncategorised: tree.value.uncategorised.map((pin) => ({ ...pin })),
    };
    reordering.value = true;
}

function cancelReorder() {
    reordering.value = false;
    reorderError.value = null;
    draftTree.value = { groups: [], uncategorised: [] };
}

async function saveReorder() {
    if (!props.legendReorderUrl) {
        return;
    }

    savingOrder.value = true;
    reorderError.value = null;

    try {
        const payload = flattenLegendOrder(draftTree.value);
        const res = await axios.patch(props.legendReorderUrl, payload);
        emit("legend-reordered", res.data);
        reordering.value = false;
        draftTree.value = { groups: [], uncategorised: [] };
    } catch (e) {
        reorderError.value = props.i18n.legend_reorder_error;
    } finally {
        savingOrder.value = false;
    }
}

function switchTab(tab) {
    if (tab !== "pins" && reordering.value) {
        cancelReorder();
    }
    activeTab.value = tab;
}

function toggle(id) {
    if (openIds.has(id)) {
        openIds.delete(id);
    } else {
        openIds.add(id);
    }
}

function isOpen(id) {
    if (query.value && filtered.value.matchedGroupIds.has(id)) {
        return true;
    }

    return openIds.has(id);
}

const allOpen = computed(() =>
    props.groups.every((group) => openIds.has(group.id)),
);

function toggleAll() {
    if (allOpen.value) {
        openIds.clear();
    } else {
        props.groups.forEach((group) => openIds.add(group.id));
    }
}

function selectPin(pin) {
    emit("select", pin);
}
</script>
