<template>
    <div
        class="kanka-ft-node flex flex-col justify-center px-3 py-2 select-none"
        :class="nodeClasses"
    >
        <Handle type="target" :position="targetPos" />
        <Handle type="source" :position="sourcePos" />

        <div class="flex items-center gap-2.5 min-w-0">
            <div class="shrink-0">
                <img
                    v-if="person.thumb"
                    :src="person.thumb"
                    :alt="person.name"
                    class="rounded-full object-cover bg-base-200"
                    :class="compact ? 'w-8 h-8' : 'w-10 h-10'"
                    loading="lazy"
                />
                <div
                    v-else
                    class="rounded-full bg-base-200 flex items-center justify-center text-neutral-content"
                    :class="compact ? 'w-8 h-8 text-xs' : 'w-10 h-10 text-sm'"
                >
                    <i class="fa-regular fa-user" aria-hidden="true"></i>
                </div>
            </div>

            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-1 min-w-0">
                    <a
                        :href="person.url"
                        class="font-semibold text-sm truncate hover:underline text-base-content"
                        @click.stop
                    >
                        {{ person.name }}
                    </a>
                </div>

                <div v-if="!compact && person.title" class="text-xs text-neutral-content truncate mt-0.5">
                    {{ person.title }}
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed } from "vue";
import { Handle, Position } from "@vue-flow/core";

const props = defineProps({
    id: { type: String, required: true },
    data: { type: Object, required: true },
});

const person = computed(() => props.data.person || {});
const compact = computed(() => Boolean(props.data.compact));
const sourcePos = computed(() => (props.data.direction === "LR" ? Position.Right : Position.Bottom));
const targetPos = computed(() => (props.data.direction === "LR" ? Position.Left : Position.Top));

const nodeClasses = computed(() => {
    const classes = [];
    if (compact.value) {
        classes.push("kanka-ft-node--compact");
    }
    if (person.value.is_focus) {
        classes.push("kanka-ft-node--selected");
    }
    return classes;
});
</script>
