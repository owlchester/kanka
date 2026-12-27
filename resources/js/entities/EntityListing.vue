<template>
    <div v-if="loading" class="flex flex-col gap-4 w-full" role="status">
        <h1 class="text-2xl category-title truncate" v-html="listingTitle"></h1>
        <span class="sr-only">{{ loadingLabel }}</span>
        <div v-if="layoutComposable.isGrid()" class="flex flex-wrap gap-3 lg:gap-5" aria-hidden="true">
            <div v-for="n in 4" :key="n" class="w-[47%] xs:w-[25%] sm:w-48 aspect-square rounded-xl bg-base-100 overflow-hidden">
                <div class="h-3/4 bg-base-content/5"></div>
                <div class="w-3/5 h-3 mx-auto mt-4 rounded bg-base-content/10"></div>
            </div>
        </div>
        <div v-else class="bg-base-100 rounded-2xl px-4 divide-y divide-base-content/10" aria-hidden="true">
            <div v-for="n in 5" :key="n" class="flex items-center gap-4 py-3">
                <div class="rounded-full size-8 bg-base-content/10"></div>
                <div class="h-3 rounded bg-base-content/10" :class="n % 2 ? 'w-1/3' : 'w-1/4'"></div>
                <div class="hidden md:block h-3 w-1/5 ml-auto mr-12 rounded bg-base-content/5"></div>
            </div>
        </div>
    </div>
    <div class="entity-listing flex flex-col gap-4 w-full" :class="bulkActions.selecting.value ? 'max-md:pb-28' : ''" v-else ref="listingRef">
        <div class="flex flex-col gap-4 md:hidden">
            <div class="flex items-center justify-between gap-3">
                <div class="flex min-w-0 items-baseline gap-2">
                    <h1 class="text-2xl category-title truncate" v-html="listingTitle"></h1>
                    <span v-if="entityApi.entitiesData.value?.meta.total !== undefined" class="text-sm text-neutral-content">{{ entityApi.entitiesData.value.meta.total }}</span>
                </div>
                <div v-if="!bulkActions.selecting.value" class="flex shrink-0 items-center gap-1">
                    <a v-if="hasPermissions() && permissions.create" :href="urls.create" class="btn2 btn-primary btn-sm gap-2 px-3">
                        <i class="fa-regular fa-plus" aria-hidden="true"></i>
                        <span>{{ i18n.add }}</span>
                    </a>
                    <button type="button" class="flex size-11 items-center justify-center rounded-xl text-neutral-content hover:bg-base-200" :aria-label="i18n.actions" @click="mobilePanel = 'options'">
                        <i class="fa-regular fa-ellipsis-v" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <div v-if="!bulkActions.selecting.value" class="flex items-center gap-2">
                <form class="entity-list-search flex min-w-0 flex-1 items-center gap-2 rounded-xl border border-base-300 bg-base-100 px-3 focus-within:outline-2 focus-within:outline-primary/30" role="search" @submit.prevent="applyNameFilter">
                    <i class="fa-regular fa-magnifying-glass pointer-events-none shrink-0 text-sm text-neutral-content" aria-hidden="true"></i>
                    <input :value="mobileNameValue" type="search" class="min-h-11 min-w-0 w-full flex-1 appearance-none border-0! bg-transparent! p-0! outline-none!" :placeholder="i18n.findInList" :aria-label="i18n.findInList" @input="onMobileNameInput($event.target.value)" @search="onMobileNameSearch($event.target.value)" />
                </form>
                <button v-if="filtersEnabled" ref="mobileFiltersTrigger" type="button" class="flex min-h-11 shrink-0 items-center gap-2 rounded-xl border border-base-300 bg-base-100 px-3 text-xs font-medium" :class="filters > 0 ? 'text-primary' : ''" :aria-label="filtersTriggerLabel" :aria-expanded="expanded" @click="openFilters">
                    <i :class="filterPending ? 'fa-solid fa-spinner fa-spin' : 'fa-regular fa-sliders'" aria-hidden="true"></i>
                    <span>{{ i18n.filters }}</span>
                    <span v-if="filters > 0" class="rounded-full bg-primary px-1.5 text-primary-content">{{ filters }}</span>
                </button>
            </div>
            <div v-if="filters > 0 && !bulkActions.selecting.value && !expanded" class="flex flex-wrap items-center gap-2">
                <button type="button" class="flex min-h-11 items-center gap-2 rounded-xl bg-base-200 px-3 text-xs text-neutral-content" @click="clearFiltersFromCollapsed">
                    <span>{{ i18n.clearFilters }}</span><i class="fa-regular fa-times" aria-hidden="true"></i>
                </button>
                <button v-if="bookmarkable" type="button" class="flex min-h-11 items-center gap-2 px-3 text-xs text-link disabled:opacity-40 disabled:cursor-not-allowed" :disabled="!filtersConfirmed" @click="bookmark">
                    <i class="fa-regular fa-bookmark" aria-hidden="true"></i><span>{{ i18n.bookmark }}</span>
                </button>
            </div>
        </div>
        <!-- Toolbar -->
        <div class="entity-listing-toolbar gap-2 justify-between items-center flex-wrap" :class="bulkActions.selecting.value ? 'flex max-md:fixed max-md:inset-x-0 max-md:bottom-[var(--mobile-navigation-height)] max-md:z-850 max-md:border-t max-md:border-base-300 max-md:bg-base-100 max-md:p-3' : 'hidden md:flex'">
            <!-- Left: title + filters -->
            <div
                class="flex gap-2 items-center flex-wrap"
                v-if="!bulkActions.selecting.value"
            >
                <h1
                    class="text-2xl category-title truncate"
                    v-html="listingTitle"
                ></h1>

                <!-- Filter button: no active filters -->
                <button
                    v-if="filtersEnabled && !bulkActions.selecting.value && filters === 0"
                    ref="desktopEmptyFiltersTrigger"
                    class="btn2 btn-sm"
                    :aria-label="filtersTriggerLabel"
                    :title="i18n.filters"
                    :aria-expanded="expanded" @click="openFilters"
                >
                    <i class="fa-regular fa-filter" aria-hidden="true"></i>
                    <span class="hidden lg:inline" v-html="i18n.filters"></span>
                </button>

                <!-- Filter pill: active filters -->
                <div
                    v-else-if="filtersEnabled && !bulkActions.selecting.value && filters > 0"
                    class="join"
                >
                    <button ref="desktopActiveFiltersTrigger" class="btn2 btn-sm join-item" :aria-label="filtersTriggerLabel" :aria-expanded="expanded" @click="openFilters">
                        <i class="fa-regular fa-filter" aria-hidden="true"></i>
                        <span
                            class="hidden lg:inline"
                            v-html="i18n.filters"
                        ></span>
                        <span
                            class="rounded-full bg-primary text-primary-content px-1.5 text-xs font-bold leading-5"
                            >{{ filters }}</span
                        >
                    </button>
                    <button
                        v-if="bookmarkable"
                        class="btn2 btn-sm btn-square join-item disabled:opacity-40 disabled:cursor-not-allowed"
                        :disabled="!filtersConfirmed"
                        :aria-label="i18n.bookmark"
                        :title="i18n.bookmark"
                        @click="bookmark"
                    >
                        <i
                            class="fa-regular fa-bookmark"
                            aria-hidden="true"
                        ></i>
                    </button>
                    <button
                        class="btn2 btn-sm btn-square join-item"
                        :aria-label="i18n.clearFilters"
                        :title="i18n.clearFilters"
                        @click="clearFiltersFromCollapsed"
                    >
                        <i class="fa-regular fa-times" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <!-- Right: view controls + create (not in bulk mode) -->
            <div
                class="flex gap-2 items-center flex-wrap"
                v-if="!bulkActions.selecting.value"
            >
                <!-- Loading spinner during ordering or per-page change -->
                <button
                    class="btn2 btn-sm btn-disabled"
                    disabled
                    v-if="
                        filterPending ||
                        orderingComposable.ordering.value ||
                        perPageComposable.loading.value
                    "
                >
                    <i
                        class="fa-solid fa-spinner fa-spin"
                        aria-label="Loading"
                    ></i>
                </button>

                <!-- Nesting toggle (unchanged behaviour) -->
                <div
                    v-if="
                        entityType.is_nested &&
                        !criteriaActive &&
                        !orderingComposable.ordering.value
                    "
                    class="hidden lg:flex items-center rounded-xl bg-base-200 overflow-hidden p-0.5 gap-0.5"
                >
                    <button
                        @click="nestingComposable.selectMode(true)"
                        class="flex items-center justify-center rounded-lg size-8 text-sm transition-colors duration-150"
                        :class="
                            nestingComposable.nested.value
                                ? 'bg-base-100 text-base-content shadow-xs'
                                : 'text-neutral-content cursor-pointer hover:text-base-content'
                        "
                        v-tippy="i18n.nest"
                    >
                        <i
                            class="fa-regular fa-layer-group"
                            aria-hidden="true"
                        ></i>
                    </button>
                    <button
                        @click="nestingComposable.selectMode(false)"
                        class="flex items-center justify-center rounded-lg size-8 text-sm transition-colors duration-150"
                        :class="
                            !nestingComposable.nested.value
                                ? 'bg-base-100 text-base-content shadow-xs'
                                : 'text-neutral-content cursor-pointer hover:text-base-content'
                        "
                        v-tippy="i18n.flatten"
                    >
                        <i
                            class="fa-regular fa-boxes-stacked"
                            aria-hidden="true"
                        ></i>
                    </button>
                </div>

                <!-- Layout toggle (grid / table) — only when entity type has table -->
                <div
                    v-if="
                        entityType.has_table &&
                        !orderingComposable.ordering.value
                    "
                    class="hidden lg:flex items-center rounded-xl bg-base-200 overflow-hidden p-0.5 gap-0.5"
                >
                    <button
                        @click="layoutComposable.selectLayout(true)"
                        class="flex items-center justify-center rounded-lg size-8 text-sm transition-colors duration-150"
                        :class="
                            layoutComposable.isGrid()
                                ? 'bg-base-100 text-base-content shadow-xs'
                                : 'text-neutral-content cursor-pointer hover:text-base-content'
                        "
                        v-tippy="i18n.layout_grid"
                    >
                        <i class="fa-regular fa-grid-2" aria-hidden="true"></i>
                    </button>
                    <button
                        @click="layoutComposable.selectLayout(false)"
                        class="flex items-center justify-center rounded-lg size-8 text-sm transition-colors duration-150"
                        :class="
                            !layoutComposable.isGrid()
                                ? 'bg-base-100 text-base-content shadow-xs'
                                : 'text-neutral-content cursor-pointer hover:text-base-content'
                        "
                        v-tippy="i18n.layout_table"
                    >
                        <i class="fa-regular fa-list-ul" aria-hidden="true"></i>
                    </button>
                </div>

                <!-- Display dropdown button -->
                <div>
                    <button
                        ref="displayBtn"
                        class="btn2 btn-sm"
                        :title="i18n.display"
                    >
                        <i class="fa-regular fa-gear" aria-hidden="true"></i>
                        <span
                            class="hidden lg:inline"
                            v-html="i18n.display"
                        ></span>
                    </button>
                </div>

                <!-- Keep bulk selection discoverable on touch devices; long-press remains a shortcut. -->
                <button
                    v-if="hasPermissions()"
                    @click="bulkActions.toggleSelecting()"
                    class="btn2 btn-sm"
                    :aria-label="i18n.select"
                >
                    <i
                        class="fa-regular fa-check-square"
                        aria-hidden="true"
                    ></i>
                    <span class="hidden lg:inline" v-html="i18n.select"></span>
                </button>

                <!-- Create + template caret -->
                <div class="join" v-if="hasPermissions() && permissions.create">
                    <a
                        :href="urls.create"
                        class="btn2 btn-primary btn-sm join-item btn-new-entity"
                    >
                        <i class="fa-regular fa-plus" aria-hidden="true"></i>
                        <span
                            class="hidden lg:inline"
                            v-html="entityType.singular"
                        ></span>
                    </a>
                    <div v-if="permissions.template">
                        <button
                            ref="templateBtn"
                            type="button"
                            class="btn2 btn-primary btn-sm btn-square join-item"
                            aria-expanded="false"
                            :aria-label="i18n.fromTemplate"
                            aria-haspopup="menu"
                        >
                            <i
                                class="fa-regular fa-caret-down"
                                aria-hidden="true"
                            ></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Bulk action bar (selecting mode) -->
            <div class="flex gap-2 max-md:gap-2 items-center flex-wrap w-full" v-else>
                <span
                    aria-live="polite"
                    class="rounded-full bg-primary text-primary-content px-3 max-md:px-2 py-1 text-xs font-bold"
                >
                    {{ bulkActions.selectedEntityIds().length }}
                    <span class="sr-only md:not-sr-only">{{ i18n.selected }}</span>
                </span>
                <button
                    @click="bulkActions.toggleAll()"
                    class="btn2 btn-outline btn-sm"
                    v-html="i18n.selectAll"
                ></button>
                <div class="flex-1"></div>
                <!-- Admin primary action: batch edit -->
                <div class="join" v-if="permissions.admin">
                    <button
                        class="btn2 btn-primary btn-sm join-item"
                        @click="bulkActions.bulkDialog(urls.batch, actionsBtn)"
                    >
                        <i class="fa-regular fa-pencil" aria-hidden="true"></i>
                        <span class="md:hidden" v-html="i18n.edit"></span>
                        <span
                            class="hidden lg:inline"
                            v-html="i18n.bulkEdit"
                        ></span>
                    </button>
                    <div>
                        <button
                            ref="actionsBtn"
                            type="button"
                            class="btn2 btn-primary btn-sm join-item max-md:min-w-11"
                            aria-expanded="false"
                            aria-label="More bulk actions"
                            aria-haspopup="menu"
                        >
                            <i
                                class="fa-regular fa-caret-down"
                                aria-hidden="true"
                            ></i>
                        </button>
                    </div>
                </div>
                <!-- Non-admin primary action: print -->
                <div class="join" v-else>
                    <button
                        class="btn2 btn-primary join-item"
                        @click="bulkActions.bulkPrint(printForm, actionsBtn)"
                    >
                        <i class="fa-regular fa-print" aria-hidden="true"></i>
                        <span
                            class="hidden lg:inline"
                            v-html="i18n.bulkPrint"
                        ></span>
                    </button>
                    <div>
                        <button
                            ref="actionsBtn"
                            type="button"
                            class="btn2 btn-primary join-item max-md:min-w-11"
                            aria-expanded="false"
                            aria-label="More bulk actions"
                            aria-haspopup="menu"
                        >
                            <i
                                class="fa-regular fa-caret-down"
                                aria-hidden="true"
                            ></i>
                        </button>
                    </div>
                </div>
                <button
                    @click="bulkActions.toggleSelecting()"
                    class="btn2 btn-outline btn-sm max-md:size-11! max-md:p-0!"
                    :aria-label="i18n.done"
                >
                    <i class="fa-regular fa-times" aria-hidden="true"></i>
                    <span class="hidden md:inline" v-html="i18n.done"></span>
                </button>
            </div>
        </div>

        <MobileSheet :model-value="mobilePanel !== null" :title="mobilePanelTitle" :close-label="i18n.close" @update:model-value="value => { if (!value) mobilePanel = null }">
            <div v-if="mobilePanel === 'options'" class="flex flex-col gap-1">
                <button v-if="hasPermissions()" type="button" class="flex min-h-12 items-center gap-3 rounded-xl px-3 text-left hover:bg-base-200" @click="startMobileSelecting">
                    <i class="fa-regular fa-check-square text-neutral-content" aria-hidden="true"></i><span>{{ i18n.select }}</span>
                </button>
                <button type="button" class="flex min-h-12 items-center gap-3 rounded-xl px-3 text-left hover:bg-base-200" @click="mobilePanel = 'display'">
                    <i class="fa-regular fa-gear text-neutral-content" aria-hidden="true"></i><span>{{ i18n.listSettings }}</span>
                </button>
                <button v-if="permissions?.create && permissions?.template" type="button" class="flex min-h-12 items-center gap-3 rounded-xl px-3 text-left hover:bg-base-200" @click="mobilePanel = 'templates'">
                    <i class="fa-regular fa-star text-neutral-content" aria-hidden="true"></i><span>{{ i18n.fromTemplate }}</span>
                </button>
            </div>
            <MobileListSettings v-else-if="mobilePanel === 'display'" :entity-type="entityType" :criteria-active="criteriaActive" :i18n="i18n" :ordering="orderingComposable" :nesting="nestingComposable" :layout="layoutComposable" :columns="columnsComposable" :per-page="perPageComposable" :toggleable-columns="toggleableColumns" @nest="nestingComposable.selectMode" @layout="layoutComposable.selectLayout" @per-page="handleSelectPerPage" />
            <div v-else-if="mobilePanel === 'templates'" class="flex flex-col gap-1">
                <a v-for="template in templates" :key="template.id" :href="template.url" class="flex min-h-12 items-center gap-3 rounded-xl px-3 hover:bg-base-200">
                    <i class="fa-regular fa-star text-neutral-content" aria-hidden="true"></i><span v-html="template.name"></span>
                </a>
                <a href="https://docs.kanka.io/en/latest/guides/archetypes.html" class="flex min-h-12 items-center gap-3 rounded-xl px-3 text-sm text-link">
                    <i class="fa-regular fa-external-link" aria-hidden="true"></i><span>{{ i18n.templates }}</span>
                </a>
            </div>
        </MobileSheet>

        <ListingFilters
            v-if="filterConfig && filtersEnabled"
            :hidden="bulkActions.selecting.value"
            v-model:expanded="expanded"
            :config="filterConfig"
            :columns="entityApi.columns.value"
            :values="filterValues"
            :applied="applied"
            :active="active"
            :pending="filterPending"
            :api-error="entityApi.apiError.value"
            :bookmarkable="bookmarkable && filters > 0"
            :confirmed="filtersConfirmed"
            @update="updateFilters"
            @flush="flushFilters"
            @clear="clearFilters"
            @bookmark="bookmark"
            @focus-trigger="focusFiltersTrigger"
        />

        <p class="sr-only" role="status" aria-live="polite" aria-atomic="true">{{ resultAnnouncement }}</p>

        <!-- Content area -->
        <div class="flex gap-1 items-start">
            <div
                v-if="entityApi.apiError.value"
                role="alert"
                class="flex flex-col gap-3 items-center justify-center w-full py-12 text-center text-neutral-content"
            >
                <i class="fa-regular fa-triangle-exclamation text-2xl" aria-hidden="true"></i>
                <p v-html="i18n.loadError || 'Something went wrong loading this list. Please try again.'"></p>
                <button
                    type="button"
                    class="btn2 btn-outline btn-sm"
                    :disabled="entityApi.retrying.value"
                    @click="retryLastRequest"
                >
                    <i v-if="entityApi.retrying.value" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>
                    <span>{{ i18n.retry || 'Retry' }}</span>
                </button>
            </div>
            <div v-else-if="criteriaActive && !entityApi.entities.value.length && filtersConfirmed"
                 class="flex flex-col items-center gap-2 w-full bg-base-100 rounded-xl px-4 py-10 text-center">
                <p class="font-medium">{{ filters ? i18n.filteredEmpty : i18n.noResults }}</p>
                <p class="text-sm text-neutral-content">{{ i18n.filterHint }}</p>
                <button v-if="filtersEnabled && filters" type="button"
                        class="btn2 btn-sm btn-outline mt-2" @click="clearFiltersFromCollapsed">
                    {{ i18n.clearFilters }}
                </button>
                <a v-else-if="filterUrls.clear" :href="filterUrls.clear" class="btn2 btn-sm btn-outline mt-2">
                    {{ i18n.clearFilters }}
                </a>
            </div>
            <EntityGrid
                v-else-if="layoutComposable.isGrid()"
                :entities="entityApi.entities.value"
                :parent="entityApi.parent.value"
                :selecting="bulkActions.selecting.value"
                :nested="nestingComposable.nested.value || criteriaActive"
                :i18n="i18n"
                :ads="entityApi.ads.value"
                :columns="columnsComposable.visibleColumns.value"
                @navigate="handleGridNavigate"
                @back="handleGridBack"
                @start-selecting="handleStartSelecting"
            />
            <EntityTable
                v-else
                :entities="entityApi.entities.value"
                :visible-columns="columnsComposable.visibleColumns.value"
                :selecting="bulkActions.selecting.value"
                :all-selected="bulkActions.allSelected()"
                :nested="nestingComposable.nested.value && !criteriaActive"
                :i18n="i18n"
                :entity-type="entityType"
                :features="features"
                :ads="entityApi.ads.value"
                :is-ordering="orderingComposable.isOrdering"
                :is-ordering-ascending="orderingComposable.isOrderingAscending"
                :order-by-icon="orderingComposable.orderByIcon"
                :on-toggle-child="bulkActions.toggleChildId"
                @order-by="handleOrderBy"
                @toggle-all="bulkActions.toggleAll()"
                @start-selecting="handleStartSelecting"
            />
        </div>

        <!-- Pagination -->
        <div
            v-if="!entityApi.apiError.value && (entityApi.entitiesData.value?.meta.last_page ?? 1) > 1"
            class="flex items-center justify-end gap-1 h-12"
        >
            <TailwindPagination
                v-if="!entityApi.paginating.value && filtersConfirmed"
                :data="entityApi.entitiesData.value"
                :limit="2"
                :itemClasses="[
                    'bg-base-200',
                    'text-base-content',
                    'border-none',
                    'hover:bg-base-300',
                ]"
                :activeClasses="[
                    'bg-base-100',
                    'border-none',
                    'text-base-content',
                ]"
                @pagination-change-page="getEntities"
            />
            <div v-else class="flex items-center">
                <i class="fa-solid fa-spinner fa-spin" aria-label="Loading"></i>
            </div>
        </div>
        <!-- Empty state -->
        <div
            v-if="entityApi.entities.value.length === 0 && !criteriaActive && emptyState && !entityApi.apiError.value"
            class="flex flex-col gap-4 items-center justify-center mx-auto text-center"
        >
            <h2 v-html="emptyState.title"></h2>
            <p class="help-block max-w-sm" v-html="emptyState.helper"
            v-if="entityType.is_standard"></p>
            <a
                v-if="hasPermissions() && permissions.create"
                :href="urls.create"
                class="btn2 btn-primary mb-2"
            >
                <i class="fa-regular fa-plus" aria-hidden="true"></i>
                <span v-html="entityType.singular"></span>
            </a>
            <div class="flex gap-4 items-center justify-center flex-wrap">
                <a
                    :href="emptyState.publicUrl"
                    class="text-link flex gap-1 items-center"
                >
                    <i class="fa-regular fa-sparkles" aria-hidden="true"></i>
                    <span v-html="emptyState.public"></span>
                </a>
                <a
                    v-if="entityType.is_standard"
                    :href="emptyState.docsUrl"
                    class="text-link flex gap-1 items-center"
                    target="_blank"
                >
                    <i class="fa-regular fa-book" aria-hidden="true"></i>
                    <span v-html="emptyState.learn"></span>
                </a>
            </div>
        </div>
        <p
            v-else-if="layoutComposable.isGrid() && !criteriaActive && entityApi.entities.value.length === 0 && !entityApi.apiError.value"
            class="help-text italic"
            v-html="i18n.noResults"
        ></p>

        <!-- Hidden tippy menus -->
        <div ref="hiddenMenus" style="display: none">
            <!-- Display menu: sort + per page + columns -->
            <div ref="displayMenu" class="flex flex-col gap-3 p-1 min-w-56">
                <div class="flex flex-col gap-3 lg:hidden">
                    <div v-if="entityType.is_nested && !criteriaActive && !orderingComposable.ordering.value">
                        <div class="flex rounded-lg bg-base-200 p-0.5 gap-0.5">
                            <button type="button" class="flex min-h-10 flex-1 items-center justify-center gap-2 rounded-md px-2 text-sm" :class="nestingComposable.nested.value ? 'bg-base-100 text-base-content shadow-xs' : 'text-neutral-content'" :aria-pressed="nestingComposable.nested.value" @click="switchNestingMode(true)">
                                <i class="fa-regular fa-layer-group" aria-hidden="true"></i>
                                <span v-html="i18n.nestShort"></span>
                            </button>
                            <button type="button" class="flex min-h-10 flex-1 items-center justify-center gap-2 rounded-md px-2 text-sm" :class="!nestingComposable.nested.value ? 'bg-base-100 text-base-content shadow-xs' : 'text-neutral-content'" :aria-pressed="!nestingComposable.nested.value" @click="switchNestingMode(false)">
                                <i class="fa-regular fa-boxes-stacked" aria-hidden="true"></i>
                                <span v-html="i18n.flattenShort"></span>
                            </button>
                        </div>
                    </div>
                    <div v-if="entityType.has_table && !orderingComposable.ordering.value">
                        <div class="flex rounded-lg bg-base-200 p-0.5 gap-0.5">
                            <button type="button" class="flex min-h-10 flex-1 items-center justify-center gap-2 rounded-md px-2 text-sm" :class="layoutComposable.isGrid() ? 'bg-base-100 text-base-content shadow-xs' : 'text-neutral-content'" :aria-pressed="layoutComposable.isGrid()" @click="switchLayoutMode(true)">
                                <i class="fa-regular fa-grid-2" aria-hidden="true"></i>
                                <span v-html="i18n.gridShort"></span>
                            </button>
                            <button type="button" class="flex min-h-10 flex-1 items-center justify-center gap-2 rounded-md px-2 text-sm" :class="!layoutComposable.isGrid() ? 'bg-base-100 text-base-content shadow-xs' : 'text-neutral-content'" :aria-pressed="!layoutComposable.isGrid()" @click="switchLayoutMode(false)">
                                <i class="fa-regular fa-list-ul" aria-hidden="true"></i>
                                <span v-html="i18n.listShort"></span>
                            </button>
                        </div>
                    </div>
                    <hr v-if="(entityType.is_nested || entityType.has_table) && !orderingComposable.ordering.value" class="border-base-300 -mx-1" />
                </div>

                <!-- Sort by -->
                <div v-if="sortableColumns.length > 0">
                    <div
                        class="text-xs uppercase tracking-wide text-neutral-content px-1 mb-1.5"
                        v-html="i18n.sortBy"
                    ></div>
                    <div class="flex flex-wrap gap-1.5">
                        <button
                            v-for="col in sortableColumns"
                            :key="col.key"
                            @click="handleOrderBy(col.key, col.sortKey)"
                            class="px-2.5 py-1 rounded-full text-xs border transition-all cursor-pointer"
                            :class="
                                orderingComposable.isOrdering(
                                    col.sortKey || col.key,
                                )
                                    ? 'bg-primary text-primary-content border-primary font-semibold'
                                    : 'bg-base-200 border-base-300 text-base-content hover:border-primary'
                            "
                        >
                            <i
                                v-if="
                                    orderingComposable.isOrdering(
                                        col.sortKey || col.key,
                                    )
                                "
                                :class="
                                    orderingComposable.orderByIcon(
                                        col.sortKey || col.key,
                                    )
                                "
                                class="mr-1"
                            ></i>
                            <span v-html="col.label"></span>
                        </button>
                    </div>
                </div>

                <!-- Results per page -->
                <div>
                    <div
                        class="text-xs uppercase tracking-wide text-neutral-content px-1 mb-1.5"
                        v-html="i18n.perPage"
                    ></div>
                    <div class="flex gap-1.5">
                        <button
                            v-for="n in perPageComposable.perPageOptions.value"
                            :key="n"
                            @click="handleSelectPerPage(n)"
                            class="px-3 py-1 rounded-md text-xs border transition-all"
                            :class="[
                                perPageComposable.perPage.value === n
                                    ? 'bg-primary text-primary-content border-primary font-semibold'
                                    : 'bg-base-200 border-base-300 text-base-content hover:border-primary',
                                perPageComposable.isSubscriberOnly(n) &&
                                !perPageComposable.isSubscriber.value
                                    ? 'opacity-60'
                                    : '',
                            ]"
                        >
                            {{ n
                            }}<i
                                v-if="
                                    perPageComposable.isSubscriberOnly(n) &&
                                    !perPageComposable.isSubscriber.value
                                "
                                class="fa-regular fa-gem ml-1"
                                aria-hidden="true"
                            ></i>
                        </button>
                    </div>
                </div>

                <!-- Visible columns (table mode only) -->
                <div
                    v-if="
                        !layoutComposable.isGrid() &&
                        entityType.has_table &&
                        toggleableColumns.length > 0
                    "
                >
                    <hr class="border-base-300 -mx-1 mb-3" />
                    <div
                        class="text-xs uppercase tracking-wide text-neutral-content px-1 mb-1.5"
                        v-html="i18n.columns"
                    ></div>
                    <div class="flex flex-col gap-0.5">
                        <div
                            v-for="col in toggleableColumns"
                            :key="col.key"
                            class="px-2 py-1.5 hover:bg-base-200 rounded-lg flex items-center justify-between gap-2 text-sm cursor-pointer text-base-content"
                            :class="
                                columnsComposable.isColumnVisible(col.key)
                                    ? 'text-primary'
                                    : ''
                            "
                            @click="columnsComposable.toggleColumn(col.key)"
                        >
                            <span v-html="col.label"></span>
                            <i
                                :class="
                                    columnsComposable.isColumnVisible(col.key)
                                        ? 'fa-regular fa-check text-primary'
                                        : 'fa-regular fa-circle text-neutral-content'
                                "
                            ></i>
                        </div>
                    </div>
                    <button
                        @click="columnsComposable.resetToDefaults()"
                        class="mt-1.5 px-2 py-1.5 hover:bg-base-200 rounded-lg flex items-center gap-2 text-sm text-base-content w-full"
                    >
                        <i
                            class="fa-regular fa-rotate-left"
                            aria-hidden="true"
                        ></i>
                        <span v-html="i18n.resetDefaults"></span>
                    </button>
                </div>
            </div>

            <!-- Template/archetype menu -->
            <div ref="templateMenu" class="flex flex-col gap-1">
                <a
                    v-for="template in templates"
                    :href="template.url"
                    :key="template.id"
                    class="px-3 py-2 hover:bg-base-200 focus-visible:bg-base-200 rounded-lg flex items-center gap-2 text-sm transition-colors duration-150 text-base-content"
                >
                    <i
                        class="fa-regular fa-star text-neutral-content w-5"
                        aria-hidden="true"
                    ></i>
                    <span v-html="template.name"></span>
                </a>
                <hr class="m-0" v-if="templates.length > 0" />
                <a
                    href="https://docs.kanka.io/en/latest/guides/archetypes.html"
                    class="px-3 py-2 hover:bg-base-200 focus-visible:bg-base-200 rounded-lg flex items-center gap-2 text-sm transition-colors duration-150 text-base-content"
                >
                    <i
                        class="fa-regular fa-external-link text-neutral-content w-5"
                        aria-hidden="true"
                    ></i>
                    <span class="text-nowrap" v-html="i18n.templates"></span>
                </a>
            </div>

            <!-- Bulk actions menu -->
            <div
                ref="actionsMenu"
                v-if="permissions"
                class="flex flex-col gap-1"
            >
                <button
                    v-if="permissions?.admin"
                    @click="
                        bulkActions.bulkDialog(urls.permissions, actionsBtn)
                    "
                    class="flex items-center gap-2 px-3 py-2 text-sm transition-colors duration-150 cursor-pointer text-nowrap hover:text-primary"
                >
                    <i class="fa-regular fa-lock" aria-hidden="true"></i>
                    <span v-html="i18n.bulkPermissions"></span>
                </button>
                <button
                    v-if="permissions?.admin"
                    @click="bulkActions.bulkDialog(urls.transform, actionsBtn)"
                    class="flex items-center gap-2 px-3 py-2 text-sm transition-colors duration-150 cursor-pointer text-nowrap hover:text-primary"
                >
                    <i
                        class="fa-regular fa-exchange-alt"
                        aria-hidden="true"
                    ></i>
                    <span v-html="i18n.bulkTransform"></span>
                </button>
                <button
                    @click="bulkActions.bulkDialog(urls.copy, actionsBtn)"
                    class="flex items-center gap-2 px-3 py-2 text-sm transition-colors duration-150 cursor-pointer text-nowrap hover:text-primary"
                >
                    <i class="fa-regular fa-clone" aria-hidden="true"></i>
                    <span v-html="i18n.bulkCopy"></span>
                </button>
                <button
                    v-if="permissions?.admin"
                    @click="bulkActions.bulkDialog(urls.template, actionsBtn)"
                    class="flex items-center gap-2 px-3 py-2 text-sm transition-colors duration-150 cursor-pointer text-nowrap hover:text-primary"
                >
                    <i class="fa-regular fa-table" aria-hidden="true"></i>
                    <span v-html="i18n.bulkTemplate"></span>
                </button>
                <button
                    v-if="permissions?.admin"
                    @click="bulkActions.bulkPrint(printForm, actionsBtn)"
                    class="flex items-center gap-2 px-3 py-2 text-sm transition-colors duration-150 cursor-pointer text-nowrap hover:text-primary"
                >
                    <i class="fa-regular fa-print" aria-hidden="true"></i>
                    <span v-html="i18n.bulkPrint"></span>
                </button>
                <button
                    v-if="permissions?.delete"
                    @click="bulkActions.bulkDialog(urls.delete, actionsBtn)"
                    class="flex items-center gap-2 px-3 py-2 text-sm transition-colors duration-150 cursor-pointer text-error-content hover:bg-error focus-visible:bg-error rounded-lg"
                >
                    <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                    <span v-html="i18n.bulkDelete"></span>
                </button>
            </div>
        </div>

        <!-- Print form -->
        <form method="POST" :action="urls.print" ref="printForm">
            <input
                v-for="selected in bulkActions.selectedEntityIds()"
                type="hidden"
                name="model[]"
                :value="selected"
                :key="selected"
            />
            <input type="hidden" name="_token" :value="entityApi.csrf.value" />
        </form>
    </div>
