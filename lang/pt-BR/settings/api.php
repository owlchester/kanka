<?php

return [
    'applications'      => [
        'title' => 'Aplicativos autorizados',
    ],
    'clients'           => [
        'empty' => 'Você não criou nenhum cliente OAuth.',
        'form'  => [
            'name'                  => 'Nome do cliente',
            'name_helper'           => 'Algo que seus usuários reconhecerão e em que confiarão.',
            'name_placeholder'      => 'Nome do cliente',
            'redirect'              => 'URL de redirecionamento',
            'redirect_helper'       => 'URL de retorno de autorização do seu aplicativo.',
            'redirect_placeholder'  => 'http://my-super-app.com/callback',
        ],
        'new'   => 'Criar novo cliente',
        'title' => 'Clientes OAuth',
        'update'=> 'Atualizar cliente',
    ],
    'fields'            => [
        'client'        => 'ID do cliente',
        'client_name'   => 'Nome do cliente',
        'scopes'        => 'Escopos',
        'secret'        => 'Segredo',
        'token_name'    => 'Nome do token',
    ],
    'mcp'               => [
        'badge'         => 'MCP',
        'description'   => 'Conecte assistentes de IA ao Kanka para pesquisar seus mundos e criar rascunhos de entidades via Model Context Protocol. Adicione esta URL como um servidor MCP HTTP com streaming em seu cliente.',
        'more'          => 'Saiba mais em sua página :mcp.',
        'title'         => 'Servidor MCP',
    ],
    'new'               => [
        'copy'  => 'Token copiado para a área de transferência.',
        'title' => 'Seu novo token de acesso pessoal:',
    ],
    'revoke'            => 'Revogar',
    'revoke-confirm'    => 'Confirmar revogação',
    'tokens'            => [
        'empty' => 'Você não criou nenhum token de acesso pessoal.',
        'form'  => [
            'name'              => 'Nome do token',
            'name_placeholder'  => 'Dê um nome ao token',
        ],
        'new'   => 'Criar novo token',
        'title' => 'Tokens de acesso pessoal',
    ],
];
