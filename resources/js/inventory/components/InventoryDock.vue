<template>
    <Teleport to="body">
        <div
            ref="dockRootRef"
            class="fixed text-base-content bottom-[calc(var(--mobile-navigation-height,0px)+0.5rem)] md:bottom-[var(--sidebar-inset,1rem)] left-1/2 -translate-x-1/2 z-820 flex w-[calc(100%-1rem)] max-w-[calc(100%-1rem)] flex-col items-center gap-2 pointer-events-none sm:w-max"
        >
            <!-- MODE A: Bulk Selection Mode -->
            <template v-if="selectedCount > 0 && canManage">
                <!-- Upward Move Popover -->
                <form
                    v-if="moveOpen"
                    :id="`dock-move-${entityId}`"
                    class="pointer-events-auto w-72 max-w-full bg-base-100 rounded-2xl shadow-2xl p-3.5 flex flex-col gap-2.5"
                    @submit.prevent="submitBulkMove"
                >
                    <label :for="`dock-move-target-${entityId}`" class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                        {{ t('workspace.bulk.move') }}
                    </label>
                    <input
                        :id="`dock-move-target-${entityId}`"
                        ref="moveInput"
                        v-model="moveTarget"
                        type="text"
                        maxlength="191"
                        class="w-full"
                        :placeholder="t('workspace.quick_add.position')"
                    />
                    <div v-if="positions.length > 0" class="flex flex-wrap gap-1 max-h-28 overflow-y-auto">
                        <button
                            v-for="pos in positions"
                            :key="pos"
                            type="button"
                            class="btn2 btn-outline btn-xs"
                            @click="moveTarget = pos"
                        >
                            {{ pos }}
                        </button>
                    </div>
                    <div class="flex justify-end gap-1.5">
                        <button type="button" class="btn2 btn-outline btn-xs" @click="closeAllPopovers(true)">{{ t('workspace.dock.close') }}</button>
                        <button type="submit" class="btn2 btn-primary btn-xs">{{ t('workspace.bulk.move') }}</button>
                    </div>
                </form>

                <!-- Upward More Popover (Equip / Unequip / Visibility) -->
                <div
                    v-if="moreOpen"
                    :id="`dock-more-${entityId}`"
                    class="pointer-events-auto w-60 max-w-full bg-base-100 rounded-2xl shadow-2xl p-2 flex flex-col gap-1 text-sm"
                >
                    <button
                        ref="moreFirstControl"
                        type="button"
                        class="btn2 btn-ghost btn-sm justify-start w-full"
                        @click="closeAllPopovers(true); $emit('bulk-equip')"
                    >
                        <i class="fa-regular fa-backpack w-4 text-center" aria-hidden="true"></i>
                        <span>{{ t('workspace.bulk.equip') }}</span>
                    </button>
                    <button
                        type="button"
                        class="btn2 btn-ghost btn-sm justify-start w-full"
                        @click="closeAllPopovers(true); $emit('bulk-unequip')"
                    >
                        <i class="fa-regular fa-box-open w-4 text-center" aria-hidden="true"></i>
                        <span>{{ t('workspace.bulk.unequip') }}</span>
                    </button>

                    <div v-if="visibilities.length > 0" class="pt-1 mt-1 flex flex-col gap-1 px-2 pb-1">
                        <label :for="`dock-bulk-visibility-${entityId}`" class="text-[11px] font-semibold uppercase tracking-wide text-neutral-content">
                            {{ t('workspace.bulk.visibility') }}
                        </label>
                        <select
                            :id="`dock-bulk-visibility-${entityId}`"
                            class="w-full"
                            @change="onBulkVisibilityChange"
                        >
                            <option value="">{{ t('workspace.bulk.visibility') }}…</option>
                            <option v-for="v in visibilities" :key="v.value" :value="v.value">{{ v.label }}</option>
                        </select>
                    </div>
                </div>

                <!-- Upward Bulk Delete Confirmation Popover -->
                <div
                    v-if="deleteOpen"
                    :id="`dock-delete-${entityId}`"
                    role="alertdialog"
                    class="pointer-events-auto w-72 max-w-full bg-base-100 rounded-2xl shadow-2xl p-3.5 flex flex-col gap-3 text-sm"
                >
                    <p class="rounded-lg bg-error/10 p-2.5 text-sm">
                        {{ t('workspace.bulk.delete_confirm', { count: selectedCount }) }}
                    </p>
                    <div class="flex justify-end gap-1.5">
                        <button
                            ref="deleteCancelBtn"
                            type="button"
                            class="btn2 btn-outline btn-xs"
                            :disabled="deletingBulk"
                            @click="closeAllPopovers(true)"
                        >
                            {{ t('workspace.inspector.cancel') }}
                        </button>
                        <button
                            type="button"
                            class="btn2 btn-error btn-xs"
                            :disabled="deletingBulk"
                            @click="executeBulkDelete"
                        >
                            <i v-if="deletingBulk" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                            <span>{{ t('workspace.bulk.delete') }}</span>
                        </button>
                    </div>
                </div>

                <!-- Bulk Dock Pill -->
                <div class="pointer-events-auto bg-base-100 rounded-2xl shadow-2xl px-2 sm:px-3 py-2 flex items-center gap-1.5 flex-wrap justify-center">
                    <span class="rounded-full bg-primary text-primary-content px-2.5 py-0.5 text-xs font-semibold tabular-nums">
                        {{ t('workspace.bulk.selected', { count: selectedCount }) }}
                    </span>

                    <button type="button" class="btn2 btn-outline btn-sm" @click="closeAllPopovers(); $emit('bulk-transfer')">
                        <i class="fa-regular fa-right-left" aria-hidden="true"></i>
                        <span>{{ t('workspace.bulk.transfer') }}</span>
                    </button>

                    <button
                        type="button"
                        class="btn2 btn-sm"
                        :class="moveOpen ? 'btn-primary' : 'btn-outline'"
                        :aria-expanded="moveOpen"
                        :aria-controls="moveOpen ? `dock-move-${entityId}` : undefined"
                        @click="togglePopover('move', $event.currentTarget)"
                    >
                        <i class="fa-regular fa-folder-arrow-up" aria-hidden="true"></i>
                        <span>{{ t('workspace.bulk.move') }}</span>
                    </button>

                    <button
                        type="button"
                        class="btn2 btn-sm"
                        :class="moreOpen ? 'btn-primary' : 'btn-outline'"
                        :aria-label="t('workspace.dock.actions')"
                        :aria-expanded="moreOpen"
                        :aria-controls="moreOpen ? `dock-more-${entityId}` : undefined"
                        @click="togglePopover('more', $event.currentTarget)"
                    >
                        <i class="fa-regular fa-ellipsis" aria-hidden="true"></i>
                    </button>

                    <button
                        type="button"
                        class="btn2 btn-sm"
                        :class="deleteOpen ? 'btn-error' : 'btn-outline btn-error'"
                        v-tippy="t('workspace.bulk.delete')"
                        :aria-label="t('workspace.bulk.delete')"
                        :aria-expanded="deleteOpen"
                        :aria-controls="deleteOpen ? `dock-delete-${entityId}` : undefined"
                        @click="togglePopover('delete', $event.currentTarget)"
                    >
                        <i class="fa-regular fa-trash" aria-hidden="true"></i>
                    </button>

                    <button
                        type="button"
                        class="btn2 btn-outline btn-sm"
                        v-tippy="t('workspace.bulk.clear')"
                        :aria-label="t('workspace.bulk.clear')"
                        @click="$emit('clear-selection')"
                    >
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
            </template>

            <!-- MODE B: Default Dock Mode -->
            <template v-else>
                <!-- Upward View, Sort & Filters Popover -->
                <div
                    v-if="controlsOpen"
                    :id="`dock-controls-${entityId}`"
                    class="pointer-events-auto w-[min(92vw,22rem)] bg-base-100 rounded-2xl shadow-2xl p-4 flex flex-col gap-3 text-sm max-h-[65dvh] overflow-y-auto"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                            {{ t('workspace.filters') }} & {{ t('workspace.sort.label') }}
                        </span>
                        <button
                            v-if="activeFilterCount > 0"
                            type="button"
                            class="btn2 btn-ghost btn-xs"
                            @click="$emit('reset-filters')"
                        >
                            {{ t('workspace.reset_filters') }}
                        </button>
                    </div>

                    <!-- Sort -->
                    <div class="flex flex-col gap-1">
                        <label :for="`dock-sort-${entityId}`" class="text-xs font-semibold text-neutral-content">{{ t('workspace.sort.label') }}</label>
                        <select
                            :id="`dock-sort-${entityId}`"
                            ref="sortSelect"
                            class="w-full"
                            :value="filters.sort"
                            @change="$emit('update:sort', $event.target.value)"
                        >
                            <option value="manual">{{ t('workspace.sort.manual') }}</option>
                            <option value="name">{{ t('workspace.sort.name') }}</option>
                            <option value="amount">{{ t('workspace.sort.amount') }}</option>
                            <option value="price">{{ t('workspace.sort.price') }}</option>
                            <option value="weight">{{ t('workspace.sort.weight') }}</option>
                        </select>
                    </div>

                    <!-- Filters -->
                    <div class="grid grid-cols-2 gap-2">
                        <div class="flex flex-col gap-1">
                            <label :for="`dock-equipped-${entityId}`" class="text-xs font-semibold text-neutral-content">{{ t('fields.is_equipped') }}</label>
                            <select
                                :id="`dock-equipped-${entityId}`"
                                class="w-full"
                                :value="filters.equipped"
                                @change="$emit('update:equipped', $event.target.value)"
                            >
                                <option value="all">{{ t('workspace.filter_equipped.all') }}</option>
                                <option value="equipped">{{ t('workspace.filter_equipped.equipped') }}</option>
                                <option value="unequipped">{{ t('workspace.filter_equipped.unequipped') }}</option>
                            </select>
                        </div>

                        <div class="flex flex-col gap-1">
                            <label :for="`dock-source-${entityId}`" class="text-xs font-semibold text-neutral-content">{{ t('workspace.fields.linked_object') }}</label>
                            <select
                                :id="`dock-source-${entityId}`"
                                class="w-full"
                                :value="filters.source"
                                @change="$emit('update:source', $event.target.value)"
                            >
                                <option value="all">{{ t('workspace.filter_source.all') }}</option>
                                <option value="linked">{{ t('workspace.filter_source.linked') }}</option>
                                <option value="custom">{{ t('workspace.filter_source.custom') }}</option>
                            </select>
                        </div>

                        <div v-if="visibilities.length > 0" class="flex flex-col gap-1">
                            <label :for="`dock-visibility-${entityId}`" class="text-xs font-semibold text-neutral-content">{{ t('workspace.bulk.visibility') }}</label>
                            <select
                                :id="`dock-visibility-${entityId}`"
                                class="w-full"
                                :value="filters.visibility"
                                @change="$emit('update:visibility', $event.target.value)"
                            >
                                <option value="all">{{ t('workspace.filter_visibility') }}</option>
                                <option v-for="v in visibilities" :key="v.value" :value="String(v.value)">{{ v.label }}</option>
                            </select>
                        </div>

                        <div v-if="availableTags.length > 0" class="flex flex-col gap-1">
                            <label :for="`dock-tag-${entityId}`" class="text-xs font-semibold text-neutral-content">{{ t('workspace.filter_tag') }}</label>
                            <select
                                :id="`dock-tag-${entityId}`"
                                class="w-full"
                                :value="filters.tagId"
                                @change="$emit('update:tagId', $event.target.value)"
                            >
                                <option value="all">{{ t('workspace.filter_tag') }}</option>
                                <option v-for="tag in availableTags" :key="tag.id" :value="String(tag.id)">{{ tag.name }}</option>
                            </select>
                        </div>
                    </div>

                    <!-- Display Columns -->
                    <div class="flex flex-col gap-1.5 pt-1">
                        <span class="text-xs font-semibold text-neutral-content">{{ t('workspace.columns') }}</span>
                        <div class="flex flex-wrap gap-3">
                            <label class="inline-flex items-center gap-1.5 text-xs cursor-pointer">
                                <input type="checkbox" :checked="prefs.showQuantity" @change="$emit('toggle-pref', 'showQuantity')" />
                                <span>{{ t('fields.amount') }}</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 text-xs cursor-pointer">
                                <input type="checkbox" :checked="prefs.showPrice" @change="$emit('toggle-pref', 'showPrice')" />
                                <span>{{ t('workspace.fields.price') }}</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 text-xs cursor-pointer">
                                <input type="checkbox" :checked="prefs.showWeight" @change="$emit('toggle-pref', 'showWeight')" />
                                <span>{{ t('workspace.fields.weight') }}</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 text-xs cursor-pointer">
                                <input type="checkbox" :checked="prefs.showSize" @change="$emit('toggle-pref', 'showSize')" />
                                <span>{{ t('workspace.fields.size') }}</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 text-xs cursor-pointer">
                                <input type="checkbox" :checked="prefs.showCharges" @change="$emit('toggle-pref', 'showCharges')" />
                                <span>{{ t('workspace.fields.charges') }}</span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Upward Add Popover -->
                <div
                    v-if="addOpen && canManage"
                    :id="`dock-add-${entityId}`"
                    class="pointer-events-auto w-[min(92vw,42rem)] bg-base-100 rounded-2xl shadow-2xl p-4 flex flex-col gap-3 max-h-[65dvh] overflow-y-auto"
                >
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                            {{ t('create.title') }}
                        </span>
                        <button type="button" class="btn2 btn-ghost btn-xs" :aria-label="t('workspace.dock.close')" @click="closeAllPopovers(true)">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </div>

                    <form class="flex flex-col gap-2.5" @submit.prevent="submitQuickAdd">
                        <!-- Name / Object Search -->
                        <div class="flex flex-col gap-1.5">
                            <input
                                ref="addNameInput"
                                v-model="addQuery"
                                type="text"
                                maxlength="191"
                                class="w-full"
                                :placeholder="t('workspace.quick_add.placeholder')"
                                :aria-label="t('workspace.quick_add.placeholder')"
                                @input="onAddQueryInput"
                                @keydown.down="focusObjectResult($event, 0)"
                            />
                            <p v-if="addError" role="alert" class="text-xs text-error-content">{{ addError }}</p>
                            <div v-if="selectedObject || addQuery.trim()" class="flex items-center gap-1.5 text-[11px]">
                                <span
                                    v-if="selectedObject"
                                    class="inline-flex items-center gap-1 rounded-full bg-primary/15 text-primary px-2 py-0.5 font-medium"
                                >
                                    <i class="fa-regular fa-link" aria-hidden="true"></i>
                                    {{ t('workspace.quick_add.linked_badge') }}
                                    <button type="button" class="hover:text-error-content cursor-pointer" @click="clearSelectedObject" :aria-label="t('workspace.inspector.clear')">
                                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                                    </button>
                                </span>
                                <span
                                    v-else
                                    class="rounded-full bg-base-200 text-neutral-content px-2 py-0.5"
                                >
                                    {{ t('workspace.quick_add.custom_badge') }}
                                </span>
                            </div>
                        </div>

                        <!-- In-flow Typeahead Results (never clipped) -->
                        <div
                            v-if="searchingObjects || searchResults.length > 0"
                            ref="addResults"
                            role="group"
                            :aria-label="t('workspace.dock.results')"
                            class="rounded-xl bg-base-200/70 max-h-40 overflow-y-auto p-1 flex flex-col gap-0.5"
                        >
                            <div v-if="searchingObjects" role="status" class="px-2.5 py-1.5 text-xs text-neutral-content flex items-center gap-2">
                                <i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                <span>{{ t('workspace.loading') }}</span>
                            </div>
                            <button
                                v-for="(obj, index) in searchResults"
                                :key="obj.id"
                                type="button"
                                class="w-full text-left px-2.5 py-1.5 rounded-lg hover:bg-base-100 focus-visible:bg-base-100 flex items-center gap-2 text-sm cursor-pointer"
                                @click="pickObject(obj)"
                                @keydown.down="focusObjectResult($event, index + 1)"
                                @keydown.up="focusObjectResult($event, index - 1)"
                            >
                                <img v-if="obj.image" :src="obj.image" :alt="obj.name" class="w-5 h-5 rounded-full object-cover shrink-0" />
                                <span class="truncate font-medium flex-1">{{ obj.name }}</span>
                                <span class="text-[11px] text-neutral-content">{{ t('workspace.quick_add.linked_badge') }}</span>
                            </button>
                        </div>

                        <!-- Row 2: Qty + Section + Equipped + Add -->
                        <div class="grid grid-cols-[4rem_minmax(0,1fr)_auto_auto] items-center gap-1.5 sm:grid-cols-[5rem_minmax(0,1fr)_auto_auto] sm:gap-2">
                            <input
                                v-model.number="addAmount"
                                type="number"
                                min="0"
                                max="1000000000"
                                class="w-full min-w-0 text-center"
                                v-tippy="t('fields.amount')"
                                :aria-label="t('fields.amount')"
                            />

                            <input
                                v-model="addPosition"
                                type="text"
                                maxlength="191"
                                :list="`dock-positions-${entityId}`"
                                class="w-full min-w-0"
                                :placeholder="t('workspace.quick_add.position')"
                                :aria-label="t('workspace.quick_add.position')"
                            />
                            <datalist :id="`dock-positions-${entityId}`">
                                <option v-for="pos in positions" :key="pos" :value="pos" />
                            </datalist>

                            <button
                                type="button"
                                class="btn2 shrink-0"
                                :class="addEquipped ? 'btn-primary' : 'btn-outline'"
                                v-tippy="t('workspace.quick_add.equip_toggle')"
                                :aria-label="t('workspace.quick_add.equip_toggle')"
                                :aria-pressed="addEquipped"
                                @click="addEquipped = !addEquipped"
                            >
                                <i class="fa-regular fa-backpack" aria-hidden="true"></i>
                            </button>

                            <button
                                type="submit"
                                class="btn2 btn-primary shrink-0"
                                :disabled="submittingAdd || (!selectedObject && !addQuery.trim())"
                            >
                                <i v-if="submittingAdd" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                                <span>{{ t('workspace.quick_add.add') }}</span>
                            </button>
                        </div>
                    </form>

                    <!-- Inline New Section form (when toggled) -->
                    <form v-if="creatingSection" class="flex items-center gap-2 pt-1" @submit.prevent="submitNewSection">
                        <input
                            ref="newSectionInput"
                            v-model="newSectionName"
                            type="text"
                            maxlength="191"
                            class="min-w-0 flex-1"
                            :placeholder="t('workspace.new_section_prompt')"
                            :aria-label="t('workspace.new_section_prompt')"
                        />
                        <button type="submit" class="btn2 btn-primary btn-sm">{{ t('workspace.quick_add.add') }}</button>
                        <button type="button" class="btn2 btn-outline btn-sm" :aria-label="t('workspace.dock.close')" @click="creatingSection = false; newSectionName = ''">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </form>

                    <!-- Secondary Tools Row -->
                    <div class="flex flex-wrap items-center gap-1.5 pt-1">
                        <button
                            v-if="urls.paste_preview && onPaste"
                            type="button"
                            class="btn2 btn-outline btn-xs"
                            aria-haspopup="dialog"
                            @click="pasteOpen = true"
                        >
                            <i class="fa-regular fa-paste" aria-hidden="true"></i>
                            <span>{{ t('workspace.paste.title') }}</span>
                        </button>
                        <button type="button" class="btn2 btn-outline btn-xs" @click="toggleNewSection">
                            <i class="fa-regular fa-folder-plus" aria-hidden="true"></i>
                            <span>{{ t('workspace.new_section') }}</span>
                        </button>
                        <button type="button" class="btn2 btn-outline btn-xs" @click="closeAllPopovers(); $emit('open-generate')">
                            <i class="fa-regular fa-dice" aria-hidden="true"></i>
                            <span>{{ t('actions.generate') }}</span>
                        </button>
                        <button type="button" class="btn2 btn-outline btn-xs" @click="closeAllPopovers(); $emit('open-copy')">
                            <i class="fa-regular fa-copy" aria-hidden="true"></i>
                            <span>{{ t('copy_action') }}</span>
                        </button>
                        <a
                            v-if="urls.legacy_create"
                            :href="urls.legacy_create"
                            class="btn2 btn-outline btn-xs"
                            @click="openLegacyCreate"
                        >
                            <i class="fa-regular fa-layer-plus" aria-hidden="true"></i>
                            <span>{{ t('actions.multiple') }}</span>
                        </a>
                        <a
                            v-if="urls.docs"
                            :href="urls.docs"
                            target="_blank"
                            rel="noopener"
                            class="btn2 btn-ghost btn-xs ml-auto text-neutral-content"
                            v-tippy="t('learn_more')"
                            :aria-label="t('learn_more')"
                        >
                            <i class="fa-regular fa-book" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>

                <!-- Main Condensed Floating Dock Pill -->
                <div class="pointer-events-auto w-full sm:w-auto bg-base-100 rounded-2xl shadow-2xl px-2 sm:px-2.5 py-2 flex items-center gap-1 sm:gap-1.5">
                    <!-- Search -->
                    <div class="relative min-w-0 flex-1 sm:w-56">
                        <input
                            ref="filterInput"
                            type="search"
                            :value="filters.q"
                            @input="$emit('update:q', $event.target.value)"
                            class="w-full [&::-webkit-search-cancel-button]:hidden"
                            :class="{ 'pr-9!': filters.q }"
                            :placeholder="t('workspace.search_placeholder')"
                            :aria-label="t('workspace.search_placeholder')"
                        />
                        <button
                            v-if="filters.q"
                            type="button"
                            class="absolute top-1/2 right-1 -translate-y-1/2 size-8 rounded-lg cursor-pointer hover:bg-base-200 focus:bg-base-200"
                            :aria-label="t('workspace.clear_search')"
                            @click="$emit('update:q', ''); filterInput.focus()"
                        >
                            <i class="fa-regular fa-xmark" aria-hidden="true"></i>
                        </button>
                    </div>

                    <!-- Filters / Sort / Display Popover Toggle -->
                    <button
                        type="button"
                        class="btn2 shrink-0 whitespace-nowrap max-sm:px-2!"
                        :class="(controlsOpen || activeFilterCount > 0) ? 'btn-primary' : 'btn-outline'"
                        v-tippy="t('workspace.filters')"
                        :aria-label="t('workspace.filters')"
                        :aria-expanded="controlsOpen"
                        :aria-controls="controlsOpen ? `dock-controls-${entityId}` : undefined"
                        @click="togglePopover('controls', $event.currentTarget)"
                    >
                        <i class="fa-regular fa-sliders" aria-hidden="true"></i>
                        <span v-if="activeFilterCount > 0" class="rounded-full bg-primary-content text-primary px-1.5 text-[11px] font-bold leading-4">
                            {{ activeFilterCount }}
                        </span>
                    </button>

                    <!-- Table / Cards Segmented Toggle -->
                    <div class="join shrink-0">
                        <button
                            type="button"
                            class="btn2 join-item max-sm:px-2!"
                            :class="prefs.view === 'table' ? 'btn-primary' : 'btn-outline'"
                            v-tippy="t('workspace.view_table')"
                            :aria-label="t('workspace.view_table')"
                            :aria-pressed="prefs.view === 'table'"
                            @click="$emit('set-view', 'table')"
                        >
                            <i class="fa-regular fa-table-list" aria-hidden="true"></i>
                        </button>
                        <button
                            type="button"
                            class="btn2 join-item max-sm:px-2!"
                            :class="prefs.view === 'grid' ? 'btn-primary' : 'btn-outline'"
                            v-tippy="t('workspace.view_grid')"
                            :aria-label="t('workspace.view_grid')"
                            :aria-pressed="prefs.view === 'grid'"
                            @click="$emit('set-view', 'grid')"
                        >
                            <i class="fa-regular fa-grid-2" aria-hidden="true"></i>
                        </button>
                    </div>

                    <!-- Add Primary Button -->
                    <template v-if="canManage">
                        <button
                            type="button"
                            class="btn2 btn-primary shrink-0 whitespace-nowrap max-sm:px-2!"
                            :aria-label="t('create.title')"
                            :aria-expanded="addOpen"
                            :aria-controls="addOpen ? `dock-add-${entityId}` : undefined"
                            @click="togglePopover('add', $event.currentTarget)"
                        >
                            <i class="fa-regular fa-plus" aria-hidden="true"></i>
                            <span class="hidden sm:inline">{{ t('workspace.quick_add.add') }}</span>
                        </button>
                    </template>
                </div>
            </template>
        </div>
        <InventoryPaste
            v-if="pasteOpen"
            :entity-id="entityId"
            :positions="positions"
            :preset-position="addPosition"
            :preview-url="urls.paste_preview"
            :on-paste="onPaste"
            :t="t"
            @close="pasteOpen = false"
            @saved="closeAllPopovers(true)"
        />
    </Teleport>
