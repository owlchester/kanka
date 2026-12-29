<?php

return [
    'abilities'     => [],
    'children'      => [
        'actions'       => [
            'attach'    => 'Anexar a entidades',
        ],
        'create'        => [
            'attach_success'    => '{1} Anexada a habilidade :name a :count entidade.|[2,*] Anexada a habilidade :name a :count entidades.',
            'helper'            => 'Anexar :name a uma ou várias entidades.',
            'title'             => 'Anexar entidades',
        ],
        'description'   => 'Entidades que possuem a habilidade',
        'title'         => 'Entidades com a Habilidade :name',
    ],
    'create'        => [
        'title' => 'Nova Habilidade',
    ],
    'destroy'       => [],
    'edit'          => [],
    'entities'      => [],
    'fields'        => [
        'charges'   => 'Cargas',
    ],
    'helpers'       => [],
    'index'         => [],
    'lists'         => [
        'empty' => 'Adicione poderes, magias ou talentos. Muitos criadores usam isso para modelar classes de D&D.',
    ],
    'placeholders'  => [
        'charges'   => 'Quantidade de cargas. Faça referência a propriedades com {Level}*{CHA}',
        'name'      => 'Bola de Fogo, Alerta, Ataque Astuto',
        'type'      => 'Magia, Talento, Ataque',
    ],
    'reorder'       => [
        'parentless'    => 'Sem Habilidade Primária',
        'success'       => 'Habilidades reordenadas com sucesso.',
        'title'         => 'Reordenar as habilidades',
    ],
    'show'          => [
        'tabs'  => [
            'reorder'   => 'Reordenar Habilidades',
        ],
    ],
];
