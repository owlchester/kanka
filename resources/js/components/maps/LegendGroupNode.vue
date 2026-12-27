<template>
    <li :class="reordering ? 'rounded-xl border border-base-300 bg-base-200/40 p-2' : ''">
        <div class="group/row flex items-center gap-1.5">
            <span
                v-if="reordering"
                class="group-drag-handle cursor-grab text-neutral-content px-0.5 flex-none"
            >
                <i class="fa-solid fa-grip-vertical" aria-hidden="true" />
            </span>

            <button
                type="button"
                class="flex items-center gap-2 grow min-w-0 text-left cursor-pointer"
                @click="!reordering && toggle(group.id)"
            >
                <span
                    class="inline-block w-2.5 h-2.5 rounded-full flex-none"
                    :class="!group.colour ? 'bg-neutral-content' : ''"
                    :style="group.colour ? { backgroundColor: group.colour } : {}"
                />
                <span class="grow font-semibold truncate">{{ group.name }}</span>
                <span class="text-xs text-neutral-content flex-none">{{ totalCount }}</span>
            </button>

            <button
                v-if="canEdit && !reordering"
                type="button"
                class="btn2 btn-default btn-xs flex-none md:opacity-0 md:group-hover/row:opacity-100 md:focus:opacity-100 transition-opacity"
                v-tippy="i18n.edit_group"
                @click.stop="$emit('edit-group', group)"
            >
                <i class="fa-regular fa-pen" aria-hidden="true" />
            </button>
        </div>

        <template v-if="reordering">
            <div class="pl-3 pt-1.5 flex flex-col gap-1.5">
                <div class="relative">
                    <Draggable
                        v-model="group.pins"
                        :group="{ name: 'legend-pins' }"
                        tag="ul"
                        item-key="id"
                        handle=".pin-drag-handle"
                        class="flex flex-col gap-1 min-h-[1.75rem] rounded-lg border border-dashed border-base-300/80 p-1"
                    >
                        <li
                            v-for="pin in group.pins"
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
                        v-if="!group.pins.length"
                        class="pointer-events-none absolute inset-0 flex items-center justify-center text-xs text-neutral-content/70"
                    >
                        {{ i18n.legend_empty_drop }}
                    </p>
                </div>

                <Draggable
                    v-model="group.children"
                    :group="{ name: 'legend-groups' }"
                    tag="ul"
                    item-key="id"
                    handle=".group-drag-handle"
                    class="flex flex-col gap-1.5"
                    :class="group.children.length ? 'pt-0.5' : 'min-h-[0.25rem]'"
                >
                    <LegendGroupNode
                        v-for="child in group.children"
                        :key="child.id"
                        :group="child"
                        :is-open="isOpen"
                        :toggle="toggle"
                        :select="select"
                        :can-edit="canEdit"
                        :reordering="reordering"
                        :i18n="i18n"
                        @edit-group="$emit('edit-group', $event)"
                    />
                </Draggable>
            </div>
        </template>

        <ul v-else-if="isOpen(group.id)" class="pl-3 flex flex-col gap-1 pt-1.5">
            <li v-for="pin in group.pins" :key="pin.id">
                <button
                    class="flex items-center gap-2 text-left cursor-pointer"
                    @click="select(pin)"
                >
                    <span
                        class="inline-block w-2.5 h-2.5 rounded-full flex-none"
                        :class="!pin.colour ? 'bg-neutral-content' : ''"
                        :style="pin.colour ? { backgroundColor: pin.colour } : {}"
                    />
                    <span>{{ pin.name }}</span>
                </button>
            </li>
            <LegendGroupNode
                v-for="child in group.children"
                :key="child.id"
                :group="child"
                :is-open="isOpen"
                :toggle="toggle"
                :select="select"
                :can-edit="canEdit"
                :reordering="false"
                :i18n="i18n"
                @edit-group="$emit('edit-group', $event)"
            />
        </ul>
    </li>
</template>

<script setup>
import { computed } from "vue";
import { VueDraggableNext as Draggable } from "vue-draggable-next";

defineOptions({ name: "LegendGroupNode" });

const props = defineProps({
    group: { type: Object, required: true },
    isOpen: { type: Function, required: true },
    toggle: { type: Function, required: true },
    select: { type: Function, required: true },
    canEdit: { type: Boolean, default: false },
    reordering: { type: Boolean, default: false },
    i18n: { type: Object, required: true },
});

defineEmits(["edit-group"]);

function countPins(group) {
    return (
        group.pins.length +
        group.children.reduce((sum, child) => sum + countPins(child), 0)
    );
}

const totalCount = computed(() => countPins(props.group));
</script>
