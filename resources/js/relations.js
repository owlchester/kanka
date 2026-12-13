import { createApp } from 'vue'
import Map from './components/relations/Map.vue'
import { extractElementProps } from './utility/extractElementProps.js'

const container = document.getElementById('relations-map')
const el = container?.querySelector('relations-map')
if (container && el) {
    createApp(Map, extractElementProps(el, Map)).mount(container)
}
