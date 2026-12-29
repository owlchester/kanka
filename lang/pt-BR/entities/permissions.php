<?php

return [
    'privacy'   => [
        'text'      => 'Esta entidade está definida como privada. Permissões personalizadas ainda podem ser definidas, mas enquanto a entidade for privada, elas serão ignoradas e somente os membros do cargo de :admin da campanha poderão ver a entidade.',
        'warning'   => 'Aviso',
    ],
    'quick'     => [
        'empty-permissions' => 'Nenhum cargo ou usuário além dos administradores da campanha tem acesso a esta entidade.',
        'manage'            => 'Gerenciar Permissões',
        'screen-reader'     => 'Abrir as configurações de privacidade',
        'success'           => [
            'private'   => ':entity está agora escondida.',
            'public'    => ':entity está agora visível.',
        ],
        'title'             => 'Visão geral da permissão',
        'viewable-by'       => 'Visível por',
    ],
    'share'     => [
        'add_member'            => 'Conceder ou restringir o acesso de um membro…',
        'advanced'              => 'Permissões avançadas',
        'custom'                => 'Personalizado',
        'default'               => 'Padrão (herdado)',
        'edit'                  => 'Pode editar',
        'inherited_allow'       => 'Herdada: pode visualizar',
        'inherited_deny'        => 'Herdada: sem acesso',
        'members_empty'         => 'Nenhum membro possui permissões de acesso personalizadas. Use o campo de busca acima para adicionar um.',
        'members_title'         => 'Membros com acesso personalizado',
        'no_access'             => 'Sem acesso',
        'overridden_private'    => 'Substituída enquanto estiver privada',
        'remove'                => 'Remover permissão personalizada',
        'roles_title'           => 'Cargos',
        'view'                  => 'Pode visualizar',
        'view_as_empty'         => 'Nenhum membro correspondente.',
        'view_as_filter'        => 'Filtrar membros…',
        'view_as_truncated'     => 'Exibindo :shown de :total membros. Digite para filtrar.',
    ],
    'toggle'    => [
        'current'   => 'Atual',
        'label'     => 'Privacidade da entidade',
        'private'   => [
            'description'   => 'Visível apenas aos membros do cargo :admin.',
            'title'         => 'Privada',
        ],
        'public'    => [
            'description'   => 'Visível para os seguintes cargos e membros.',
            'helper'        => 'Qualquer pessoa com acesso a este mundo pode visualizar esta entidade, conforme as permissões de seu cargo.',
            'title'         => 'Pública',
        ],
    ],
];