</template>

<script setup lang="ts">
import {
    ref,
    computed,
    onMounted,
    onBeforeUnmount,
    onUpdated,
    nextTick,
    watch,
} from "vue";
import { TailwindPagination } from "laravel-vue-pagination";
import tippy from "tippy.js";
import ListingFilters from "./filters/ListingFilters.vue";
import { useListingFilters } from "./filters/useListingFilters";
import { filterParams, filtersFromUrl, isCleanUrl, listingUrl } from "./filters/filterState.js";
import EntityGrid from "./EntityGrid.vue";
import EntityTable from "./EntityTable.vue";
import MobileSheet from "../components/layout/MobileSheet.vue";
import MobileListSettings from "./MobileListSettings.vue";
import { useEntityApi } from "./composables/useEntityApi";
import { useBulkActions } from "./composables/useBulkActions";
import { useOrdering } from "./composables/useOrdering";
import { useLayout } from "./composables/useLayout";
import { useNesting } from "./composables/useNesting";
import { useColumns } from "./composables/useColumns";
import { usePerPage } from "./composables/usePerPage";

const props = defineProps<{
    api: string;
    module: string;
    mode: string;
    loadingLabel: string;
    filterConfig: Record<string, any> | null;
}>();

// State not in composables
const permissions = ref<any>(null);
const entityType = ref<any>({});
const urls = ref<any>({});
const templates = ref<any[]>([]);
const serverFilterCount = ref(0);
const filtersEnabled = ref(true);
const criteriaActive = ref(false);
const filterUrls = ref<any>({});
const bookmarkable = ref(false);
const features = ref<any>({});
const i18n = ref<any>({});
const emptyState = ref<any>(null);
const loading = ref(true);
const initialized = ref(false);
const mobilePanel = ref<string | null>(null);
const guestNameFilter = ref("");
const resultAnnouncement = ref("");
const initialModuleTitle = props.module;
const initialDocTitle = typeof document !== "undefined" ? document.title : "";
const activeBookmark = ref(
    typeof window !== "undefined" && new URLSearchParams(window.location.search).has("bookmark"),
);
const listingTitle = computed(() =>
    !activeBookmark.value && entityType.value?.plural ? entityType.value.plural : initialModuleTitle,
);
const mobilePanelTitle = computed(() => mobilePanel.value === "display" ? i18n.value.listSettings : mobilePanel.value === "templates" ? i18n.value.fromTemplate : i18n.value.actions);

