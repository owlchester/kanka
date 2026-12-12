<template>
    <Teleport to="body">
        <dialog ref="dialog" class="dialog mx-auto w-[30rem] max-w-[94vw] rounded-t-2xl bg-base-100 text-base-content shadow-xl md:rounded-2xl" aria-labelledby="participants-title" @click.self="dialog.close()">
            <div class="flex max-h-[85dvh] flex-col gap-3 p-4 md:p-6">
                <header class="flex items-center justify-between gap-2">
                    <h4 id="participants-title" class="text-lg font-medium">{{ trans.participants }} ({{ items.length }})</h4>
                    <button type="button" class="btn2 btn-ghost btn-sm" :aria-label="trans.close" @click="dialog.close()"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                </header>
                <p v-if="online.length" class="text-sm text-base-content/75">
                    <i class="fa-solid fa-circle text-xs text-success" aria-hidden="true"></i>
                    {{ trans.online_now }}: {{ online.map(item => item.name).join(', ') }}
                </p>
                <div v-if="canManage && target === 'entity' && mentionUrl">
                    <input v-model="query" type="search" class="w-full rounded-lg text-sm" :placeholder="trans.search_entity" :aria-label="trans.search_entity" :disabled="busy">
                    <div v-if="query.trim().length >= 2" class="mt-1 max-h-44 overflow-y-auto rounded-lg bg-base-200 p-1">
                        <button v-for="item in results" :key="item.id" type="button" class="flex w-full items-center gap-2 rounded-lg px-2 py-2 text-left text-sm hover:bg-base-100"
                            :disabled="busy" @click="update({ entity_ids: [item.id] })">
                            <img v-if="item.image" :src="item.image" alt="" class="size-7 rounded-full object-cover">
                            <span class="grow truncate">{{ item.name }}</span>
                            <span class="text-xs text-base-content/70">{{ item.type }}</span>
                            <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        </button>
                        <p v-if="!results.length" class="p-2 text-sm text-base-content/70">
                            <i v-if="searching" class="fa-solid fa-spinner fa-spin"></i>
                            <template v-else>{{ trans.no_results }}</template>
                        </p>
                    </div>
                </div>
                <div v-else-if="canManage && available.length" class="flex items-center gap-2">
                    <select v-model="selected" class="min-w-0 grow text-sm" :aria-label="trans.add_participant" :disabled="busy">
                        <option :value="null" disabled>{{ trans.add_participant }}</option>
                        <option v-for="item in available" :key="item.id" :value="item.id">{{ item.name }}</option>
                    </select>
                    <button type="button" class="btn2 btn-primary btn-sm" :disabled="!selected || busy" @click="update({ user_ids: [selected] })">{{ trans.add_participant }}</button>
                </div>
                <p v-if="failed" class="text-sm text-error-content" role="alert">{{ trans.request_failed }}</p>
                <p v-else-if="!items.length" class="py-3 text-center text-sm text-base-content/70">{{ trans.no_participants }}</p>
                <ul v-if="items.length" class="m-0 min-h-0 list-none overflow-y-auto p-0">
                    <li v-for="item in items" :key="item.id" class="flex items-center gap-3 py-1 text-sm">
                        <img v-if="item.avatar" :src="item.avatar" alt="" class="size-9 rounded-full object-cover">
                        <span v-else class="grid size-9 shrink-0 place-items-center rounded-full bg-base-200 font-semibold uppercase">{{ item.name.slice(0, 1) }}</span>
                        <a v-if="item.url" :href="item.url" class="text-link min-w-0 grow wrap-anywhere">{{ item.name }}</a>
                        <span v-else class="min-w-0 grow wrap-anywhere">{{ item.name }}</span>
                        <button v-if="item.delete_url" type="button" class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-lg text-base-content/60 hover:bg-error/10 hover:text-error-content"
                            :disabled="busy" :aria-label="`${trans.remove} ${item.name}`" :title="trans.remove" @click="update(null, item.delete_url)">
                            <i class="fa-solid fa-user-minus" aria-hidden="true"></i>
                        </button>
                    </li>
                </ul>
            </div>
        </dialog>
    </Teleport>
</template>

<script setup>
import { onMounted, ref, watch } from 'vue'

const props = defineProps({
    api: String,
    storeUrl: String,
    mentionUrl: String,
    target: String,
    online: Array,
    canManage: Boolean,
    trans: Object,
})
const items = defineModel('items', { type: Array, required: true })
const emit = defineEmits(['speakers'])
const dialog = ref(null)
const available = ref([])
const selected = ref(null)
const query = ref('')
const results = ref([])
const searching = ref(false)
const busy = ref(false)
const failed = ref(false)

watch(query, (value, previous, onCleanup) => {
    results.value = []
    const q = value.trim()
    if (q.length < 2) return
    searching.value = true
    const controller = new AbortController()
    const timer = setTimeout(async () => {
        try {
            const { data } = await window.axios.get(props.mentionUrl, { params: { q }, signal: controller.signal })
            const existing = new Set(items.value.map(item => item.participant_id))
            results.value = (data.entities ?? []).filter(item => !existing.has(item.id))
        } catch {
            if (!controller.signal.aborted) failed.value = true
        } finally {
            if (!controller.signal.aborted) searching.value = false
        }
    }, 200)
    onCleanup(() => {
        clearTimeout(timer)
        controller.abort()
    })
})

async function update(payload, removeUrl) {
    if (!props.api || busy.value) return
    busy.value = true
    failed.value = false
    try {
        const { data } = removeUrl ? await window.axios.delete(removeUrl)
            : payload ? await window.axios.post(props.storeUrl, payload)
                : await window.axios.get(props.api)
        items.value = data.participants ?? []
        available.value = data.available_members ?? []
        emit('speakers', data.speakers ?? [])
        query.value = ''
        selected.value = null
    } catch {
        failed.value = true
    } finally {
        busy.value = false
    }
}
onMounted(() => update())
defineExpose({
    open() {
        if (failed.value) update()
        dialog.value.showModal()
    },
})
</script>
