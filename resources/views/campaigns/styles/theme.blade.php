<x-dialog.header>
    {!! __('campaigns/styles.theme.title') !!}
</x-dialog.header>
<x-dialog.article>
    <x-form :action="['campaign-theme.save', $campaign]" class="w-full max-w-lg text-left">
        <x-forms.field field="theme" :label="__('campaigns.fields.theme')" :helper="__('campaigns.helpers.theme', ['campaign' => $campaign->name])">
            <x-forms.select name="theme" :options="$themes" :selected="$campaign->ui_settings['theme'] ?? ''" />
        </x-forms.field>

        <x-forms.field field="font" :label="__('campaigns.fields.font')" :helper="__('campaigns.helpers.font')">
            <x-forms.select name="font" :options="$fonts" :selected="$campaign->ui_settings['font'] ?? ''" />
        </x-forms.field>

        <x-dialog.footer>
            <button class="btn2 btn-primary">{{ __('crud.actions.apply') }}</button>
        </x-dialog.footer>
    </x-form>
</x-dialog.article>