// Template refs
const listingRef = ref<HTMLElement | null>(null);
const mobileFiltersTrigger = ref<HTMLElement | null>(null);
const desktopEmptyFiltersTrigger = ref<HTMLElement | null>(null);
const desktopActiveFiltersTrigger = ref<HTMLElement | null>(null);
const displayBtn = ref();
const displayMenu = ref();
const templateBtn = ref();
const templateMenu = ref();
const actionsBtn = ref();
const actionsMenu = ref();
const hiddenMenus = ref();
const printForm = ref();

const syncBookmarkTitle = () => {
    const hasBookmark = new URLSearchParams(window.location.search).has("bookmark");
    activeBookmark.value = hasBookmark;
    if (typeof document === "undefined") return;
    if (!hasBookmark && entityType.value?.plural && initialDocTitle.startsWith(initialModuleTitle)) {
        document.title = entityType.value.plural + initialDocTitle.slice(initialModuleTitle.length);
    } else if (hasBookmark && initialDocTitle) {
        document.title = initialDocTitle;
    }
};

const formatResultAnnouncement = (total: number): string => {
    const fi18n = props.filterConfig?.i18n;
    if (total === 0) return fi18n?.resultsEmpty || i18n.value.noResults || "0 results";
    if (total === 1) return (fi18n?.resultsSingle || ":count result").replace(":count", "1");
    return (fi18n?.resultsPlural || ":count results").replace(":count", String(total));
};

