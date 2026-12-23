<div class="flex flex-col gap-2 text-sm">
    <p class="text-neutral-content" data-sync>{{ __('entities/relations.preview.sync') }}</p>
    <input type="hidden" name="unmirror" value="0" />
    <label class="flex items-center gap-2 cursor-pointer">
        <input type="checkbox" name="unmirror" value="1" @checked(old('unmirror')) />
        <span>{{ __('entities/relations.linked.break') }}</span>
        <span class="text-xs text-neutral-content">{{ __('entities/relations.form.keep') }}</span>
    </label>
</div>
