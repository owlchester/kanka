<?php

return [
    'actions'       => [
        'copy'      => 'Copiar',
        'transfer'  => 'Transferir',
    ],
    'errors'        => [
        'permission'        => 'Você não tem permissão para criar entidades da categoria :type em :target.',
        'permission_update' => 'Você não tem permissão para mover essa entidade.',
        'same_campaign'     => 'Você precisa selecionar outra campanha para mover a entidade.',
        'unknown_campaign'  => 'Campanha desconhecida.',
    ],
    'fields'        => [
        'campaign'      => 'Campanha alvo',
        'copy'          => 'Criar uma cópia na campanha alvo',
        'select_one'    => 'Selecionar uma campanha',
    ],
    'helpers'       => [
        'copy'  => 'Crie uma cópia da entidade na campanha de destino.',
    ],
    'panel'         => [
        'description'           => 'Selecione uma campanha que você deseja mover ou fazer uma cópia dessa entidade.',
        'description_bulk_copy' => 'Selecione uma campanha para qual você deseja copiar as entidades selecionadas.',
        'title'                 => 'Mover ou copiar uma entidade para outra campanha',
    ],
    'success'       => 'Entidade :name transferida para :campaign.',
    'success_copy'  => 'Entidade :name copiada para a campanha :campaign.',
    'title'         => 'Mover :name',
    'warnings'      => [
        'custom'    => 'Esta entidade não pertence a uma categoria padrão, mas à categoria personalizada ":module". Ela será criada como uma Nota na campanha de destino.',
    ],
];