const setResultAnnouncement = (total: number) => {
    const text = formatResultAnnouncement(total);
    if (resultAnnouncement.value === text) {
        resultAnnouncement.value = "";
        nextTick(() => {
            resultAnnouncement.value = text;
        });
        return;
    }
    resultAnnouncement.value = text;
};

const initializeFromResponse = (response: any) => {
    if (!response || response.error || initialized.value) return;
    initialized.value = true;
    filtersEnabled.value = !!props.filterConfig && response.filters?.enabled;
    restoreFilters(response.filters?.values);
    guestNameFilter.value = response.filters?.name ?? "";
    filterUrls.value = response.filters?.urls ?? {};
    i18n.value = response.i18n;
    templates.value = response.templates;
    permissions.value = response.permissions;
    features.value = response.features ?? {};
    urls.value = response.urls;
    entityType.value = response.entityType;
    emptyState.value = response.emptyState ?? null;

    nestingComposable.setNested(response.nested);
    columnsComposable.setColumns(
        response.columns ?? [],
        response.columnPreferences ?? [],
    );

    if (response.urls?.preferences) {
        layoutOptions.preferencesUrl = response.urls.preferences;
        layoutOptions.csrf = response.csrf;
        nestingOptions.preferencesUrl = response.urls.preferences;
        nestingOptions.csrf = response.csrf;
        columnsOptions.preferencesUrl = response.urls.preferences;
        columnsOptions.csrf = response.csrf;
    }

    perPageComposable.setPerPage(response.preferences?.per_page ?? 25);
    perPageComposable.setSubscriber(
        response.subscription?.isSubscriber ?? false,
    );
    perPageComposable.setOptions(
        response.perPageOptions ?? [],
        response.subscriberPerPageOptions ?? [],
    );
    if (response.urls?.preferences) {
        perPageOptions.preferencesUrl = response.urls.preferences;
        perPageOptions.csrf = response.csrf;
        perPageOptions.subscribeUrl = response.subscription?.url ?? "";
    }
};

