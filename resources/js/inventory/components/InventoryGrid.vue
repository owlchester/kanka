<template>
    <Draggable
        :list="localItems"
        group="inventory-items"
        item-key="id"
        :disabled="!canDrag"
        class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-6 gap-3 p-3 min-h-16"
        @change="onDragChange"
    >
        <div
            v-for="item in localItems"
            :key="item.id"
            class="group relative rounded-xl bg-base-200/70 hover:bg-base-200 shadow-xs hover:shadow-md transition-all overflow-hidden flex flex-col cursor-pointer"
            :class="selectedIds.includes(item.id) ? 'ring-2 ring-primary' : ''"
            @click="$emit('inspect', item)"
        >
            <!-- Top Badges & Selection -->
            <div class="absolute top-2 left-2 right-2 z-10 flex items-center justify-between gap-1 pointer-events-none">
                <div class="flex items-center gap-1 pointer-events-auto">
                    <input
                        v-if="selectable"
                        type="checkbox"
                        class="rounded opacity-80 group-hover:opacity-100"
                        :class="selectedIds.includes(item.id) ? 'opacity-100' : ''"
                        :checked="selectedIds.includes(item.id)"
                        @click.stop
                        @change="$emit('toggle-select', item.id)"
                        :aria-label="item.display_name"
                    />
                    <button
                        v-if="canManage || item.is_equipped"
                        type="button"
                        class="w-6 h-6 rounded-full bg-base-100/90 flex items-center justify-center text-xs shadow-xs"
                        :class="[
                            item.is_equipped ? 'text-primary' : 'text-neutral-content/40 opacity-0 group-hover:opacity-100',
                            canManage ? 'cursor-pointer' : 'cursor-default'
                        ]"
                        v-tippy="t('fields.is_equipped')"
                        @click.stop="canManage && $emit('toggle-equipped', item)"
                    >
                        <i class="fa-regular fa-backpack" aria-hidden="true"></i>
                    </button>
                </div>

                <div
                    v-if="isAuthenticated && item.visibility && !item.visibility.is_all"
                    class="w-6 h-6 rounded-full bg-base-100/90 flex items-center justify-center text-xs text-warning shadow-xs"
                    v-tippy="item.visibility.label"
                >
                    <i :class="item.visibility.icon?.class" aria-hidden="true"></i>
                </div>
            </div>

            <!-- Image / Placeholder -->
            <div class="aspect-square bg-base-200 flex items-center justify-center overflow-hidden relative">
                <img
                    v-if="item.image_url"
                    :src="item.image_url"
                    :alt="item.display_name"
                    loading="lazy"
                    class="w-full h-full object-cover"
                />
                <i v-else class="fa-regular fa-treasure-chest text-3xl text-neutral-content/40" aria-hidden="true"></i>

                <!-- Quantity pill -->
                <div
                    v-if="prefs.showQuantity && (canManage || item.amount > 1)"
                    class="absolute bottom-2 right-2 z-10 flex items-center gap-1 rounded-full bg-base-100/95 px-2 py-0.5 text-xs font-semibold shadow-xs"
                    @click.stop
                >
                    <button
                        v-if="canManage"
                        type="button"
                        class="hover:text-primary px-0.5 cursor-pointer"
                        :disabled="item.amount <= 0"
                        @click="$emit('step-amount', item, -1)"
                        aria-label="Decrease"
                    >
                        −
                    </button>
                    <span>×{{ item.amount }}</span>
                    <button
                        v-if="canManage"
                        type="button"
                        class="hover:text-primary px-0.5 cursor-pointer"
                        @click="$emit('step-amount', item, 1)"
                        aria-label="Increase"
                    >
                        +
                    </button>
                </div>
            </div>

            <!-- Card Footer -->
            <div class="p-2.5 flex flex-col gap-1 bg-base-100 grow">
                <div class="font-medium text-sm leading-tight line-clamp-2" :title="item.display_name">
                    {{ item.display_name }}
                </div>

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
                    <span v-if="prefs.showCharges && item.charges" class="inline-flex items-center gap-1">
                        <i class="fa-regular fa-bolt text-accent" aria-hidden="true"></i>
                        {{ item.charges }}
                    </span>
                </div>
            </div>
        </div>
    </Draggable>
</template>

<script setup>
import { ref, watch } from 'vue';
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
