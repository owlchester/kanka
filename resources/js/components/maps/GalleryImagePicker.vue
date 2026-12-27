<template>
    <div class="flex flex-col gap-2">
        <div
            v-if="previewUrl"
            class="flex items-center gap-3 p-2 rounded-xl border border-base-300 bg-base-200/40"
        >
            <img
                :src="previewUrl"
                alt=""
                class="w-16 h-12 rounded-lg object-cover bg-base-200 flex-none"
            />
            <div class="min-w-0 grow">
                <p class="text-sm font-medium truncate">{{ selectedName || i18n.image }}</p>
                <p v-if="dimensions" class="text-xs text-neutral-content">
                    {{ dimensions.width }} × {{ dimensions.height }}
                </p>
            </div>
        </div>

        <div class="flex flex-wrap gap-2">
            <button
                type="button"
                class="btn2 btn-default btn-sm"
                :disabled="uploading"
                @click="toggleBrowser"
            >
                <i class="fa-regular fa-images" aria-hidden="true" />
                <span>{{ i18n.choose_gallery }}</span>
            </button>

            <button
                type="button"
                class="btn2 btn-default btn-sm"
                :disabled="uploading"
                @click="triggerUpload"
            >
                <i
                    :class="uploading ? 'fa-solid fa-spinner fa-spin' : 'fa-regular fa-upload'"
                    aria-hidden="true"
                />
                <span>{{ uploading ? i18n.uploading : i18n.upload_image }}</span>
            </button>

            <input
                ref="fileInputRef"
                type="file"
                accept="image/jpeg,image/png,image/gif,image/webp,image/svg+xml"
                class="hidden"
                @change="onFileSelected"
            />
        </div>

        <p v-if="localError" class="text-xs text-error-content">{{ localError }}</p>

        <div
            v-if="browserOpen"
            class="border border-base-300 rounded-xl p-3 flex flex-col gap-2 bg-base-200/30"
        >
            <div class="flex items-center gap-2">
                <button
                    v-if="folderStack.length"
                    type="button"
                    class="btn2 btn-default btn-sm flex-none"
                    @click="goBack"
                >
                    <i class="fa-regular fa-arrow-left" aria-hidden="true" />
                </button>
                <input
                    v-model="searchTerm"
                    type="text"
                    class="input input-bordered input-sm w-full"
                    :placeholder="i18n.gallery_search"
                    @input="onSearchInput"
                />
            </div>

            <div v-if="loading" class="py-6 text-center text-sm text-neutral-content">
                <i class="fa-solid fa-spinner fa-spin" aria-hidden="true" />
            </div>

            <div
                v-else-if="items.length"
                class="grid grid-cols-3 gap-2 max-h-56 overflow-y-auto pr-1"
            >
                <button
                    v-for="item in items"
                    :key="item.uuid"
                    type="button"
                    class="flex flex-col items-center gap-1 p-1.5 rounded-lg border text-left hover:bg-base-200 cursor-pointer transition"
                    :class="item.uuid === imageUuid ? 'border-primary bg-primary/10' : 'border-base-300'"
                    @click="handleItemClick(item)"
                >
                    <div
                        v-if="item.folder"
                        class="w-full h-16 rounded bg-base-200 flex items-center justify-center text-neutral-content"
                    >
                        <i :class="item.icon || 'fa-regular fa-folder'" class="text-xl" aria-hidden="true" />
                    </div>
                    <img
                        v-else
                        :src="item.thumbnail || item.src"
                        :alt="item.name"
                        class="w-full h-16 rounded object-cover bg-base-200"
                    />
                    <span class="text-xs truncate w-full text-center">{{ item.name }}</span>
                </button>
            </div>

            <p v-else class="py-4 text-center text-xs text-neutral-content">
                {{ i18n.gallery_empty }}
            </p>

            <div
                v-if="pagination.prev || pagination.next"
                class="flex items-center justify-between pt-1"
            >
                <button
                    type="button"
                    class="btn2 btn-default btn-xs"
                    :disabled="!pagination.prev || loading"
                    @click="loadGallery(pagination.prev)"
                >
                    <i class="fa-regular fa-chevron-left" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    class="btn2 btn-default btn-xs"
                    :disabled="!pagination.next || loading"
                    @click="loadGallery(pagination.next)"
                >
                    <i class="fa-regular fa-chevron-right" aria-hidden="true" />
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { onBeforeUnmount, ref } from "vue";