// Composables
const snapshotHistoryEntry = () => {
    const current = new URL(window.location.href);
    const clean = isCleanUrl(current.search);
    const keepCurrentUrl = clean || hasPendingNavigation();
    const snapped = keepCurrentUrl ? new URL(current.href) : listingUrl(current, getPreviousFilters());
    if (!keepCurrentUrl && current.searchParams.has("page")) {
        snapped.searchParams.set("page", current.searchParams.get("page")!);
    }
    if (!snapped.searchParams.has("order")) {
        const entries = Object.entries(orderingComposable.order.value);
        if (entries.length === 0) {
            snapped.searchParams.set("order", "clear");
        } else {
            const [prevField, prevDir] = entries[0];
            snapped.searchParams.set("order", prevField);
            if (prevDir.toLowerCase() === "desc") {
                snapped.searchParams.set("desc", "1");
            }
        }
    }
    if (!snapped.searchParams.has("pp")) {
        snapped.searchParams.set("pp", String(perPageComposable.perPage.value));
    }
    if (snapped.href !== current.href) {
        window.history.replaceState(window.history.state, "", snapped);
    }
};

const entityApi = useEntityApi({
    api: props.api,
    beforeNavigate: snapshotHistoryEntry,
    onRequest(meta) {
        resultAnnouncement.value = "";
        if (!meta?.isNavigation) {
            finishNavigation();
        }
    },
    onResponse(response) {
        entityApi.parent.value = response.parent;
        if (response.entityType) {
            entityType.value = response.entityType;
        }
        if (!initialized.value) {
            initializeFromResponse(response);
            nextTick(initAllDropdowns);
        } else if (props.filterConfig) {
            reconcileFromResponse(response.filters?.values);
        }
        syncBookmarkTitle();
        if (response.preferences?.per_page !== undefined) {
            perPageComposable.setPerPage(response.preferences.per_page);
        }
        if (!loading.value && response.entities?.meta?.total !== undefined) {
            setResultAnnouncement(response.entities.meta.total);
        }
        if (!response.filters) return;
        criteriaActive.value = response.filters.active;
        serverFilterCount.value = response.filters.count;
        bookmarkable.value = response.bookmarkable;
        orderingComposable.setOrder(response.order);
    },
});
const {
    expanded, values: filterValues, active, applied, pending: filterPending, confirmed: filterListingConfirmed,
    update: updateFilters, flush: flushFilters, clear: clearListingFilters,
    restore: restoreFilters, restorePreview: restoreFilterPreview, reconcileFromResponse,
    beginNavigation, finishNavigation, hasPendingNavigation, cancel: cancelFilters, getPrevious: getPreviousFilters,
} = useListingFilters(props.filterConfig, entityApi, { beforeNavigate: snapshotHistoryEntry });
const filtersConfirmed = computed(() =>
    props.filterConfig ? filterListingConfirmed.value : (!entityApi.fetching.value && !entityApi.apiError.value),
);
const filters = computed(() => props.filterConfig ? active.value.length : serverFilterCount.value);
const filtersTriggerLabel = computed(() => {
    const label = i18n.value.filters || props.filterConfig?.i18n?.title || "Filters";
    return filters.value > 0 ? `${label} (${filters.value})` : label;
});
const mobileNameValue = computed(() =>
    props.filterConfig ? (filterValues.value.name ?? "") : guestNameFilter.value,
);
const bulkActions = useBulkActions(entityApi.entities);

