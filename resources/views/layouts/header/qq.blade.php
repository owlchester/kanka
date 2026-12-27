<div class="hidden flex-none md:block">
    <a
        href="#"
        data-url="{{ route('entity-creator.selection', $campaign) }}"
        data-toggle="dialog"
        class="quick-creator-button group btn2 btn-outline flex-none h-9.5 min-h-9.5! px-3! text-neutral-content"
        data-shortcut="n"
        data-title="{{ __('header.qq.tooltip') }}"
        data-tooltip
        aria-label="{{ __('crud.create') }}"
        tabindex="0">
        <x-icon class="flex-none fa-regular fa-plus" />
        <span class="hidden md:inline">{{ __('crud.create') }}</span>
        <span class="shortcut-key" aria-hidden="true">N</span>
    </a>
</div>
