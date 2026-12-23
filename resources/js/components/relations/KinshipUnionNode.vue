<template>
    <div
        class="kanka-ft-union select-none"
        :style="unionStyle"
        :title="unionTitle"
    >
        <Handle type="target" :position="targetPos" />
        <Handle type="source" :position="sourcePos" />

        <i :class="unionIcon" aria-hidden="true"></i>
        <span v-if="union.role" class="truncate max-w-[90px] font-medium text-base-content">
            {{ union.role }}
        </span>
    </div>
</template>

<script setup>
import { computed } from "vue";
import { Handle, Position } from "@vue-flow/core";

const props = defineProps({
    id: { type: String, required: true },
    data: { type: Object, required: true },
});

const union = computed(() => props.data.union || {});
const subtypes = computed(() => props.data.subtypes || {});
const sourcePos = computed(() => (props.data.direction === "LR" ? Position.Right : Position.Bottom));
const targetPos = computed(() => (props.data.direction === "LR" ? Position.Left : Position.Top));

const unionIcon = computed(() => {
    switch (union.value.type) {
        case "divorced":
            return "fa-solid fa-heart-crack text-error";
        case "widowed":
            return "fa-regular fa-heart-crack text-neutral-content";
        case "affair":
            return "fa-solid fa-bolt text-warning";
        case "betrothed":
            return "fa-regular fa-gem text-info";
        case "married":
            return "fa-solid fa-ring text-primary";
        case "coparent":
            return "fa-solid fa-users text-neutral-content";
        default:
            return "fa-regular fa-handshake text-primary";
    }
});

const unionTitle = computed(() => {
    const typeLabel = subtypes.value[union.value.type] || "";
    if (union.value.role && typeLabel) {
        return `${typeLabel}: ${union.value.role}`;
    }
    return union.value.role || typeLabel;
});

const unionStyle = computed(() => {
    if (!union.value.colour) {
        return {};
    }
    return { "--ft-colour": union.value.colour };
});
</script>
