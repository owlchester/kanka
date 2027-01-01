<template>
    <div class="@container flex flex-col gap-4">
        <div class="flex items-center justify-between gap-3">
            <span class="widget-title flex items-center gap-2 text-lg">
                {{ t.title }}
            </span>
            <button v-if="state" class="list-icon-action" type="button" :disabled="busy"
                :aria-label="t.dismiss" :title="t.dismiss" @click="dismiss">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <div v-if="!state && !error" class="py-4" role="status">
            <i class="fa-solid fa-spinner fa-spin"></i>
        </div>
        <div v-if="error && !dialog?.open" role="alert" class="text-error">
            {{ error }}
            <button v-if="!state" type="button" class="btn2 btn-sm" @click="load">{{ t.retry }}</button>
        </div>

        <div v-if="entry" class="grid items-center gap-4 @3xl:grid-cols-[auto_minmax(0,1fr)] @3xl:gap-x-5"
            :class="entryImage ? 'grid-cols-[auto_minmax(0,1fr)]' : 'grid-cols-1'">
            <img v-if="entryImage" :src="entryImage" alt="" class="size-20 rounded-xl object-cover @3xl:size-28 @3xl:row-span-2"
                @error="imageFailed = true" />
            <img v-else :src="path.art" alt="" class="h-28 w-full rounded-xl object-cover @3xl:w-60 @3xl:row-span-2" />
            <div class="flex min-w-0 flex-col gap-2 @3xl:self-end">
                <h3 class="text-xl font-semibold wrap-anywhere">{{ entryHeading }}</h3>
                <p>{{ path.followup }}</p>
            </div>
            <div class="col-span-full flex flex-wrap gap-2 @3xl:col-auto @3xl:self-start">
                <button v-if="recentRow && !entry.returning" type="button" class="btn2 btn-primary" @click="findRecent">
                    <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>{{ t.recent }}
                </button>
                <a :href="entry.edit" class="btn2" :class="!recentRow || entry.returning ? 'btn-primary' : 'btn-outline'">
                    <i class="fa-solid fa-pen" aria-hidden="true"></i>{{ t.continue }}
                </a>
                <a :href="entry.post" class="btn2">{{ t.paths[state?.intent ?? '']?.post ?? t.post }}</a>
                <a :href="entry.relation" class="btn2" @click.prevent="openRelation">{{ t.relation }}</a>
            </div>
        </div>

        <template v-else-if="state">
            <div class="flex flex-col gap-1">
                <h3 class="text-2xl font-semibold">{{ t.heading }}</h3>
                <p class="text-neutral-content">{{ t.intro }}</p>
            </div>
            <div class="grid grid-cols-1 gap-3 @2xl:grid-cols-3">
                <button v-for="(item, key) in t.paths" :key="key" type="button"
                    class="flex items-stretch @2xl:flex-col overflow-hidden rounded-xl border border-base-content/15 text-left hover:border-primary hover:bg-base-200 focus-visible:outline-primary cursor-pointer transition-colors"
                    :disabled="busy" aria-haspopup="dialog" @click="start(key)">
                    <img :src="item.art" alt="" class="w-1/3 @2xl:w-full @2xl:aspect-[5/2] object-cover" />
                    <span class="flex flex-col gap-1 p-3 @2xl:p-4">
                        <span class="flex items-center justify-between gap-2 font-semibold">
                            {{ item.label }}
                            <i class="fa-solid fa-arrow-right text-primary" aria-hidden="true"></i>
                        </span>
                        <span class="text-neutral-content text-sm">{{ item.description }}</span>
                    </span>
                </button>
            </div>
            <div class="flex items-center justify-between flex-wrap gap-2">
                <a v-if="importUrl" :href="importUrl" class="text-link text-sm">
                    <i class="fa-solid fa-file-import" aria-hidden="true"></i> {{ t.import }}
                </a>
                <button type="button" class="btn2 btn-sm btn-ghost ms-auto" :disabled="busy" @click="dismiss">
                    {{ t.explore }}
                </button>
            </div>
        </template>

        <Teleport to="body">
            <dialog ref="dialog" class="dialog rounded-t-2xl md:rounded-2xl bg-base-100 text-base-content shadow-sm mx-auto w-full md:w-[34rem] backdrop:bg-transparent"
                :aria-labelledby="titleId" @cancel="busy && $event.preventDefault()" @click.self="close" @close="error = ''">
                <header class="flex gap-4 items-center p-4 md:p-6 justify-between">
                    <div class="dialog-heading grow flex flex-col gap-1">
                        <h4 :id="titleId" class="text-lg font-normal">{{ path.heading }}</h4>
                    </div>
                    <button type="button" class="list-icon-action text-neutral-content hover:text-base-content"
                        :aria-label="t.close" :disabled="busy" @click="close">
                        <svg class="size-3" aria-hidden="true" viewBox="0 0 14 14" fill="none">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                        </svg>
                    </button>
                </header>
                <form @submit.prevent="save">
                    <article class="flex flex-col gap-4 py-4 px-4 md:px-6">
                        <label class="flex flex-col gap-1">
                            {{ t.name }}
                            <input ref="nameInput" v-model="draft.name" class="input input-bordered w-full"
                                :placeholder="path.name" required maxlength="191" :disabled="busy" autofocus />
                        </label>
                        <label class="flex flex-col gap-1">
                            <span>{{ path.prompt }} <small class="text-neutral-content">{{ t.optional }}</small></span>
                            <textarea v-model="draft.entry" class="textarea textarea-bordered w-full" rows="4"
                                :placeholder="path.example" maxlength="10000" :disabled="busy"></textarea>
                        </label>
                        <div class="flex gap-2 items-center flex-wrap">
                            <template v-if="canUpload">
                                <input ref="imageInput" type="file" class="hidden" accept="image/jpeg,image/png,image/gif,image/webp"
                                    @change="chooseImage" />
                                <template v-if="draft.image">
                                    <img :src="preview" class="size-10 rounded-lg object-cover" alt="" />
                                    <span class="truncate max-w-48">{{ draft.image.name }}</span>
                                    <button type="button" class="btn2 btn-sm" :disabled="busy" @click="draft.image = null">{{ t.remove }}</button>
                                </template>
                                <button v-else type="button" class="btn2 btn-sm btn-outline" :disabled="busy" @click="imageInput?.click()">
                                    <i class="fa-regular fa-image" aria-hidden="true"></i>{{ t.addImage }}
                                </button>
                            </template>
                            <button v-if="!draft.name || !draft.entry" type="button" class="btn2 btn-sm btn-ghost"
                                :disabled="busy" @click="example">
                                <svg class="size-4" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" stroke-linecap="round">
                                    <path d="M10 3q1 8 8 9-7 1-8 9-1-8-8-9 7-1 8-9ZM19 2v6m-3-3h6" />
                                </svg>
                                {{ t.example }}
                            </button>
                        </div>
                    </article>
                    <p v-if="error" class="text-error px-4 md:px-6" role="alert">{{ error }}</p>
                    <footer class="flex gap-2 md:gap-5 justify-between p-4 md:p-6">
                        <button type="button" class="btn2 btn-outline" :disabled="busy" @click="close">{{ t.back }}</button>
                        <button type="submit" class="btn2 btn-primary" :disabled="busy || !draft.name.trim()">
                            <i v-if="busy" class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i>{{ t.save }}
                        </button>
                    </footer>
                </form>
            </dialog>
        </Teleport>
    </div>
