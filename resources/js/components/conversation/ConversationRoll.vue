<template>
    <div
        class="@container/roll max-w-lg overflow-hidden rounded-xl bg-base-200/70"
        :class="fresh && !reading ? 'motion-safe:animate-[conversation-roll-in_320ms_ease-out]' : ''"
    >
        <div class="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-0.5 px-2 py-1.5 @[18rem]/roll:flex-nowrap @sm/roll:gap-3">
            <div
                class="relative grid min-h-11 min-w-11 shrink-0 place-items-center rounded-lg px-1.5"
                :class="[
                    highlight === 'crit' ? 'bg-success/20' : highlight === 'fumble' ? 'bg-error/20' : 'bg-primary/10',
                    fresh && highlight && !reading && 'motion-safe:animate-[conversation-roll-celebrate_480ms_ease-out]',
                ]"
            >
                <i class="fa-solid fa-dice-d20 absolute text-4xl opacity-15" aria-hidden="true"></i>
                <span v-if="metadata?.total != null" class="relative text-xl leading-none font-bold tabular-nums">
                    <span class="sr-only">{{ trans.roll_total || 'Total' }}: </span>{{ metadata.total }}
                </span>
            </div>
            <div class="min-w-0 grow basis-[calc(100%-3.5rem)] @[18rem]/roll:basis-0">
                <strong v-if="metadata?.label" class="block wrap-anywhere">{{ metadata.label }}</strong>
                <code class="text-xs wrap-anywhere text-base-content/80">{{ metadata?.expression ?? message.message }}</code>
                <span v-if="highlight === 'crit' || highlight === 'fumble'" class="ms-1 inline-block rounded px-1.5 text-xs font-semibold"
                    :class="highlight === 'crit' ? 'bg-success/20' : 'bg-error/20'">
                    {{ highlight === 'crit' ? trans.roll_crit : trans.roll_fumble }}
                </span>
            </div>
            <button v-if="!reading && canReroll" type="button" :class="action" :title="trans.roll_reroll" :aria-label="trans.roll_reroll" :disabled="busy" @click="emit('reroll')">
                <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                <span class="@[18rem]/roll:hidden @sm/roll:inline">{{ trans.roll_reroll }}</span>
            </button>
            <button v-if="!reading && hasBreakdown" type="button" :class="action" :title="trans.roll_details" :aria-label="trans.roll_details" :aria-expanded="expanded" @click="expanded = !expanded">
                <i class="fa-solid fa-chevron-down motion-safe:transition-transform" :class="{ 'rotate-180': expanded }" aria-hidden="true"></i>
            </button>
        </div>
        <div v-if="!reading && expanded && hasBreakdown" class="flex flex-col gap-2 px-3 pb-3">
            <code v-if="metadata.resolved && metadata.resolved !== metadata.expression" class="text-xs wrap-anywhere text-base-content/75">
                {{ trans.roll_resolved }}: {{ metadata.resolved }}
            </code>
            <code v-if="metadata.breakdown" class="text-xs wrap-anywhere text-base-content/75">
                <template v-for="(part, index) in breakdownParts" :key="index"><s v-if="index % 2">{{ part }}</s><template v-else>{{ part }}</template></template>
            </code>
            <div v-for="(term, termIndex) in metadata.rolls" :key="termIndex" class="flex min-w-0 flex-wrap items-center gap-1.5 font-mono text-xs tabular-nums">
                <span class="me-1 text-base-content/80">{{ term.notation }}</span>
                <span v-for="(value, index) in term.kept" :key="`kept-${index}`" class="min-w-6 rounded bg-base-100 px-1.5 py-0.5 text-center">{{ value }}</span>
                <span v-for="(value, index) in term.dropped" :key="`dropped-${index}`" class="min-w-6 rounded border border-base-content/15 px-1.5 py-0.5 text-center text-base-content/70">
                    <span class="sr-only">{{ trans.roll_dropped }}: </span><s>{{ value }}</s>
                </span>
            </div>
        </div>
    </div>
</template>

<script setup>
import { computed, ref } from 'vue'

const props = defineProps({
    message: Object,
    reading: Boolean,
    fresh: Boolean,
    canReroll: Boolean,
    busy: Boolean,
    trans: Object,
})
const emit = defineEmits(['reroll'])
const action = 'inline-flex min-h-9 min-w-9 shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-lg px-2 text-xs font-medium text-base-content/75 hover:bg-base-100 hover:text-base-content disabled:opacity-50'
const expanded = ref(false)

const metadata = computed(() => props.message.metadata)
const highlight = computed(() => metadata.value?.highlight)
const breakdownParts = computed(() => metadata.value?.breakdown?.split(/~~(-?\d+)~~/) ?? [])
const hasBreakdown = computed(() => metadata.value?.breakdown || metadata.value?.rolls?.length
    || (metadata.value?.resolved && metadata.value.resolved !== metadata.value.expression))
</script>

<style>
@keyframes conversation-roll-in {
    from {
        opacity: 0.6;
        transform: translateY(4px);
    }
}
@keyframes conversation-roll-celebrate {
    45% { transform: rotate(-4deg) scale(1.12); }
}
</style>
