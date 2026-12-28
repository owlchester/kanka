<template>
    <span class="inline-flex items-center gap-1.5 tabular-nums whitespace-nowrap">
        <span v-if="parsed?.max && parsed.max <= 8" aria-hidden="true" class="inline-flex gap-1">
            <span v-for="i in parsed.max" :key="i" class="size-1.5 rotate-45 rounded-[1px]"
                :class="i <= parsed.current ? 'bg-accent' : 'bg-neutral-content/25'"></span>
        </span>
        <span v-else-if="parsed?.max" aria-hidden="true" class="w-10 h-1.5 overflow-hidden rounded-full bg-neutral-content/20">
            <span class="block h-full bg-accent" :style="{width: Math.min(100, 100 * parsed.current / parsed.max) + '%'}"></span>
        </span>
        <i v-else class="fa-regular fa-bolt text-accent" aria-hidden="true"></i>
        {{ charges }}
    </span>
</template>

<script setup>
import { computed } from 'vue';
import { parseCharges } from '../utils/metrics.js';

const props = defineProps({ charges: { type: String, required: true } });
const parsed = computed(() => parseCharges(props.charges));
</script>
