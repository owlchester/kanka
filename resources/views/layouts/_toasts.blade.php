<div class="toast-container fixed bottom-4 right-4 z-1100 max-h-[60dvh] max-w-[calc(100%-2rem)] flex flex-col gap-2 overflow-y-auto"
     data-copied="{{ __('gallery.actions.copied') }}"
     data-copy-error="{{ __('crud.alerts.copy_failed') }}"
     data-request-error="{{ __('conversations.messages.request_failed') }}">
    <template>
        <div class="toast-message flex items-center gap-3 rounded-xl bg-base-100 text-base-content px-3 py-2 text-sm transition-opacity duration-150">
            <i aria-hidden="true" class="shrink-0 text-lg"></i>
            <span class="grow min-w-0 wrap-anywhere"></span>
            <button type="button" class="list-icon-action text-neutral-content" aria-label="{{ __('crud.actions.close') }}">
                <x-icon class="fa-regular fa-xmark" />
            </button>
        </div>
    </template>
</div>
