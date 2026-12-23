<template>
    <select ref="input" class="w-full" :multiple="field.multiple" :aria-label="field.label"></select>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, watch } from 'vue'
import TomSelect from 'tom-select'
import { createRemotePagination } from '../../components/tomSelectPagination.js'

const props = defineProps({
    field: Object,
    labels: Object,
    value: [Array, String],
    i18n: Object,
    inputId: String,
})
const emit = defineEmits(['change'])
const input = ref()
let select

function sync() {
    const ids = props.value ? [].concat(props.value).map(String) : []
    if (JSON.stringify(ids) === JSON.stringify(select.items)) return
    for (const id of ids) {
        select.addOption({ id, text: props.labels[id] || '#' + id })
    }
    select.setValue(ids, true)
}

onMounted(() => {
    const remote = createRemotePagination(props.field.route)
    select = new TomSelect(input.value, {
        valueField: 'id',
        labelField: 'text',
        searchField: 'text',
        plugins: props.field.multiple
            ? { remove_button: { title: props.i18n.remove } }
            : { clear_button: { title: props.i18n.remove } },
        closeAfterSelect: !props.field.multiple,
        placeholder: props.field.placeholder || props.i18n.search,
        preload: 'focus',
        loadThrottle: 300,
        maxOptions: remote.maxOptions,
        score: remote.score,
        load: remote.load,
        render: { no_results: (_, escape) => '<div class="no-results">' + escape(props.i18n.empty) + '</div>' },
    })
    remote.attach(select)
    select.control_input.setAttribute('aria-label', props.field.label)
    if (props.inputId) select.control_input.id = props.inputId
    let dropdownWasOpenOnEscape = false
    select.wrapper.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') dropdownWasOpenOnEscape = select.isOpen
    }, true)
    select.wrapper.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && dropdownWasOpenOnEscape) {
            dropdownWasOpenOnEscape = false
            event.stopPropagation()
        }
    })
    sync()
    select.on('change', value => {
        const labels = Object.fromEntries(select.items.map(id => [id, select.options[id].text]))
        emit('change', value, labels)
    })
})

watch(() => props.value, sync)
onBeforeUnmount(() => select?.destroy())
</script>
