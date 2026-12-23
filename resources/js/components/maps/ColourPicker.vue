<template>
    <div class="flex flex-col gap-2">
        <label v-if="label" class="text-xs font-semibold uppercase tracking-wide text-neutral-content">{{ label }}</label>

        <input v-if="name" type="hidden" :name="name" :value="selectedColour" />

        <div class="flex flex-wrap gap-1.5">
            <button
                v-for="swatch in swatches"
                :key="swatch"
                type="button"
                class="w-7 h-7 rounded-lg cursor-pointer border-2"
                :style="swatchStyle(swatch)"
                :aria-label="swatch"
                :aria-pressed="isSelected(swatch)"
                :title="swatch"
                @click="selectColour(swatch)"
            />

            <div class="marker-colour-trigger">
                <button type="button" class="w-7 h-7 rounded-lg cursor-pointer border-base-200 border-2 flex items-center justify-center text-base-content bg-base-200" @click="openPicker">
                    <i class="fa-solid fa-palette" aria-hidden="true" />
                </button>

                <input
                    ref="colorisInput"
                    type="text"
                    class="marker-colour-input"
                    :data-append-to="appendTo"
                    tabindex="-1"
                    aria-hidden="true"
                />
            </div>

            <button
                v-if="clearable && selectedColour"
                type="button"
                class="w-7 h-7 rounded-lg cursor-pointer border-base-200 border-2 flex items-center justify-center text-neutral-content bg-base-200 hover:text-error-content"
                :aria-label="clearLabel"
                :title="clearLabel"
                @click="clearColour"
            >
                <i class="fa-solid fa-xmark" aria-hidden="true" />
            </button>
        </div>
    </div>
</template>

<style>
.marker-colour-trigger {
    position: relative;
    width: 2.25rem;
    height: 2.25rem;
}

.marker-colour-trigger .clr-field {
    position: absolute;
    inset: 0;
    display: block;
    opacity: 0;
    pointer-events: none;
}

.marker-colour-trigger .clr-field button {
    display: none;
}

.clr-picker {
    z-index: 1200 !important;
}
</style>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from "vue";
import Coloris from "@melloware/coloris";
import "@melloware/coloris/dist/coloris.css";
import {
    buildSwatches,
    DEFAULT_RECENT_COLOURS_KEY,
    loadRecentColours,
    saveRecentColour,
} from "../../utility/recentColours.js";

const props = defineProps({
    colour: { type: String, default: null },
    label: { type: String, default: "" },
    name: { type: String, default: null },
    appendTo: { type: String, default: "body" },
    storageKey: { type: String, default: DEFAULT_RECENT_COLOURS_KEY },
    clearable: { type: Boolean, default: false },
    clearLabel: { type: String, default: "Remove" },
});

const emit = defineEmits(["change"]);

const selectedColour = ref(props.colour || "");
const recentColours = ref(loadRecentColours(props.storageKey));
const colorisInput = ref(null);

const swatches = computed(() =>
    buildSwatches(recentColours.value, { initialColour: props.colour }),
);

function isSelected(swatch) {
    return selectedColour.value.toLowerCase() === swatch.toLowerCase();
}

function swatchStyle(swatch) {
    const selected = isSelected(swatch);

    return {
        backgroundColor: swatch,
        borderColor: selected ? "var(--color-base-content)" : swatch,
        outline: selected ? `2px solid ${swatch}` : "none",
        outlineOffset: 0,
    };
}

function addToRecents(hex) {
    recentColours.value = saveRecentColour(hex, recentColours.value, props.storageKey);
}

function selectColour(hex) {
    selectedColour.value = hex;
    addToRecents(hex);
    emit("change", hex);
}

function clearColour() {
    selectedColour.value = "";
    emit("change", "");
}

function openPicker() {
    Coloris({
        parent: colorisInput.value.dataset.appendTo || "body",
        clearButton: props.clearable,
        closeButton: true,
        swatches: [],
    });
    colorisInput.value.click();
}

function onColorisInput(event) {
    selectedColour.value = event.target.value || "";
    emit("change", selectedColour.value);
}

function onColorisCommit(event) {
    const value = event.target.value || "";
    selectedColour.value = value;
    if (value) {
        addToRecents(value);
    }
    emit("change", value);
}

function onColorisClose(event) {
    event.stopPropagation();
}

onMounted(() => {
    Coloris({
        el: ".marker-colour-input",
        theme: "pill",
        alpha: false,
        format: "hex",
        clearButton: props.clearable,
        closeButton: true,
        swatches: [],
    });

    colorisInput.value.value = selectedColour.value;
    colorisInput.value.addEventListener("input", onColorisInput);
    colorisInput.value.addEventListener("change", onColorisCommit);
    colorisInput.value.addEventListener("close", onColorisClose);
});

watch(() => props.colour, (colour) => {
    selectedColour.value = colour || "";
});

watch(() => props.storageKey, (storageKey) => {
    recentColours.value = loadRecentColours(storageKey);
});

watch(selectedColour, (colour) => {
    if (colorisInput.value && colorisInput.value.value !== colour) {
        colorisInput.value.value = colour;
    }
});

onBeforeUnmount(() => {
    colorisInput.value?.removeEventListener("input", onColorisInput);
    colorisInput.value?.removeEventListener("change", onColorisCommit);
    colorisInput.value?.removeEventListener("close", onColorisClose);
});
</script>
