import 'leaflet/dist/leaflet.css'
import '../../../public/vendor/leaflet/leaflet.layerstree.css'
import 'leaflet.markercluster/dist/MarkerCluster.css'
import 'leaflet.markercluster/dist/MarkerCluster.Default.css'
import '../leaflet/layerTreePlugin.js'
import { createApp } from 'vue'
import VueTippy from 'vue-tippy'
import MapExplorer from '../components/maps/MapExplorer.vue'
import { extractElementProps } from '../utility/extractElementProps.js'

const container = document.getElementById('map-explorer')
const el = container?.querySelector('map-explorer')
if (container && el) {
    createApp(MapExplorer, extractElementProps(el, MapExplorer))
        .use(VueTippy, { theme: 'kanka', defaultProps: { interactive: true, allowHTML: true } })
        .mount(container)
}
