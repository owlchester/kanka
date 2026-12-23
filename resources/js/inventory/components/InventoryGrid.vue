<template>
    <Draggable
        :list="localItems"
        group="inventory-items"
        item-key="id"
        :disabled="!canDrag"
        :delay="200"
        :delay-on-touch-only="true"
        :touch-start-threshold="5"
        class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-3 p-3 min-h-16"
        @change="onDragChange"
    >
        <div
            v-for="item in localItems"
            :key="item.id"
            class="inventory-card relative rounded-xl bg-base-200/70 hover:bg-base-200 shadow-xs hover:shadow-md transition-all overflow-hidden flex flex-col cursor-pointer"
            :class="selectedIds.includes(item.id) ? 'ring-2 ring-primary' : ''"
            @click="$emit('inspect', item)"
        >
            <!-- Top Badges & Selection -->
            <div class="absolute top-2 left-2 right-2 z-10 flex items-center justify-between gap-1 pointer-events-none">
                <input
                    v-if="selectable"
                    type="checkbox"
                    class="rounded pointer-events-auto cursor-pointer"
                    :class="{ 'inventory-reveal': !selectedIds.length }"
                    :checked="selectedIds.includes(item.id)"
                    @click.stop
                    @change="$emit('toggle-select', item.id)"
                    :aria-label="item.display_name"
                />
                <div class="ml-auto flex items-center gap-1 pointer-events-auto">
                    <div
                        v-if="isAuthenticated && item.visibility && !item.visibility.is_all"
                        class="w-6 h-6 rounded-full bg-warning flex items-center justify-center text-xs text-warning-content shadow-xs"
                        v-tippy="item.visibility.label"
                    >
                        <i :class="item.visibility.icon?.class" aria-hidden="true"></i>
                    </div>
                    <button
                        v-if="canManage || item.is_equipped"
                        type="button"
                        class="size-9 sm:size-7 rounded-full bg-base-100/90 flex items-center justify-center text-sm shadow-xs"
                        :aria-label="t('workspace.equip', { name: item.display_name })"
                        :aria-pressed="item.is_equipped"
                        :disabled="!canManage"
                        :class="[
                            item.is_equipped ? 'text-primary ring-2 ring-primary' : 'text-neutral-content',
                            canManage ? 'cursor-pointer' : 'cursor-default'
                        ]"
                        v-tippy="t('fields.is_equipped')"
                        @click.stop="canManage && $emit('toggle-equipped', item)"
                    >
                        <i class="fa-regular fa-backpack" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <!-- Image / Placeholder -->
            <div class="aspect-square bg-base-200 flex items-center justify-center overflow-hidden relative">
                <InventoryArt :item="item" class="size-full text-4xl sm:text-5xl" />

                <!-- Quantity pill -->
                <div
                    v-if="prefs.showQuantity && (canManage || item.amount !== 1)"
                    class="absolute bottom-2 right-2 z-10 flex items-center rounded-full bg-base-100/95 px-1 text-xs font-semibold shadow-xs"
                    @click.stop
                >
                    <button
                        v-if="canManage"
                        type="button"
                        class="inventory-reveal btn2 btn-ghost btn-xs px-2! sm:px-1.5! min-h-8! min-w-8! h-8! sm:min-h-6! sm:min-w-6! sm:h-6! disabled:opacity-40"
                        :disabled="item.amount <= 0"
                        @click="$emit('step-amount', item, -1)"
                        :aria-label="t('workspace.use_one', { name: item.display_name })"
                        v-tippy="t('workspace.use_one', { name: item.display_name })"
                    >
                        −
                    </button>
                    <span class="px-1 py-1 tabular-nums">×{{ item.amount }}</span>
                    <button
                        v-if="canManage"
                        type="button"
                        class="inventory-reveal btn2 btn-ghost btn-xs px-2! sm:px-1.5! min-h-8! min-w-8! h-8! sm:min-h-6! sm:min-w-6! sm:h-6! disabled:opacity-40"
                        @click="$emit('step-amount', item, 1)"
                        :aria-label="t('workspace.increase', { name: item.display_name })"
                    >
                        +
                    </button>
                </div>
            </div>

            <!-- Card Footer -->
            <div class="p-2.5 flex flex-col gap-1 bg-base-100 grow">
                <button type="button" class="font-medium text-left text-sm leading-tight line-clamp-2 cursor-pointer" :title="item.display_name" @click.stop="$emit('inspect', item)">
                    {{ item.display_name }}
                </button>

                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-neutral-content mt-auto">
                    <span v-if="prefs.showPrice && item.effective_price" class="inline-flex items-center gap-1">
                        <i class="fa-duotone fa-coins text-accent" aria-hidden="true"></i>
                        {{ item.effective_price }}
                    </span>
                    <span v-if="prefs.showWeight && item.effective_weight" class="inline-flex items-center gap-1">
                        <i class="fa-duotone fa-weight-hanging text-accent" aria-hidden="true"></i>
                        {{ item.effective_weight }}
                    </span>
                    <span v-if="prefs.showSize && item.effective_size" class="inline-flex items-center gap-1">
                        <i class="fa-duotone fa-up-right-and-down-left-from-center text-accent" aria-hidden="true"></i>
                        {{ item.effective_size }}
                    </span>
                    <ChargeMeter v-if="prefs.showCharges && item.charges" :charges="item.charges" />
                </div>
            </div>
        </div>
    </Draggable>
</template>

<script setup>
import { ref, watch } from 'vue';
import InventoryArt from './InventoryArt.vue';
import ChargeMeter from './ChargeMeter.vue';
import { VueDraggableNext as Draggable } from 'vue-draggable-next';

const props = defineProps({
    items: { type: Array, required: true },
    sectionKey: { type: String, required: true },
    prefs: { type: Object, required: true },
    selectedIds: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
    selectable: { type: Boolean, default: false },
    canDrag: { type: Boolean, default: false },
    isAuthenticated: { type: Boolean, default: false },
    t: { type: Function, required: true },
});

const emit = defineEmits([
    'inspect',
    'step-amount',
    'toggle-equipped',
    'toggle-select',
    'reorder',
]);

const localItems = ref([...props.items]);

watch(
    () => props.items,
    (next) => {
        localItems.value = [...next];
    },
    { deep: true }
);

function onDragChange(event) {
    if (event.added || event.moved) {
        emit('reorder', props.sectionKey, localItems.value);
    }
}
</script>

<style scoped>
/* Keep controls in the tab order and always available on touch screens without shifting pill width. */
@media (min-width: 48rem) and (hover: hover) and (pointer: fine) {
    .inventory-card:not(:hover):not(:has(:focus-visible)) .inventory-reveal {
        opacity: 0;
        pointer-events: none;
    }
}
</style>