</template>

<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import InventoryPaste from './InventoryPaste.vue';

const props = defineProps({
    entityId: { type: Number, required: true },
    filters: { type: Object, required: true },
    prefs: { type: Object, required: true },
    activeFilterCount: { type: Number, default: 0 },
    visibilities: { type: Array, default: () => [] },
    availableTags: { type: Array, default: () => [] },
    positions: { type: Array, default: () => [] },
    selectedCount: { type: Number, default: 0 },
    canManage: { type: Boolean, default: false },
    urls: { type: Object, default: () => ({}) },
    onCreate: { type: Function, required: true },
    onPaste: { type: Function, default: null },
    onBulkDelete: { type: Function, default: null },
    presetPosition: { type: String, default: '' },
    openAddSignal: { type: Number, default: 0 },
    t: { type: Function, required: true },
});

const emit = defineEmits([
    'update:q',
    'update:equipped',
    'update:source',
    'update:visibility',
    'update:tagId',
    'update:sort',
    'reset-filters',
    'toggle-pref',
    'set-view',
    'new-section',
    'open-popover',
    'open-generate',
    'open-copy',
    'clear-selection',
    'bulk-move',
    'bulk-transfer',
    'bulk-equip',
    'bulk-unequip',
    'bulk-visibility',
]);

