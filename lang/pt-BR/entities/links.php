<?php

return [
    'actions'           => [
        'add'   => 'Adicionar um link',
    ],
    'call-to-action'    => 'Adicione links externos a esta entidade, como uma ficha de personagem no D&D Beyond ou uma página de wiki relevante. Os recursos vinculados serão exibidos diretamente na visão geral da entidade para fácil acesso.',
    'create'            => [
        'helper'    => 'Adicione um link externo para :name, por exemplo, para a página DnDBeyond.',
        'success'   => 'Link :name adicionado para :entity.',
        'title'     => 'Novo link',
    ],
    'destroy'           => [
        'success'   => 'Link :name removido.',
    ],
    'fields'            => [
        'icon'      => 'Ícone',
        'name'      => 'Nome',
        'position'  => 'Posição',
        'url'       => 'URL',
    ],
    'go'                => [
        'actions'       => [
            'confirm'   => 'Tenho certeza',
            'trust'     => 'Não me pergunte novamente',
        ],
        'description'   => 'Este link irá levá-lo para :link. Tem certeza que quer ir para lá?',
        'title'         => 'Saindo de Kanka',
    ],
    'helpers'           => [
        'icon'      => 'Personalize o ícone do link com um ícone especial de :fontawesome, por exemplo :example. Saiba mais sobre os ícones disponíveis em nossa :docs.',
        'parent'    => 'Exiba este link rápido após um elemento da barra lateral, ao invés na seção de links rápidos da barra lateral.',
    ],
    'placeholders'      => [
        'name'  => 'DNDBeyond',
        'url'   => 'https://dndbeyond.com/character-url',
    ],
    'show'              => [
        'helper'    => 'Campanhas impulsionadas podem adicionar links a entidades que apontam para sites externos.',
        'title'     => 'Links para :name',
    ],
    'unboosted'         => [],
    'update'            => [
        'success'   => 'Link :name atualizado para :entity.',
        'title'     => 'Atualizar link para :name',
    ],
];
