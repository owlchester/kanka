import { createApp, h, ref } from "vue";
import ColourPicker from "../components/maps/ColourPicker.vue";
import { mountOnce } from "../utility/mountOnce";

export function initFormColourPickers() {
    document.querySelectorAll("[data-colour-picker]").forEach((element) => {
        mountOnce(element, () => {
            const colour = ref(element.dataset.colour || "");
            const props = {
                name: element.dataset.name || null,
                label: element.dataset.label || "",
                appendTo: element.dataset.appendTo || "body",
                storageKey: element.dataset.storageKey || undefined,
                clearable: element.dataset.clearable === "1" || element.dataset.clearable === "true",
                clearLabel: element.dataset.clearLabel || undefined,
            };

            element.addEventListener("colour-picker:set", (event) => {
                colour.value = event.detail ?? "";
            });

            return createApp({
                render: () => h(ColourPicker, {
                    ...props,
                    colour: colour.value,
                    onChange: (value) => {
                        colour.value = value ?? "";
                    },
                }),
            });
        });
    });
}

initFormColourPickers();
window.onEvent(initFormColourPickers);