const dockRootRef = ref(null);
const filterInput = ref(null);
const controlsOpen = ref(false);
const addOpen = ref(false);
const moveOpen = ref(false);
const moreOpen = ref(false);
const deleteOpen = ref(false);
const deletingBulk = ref(false);
const pasteOpen = ref(false);
const moveInput = ref(null);
const moreFirstControl = ref(null);
const deleteCancelBtn = ref(null);
const sortSelect = ref(null);

const addQuery = ref('');
const addError = ref('');
const selectedObject = ref(null);
const addAmount = ref(1);
const addPosition = ref('');
const addEquipped = ref(false);
const searchResults = ref([]);
const searchingObjects = ref(false);
const submittingAdd = ref(false);
const addNameInput = ref(null);
const addResults = ref(null);

const creatingSection = ref(false);
const newSectionName = ref('');
const newSectionInput = ref(null);

const moveTarget = ref('');

let searchTimer = null;
let searchRequest = null;
let returnFocus = null;

const popovers = {
    add: [addOpen, addNameInput],
    controls: [controlsOpen, sortSelect],
    move: [moveOpen, moveInput],
    more: [moreOpen, moreFirstControl],
    delete: [deleteOpen, deleteCancelBtn],
};

watch(
    () => props.openAddSignal,
    (sig) => {
        if (!sig || !props.canManage) return;
        addPosition.value = props.presetPosition || '';
        showPopover('add', document.activeElement);
    }
);