const props = defineProps({
    imageUuid: { type: String, default: null },
    previewUrl: { type: String, default: null },
    selectedName: { type: String, default: "" },
    dimensions: { type: Object, default: null },
    galleryUrl: { type: String, required: true },
    galleryUploadUrl: { type: String, required: true },
    i18n: { type: Object, required: true },
});

const emit = defineEmits(["select"]);

const fileInputRef = ref(null);
const browserOpen = ref(false);
const loading = ref(false);
const uploading = ref(false);
const localError = ref(null);
const searchTerm = ref("");
const items = ref([]);
const folderStack = ref([]);
const currentUrl = ref("");
const pagination = ref({ prev: null, next: null });

let abortController = null;
let searchTimer = null;

function resolveImageDimensions(src) {
    return new Promise((resolve) => {
        if (!src) {
            resolve(null);

            return;
        }
        const img = new window.Image();
        img.onload = () => resolve({ width: img.naturalWidth, height: img.naturalHeight });
        img.onerror = () => resolve(null);
        img.src = src;
    });
}

function toggleBrowser() {
    browserOpen.value = !browserOpen.value;
    localError.value = null;

    if (browserOpen.value) {
        folderStack.value = [];
        searchTerm.value = "";
        currentUrl.value = `${props.galleryUrl}?setup`;
        loadGallery(currentUrl.value);
    }
}

async function loadGallery(url) {
    if (!url) {
        return;
    }

    if (abortController) {
        abortController.abort();
    }
    abortController = new AbortController();

    loading.value = true;
    localError.value = null;

    try {
        const res = await axios.get(url, { signal: abortController.signal });
        items.value = res.data.data || [];
        pagination.value = {
            prev: res.data.links?.prev || null,
            next: res.data.links?.next || null,
        };
    } catch (e) {
        if (axios.isCancel(e)) {
            return;
        }
        localError.value = props.i18n.gallery_error;
        items.value = [];
    } finally {
        loading.value = false;
    }
}

function onSearchInput() {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        const url = new URL(props.galleryUrl, window.location.origin);
        if (searchTerm.value.trim()) {
            url.searchParams.set("search", searchTerm.value.trim());
            folderStack.value = [];
        } else {
            url.searchParams.set("setup", "");
        }
        currentUrl.value = url.toString();
        loadGallery(currentUrl.value);
    }, 250);
}

async function handleItemClick(item) {
    if (item.folder && item.url) {
        folderStack.value.push(currentUrl.value);
        currentUrl.value = item.url;
        loadGallery(item.url);

        return;
    }

    const dims = await resolveImageDimensions(item.src);
    emit("select", {
        image_uuid: item.uuid,
        image: item.src,
        thumbnail: item.thumbnail || item.src,
        name: item.name || "",
        width: dims?.width || null,
        height: dims?.height || null,
    });
    browserOpen.value = false;
}

function goBack() {
    const previous = folderStack.value.pop();
    if (previous) {
        currentUrl.value = previous;
        loadGallery(previous);
    }
}

function triggerUpload() {
    localError.value = null;
    fileInputRef.value?.click();
}

async function onFileSelected(event) {
    const file = event.target.files?.[0];
    if (!file) {
        return;
    }

    uploading.value = true;
    localError.value = null;

    try {
        const formData = new FormData();
        formData.append("file[]", file);

        const res = await axios.post(props.galleryUploadUrl, formData, {
            headers: { "Content-Type": "multipart/form-data" },
        });

        const { id, url } = res.data;
        const dims = await resolveImageDimensions(url);

        emit("select", {
            image_uuid: id,
            image: url,
            thumbnail: url,
            name: file.name,
            width: dims?.width || null,
            height: dims?.height || null,
        });
        browserOpen.value = false;
    } catch (e) {
        localError.value =
            e.response?.data?.errors?.["file.0"]?.[0]
            || e.response?.data?.message
            || props.i18n.error_upload;
    } finally {
        uploading.value = false;
        if (fileInputRef.value) {
            fileInputRef.value.value = "";
        }
    }
}

onBeforeUnmount(() => {
    clearTimeout(searchTimer);
    if (abortController) {
        abortController.abort();
    }
});
</script>
