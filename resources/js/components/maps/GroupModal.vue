<template>
    <dialog
        ref="dialogRef"
        id="map-group-modal"
        class="dialog rounded-2xl bg-base-100 text-base-content w-full md:w-[32rem]"
        aria-modal="true"
        @close="dialogOpen = false"
        @click.self="closeDialog"
    >
        <header class="flex gap-4 items-center p-4 md:p-6 justify-between">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-10 h-10 rounded-lg flex-none" :style="{ backgroundColor: colour }" />
                <div class="min-w-0">
                    <p class="text-xs font-semibold uppercase tracking-wide text-neutral-content">
                        {{ isEdit ? i18n.edit_group : i18n.new_group }}
                    </p>
                    <h2 class="text-lg font-semibold truncate">{{ name || i18n.untitled_group }}</h2>
                </div>
            </div>
            <button type="button" class="btn2 btn-default btn-sm flex-none" @click="closeDialog">
                <i class="fa-solid fa-xmark" aria-hidden="true" />
            </button>
        </header>

        <article v-if="showPremiumCta" class="p-4 md:p-6 flex flex-col gap-3 w-full overflow-x-hidden">
            <div class="flex flex-col items-center gap-3 text-center">
                <i class="fa-regular fa-gem text-3xl text-primary" aria-hidden="true" />
                <p class="font-semibold">{{ i18n.group_limit_reached }}</p>
                <p class="text-sm text-neutral-content">{{ i18n.group_limit_upgrade }}</p>
            </div>
        </article>

        <article v-else class="p-4 md:p-6 flex flex-col gap-3 w-full overflow-x-hidden">
            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">{{ i18n.name }}</label>
                <input
                    ref="nameInputRef"
                    v-model="name"
                    type="text"
                    class="input input-bordered w-full"
                    :placeholder="i18n.group_name_placeholder"
                />
            </div>

            <ColourPicker
                :colour="colour"
                :label="i18n.colour"
                append-to="#map-group-modal"
                @change="colour = $event"
            />

            <div class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">{{ i18n.parent_group }}</label>
                <select class="select select-bordered w-full" :value="parentId ?? ''" @change="onParentChange">
                    <option value="">{{ i18n.top_level }}</option>
                    <option v-for="group in availableParents" :key="group.id" :value="group.id">{{ group.name }}</option>
                </select>
            </div>

            <div v-if="!isEdit && siblings.length" class="flex flex-col gap-1">
                <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">{{ i18n.placement }}</label>
                <select class="select select-bordered w-full" :value="afterId ?? ''" @change="onAfterChange">
                    <option value="">{{ i18n.placement_first }}</option>
                    <option v-for="sibling in siblings" :key="sibling.id" :value="sibling.id">
                        {{ i18n.placement_after.replace(':name', sibling.name) }}
                    </option>
                </select>
            </div>

            <div class="flex flex-col gap-1">
                <label class="flex items-start gap-2 cursor-pointer">
                    <input v-model="isShown" type="checkbox" class="checkbox checkbox-sm mt-0.5" />
                    <span class="text-sm">{{ i18n.show_group_marker }}</span>
                </label>
                <p class="text-xs text-neutral-content">{{ i18n.show_group_marker_help }}</p>
            </div>

            <div class="flex flex-col gap-2">
                <label class="text-xs font-semibold uppercase tracking-wide text-neutral-content">{{ i18n.visibility }}</label>
                <select class="select select-bordered w-full" :value="visibilityId" @change="onVisibilityChange">
                    <option v-for="option in visibilities" :key="option.id" :value="option.id">{{ option.name }}</option>
                </select>
            </div>

            <p v-if="error" class="text-sm text-error-content">{{ error }}</p>
        </article>

        <footer class="p-4 md:px-6">
            <menu class="flex justify-between gap-3">
                <button
                    v-if="isEdit"
                    type="button"
                    class="btn2 btn-error btn-outline"
                    :disabled="saving || deleting"
                    @click="handleDelete"
                >
                    {{ confirmingDelete ? i18n.delete_confirm : i18n.delete_group }}
                </button>
                <div v-else />

                <div class="flex gap-3">
                    <button type="button" class="btn2 btn-default" :disabled="saving || deleting" @click="closeDialog">
                        {{ i18n.cancel }}
                    </button>
                    <a
                        v-if="showPremiumCta"
                        :href="upgradeUrl"
                        class="btn2 btn-primary"
                    >
                        {{ i18n.unlock_premium }}
                    </a>
                    <button v-else type="button" class="btn2 btn-primary" :disabled="saving || deleting" @click="submit">
                        {{ isEdit ? i18n.save_changes : i18n.create_group }}
                    </button>
                </div>
            </menu>
        </footer>
    </dialog>
</template>