watch(() => props.selectedCount > 0, () => closeAllPopovers());

function closeAllPopovers(restoreFocus = false) {
    for (const [open] of Object.values(popovers)) {
        open.value = false;
    }
    addError.value = '';
    clearObjectSearch();
    if (restoreFocus && returnFocus?.isConnected) {
        returnFocus.focus();
    }
    returnFocus = null;
}

async function showPopover(key, trigger) {
    emit('open-popover');
    closeAllPopovers();
    const [open, firstControl] = popovers[key];
    returnFocus = trigger;
    open.value = true;
    await nextTick();
    firstControl.value?.focus();
}

function togglePopover(key, trigger) {
    if (popovers[key][0].value) {
        closeAllPopovers(true);
    } else {
        showPopover(key, trigger);
    }
}

function onOutsidePointerDown(event) {
    if (pasteOpen.value || dockRootRef.value?.contains(event.target)) return;
    if (!Object.values(popovers).some(([open]) => open.value)) return;
    closeAllPopovers();
}

function onKeyDown(event) {
    if (event.key !== 'Escape' || event.defaultPrevented || pasteOpen.value) return;
    if (!Object.values(popovers).some(([open]) => open.value)) return;

    event.preventDefault();
    if (addOpen.value && (searchingObjects.value || searchResults.value.length)) {
        clearObjectSearch();
        addNameInput.value?.focus();
        return;
    }
    closeAllPopovers(true);
}

