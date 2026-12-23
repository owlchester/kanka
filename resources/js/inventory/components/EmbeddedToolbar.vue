<template>
    <div class="flex items-center justify-end gap-2">
        <!-- Sort Dropdown -->
        <div class="relative" v-click-outside="() => (sortOpen = false)">
            <button
                type="button"
                class="btn2 btn-outline btn-sm whitespace-nowrap"
                :aria-label="t('workspace.sort.label')"
                :aria-expanded="sortOpen"
                @click="sortOpen = !sortOpen; columnsOpen = false"
            >
                <i class="fa-regular fa-arrow-up-arrow-down" aria-hidden="true"></i>
                <span class="hidden sm:inline">{{ currentSortLabel }}</span>
            </button>

            <div
                v-if="sortOpen"
                class="absolute right-0 mt-1.5 z-50 w-48 rounded-xl bg-base-100 shadow-xl p-1.5 flex flex-col gap-0.5 text-sm"
            >
                <button
                    v-for="opt in sortOptions"
                    :key="opt.value"
                    type="button"
                    class="flex items-center gap-2 px-2.5 py-1.5 rounded-lg text-left hover:bg-base-200 transition-colors cursor-pointer"
                    :class="filters.sort === opt.value ? 'bg-base-200 font-medium' : ''"
                    @click="$emit('update:sort', opt.value); sortOpen = false"
                >
                    <i class="fa-regular fa-check w-4 text-xs" :class="filters.sort === opt.value ? 'opacity-100 text-primary' : 'opacity-0'" aria-hidden="true"></i>
                    <span>{{ opt.label }}</span>
                </button>
            </div>
        </div>

        <!-- Display Columns -->
        <div class="relative" v-click-outside="() => (columnsOpen = false)">
            <button
                type="button"
                class="btn2 btn-outline btn-sm whitespace-nowrap"
                v-tippy="t('workspace.columns')"
                :aria-label="t('workspace.columns')"
                :aria-expanded="columnsOpen"
                @click="columnsOpen = !columnsOpen; sortOpen = false"
            >
                <i class="fa-regular fa-sliders" aria-hidden="true"></i>
            </button>
            <div
                v-if="columnsOpen"
                class="absolute right-0 mt-1.5 z-50 w-48 rounded-xl bg-base-100 shadow-xl p-2 flex flex-col gap-1"
            >
                <label class="flex items-center gap-2 text-sm px-2 py-1.5 rounded-lg hover:bg-base-200 cursor-pointer">
                    <input type="checkbox" :checked="prefs.showQuantity" @change="$emit('toggle-pref', 'showQuantity')" />
                    <span>{{ t('fields.amount') }}</span>
                </label>
                <label class="flex items-center gap-2 text-sm px-2 py-1.5 rounded-lg hover:bg-base-200 cursor-pointer">
                    <input type="checkbox" :checked="prefs.showPrice" @change="$emit('toggle-pref', 'showPrice')" />
                    <span>{{ t('workspace.fields.price') }}</span>
                </label>
                <label class="flex items-center gap-2 text-sm px-2 py-1.5 rounded-lg hover:bg-base-200 cursor-pointer">
                    <input type="checkbox" :checked="prefs.showWeight" @change="$emit('toggle-pref', 'showWeight')" />
                    <span>{{ t('workspace.fields.weight') }}</span>
                </label>
                <label class="flex items-center gap-2 text-sm px-2 py-1.5 rounded-lg hover:bg-base-200 cursor-pointer">
                    <input type="checkbox" :checked="prefs.showSize" @change="$emit('toggle-pref', 'showSize')" />
                    <span>{{ t('workspace.fields.size') }}</span>
                </label>
                <label class="flex items-center gap-2 text-sm px-2 py-1.5 rounded-lg hover:bg-base-200 cursor-pointer">
                    <input type="checkbox" :checked="prefs.showCharges" @change="$emit('toggle-pref', 'showCharges')" />
                    <span>{{ t('workspace.fields.charges') }}</span>
                </label>
            </div>
        </div>

        <!-- Table / Cards Segmented Toggle -->
        <div class="join shrink-0">
            <button
                type="button"
                class="btn2 btn-sm join-item"
                :class="prefs.view === 'table' ? 'btn-primary' : 'btn-outline'"
                v-tippy="t('workspace.view_table')"
                :aria-label="t('workspace.view_table')"
                @click="$emit('set-view', 'table')"
            >
                <i class="fa-regular fa-table-list" aria-hidden="true"></i>
            </button>
            <button
                type="button"
                class="btn2 btn-sm join-item"
                :class="prefs.view === 'grid' ? 'btn-primary' : 'btn-outline'"
                v-tippy="t('workspace.view_grid')"
                :aria-label="t('workspace.view_grid')"
                @click="$emit('set-view', 'grid')"
            >
                <i class="fa-regular fa-grid-2" aria-hidden="true"></i>
            </button>
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    filters: { type: Object, required: true },
    prefs: { type: Object, required: true },
    t: { type: Function, required: true },
});

defineEmits(['update:sort', 'toggle-pref', 'set-view']);

const sortOpen = ref(false);
const columnsOpen = ref(false);

const sortOptions = computed(() => [
    { value: 'manual', label: props.t('workspace.sort.manual') },
    { value: 'name', label: props.t('workspace.sort.name') },
    { value: 'amount', label: props.t('workspace.sort.amount') },
    { value: 'price', label: props.t('workspace.sort.price') },
    { value: 'weight', label: props.t('workspace.sort.weight') },
]);

const currentSortLabel = computed(() => {
    const found = sortOptions.value.find((o) => o.value === props.filters.sort);
    return found ? found.label : props.t('workspace.sort.manual');
});
</script>
