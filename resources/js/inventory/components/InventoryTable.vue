<template>
    <div class="overflow-x-auto">
        <table class="table table-sm w-full mb-0">
            <thead>
                <tr class="text-xs uppercase tracking-wide text-neutral-content">
                    <th v-if="canDrag" class="w-6"></th>
                    <th v-if="selectable" class="w-8">
                        <input
                            type="checkbox"
                            :checked="allSelected"
                            @change="$emit('toggle-select-all')"
                            :aria-label="t('workspace.select_all')"
                        />
                    </th>
                    <th class="w-10"></th>
                    <th>{{ t('fields.name') }}</th>
                    <th v-if="prefs.showQuantity" class="w-32 text-center">{{ t('fields.qty') }}</th>
                    <th v-if="showCharges" class="w-28 text-center">{{ t('workspace.fields.charges') }}</th>
                    <th v-if="prefs.showPrice" class="w-28">{{ t('workspace.fields.price') }}</th>
                    <th v-if="prefs.showWeight" class="w-28">{{ t('workspace.fields.weight') }}</th>
                    <th v-if="prefs.showSize" class="w-24">{{ t('workspace.fields.size') }}</th>
                    <th class="w-16 text-center">{{ t('fields.is_equipped') }}</th>
                    <th v-if="isAuthenticated" class="w-10 text-center">
                        <i class="fa-regular fa-eye" aria-hidden="true"></i>
                    </th>
                    <th v-if="canManage" class="w-20 text-right"></th>
                </tr>
            </thead>
            <Draggable
                tag="tbody"
                :list="localItems"
                group="inventory-items"
                handle=".inventory-drag-handle"
                item-key="id"
                :disabled="!canDrag"
                :class="localItems.length === 0 ? 'block min-h-10' : ''"
                @change="onDragChange"
            >
                <tr
                    v-for="item in localItems"
                    :key="item.id"
                    class="hover:bg-base-200/50 transition-colors cursor-pointer"
                    :class="selectedIds.includes(item.id) ? 'bg-primary/10' : ''"
                    @click="$emit('inspect', item)"
                >
                    <td v-if="canDrag" class="w-6 text-neutral-content" @click.stop>
                        <span class="inventory-drag-handle cursor-grab active:cursor-grabbing px-1">
                            <i class="fa-regular fa-grip-vertical text-xs" aria-hidden="true"></i>
                        </span>
                    </td>
                    <td v-if="selectable" class="w-8" @click.stop>
                        <input
                            type="checkbox"
                            :checked="selectedIds.includes(item.id)"
                            @change="$emit('toggle-select', item.id)"
                            :aria-label="item.display_name"
                        />
                    </td>
                    <td class="w-10">
                        <InventoryArt :item="item" thumbnail class="size-8 rounded-lg text-lg" />
                    </td>
                    <td class="min-w-[180px]">
                        <div class="flex flex-col gap-0.5">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <a
                                    v-if="item.item"
                                    :href="item.item.url"
                                    class="font-medium text-link hover:underline"
                                    data-toggle="tooltip-ajax"
                                    :data-id="item.item.entity_id"
                                    :data-url="item.item.tooltip_url"
                                    @click.stop
                                >
                                    {{ item.display_name }}
                                </a>
                                <span v-else class="font-medium">{{ item.display_name }}</span>

                                <span
                                    v-if="!item.item"
                                    class="text-[10px] px-1.5 py-0.2 rounded bg-base-200 text-neutral-content"
                                >
                                    {{ t('workspace.quick_add.custom_badge') }}
                                </span>

                                <a
                                    v-for="tag in (item.item?.tags || [])"
                                    :key="tag.id"
                                    :href="tag.url"
                                    :class="'tag rounded-full text-[10px] badge ' + (tag.colour || '')"
                                    :style="tag.colour_style || ''"
                                    @click.stop
                                >
                                    {{ tag.shortname }}
                                </a>
                            </div>
                            <span v-if="item.description" class="text-xs text-neutral-content line-clamp-1">
                                {{ item.description }}
                            </span>
                        </div>
                    </td>

                    <!-- Quantity -->
                    <td v-if="prefs.showQuantity" class="text-center" @click.stop>
                        <div v-if="canManage" class="join inline-flex items-center">
                            <button
                                type="button"
                                class="btn2 btn-outline btn-xs join-item min-h-9 min-w-9 sm:min-h-6 sm:min-w-6"
                                :disabled="item.amount <= 0"
                                @click="$emit('step-amount', item, -1)"
                                :aria-label="t('workspace.use_one', { name: item.display_name })"
                                v-tippy="t('workspace.use_one', { name: item.display_name })"
                            >
                                −
                            </button>
                            <input
                                type="number"
                                min="0"
                                max="1000000000"
                                :value="item.amount"
                                :aria-label="t('fields.amount')"
                                class="w-14 text-center py-0.5! px-1! min-h-9! h-9! sm:min-h-6! sm:h-6! sm:text-xs rounded-none! join-item"
                                @change="onAmountChange(item, $event)"
                            />
                            <button
                                type="button"
                                class="btn2 btn-outline btn-xs join-item min-h-9 min-w-9 sm:min-h-6 sm:min-w-6"
                                @click="$emit('step-amount', item, 1)"
                                :aria-label="t('workspace.increase', { name: item.display_name })"
                            >
                                +
                            </button>
                        </div>
                        <span v-else class="font-medium text-sm">×{{ item.amount }}</span>
                    </td>

                    <!-- Charges -->
                    <td v-if="showCharges" class="text-center text-xs" @click.stop>
                        <div v-if="item.charges && canManage && canStepCharges(item.charges)" class="join inline-flex items-center">
                            <button
                                type="button"
                                class="btn2 btn-outline btn-xs join-item min-h-9 min-w-9 sm:min-h-6 sm:min-w-6"
                                :aria-label="t('workspace.charges_decrease', { name: item.display_name })"
                                @click="$emit('step-charges', item, -1)"
                            >
                                −
                            </button>
                            <span class="px-2 text-xs font-medium join-item"><ChargeMeter :charges="item.charges" /></span>
                            <button
                                type="button"
                                class="btn2 btn-outline btn-xs join-item min-h-9 min-w-9 sm:min-h-6 sm:min-w-6"
                                :aria-label="t('workspace.charges_increase', { name: item.display_name })"
                                @click="$emit('step-charges', item, 1)"
                            >
                                +
                            </button>
                        </div>
                        <ChargeMeter v-else-if="item.charges" :charges="item.charges" />
                        <span v-else class="text-neutral-content/40">—</span>
                    </td>

                    <!-- Price -->
                    <td v-if="prefs.showPrice" class="text-xs">
                        <span v-if="item.effective_price">{{ item.effective_price }}</span>
                        <span v-else class="text-neutral-content/40">—</span>
                    </td>

                    <!-- Weight -->
                    <td v-if="prefs.showWeight" class="text-xs">
                        <span v-if="item.effective_weight">{{ item.effective_weight }}</span>
                        <span v-else class="text-neutral-content/40">—</span>
                    </td>

                    <!-- Size -->
                    <td v-if="prefs.showSize" class="text-xs">
                        <span v-if="item.effective_size">{{ item.effective_size }}</span>
                        <span v-else class="text-neutral-content/40">—</span>
                    </td>

                    <!-- Equipped -->
                    <td class="text-center" @click.stop>
                        <button
                            v-if="canManage"
                            type="button"
                            class="btn2 btn-ghost btn-xs min-h-9 min-w-9 sm:min-h-6 sm:min-w-6"
                            :class="item.is_equipped ? 'text-primary' : 'text-neutral-content/40'"
                            :aria-label="t('workspace.equip', { name: item.display_name })"
                            :aria-pressed="item.is_equipped"
                            v-tippy="t('fields.is_equipped')"
                            @click="$emit('toggle-equipped', item)"
                        >
                            <i class="fa-regular fa-backpack" aria-hidden="true"></i>
                        </button>
                        <i
                            v-else-if="item.is_equipped"
                            class="fa-regular fa-backpack text-primary"
                            v-tippy="t('tooltips.equipped')"
                            aria-hidden="true"
                        ></i>
                    </td>

                    <!-- Visibility -->
                    <td v-if="isAuthenticated" class="text-center">
                        <i
                            v-if="item.visibility?.icon?.class"
                            :class="item.visibility.icon.class + (item.visibility.is_all ? ' text-neutral-content/40' : ' text-base-content')"
                            v-tippy="item.visibility.label"
                            aria-hidden="true"
                        ></i>
                    </td>

                    <!-- Quick Actions -->
                    <td v-if="canManage" class="text-right" @click.stop>
                        <div class="inline-flex items-center gap-1">
                            <button
                                type="button"
                                class="btn2 btn-outline btn-xs min-h-9 min-w-9 sm:min-h-6 sm:min-w-6"
                                :aria-label="t('workspace.inspector.transfer')"
                                v-tippy="t('workspace.inspector.transfer')"
                                @click="$emit('transfer', item)"
                            >
                                <i class="fa-regular fa-right-left" aria-hidden="true"></i>
                            </button>
                            <button
                                type="button"
                                class="btn2 btn-outline btn-xs min-h-9 min-w-9 sm:min-h-6 sm:min-w-6"
                                :aria-label="t('workspace.inspector.title')"
                                v-tippy="t('workspace.inspector.title')"
                                @click="$emit('inspect', item)"
                            >
                                <i class="fa-regular fa-pen" aria-hidden="true"></i>
                            </button>
                        </div>
                    </td>
                </tr>
            </Draggable>
        </table>
        <div v-if="localItems.length === 0" class="text-center text-xs text-neutral-content py-3">
            {{ t('workspace.empty.section') }}
        </div>
    </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue';
