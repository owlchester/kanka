<?php

return [
    'dashboard' => [
        'actions'   => [
            'dismiss'   => 'Entendi, obrigado',
            'start'     => 'Fazer um tour rápido',
        ],
        'body'      => 'Redesenhamos o Kanka para que tenha uma aparência mais limpa, menos informações desnecessárias e não atrapalhe enquanto você constrói seus mundos. Alguns botões de navegação mudaram de lugar, então preparamos um tour rápido para mostrar onde eles estão.',
        'steps'     => [
            'campaigns'     => [
                'body_desktop'  => 'Clique no nome da sua campanha no topo da barra lateral (ou no ícone do mundo quando recolhida) para trocar de campanha ou criar uma nova.',
                'body_mobile'   => 'Abra a aba Conta na parte inferior para alternar entre suas campanhas ou iniciar uma nova.',
                'title'         => 'Alternar campanhas',
            ],
            'profile'       => [
                'body_desktop'  => 'Sua conta, configurações e notificações agora estão aqui. Clique em seu nome ou avatar para abrir o menu.',
                'body_mobile'   => 'Sua conta, configurações e notificações estão na aba Conta, na parte inferior da tela.',
                'title'         => 'Seu perfil e notificações',
            ],
            'search_create' => [
                'body_desktop'              => 'Encontre qualquer coisa com a Busca (pressione K) ou use o botão + (pressione N) para criar rapidamente uma nova entidade de qualquer lugar.',
                'body_desktop_search_only'  => 'Encontre qualquer coisa nesta campanha com a Busca (pressione K).',
                'body_mobile'               => 'Use a Busca para encontrar qualquer coisa em sua campanha ou toque em Criar para adicionar rapidamente uma nova entidade.',
                'body_mobile_search_only'   => 'Use a Busca na parte inferior da tela para encontrar qualquer coisa nesta campanha.',
                'title'                     => 'Busca e criação rápida',
                'title_search_only'         => 'Buscar na campanha',
            ],
        ],
        'title'     => 'Boas-vindas ao Kanka v4',
        'tour'      => [
            'back'      => 'Voltar',
            'done'      => 'Feito',
            'next'      => 'Próximo',
            'skip'      => 'Pular tour',
            'step_of'   => 'Etapa :current de :total',
        ],
    ],
    'entry_form'=> [
        'actions'   => [
            'dismiss'   => 'Não, obrigado',
            'try'       => 'Experimentar',
        ],
        'body'      => 'Criamos um layout mais limpo, voltado à escrita, para criar e editar entidades. Quer experimentá-lo? Você pode voltar ao anterior a qualquer momento nas configurações de Aparência.',
        'title'     => 'Experimente o novo layout do editor de entidades',
    ],
];
