<?php

return [
    'actions'       => [
        'remove'    => 'Remover premium',
        'unlock'    => 'Torne-se premium',
    ],
    'create'        => [
        'actions'   => [
            'confirm'   => 'Torne-se premium!',
        ],
        'confirm'   => 'Que legal! Você está prestes a desbloquear recursos premium para :campaign. Isso usará uma de suas campanhas premium disponíveis.',
        'more'      => 'Além de temas personalizados, plugins, árvores genealógicas, categorias personalizadas e muito mais. Esta é apenas uma prévia de tudo que será desbloqueado. Campanhas premium permanecem assim até você remover esse status manualmente ou sua assinatura terminar.',
        'no-stock'  => 'Ops, parece que você não possui campanhas premium suficientes disponíveis para desbloquear esta campanha. Você pode remover o status premium de outra campanha ou :upgrade.',
        'pitch'     => 'Uma prévia do que :name ganha assim que você ativa os recursos premium, e há muito mais.',
        'recap'     => [
            'control'   => [
                'description'   => 'Altere a barra lateral, categorias e muito mais',
                'title'         => 'Controle total',
            ],
            'gallery'   => 'mais armazenamento para imagens e arquivos',
            'icons'     => 'ícones desbloqueados para este mundo',
            'instant'   => 'membros recebem melhorias instantaneamente',
            'members'   => [
                'description'   => 'cargos e membros',
                'title'         => 'Ilimitado',
            ],
            'recovery'  => [
                'description'   => 'prazo para recuperar exclusões',
                'title'         => ':amount dias',
            ],
            'size'      => 'limite de upload por membro',
        ],
        'subtitle'  => 'Você está prestes a desbloquear recursos premium para :name. Veja alguns destaques do que mudará imediatamente.',
        'success'   => 'A campanha :campaign agora é premium. Aproveite todos os novos recursos incríveis!',
    ],
    'exceptions'    => [
        'already'       => 'Os recursos premium já foram desbloqueados para esta campanha.',
        'out-of-stock'  => 'Você não tem campanhas premium suficientes disponíveis para desbloquear esta campanha. Remova o status premium de outra campanha ou :upgrade.',
    ],
    'pitch'         => [
        'description'   => 'Seja premium em campanhas e ajude a desbloquear recursos incríveis para todos os envolvidos.',
        'title'         => 'Campanhas premium recebem',
    ],
    'ready'         => [
        'available'         => 'Suas campanhas premium disponíveis.',
        'pricing'           => 'Todos os nossos níveis de assinatura incluem pelo menos uma campanha premium e iniciam por :amount por mês.',
        'pricing-amount'    => ':currency:amount',
        'title'             => 'Torne-se premium',
    ],
    'remove'        => [
        'confirm'   => 'Sim, tenho certeza',
        'cooldown'  => 'Os recursos premium de :campaign podem ser removidos após :date.',
        'success'   => 'Os recursos premium foram removidos da campanha :campaign. Agora você pode desbloquear recursos premium em outra campanha.',
        'title'     => 'Removendo recursos premium',
        'warning'   => 'Tem certeza de que deseja remover os recursos premium de :campaign? Isso permitirá que você desbloqueie outra campanha e oculte todo o conteúdo e recursos relacionados às vantagens até que o status premium da campanha seja reativado.',
    ],
    'subtitle'      => 'Gerencie quais de suas campanhas têm recursos premium ativados.',
];