// Options objects are kept as references so their properties can be mutated
// after the API response provides the preferences URL and CSRF token
const layoutOptions = {
    initialMode: props.mode,
    currentApiUrl: entityApi.currentApiUrl,
    preferencesUrl: "",
    csrf: "",
    fetchEntities: (url: string) => entityApi.fetchEntities(url),
    addToUrl: entityApi.addToUrl,
    beforeNavigate: snapshotHistoryEntry,
};

const nestingOptions = {
    currentApiUrl: entityApi.currentApiUrl,
    preferencesUrl: "",
    csrf: "",
    fetchEntities: (url: string) => entityApi.fetchEntities(url),
    addToUrl: entityApi.addToUrl,
    beforeNavigate: snapshotHistoryEntry,
};

const columnsOptions = {
    preferencesUrl: "",
    csrf: "",
};

const perPageOptions = {
    currentApiUrl: entityApi.currentApiUrl,
    preferencesUrl: "",
    csrf: "",
    fetchEntities: (url: string) => entityApi.fetchEntities(url),
    addToUrl: entityApi.addToUrl,
    subscribeUrl: "",
    isSubscriber: false,
    beforeNavigate: snapshotHistoryEntry,
};

const orderingComposable = useOrdering({
    currentApiUrl: entityApi.currentApiUrl,
    fetchEntities: (url: string) => entityApi.fetchEntities(url),
    addToUrl: entityApi.addToUrl,
    beforeNavigate: snapshotHistoryEntry,
});

