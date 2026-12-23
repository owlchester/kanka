<?php
$targets = [
    \App\Enums\ConversationTarget::users->value => __('conversations.targets.members'),
    \App\Enums\ConversationTarget::entities->value => __('entities.entries'),
];
?>
<x-grid>
    @include('cruds.fields.type', ['base' => \App\Models\Conversation::class, 'trans' => 'conversations'])

    <x-forms.field
        field="participants"
        :label="__('conversations.fields.participants')">
        <x-forms.select name="target_id" :options="$targets" class="w-full" :selected="$source->target_id ?? $model->target_id ?? null" />
    </x-forms.field>

    <x-forms.field
        field="style"
        :label="__('conversations.fields.style')">
        <x-forms.select
            name="style"
            :options="\App\Enums\ConversationStyle::options()"
            class="w-full"
            :selected="$source?->style?->value ?? $model?->style?->value ?? \App\Enums\ConversationStyle::Chat->value"
        />
    </x-forms.field>
</x-grid>
