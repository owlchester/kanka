<?php

return [
    'actions'       => [
        'status'    => 'Status :status',
    ],
    'create'        => [
        'helper'    => 'Crie um novo cargo para a campanha.',
    ],
    'overview'      => [
        'limited'   => ':amount de :total cargos criados.',
        'title'     => 'Cargos disponíveis',
        'unlimited' => ':amount de cargos ilimitados criados.',
    ],
    'permissions'   => [
        'campaign-features' => 'Recursos',
        'content-modules'   => 'Categorias de conteúdo',
        'toggle'            => [
            'action'    => 'Alternar todas',
            'tooltip'   => 'Alternar a permissão :action em todas as categorias.',
        ],
    ],
    'public'        => [
        'actions'               => [
            'disable_all'   => 'Desativar todas',
            'enable_all'    => 'Ativar todas',
        ],
        'disabled_categories'   => [
            'helper'    => 'Estas categorias estão desativadas nas configurações da campanha. As alterações no acesso público feitas aqui serão aplicadas se você reativá-las posteriormente.',
            'title'     => 'Categorias desativadas (:count)',
        ],
        'helpers'               => [
            'click'     => 'Clique em uma categoria para alternar o acesso público a todas as entidades que ela contém.',
            'intro'     => 'Controle o que pessoas que não são membros podem ver na campanha.',
            'main'      => 'Selecione quais categorias ficam visíveis para qualquer pessoa que acesse a campanha, esteja ou não conectada. Isso inclui visitantes públicos e usuários do Kanka que não são membros da campanha.',
            'preview'   => 'Pré-visualizar como não membro',
        ],
        'private_notice'        => [
            'action'    => 'Alterar visibilidade',
            'body'      => 'Pessoas que não são membros ainda não podem visualizar nada. As alterações feitas aqui terão efeito quando você alterar a visibilidade da campanha para Não listada ou Pública.',
            'title'     => 'Esta campanha está privada.',
        ],
        'status'                => [
            'hidden'    => 'Oculto para visitantes',
            'visible'   => 'Visível para visitantes',
        ],
        'summary'               => ':visible de :total categorias visíveis',
        'toggle_all'            => [
            'disabled'  => 'Todas as categorias estão ocultas para :role.',
            'enabled'   => 'Todas as categorias ativas estão visíveis para :role.',
        ],
    ],
    'show'          => [
        'title' => ':role permissões - :campaign',
    ],
    'standard'      => [
        'advanced'  => [
            'toggle'    => 'Mostrar permissões individuais',
        ],
        'features'  => [
            'groups'    => [
                'bookmarks' => 'Favoritos',
                'campaign'  => 'Campanha',
                'gallery'   => 'Galeria',
                'templates' => 'Arquétipos e modelos',
            ],
            'helpers'   => [
                'bookmarks'         => 'Permite gerenciar os favoritos da campanha.',
                'template_articles' => 'Permite gerenciar modelos de artigos.',
                'template_entries'  => 'Permite gerenciar arquétipos e modelos de entidades.',
            ],
        ],
        'presets'   => [
            'clear_all' => 'Limpar tudo',
            'contribute'=> 'Contribuir',
            'custom'    => 'Personalizado',
            'full'      => 'Acesso total',
            'label'     => 'Aplicação rápida',
            'none'      => 'Sem acesso',
            'view'      => 'Somente visualização',
        ],
        'save_bar'  => [
            'reset'     => 'Redefinir',
            'unsaved'   => 'Você tem alterações de permissões não salvas.',
        ],
    ],
    'toggle'        => [
        'disabled'  => 'Membros do cargo :role não podem mais :action :entities',
        'enabled'   => 'Membros do cargo :role agora podem :action :entities',
    ],
    'warnings'      => [
        'adding-to-admin'   => 'Os membros do cargo :name têm acesso a tudo na campanha e não podem ser removidos por outros membros do cargo . Após :amount minutos, somente eles próprios podem se retirar do cargo.',
    ],
];
