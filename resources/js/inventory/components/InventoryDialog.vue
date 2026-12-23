<template>
    <dialog
        ref="dialog"
        class="dialog w-full bg-base-100 text-base-content shadow-sm pb-[env(safe-area-inset-bottom,0px)]!"
        :class="drawer ? 'ml-auto! mr-0! h-dvh max-h-dvh! [max-inline-size:100vw]! sm:[max-inline-size:440px]! max-w-full! sm:max-w-[440px]!' : 'rounded-t-2xl md:rounded-2xl mx-auto [max-inline-size:100vw]! md:[max-inline-size:min(90vw,var(--dialog-max-w,48rem))]!'"
        :aria-labelledby="titleId"
        @cancel.prevent="dismiss"
        @click.self="dismiss"
    >
        <header class="flex gap-4 items-center p-4 md:p-6 justify-between">
            <div class="dialog-heading grow flex flex-col gap-1">
                <h4 :id="titleId" class="text-lg font-normal">{{ title }}</h4>
            </div>
            <slot name="status" />
            <button
                type="button"
                class="text-2xl opacity-60 hover:opacity-100 hover:bg-base-200 focus:bg-base-200 cursor-pointer size-11 sm:size-8 shrink-0 flex items-center justify-center rounded-lg"
                :aria-label="closeLabel"
                :disabled="busy"
                @click="dismiss"
            >
                <svg class="size-3" aria-hidden="true" viewBox="0 0 14 14" fill="none">
                    <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                </svg>
            </button>
        </header>
        <slot />
    </dialog>
</template>

<script setup>
import { onBeforeUnmount, onMounted, ref, useId } from 'vue';

const props = defineProps({
    title: { type: String, required: true },
    closeLabel: { type: String, required: true },
    busy: Boolean,
    drawer: Boolean,
});
const emit = defineEmits(['close']);
const titleId = useId();
const dialog = ref(null);

function dismiss() {
    if (!props.busy) emit('close');
}

onMounted(() => dialog.value.showModal());
onBeforeUnmount(() => dialog.value.close());
</script>
