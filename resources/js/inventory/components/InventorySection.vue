<template>
    <div class="bg-base-100 rounded-xl shadow-xs overflow-hidden">
        <!-- Section Header -->
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
            <div class="flex items-center gap-2 min-w-0 flex-1">
                <button
                    type="button"
                    class="flex items-center gap-2 min-w-0 text-left cursor-pointer"
                    @click="$emit('toggle-collapse', section.key)"
                >
                    <i
                        class="fa-regular fa-chevron-up text-xs text-neutral-content transition-transform duration-150"
                        :class="collapsed ? 'rotate-180' : ''"
                        aria-hidden="true"
                    ></i>
                    <span v-if="!renaming" class="text-base font-semibold truncate">
                        {{ section.label }}
                    </span>
                </button>

                <form v-if="renaming" class="flex items-center gap-1.5" @submit.prevent="submitRename">
                    <input
                        ref="renameInput"
                        v-model="renameValue"
                        type="text"
                        maxlength="191"
                        class="w-48"
                    />
                    <button type="submit" class="btn2 btn-primary btn-xs">
                        <i class="fa-solid fa-check" aria-hidden="true"></i>
                    </button>
                    <button type="button" class="btn2 btn-outline btn-xs" @click="renaming = false">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </form>

                <span class="rounded-full bg-base-200 px-2 py-0.5 text-xs text-neutral-content font-medium">
                    {{ section.items.length }}
                </span>

                <span
                    v-if="section.weightSummary?.formatted"
                    class="hidden sm:inline-flex items-center gap-1 text-xs text-neutral-content"
                >
                    <i class="fa-duotone fa-weight-hanging text-accent" aria-hidden="true"></i>
                    {{ section.weightSummary.formatted }}
                </span>

                <span
                    v-if="section.priceSummary?.formatted"
                    class="hidden sm:inline-flex items-center gap-1 text-xs text-neutral-content"
                >
                    <i class="fa-duotone fa-coins text-accent" aria-hidden="true"></i>
                    {{ section.priceSummary.formatted }}
                </span>
            </div>

            <div v-if="canManage && !embedded" class="flex items-center gap-1">
                <button
                    type="button"
                    class="btn2 btn-outline btn-xs"
                    v-tippy="t('workspace.add_to_section')"
                    @click="$emit('add-to-section', section.key)"
                >
                    <i class="fa-regular fa-plus" aria-hidden="true"></i>
                </button>

                <div class="relative" v-click-outside="() => (menuOpen = false)">
                    <button type="button" class="btn2 btn-ghost btn-xs" @click="menuOpen = !menuOpen" aria-label="Section actions">
                        <i class="fa-regular fa-ellipsis-vertical" aria-hidden="true"></i>
                    </button>
                    <div
                        v-if="menuOpen"
                        class="absolute right-0 mt-1 z-40 w-44 rounded-xl bg-base-100 shadow-xl p-1.5 flex flex-col gap-0.5"
                    >
                        <button
                            type="button"
                            class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs hover:bg-base-200 flex items-center gap-2 cursor-pointer"
                            @click="startRename"
                        >
                            <i class="fa-regular fa-pen w-3.5 text-center" aria-hidden="true"></i>
                            <span>{{ t('workspace.rename_section') }}</span>
                        </button>
                        <button
                            type="button"
                            class="w-full text-left px-2.5 py-1.5 rounded-lg text-xs hover:bg-base-200 text-error-content flex items-center gap-2 cursor-pointer"
                            @click="confirmDeleteSection"
                        >
                            <i class="fa-regular fa-trash w-3.5 text-center" aria-hidden="true"></i>
                            <span>{{ t('workspace.delete_section') }}</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section Body -->
        <div v-show="!collapsed">
            <InventoryTable
                v-if="prefs.view === 'table'"
                :items="section.items"
                :section-key="section.key"
                :prefs="prefs"
                :selected-ids="selectedIds"
                :all-selected="allSelected"
                :can-manage="canManage"
                :selectable="selectable"
                :can-drag="canDrag"
                :is-authenticated="isAuthenticated"
                :t="t"
                @inspect="$emit('inspect', $event)"
                @step-amount="(item, delta) => $emit('step-amount', item, delta)"
                @set-amount="(item, val) => $emit('set-amount', item, val)"
                @toggle-equipped="$emit('toggle-equipped', $event)"
                @step-charges="(item, delta) => $emit('step-charges', item, delta)"
                @toggle-select="$emit('toggle-select', $event)"
                @toggle-select-all="$emit('toggle-select-all', section.items)"
                @transfer="$emit('transfer', $event)"
                @reorder="(key, ordered) => $emit('reorder', key, ordered)"
            />

            <InventoryGrid
                v-else
                :items="section.items"
                :section-key="section.key"
                :prefs="prefs"
                :selected-ids="selectedIds"
                :can-manage="canManage"
                :selectable="selectable"
                :can-drag="canDrag"
                :is-authenticated="isAuthenticated"
                :t="t"
                @inspect="$emit('inspect', $event)"
                @step-amount="(item, delta) => $emit('step-amount', item, delta)"
                @toggle-equipped="$emit('toggle-equipped', $event)"
                @toggle-select="$emit('toggle-select', $event)"
                @reorder="(key, ordered) => $emit('reorder', key, ordered)"
            />
        </div>
    </div>
</template>

<script setup>
import { computed, nextTick, ref } from 'vue';
import InventoryTable from './InventoryTable.vue';
import InventoryGrid from './InventoryGrid.vue';

const props = defineProps({
    section: { type: Object, required: true },
    collapsed: { type: Boolean, default: false },
    prefs: { type: Object, required: true },
    selectedIds: { type: Array, default: () => [] },
    canManage: { type: Boolean, default: false },
    selectable: { type: Boolean, default: false },
    embedded: { type: Boolean, default: false },
    canDrag: { type: Boolean, default: false },
    isAuthenticated: { type: Boolean, default: false },
    t: { type: Function, required: true },
});

const emit = defineEmits([
    'toggle-collapse',
    'add-to-section',
    'rename-section',
    'delete-section',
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

const menuOpen = ref(false);
const renaming = ref(false);
const renameValue = ref('');
const renameInput = ref(null);

const allSelected = computed(() => {
    return (
        props.section.items.length > 0 &&
        props.section.items.every((item) => props.selectedIds.includes(item.id))
    );
});

async function startRename() {
    menuOpen.value = false;
    renameValue.value = props.section.key;
    renaming.value = true;
    await nextTick();
    renameInput.value?.focus();
}

function submitRename() {
    renaming.value = false;
    const next = renameValue.value.trim();
    if (next !== props.section.key) {
        emit('rename-section', props.section.key, next);
    }
}

function confirmDeleteSection() {
    menuOpen.value = false;
    if (
        props.section.items.length === 0 ||
        window.confirm(props.t('workspace.delete_section_confirm', { section: props.section.label }))
    ) {
        emit('delete-section', props.section.key);
    }
}
</script>
