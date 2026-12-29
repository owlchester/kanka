<?php

return [
    'attribute_templates'   => [],
    'bulk'                  => [
        'entity_type'   => [
            'unset' => 'Não definido',
        ],
    ],
    'create'                => [
        'title' => 'Novo kit de propriedades',
    ],
    'destroy'               => [],
    'edit'                  => [],
    'fields'                => [
        'auto_apply'    => 'Auto-aplicar',
        'is_enabled'    => 'Habilitado',
    ],
    'hints'                 => [
        'automatic'                 => 'As seguintes :count propriedades foram aplicadas automaticamente de :link.',
        'automatic_apply'           => '{1} A seguinte :count propriedade foi aplicada automaticamente de :link | [2,] As seguintes :count propriedades foram aplicadas automaticamente de :link.',
        'entity_type'               => 'Aplique automaticamente as propriedades deste kit às novas entidades da categoria selecionada.',
        'is_disabled'               => 'Este kit está desativado.',
        'is_enabled'                => 'Ative este kit para usá-lo na campanha.',
        'parent_attribute_template' => 'Este kit de propriedades pode ser subordinado a outro kit de propriedades. Ao aplicar este kit, ele e todos os seus kits superiores serão aplicados.',
    ],
    'index'                 => [],
    'lists'                 => [
        'empty' => 'Crie um kit para reutilizar propriedades comuns em várias entidades.',
    ],
    'placeholders'          => [
        'name'  => 'Nome do kit de propriedades',
    ],
    'show'                  => [],
];