onMounted(() => {
    document.addEventListener('pointerdown', onOutsidePointerDown, true);
    document.addEventListener('keydown', onKeyDown);
});

onBeforeUnmount(() => {
    document.removeEventListener('pointerdown', onOutsidePointerDown, true);
    document.removeEventListener('keydown', onKeyDown);
    clearObjectSearch();
});

function clearObjectSearch() {
    clearTimeout(searchTimer);
    searchRequest?.abort();
    searchRequest = null;
    searchResults.value = [];
    searchingObjects.value = false;
}

function focusObjectResult(event, index) {
    const target = index < 0 ? addNameInput.value : addResults.value?.querySelectorAll('button')[index];
    if (!target) return;
    event.preventDefault();
    target.focus();
}

function onAddQueryInput() {
    selectedObject.value = null;
    addError.value = '';
    clearObjectSearch();
    const term = addQuery.value.trim();
    if (!term || !props.urls.search_items) return;

    searchTimer = setTimeout(async () => {
        const request = new AbortController();
        searchRequest = request;
        searchingObjects.value = true;
        try {
            const { data } = await window.axios.get(props.urls.search_items, {
                params: { q: term },
                signal: request.signal,
            });
            if (!request.signal.aborted) {
                searchResults.value = Array.isArray(data?.results) ? data.results : (Array.isArray(data) ? data : []);
            }
        } catch {
            if (!request.signal.aborted) searchResults.value = [];
        } finally {
            if (searchRequest === request) {
                searchRequest = null;
                searchingObjects.value = false;
            }
        }
    }, 200);
}