const layoutComposable = useLayout(layoutOptions);
const nestingComposable = useNesting(nestingOptions);
const columnsComposable = useColumns(columnsOptions);
const perPageComposable = usePerPage(perPageOptions);

// Computed
const sortableColumns = computed(() => {
    return [
        ...entityApi.columns.value.filter(
            (col: any) => col.sortable && col.label,
        ),
        { key: "created_at", label: i18n.value.createdAt },
        { key: "updated_at", label: i18n.value.updatedAt },
    ];
});

const toggleableColumns = computed(() => {
    return entityApi.columns.value.filter(
        (col: any) => !col.alwaysVisible && col.label,
    );
});

// Methods
const hasPermissions = () => permissions.value;

const focusFiltersTrigger = () => {
    const visibleTrigger = [
        mobileFiltersTrigger.value,
        desktopActiveFiltersTrigger.value,
        desktopEmptyFiltersTrigger.value,
    ].find((el) => el && el.getClientRects().length > 0);
    visibleTrigger?.focus();
};

const openFilters = () => {
    if (!filtersEnabled.value) return;
    expanded.value = !expanded.value;
};

const onMobileNameInput = (value: string) => {
    if (props.filterConfig) {
        updateFilters({ ...filterValues.value, name: value }, true);
        return;
    }
    guestNameFilter.value = value;
};

const onMobileNameSearch = (value: string) => {
    if (props.filterConfig && value === "") {
        updateFilters({ ...filterValues.value, name: "" }, false);
    }
};

