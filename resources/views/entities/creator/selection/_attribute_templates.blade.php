<div class="option flex gap-2">

    @include('entities.creator.selection._main', [
        'singular' => 'attribute_template',
        'plural' => 'attribute_templates',
        'id' => module('attribute_template')->id(),
    ])
    @include('entities.creator.selection._full', ['key' => 'attribute_templates'])
</div>
