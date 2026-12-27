<div class="flex flex-wrap items-center justify-between gap-2 text-sm">
    <input type="hidden" name="two_way" value="0" />
    <label class="flex items-center gap-2 cursor-pointer">
        <input type="checkbox" name="two_way" value="1" @checked(old('two_way', $defaultTwoWay ?? false)) />
        <span data-mirror-label>{{ __('entities/relations.preview.other_page') }}</span>
    </label>
    <button type="button" class="text-link" data-override aria-expanded="{{ old('target_relation') ? 'true' : 'false' }}" hidden>
        {{ __('entities/relations.preview.override') }}
    </button>
</div>
<div data-override-field hidden>
    <x-forms.field field="target_relation" id="inverse-label" :label="__('entities/relations.preview.other_label')">
        <input type="text" id="inverse-label" name="target_relation" value="{{ old('target_relation') }}" maxlength="191" class="w-full" disabled />
        @error('target_relation') <p class="text-error-content text-sm">{{ $message }}</p> @enderror
    </x-forms.field>
</div>
