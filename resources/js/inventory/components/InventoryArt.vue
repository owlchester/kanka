<template>
    <span class="inline-flex shrink-0 items-center justify-center overflow-hidden bg-base-200" aria-hidden="true">
        <img v-if="src && failed !== src" :src="src" alt="" loading="lazy"
             class="w-full h-full object-cover" @error="failed = src" />
        <i v-else class="inline-flex! size-[1.55em] items-center justify-center rounded-full" :class="inventoryIcon(item)"></i>
    </span>
</template>

<script setup>
import { computed, ref } from 'vue';
import { inventoryIcon } from '../utils/art.js';

const props = defineProps({
    item: { type: Object, required: true },
    thumbnail: Boolean,
});

const failed = ref(null);
const src = computed(() => (props.thumbnail && props.item.thumb_url) || props.item.image_url || props.item.image);
</script>