function pickObject(obj) {
    selectedObject.value = obj;
    addQuery.value = obj.name;
    addError.value = '';
    clearObjectSearch();
    addNameInput.value?.focus();
}

function clearSelectedObject() {
    selectedObject.value = null;
    addQuery.value = '';
    addError.value = '';
    clearObjectSearch();
    addNameInput.value?.focus();
}

async function submitQuickAdd() {
    if (submittingAdd.value) return;
    const trimmedName = addQuery.value.trim();
    if (!selectedObject.value && !trimmedName) return;
    if (!selectedObject.value && [...trimmedName].length > 45) {
        addError.value = props.t('workspace.quick_add.name_too_long');
        return;
    }

    addError.value = '';
    submittingAdd.value = true;
    try {
        const payload = {
            amount: Math.min(1_000_000_000, Math.max(0, Number(addAmount.value ?? 1))),
            position: addPosition.value.trim() || null,
            is_equipped: addEquipped.value,
        };
        if (selectedObject.value) {
            payload.item_id = selectedObject.value.id;
        } else {
            payload.name = trimmedName;
        }

        await props.onCreate(payload);
        addQuery.value = '';
        selectedObject.value = null;
        addAmount.value = 1;
        addEquipped.value = false;
        clearObjectSearch();
        await nextTick();
        addNameInput.value?.focus();
    } catch (err) {
        addError.value = err?.response?.data?.message || props.t('workspace.errors.save');
    } finally {
        submittingAdd.value = false;
    }
}