<script setup>
import { computed, nextTick, ref } from "vue";
import { descendantGroupIds, sortGroups } from "../../maps/groupTree.js";
import ColourPicker from "./ColourPicker.vue";

const props = defineProps({
    i18n: { type: Object, required: true },
    groups: { type: Array, default: () => [] },
    visibilities: { type: Array, default: () => [] },
    groupStoreUrl: { type: String, default: null },
    boosted: { type: Boolean, default: false },
    groupLimit: { type: Number, default: 1 },
    upgradeUrl: { type: String, default: null },
});

const emit = defineEmits(["created", "updated", "deleted"]);

const dialogRef = ref(null);
const nameInputRef = ref(null);
const dialogOpen = ref(false);
const saving = ref(false);
const deleting = ref(false);
const confirmingDelete = ref(false);
const error = ref(null);
const editingGroup = ref(null);

const name = ref("");
const colour = ref("#93c5fd");
const parentId = ref(null);
const afterId = ref(null);
const isShown = ref(false);
const visibilityId = ref(null);
const openedAtLimit = ref(false);
const groupLimitReached = ref(false);

const isEdit = computed(() => !!editingGroup.value);

const showPremiumCta = computed(() =>
    !isEdit.value && !props.boosted && (openedAtLimit.value || groupLimitReached.value),
);

const availableParents = computed(() => {
    if (!editingGroup.value) {
        return props.groups;
    }

    const blocked = descendantGroupIds(props.groups, editingGroup.value.id);

    return props.groups.filter((group) => !blocked.has(group.id));
});

const siblings = computed(() =>
    sortGroups(props.groups.filter((group) => (group.parent_id ?? null) === parentId.value)),
);

function resetFlags() {
    error.value = null;
    saving.value = false;
    deleting.value = false;
    confirmingDelete.value = false;
    groupLimitReached.value = false;
}

async function open(defaultVisibilityId, parent = null) {
    editingGroup.value = null;
    name.value = "";
    colour.value = "#93c5fd";
    parentId.value = parent;
    afterId.value = null;
    isShown.value = false;
    visibilityId.value = defaultVisibilityId ?? props.visibilities[0]?.id ?? null;
    openedAtLimit.value = !props.boosted && props.groups.length >= props.groupLimit;
    resetFlags();

    dialogOpen.value = true;
    dialogRef.value?.showModal();

    await nextTick();
    nameInputRef.value?.focus();
}

async function openEdit(group) {
    editingGroup.value = group;
    name.value = group.name || "";
    colour.value = group.colour || "#93c5fd";
    parentId.value = group.parent_id ?? null;
    afterId.value = null;
    isShown.value = !!group.is_shown;
    visibilityId.value = group.visibility_id ?? props.visibilities[0]?.id ?? null;
    openedAtLimit.value = false;
    resetFlags();

    dialogOpen.value = true;
    dialogRef.value?.showModal();

    await nextTick();
    nameInputRef.value?.focus();
}

function closeDialog() {
    dialogRef.value?.close();
}

function onParentChange(event) {
    const value = event.target.value;
    parentId.value = value === "" ? null : Number(value);
    // The sibling list depends on the chosen parent, so any previously chosen "after"
    // placement no longer refers to a sibling in scope.
    afterId.value = null;
}

function onAfterChange(event) {
    const value = event.target.value;
    afterId.value = value === "" ? null : Number(value);
}

function onVisibilityChange(event) {
    visibilityId.value = Number(event.target.value);
}

async function submit() {
    if (!name.value.trim()) {
        error.value = props.i18n.error_group_name_required;

        return;
    }

    saving.value = true;
    error.value = null;

    try {
        const payload = {
            name: name.value.trim(),
            colour: colour.value,
            parent_id: parentId.value,
            is_shown: isShown.value,
            visibility_id: visibilityId.value,
        };

        if (!isEdit.value) {
            payload.after_id = afterId.value;
        }

        const res = isEdit.value
            ? await axios.patch(editingGroup.value.update_url, payload)
            : await axios.post(props.groupStoreUrl, payload);

        closeDialog();
        emit(isEdit.value ? "updated" : "created", res.data);
    } catch (e) {
        if (!isEdit.value && !props.boosted && e.response?.status === 403) {
            groupLimitReached.value = true;

            return;
        }

        error.value = props.i18n.error_save_group;
    } finally {
        saving.value = false;
    }
}

async function handleDelete() {
    if (!confirmingDelete.value) {
        confirmingDelete.value = true;
        error.value = null;

        return;
    }

    deleting.value = true;
    try {
        const res = await axios.delete(editingGroup.value.destroy_url);
        if (res.status === 204) {
            emit("deleted", editingGroup.value);
            closeDialog();
        }
    } catch (e) {
        confirmingDelete.value = false;
        error.value = props.i18n.error_delete_group;
    } finally {
        deleting.value = false;
    }
}

defineExpose({ open, openEdit });
</script>
