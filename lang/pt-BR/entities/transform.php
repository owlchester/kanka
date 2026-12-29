<?php

return [
    'actions'       => [
        'convert'   => 'Converter para categoria',
    ],
    'bulk'          => [
        'errors'    => [
            'unknown_type'  => 'Categoria desconhecida ou inválida.',
        ],
        'success'   => '{1} :count entidade convertida para a nova categoria :type.|[2,*] :count entidades convertidas para a nova categoria :type.',
    ],
    'confirm'       => [
        'checkbox'  => 'Entendo que ao transformar :entity em outra categoria, os seguintes elementos serão perdidos:',
        'label'     => 'Confirmar perda de dados',
    ],
    'documentation' => 'Documentação: conversão de categorias de entidades',
    'fields'        => [
        'current'       => 'Categoria atual',
        'select_one'    => 'Selecione a nova categoria',
        'target'        => 'Nova categoria',
    ],
    'panel'         => [
        'bulk_description'  => 'Converta a categoria de várias entidades. Alguns dados podem ser perdidos devido às diferenças de campos entre as categorias.',
        'bulk_title'        => 'Transformar entidades em massa',
        'title'             => 'Você pode converter esta entidade para outra categoria.',
        'warning'           => 'Alguns dados talvez não sejam transferidos se a nova categoria usar campos diferentes.',
    ],
    'success'       => 'Entidade :name transformada.',
    'title'         => 'Transformar :name',
];