const applyNameFilter = () => {
    if (props.filterConfig) {
        flushFilters();
        return;
    }
    const url = new URL(window.location.href);
    url.searchParams.delete("reset-filter");
    url.searchParams.delete("page");
    url.searchParams.set("name", guestNameFilter.value.trim());
    window.location.href = url.toString();
};

const startMobileSelecting = () => {
    mobilePanel.value = null;
    bulkActions.toggleSelecting();
};

const bookmark = () => {
    if (!filtersConfirmed.value) return;
    const url = new URL(urls.value.bookmark, window.location.origin);
    url.searchParams.set("m", layoutComposable.layout.value);
    if (props.filterConfig) {
        url.searchParams.set("filters", filterParams(applied.value).toString());
    }
    (window as any).openDialog("primary-dialog", url.toString());
};

const clearFilters = () => {
    if (props.filterConfig) {
        clearListingFilters();
        syncBookmarkTitle();
        return;
    }
    window.location.href = filterUrls.value.clear;
};

const clearFiltersFromCollapsed = () => {
    clearFilters();
    nextTick(() => focusFiltersTrigger());
};

const retryLastRequest = () => {
    resultAnnouncement.value = "";
    entityApi.retry();
};

const getEntities = async (page = 1) => {
    entityApi.loadPage(page);
    listingRef.value?.scrollIntoView({ behavior: "smooth", block: "start" });
};

const handleOrderBy = (field: string, sortKey?: string | null) => {
    orderingComposable.orderBy(field, sortKey);
};

const handleSelectPerPage = (n: number) => {
    perPageComposable.selectPerPage(n);
};

const navigateGridParent = (parentId: number | null) => {
    const hadParentFilter = Boolean(
        props.filterConfig
        && (filterValues.value.parent_id !== undefined || filterValues.value.parent_id_option !== undefined),
    );
    snapshotHistoryEntry();

    const destination = new URL(window.location.href);
    const hadUrlParentOption = destination.searchParams.has("parent_id_option");
    if (parentId !== null) {
        destination.searchParams.set("parent_id", String(parentId));
    } else {
        destination.searchParams.delete("parent_id");
    }
    destination.searchParams.delete("parent_id_option");
    destination.searchParams.delete("page");
    window.history.pushState({}, "", destination);

    if (props.filterConfig && (hadParentFilter || hadUrlParentOption) && !hasPendingNavigation()) {
        restoreFilters(filtersFromUrl(destination.search));
    }

    const apiUrl = entityApi.addToUrl(
        entityApi.currentApiUrl(),
        "children",
        "1",
    );
    entityApi.fetchEntities(apiUrl);
};

const handleGridNavigate = (entityId: number, _childrenUrl?: string) => {
    navigateGridParent(entityId);
};

const handleStartSelecting = (entityId: number) => {
    bulkActions.toggleSelecting();
    const entity = entityApi.entities.value.find((e: any) => e.id === entityId);
    if (entity) {
        entity.selected = true;
    } else {
        bulkActions.toggleChildId(entityId);
    }
};

const handleGridBack = () => {
    const parent = entityApi.parent.value;
    if (!parent) return;
    navigateGridParent(parent.parent_id ? Number(parent.parent_id) : null);
};

const handlePopState = () => {
    syncBookmarkTitle();
    resultAnnouncement.value = "";
    const params = new URLSearchParams(window.location.search);
    layoutComposable.layout.value = params.get("m") ?? props.mode;
    const clean = isCleanUrl(params);
    const popRevision = props.filterConfig
        ? (clean ? (() => {
            const rev = beginNavigation();
            restoreFilterPreview(filtersFromUrl(params));
            return rev;
        })() : beginNavigation())
        : 0;
    const url = entityApi.currentApiUrl();

    entityApi.fetchEntities(url, (response: any) => {
        if (props.filterConfig) {
            if (!restoreFilters(response.filters?.values, popRevision)) {
                finishNavigation();
            }
        } else {
            guestNameFilter.value = response.filters?.name ?? "";
        }
        nestingComposable.setNested(
            params.has("n")
                ? params.get("n") !== "0"
                : (response.nested ?? nestingComposable.nested.value),
        );
    }, { isNavigation: true });
};

// Tippy dropdowns
let tippyInstances: any[] = [];

const closeDisplayMenu = () => {
    const instance = tippyInstances.find(
        (dropdown) => dropdown.reference === displayBtn.value,
    );
    instance?.hide();
};

const switchNestingMode = (nested: boolean) => {
    nestingComposable.selectMode(nested);
    closeDisplayMenu();
};

const switchLayoutMode = (grid: boolean) => {
    layoutComposable.selectLayout(grid);
    closeDisplayMenu();
};

const destroyAllTippy = () => {
    tippyInstances.forEach((instance) => {
        const content = instance.props.content;
        if (content instanceof Element && hiddenMenus.value) {
            hiddenMenus.value.appendChild(content);
        }
        instance.destroy();
    });
    tippyInstances = [];
};

const initTippyDropdown = (btnRef: any, menuRef: any, placement = "bottom") => {
    if (!btnRef.value || !menuRef.value) return;
    const instance = tippy(btnRef.value, {
        content: menuRef.value,
        theme: "kanka-dropdown",
        placement: placement,
        interactive: true,
        trigger: "click",
        allowHTML: true,
        arrow: true,
        zIndex: 890,
    });
    tippyInstances.push(instance);
};

const initAllDropdowns = () => {
    destroyAllTippy();
    initTippyDropdown(displayBtn, displayMenu, "bottom-end");
    initTippyDropdown(templateBtn, templateMenu, "bottom-end");
    initTippyDropdown(actionsBtn, actionsMenu, "bottom-end");
};

// Lifecycle
onMounted(() => {
    entityApi.loadInitial().then((response: any) => {
        initializeFromResponse(response);
        loading.value = false;
    });
    window.addEventListener("keydown", handleKeydown);
    window.addEventListener("popstate", handlePopState);
});

watch(loading, (val) => {
    if (!val)
        nextTick(() => {
            initAllDropdowns();
        });
});

watch(
    () => bulkActions.selecting.value,
    () => {
        nextTick(initAllDropdowns);
    },
);

watch(
    () => layoutComposable.layout.value,
    () => {
        nextTick(initAllDropdowns);
    },
);

const handleKeydown = (e: KeyboardEvent) => {
    if (e.key === "Escape" && bulkActions.selecting.value) {
        bulkActions.toggleSelecting();
    }
};

onBeforeUnmount(() => {
    window.removeEventListener("keydown", handleKeydown);
    window.removeEventListener("popstate", handlePopState);
    destroyAllTippy();
});

onUpdated(() => {
    (window as any).ajaxTooltip?.();
});
</script>