function openLegacyCreate(event) {
    closeAllPopovers();
    if (typeof window.openDialog === 'function') {
        event.preventDefault();
        window.openDialog('primary-dialog', props.urls.legacy_create);
    }
}

async function toggleNewSection() {
    creatingSection.value = !creatingSection.value;
    if (creatingSection.value) {
        await nextTick();
        newSectionInput.value?.focus();
    }
}

function submitNewSection() {
    const trimmed = newSectionName.value.trim();
    if (trimmed) {
        emit('new-section', trimmed);
        addPosition.value = trimmed;
    }
    creatingSection.value = false;
    newSectionName.value = '';
}

function submitBulkMove() {
    emit('bulk-move', moveTarget.value.trim() || null);
    moveTarget.value = '';
    closeAllPopovers(true);
}

function onBulkVisibilityChange(event) {
    const val = event.target.value;
    if (val) {
        emit('bulk-visibility', Number(val));
        event.target.value = '';
        closeAllPopovers(true);
    }
}

async function executeBulkDelete() {
    if (deletingBulk.value || !props.onBulkDelete) return;
    deletingBulk.value = true;
    try {
        const result = await props.onBulkDelete();
        if (result) {
            closeAllPopovers();
        }
    } finally {
        deletingBulk.value = false;
    }
}
</script>
