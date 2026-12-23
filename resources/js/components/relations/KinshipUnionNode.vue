<template>
    <div
        class="kanka-ft-union select-none"
        :class="{ 'kanka-ft-union--clickable': canEdit }"
        :style="unionStyle"
        :title="unionTitle"
        :role="canEdit ? 'button' : undefined"
        :tabindex="canEdit ? 0 : undefined"
        @click.stop="openEdit"
        @keydown.enter.prevent="openEdit"
        @keydown.space.prevent="openEdit"
    >
        <Handle type="target" :position="targetPos" />
        <Handle type="source" :position="sourcePos" />

        <i :class="unionIcon" aria-hidden="true"></i>
        <span v-if="union.role" class="truncate max-w-[90px] font-medium text-base-content">
            {{ union.role }}
        </span>

        <button
            v-if="canAddChild"
            type="button"
            class="kanka-ft-action-btn"
            :class="isLR ? 'kanka-ft-action-btn--right' : 'kanka-ft-action-btn--bottom'"
            :title="strings.add_child"
            :aria-label="strings.add_child"
            @click.stop="openAddChild"
        >
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
        </button>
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
const strings = computed(() => props.data.strings || {});
const isLR = computed(() => props.data.direction === "LR");
const interactive = computed(() => Boolean(props.data.interactive));
const canEdit = computed(() => Boolean(interactive.value && union.value.edit_url));
const canAddChild = computed(() => Boolean(interactive.value && union.value.create_child_url));
const sourcePos = computed(() => (isLR.value ? Position.Right : Position.Bottom));
const targetPos = computed(() => (isLR.value ? Position.Left : Position.Top));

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
    return union.value.role || typeLabel || (canEdit.value ? strings.value.edit_relation : "");
});

const unionStyle = computed(() => {
    if (!union.value.colour) {
        return {};
    }
    return { "--ft-colour": union.value.colour };
});

function openEdit() {
    if (!canEdit.value) {
        return;
    }
    window.openDialog?.("primary-dialog", union.value.edit_url);
}

function openAddChild() {
    if (!canAddChild.value) {
        return;
    }
    window.openDialog?.("primary-dialog", union.value.create_child_url);
}
</script>
