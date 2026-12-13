import { createApp } from 'vue';
import VueKonva from 'vue-konva';
import Whiteboard from './components/whiteboards/Whiteboard.vue';
import VueTippy from 'vue-tippy';
import { extractElementProps } from './utility/extractElementProps.js';

const container = document.getElementById('whiteboard');
const el = container?.querySelector('whiteboard');
if (container && el) {
    createApp(Whiteboard, extractElementProps(el, Whiteboard))
        .use(VueKonva)
        .use(VueTippy, {
            defaultProps: {
                interactive: true,
                allowHTML: true,
            },
        })
        .mount(container);
}