import { VueDraggableNext as Draggable } from 'vue-draggable-next';
import { parseCharges } from '../utils/metrics.js';
import InventoryArt from './InventoryArt.vue';
import ChargeMeter from './ChargeMeter.vue';

const props = defineProps({
    items: { type: Array, required: true },
    sectionKey: { type: String, required: true },
    prefs: { type: Object, required: true },
    selectedIds: { type: Array, default: () => [] },
    allSelected: { type: Boolean, default: false },
    canManage: { type: Boolean, default: false },
    selectable: { type: Boolean, default: false },
    canDrag: { type: Boolean, default: false },
    isAuthenticated: { type: Boolean, default: false },
    t: { type: Function, required: true },
});

const emit = defineEmits([
    'inspect',
    'step-amount',
    'set-amount',
    'toggle-equipped',
    'step-charges',
    'toggle-select',
    'toggle-select-all',
    'transfer',
    'reorder',
]);

const localItems = ref([...props.items]);
const showCharges = computed(() => props.prefs.showCharges && props.items.some(item => item.charges));

watch(
    () => props.items,
    (next) => {
        localItems.value = [...next];
    },
    { deep: true }
);

function canStepCharges(raw) {
    return parseCharges(raw) !== null;
}

function onAmountChange(item, event) {
    const clamped = Math.min(1_000_000_000, Math.max(0, parseInt(event.target.value, 10) || 0));
    event.target.value = String(clamped);
    emit('set-amount', item, clamped);
}

function onDragChange(event) {
    if (event.added || event.moved) {
        emit('reorder', props.sectionKey, localItems.value);
    }
}
</script>
