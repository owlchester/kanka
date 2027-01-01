<?php

return [
    'actions'       => [
        'action'    => 'Alterar status',
        'add'       => 'Criar webhook',
        'bulks'     => [
            'delete_success'    => '{1} :count webhook removido.|[2,*] :count webhook removidos.',
            'disable'           => 'Desativar',
            'disable_success'   => '{1} :count webhook desativado.|[2,*] :count webhook desativados.',
            'enable'            => 'Ativar',
            'enable_success'    => '{1} :count webhook ativado.|[2,*] :count webhook ativados.',
        ],
        'test'      => 'Testar webhook',
        'update'    => 'Atualizar webhook',
    ],
    'create'        => [
        'success'   => 'Webhook criado com sucesso',
        'title'     => 'Adicionar novo webhook',
    ],
    'cta'           => [
        'lead'  => 'Envie atualizações da campanha em tempo real para o Discord, ferramentas de automação e outros serviços.',
        'title' => 'Conecte sua campanha a outras ferramentas.',
    ],
    'destroy'       => [
        'success'   => 'Webhook removido com sucesso',
    ],
    'edit'          => [
        'success'   => 'Webhook atualizado com sucesso',
        'title'     => 'Atualizar webhook',
    ],
    'empty'         => [
        'description'   => 'Crie um webhook para enviar eventos da campanha a um serviço externo quando entidades forem criadas, atualizadas ou excluídas.',
        'title'         => 'Nenhum webhook criado',
    ],
    'error'         => [
        'pitch' => 'Desbloqueie recursos premium para acessar webhooks.',
    ],
    'fields'        => [
        'enabled'           => 'Ativado',
        'event'             => 'Evento',
        'events'            => [
            'deleted'   => 'Entidade removida',
            'edited'    => 'Entidade editada',
            'new'       => 'Nova entidade',
        ],
        'message'           => 'Mensagem',
        'private_entities'  => [
            'helper'    => 'Não acione o webhook ao atualizar entidades privadas.',
            'skip'      => 'Pular entidades privadas',
        ],
        'type'              => 'Tipo',
        'types'             => [
            'custom'    => 'Mensagem',
            'payload'   => 'Payload',
        ],
        'url'               => 'Url',
    ],
    'helper'        => [
        'active'    => 'Se o webhook estiver ativo no momento',
        'message'   => 'Adicione uma mensagem personalizada com suporte para mapeamentos',
        'status'    => 'Alternar o status ativo do webhook',
        'tutorial'  => 'Use webhooks para enviar atualizações de :campaign em tempo real a ferramentas externas. Os eventos são acionados automaticamente quando entidades são criadas, atualizadas ou excluídas. Você pode adicionar vários webhooks e testá-los nesta página.',
    ],
    'placeholders'  => [
        'message'   => '{who} fez alterações em {name}, confira em {url}',
        'url'       => 'Url do webhook de destino',
    ],
    'premium'       => 'Receba notificações no Discord ou em outros aplicativos quando houver alterações em :campaign, como novas entidades, atualizações e muito mais.',
    'test'          => [
        'success'   => 'Requisição de teste enviada',
    ],
    'title'         => 'Webhooks',
    'toggle'        => [
        'disable'   => 'Webhook desabilitado com sucesso.',
        'enable'    => 'Webhook habilitado com sucesso.',
    ],
];
