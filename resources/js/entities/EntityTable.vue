<template>
    <div class="w-full overflow-x-auto">
        <table class="table table-entities mobile-entity-list mb-0 w-full bg-base-100 rounded-2xl"
               :role="nested ? 'treegrid' : 'grid'">
            <thead class="hidden md:table-header-group">
                <tr>
                    <th class="w-8" :class="selecting ? '' : 'hidden sm:table-cell'">
                        <input v-if="selecting" type="checkbox" :aria-label="i18n.selectAll"
                               :indeterminate="!allSelected && entities.some(entity => entity.selected)"
                               :checked="allSelected" @change="$emit('toggleAll')" />
                    </th>
                    <th v-if="nested && entityType?.is_nested" class="w-8"></th>
                    <th v-for="col in visibleColumns" :key="col.key"
                        :class="headerClass(col)"
                        :aria-sort="sortDirection(col)">
                        <button v-if="col.sortable" @click="$emit('orderBy', col.key, col.sortKey)"
                                class="flex items-center gap-1 hover:text-primary focus-visible:text-primary transition-colors duration-150">
                            <span v-html="col.label"></span>
                            <i aria-hidden="true" v-if="isOrdering(col.sortKey || col.key)" :class="orderByIcon(col.sortKey || col.key)"></i>
                            <i v-else class="fa-regular fa-sort opacity-50" aria-hidden="true"></i>
                        </button>
                        <span v-else v-html="col.label"></span>
                    </th>
                    <th class="w-10"></th>
                </tr>
            </thead>
            <tbody>
                <template v-for="(entity, idx) in entities" :key="entity.id">
                    <EntityRow
                        :entity="entity"
                        :visible-columns="visibleColumns"
                        :selecting="selecting"
                        :nested="nested"
                        :i18n="i18n"
                        :features="features"
                        :show-expand-column="nested && entityType?.is_nested"
                        :on-toggle-child="onToggleChild"
                        @start-selecting="(id: number) => $emit('startSelecting', id)"
                    />
                    <!-- Ad row -->
                    <tr v-if="ads.enabled && (idx + 1) % ads.frequency === 0" class="adrow">
                        <td :colspan="totalColumns" class="adrow">
                            <EntityAdSlot :idx="idx" variant="table" :label="i18n.advertisement" />
                        </td>
                    </tr>
                </template>
                <tr v-if="entities.length === 0">
                    <td :colspan="totalColumns" class="italic" v-html="i18n.noResults"></td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import EntityRow from './EntityRow.vue'
import EntityAdSlot from './EntityAdSlot.vue'

const props = defineProps<{
    entities: any[]
    visibleColumns: any[]
    selecting: boolean
    allSelected: boolean
    nested: boolean
    i18n: any
    entityType: any
    features: any
    ads: { enabled: boolean; frequency: number }
    isOrdering: (field: string) => boolean
    isOrderingAscending: (field: string) => boolean
    orderByIcon: (field: string) => string
    onToggleChild?: (id: number) => void
}>()

defineEmits<{
    orderBy: [field: string, sortKey?: string | null]
    toggleAll: []
    startSelecting: [entityId: number]
}>()

const totalColumns = computed(() => {
    let count = props.visibleColumns.length + 1 // +1 for actions column
    count++ // checkbox column is always rendered (hidden on desktop when not selecting)
    if (props.nested && props.entityType?.is_nested) count++
    return count
})

const sortDirection = (col: any) => {
    const key = col.sortKey || col.key
    if (!col.sortable || !props.isOrdering(key)) return undefined
    return props.isOrderingAscending(key) ? 'ascending' : 'descending'
}

const headerClass = (col: any): string => {
    if (col.type === 'avatar') return 'w-10'
    if (col.type === 'name') return 'dg-name'
    if (col.type === 'private') return 'w-10 text-center'
    if (col.type === 'icon') return 'w-10 text-center'
    if (col.type === 'explore') return 'w-10 text-center'
    if (col.type === 'draw') return 'w-10 text-center'
    return 'hidden lg:table-cell'
}
</script>
