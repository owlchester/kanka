import { createApp } from 'vue'
import VueTippy from 'vue-tippy'
import EntityName from "../components/fields/EntityName.vue"
import { mountOnce } from '../utility/mountOnce'
import { extractElementProps } from '../utility/extractElementProps'

export const loadEntityName = () => {
    document.querySelectorAll('.field-entity-name').forEach(element => {
        const tag = element.querySelector('entity-name')
        if (!tag) {
            return
        }
        mountOnce(element, () => createApp(EntityName, extractElementProps(tag, EntityName))
            .use(VueTippy, { defaultProps: { interactive: true } }))
    })
}