</template>

<script setup lang="ts">
import { computed, nextTick, onMounted, onUnmounted, reactive, ref, watch } from 'vue'

interface Entry {
    id: number
    name: string
    image: string | null
    edit: string
    post: string
    relation: string
    returning: boolean
}

const props = defineProps<{
    widgetId: string
    stateApi: string
    quickCreateApi: string
    dismissApi: string
    importUrl?: string
    canUpload: boolean
    i18nJson: string
}>()

const t = JSON.parse(props.i18nJson)
const state = ref<{step: number, intent: string, entry?: Entry} | null>(null)
const entry = computed(() => state.value?.entry)
const intent = ref('campaign')
const path = computed(() => t.paths[intent.value])
const imageFailed = ref(false)
const entryImage = computed(() => imageFailed.value ? null : entry.value?.image)
const entryHeading = computed(() => {
    const current = entry.value
    if (!current) return ''
    const heading = current.returning ? t.welcome : (path.value.saved ?? t.saved)
    return heading.replace(':name', () => current.name)
})
const drafts = reactive<Record<string, {name: string, entry: string, image: File | null}>>(
    Object.fromEntries(Object.keys(t.paths).map(key => [key, { name: '', entry: '', image: null }]))
)
const draft = computed(() => drafts[intent.value])
const preview = ref('')
const dialog = ref<HTMLDialogElement>()
const nameInput = ref<HTMLInputElement>()
const imageInput = ref<HTMLInputElement>()
const titleId = 'onboarding-title-' + props.widgetId
const busy = ref(false)
const error = ref('')
const recentRow = ref<HTMLElement | null>(null)
const observer = new MutationObserver(locateRecent)

watch(() => draft.value.image, (file, _, onCleanup) => {
    if (!file) return
    const url = URL.createObjectURL(file)
    preview.value = url
    onCleanup(() => URL.revokeObjectURL(url))
})

onMounted(load)
onUnmounted(() => observer.disconnect())

async function load() {
    error.value = ''
    try {
        state.value = (await axios.get(props.stateApi)).data
        if (state.value?.intent && Object.hasOwn(t.paths, state.value.intent)) intent.value = state.value.intent
        if (entry.value) {
            // Recent changes can be moved, filtered, removed or lazy-loaded by Livewire.
            document.querySelectorAll('.widget-recent-list').forEach(list =>
                observer.observe(list, { childList: true, subtree: true }))
            locateRecent()
        }
    } catch {
        error.value = t.error
    }
}

function locateRecent() {
    recentRow.value = document.querySelector<HTMLElement>(`.widget-recent-list [data-recent-entity="${entry.value?.id}"]`)
}

function findRecent() {
    const row = recentRow.value
    if (!row) return
    row.scrollIntoView({block: 'center'})
    row.focus({preventScroll: true})
    row.classList.add('inset-ring-2', 'inset-ring-primary', 'bg-primary/5')
    setTimeout(() => row.classList.remove('inset-ring-2', 'inset-ring-primary', 'bg-primary/5'), 3500)
}

function openRelation() {
    if (entry.value) (window as any).openDialog('primary-dialog', entry.value.relation)
}

async function start(key: string) {
    intent.value = key
    error.value = ''
    await nextTick()
    dialog.value?.showModal()
    nameInput.value?.focus()
}

function close() {
    if (!busy.value) dialog.value?.close()
}

function example() {
    draft.value.name ||= path.value.name
    draft.value.entry ||= path.value.example
}

function chooseImage() {
    const input = imageInput.value
    if (!input?.files?.length) return
    draft.value.image = input.files[0]
    input.value = ''
}

async function save() {
    const {name, entry, image} = draft.value
    if (busy.value || !name.trim()) return
    const data = new FormData()
    data.set('intent', intent.value)
    data.set('type', intent.value === 'worldbuilding' ? 'location' : 'character')
    data.set('name', name.trim())
    data.set('entry', entry.trim())
    if (image) data.set('entry_image', image)
    busy.value = true
    error.value = ''
    try {
        await axios.post(props.quickCreateApi, data)
        // Refresh the campaign sidebar, widget layout and Recent changes together.
        window.location.reload()
    } catch (e: any) {
        error.value = e.response?.status === 422 ? e.response.data.message : t.error
        busy.value = false
    }
}

async function dismiss() {
    if (busy.value || !state.value) return
    busy.value = true
    try {
        await axios.post(props.dismissApi, {step: state.value.step, widget_id: Number(props.widgetId)})
        observer.disconnect()
        document.getElementById(`widget-col-${props.widgetId}`)?.remove()
    } catch {
        busy.value = false
        error.value = t.error
    }
}
</script>
