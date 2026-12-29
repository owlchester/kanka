<?php

return [
    'dns'           => [
        'apex_note'     => 'Subdomínios, como wiki.example.com, funcionam com todos os provedores de DNS. Domínios raiz exigem suporte a CNAME flattening ou ALIAS/ANAME por parte do provedor de DNS.',
        'instructions'  => 'Crie um registro CNAME em seu provedor de DNS apontando seu domínio para :target.',
        'title'         => 'Configuração de DNS',
    ],
    'errors'        => [
        'ineligible'    => 'Sua conta ou campanha não atende atualmente a todos os requisitos para um domínio personalizado.',
    ],
    'flash'         => [
        'removed'   => 'O domínio personalizado foi removido desta campanha.',
        'requested' => 'Sua solicitação de domínio personalizado foi enviada e aguarda ativação.',
    ],
    'form'          => [
        'domain_helper'     => 'Insira um subdomínio ou domínio sem https:// ou caminhos (por exemplo: wiki.example.com).',
        'domain_label'      => 'Nome do domínio',
        'read_only_notice'  => 'Domínios personalizados são somente para leitura para visitantes. A edição e o login dos membros continuam no aplicativo principal do Kanka.',
        'submit'            => 'Solicitar domínio personalizado',
        'title'             => 'Solicitar domínio personalizado',
        'update_submit'     => 'Atualizar domínio personalizado',
        'update_title'      => 'Atualizar domínio personalizado',
    ],
    'inactive'      => [
        'back_to_app'           => 'Ir para :app',
        'body'                  => 'O domínio personalizado :domain não está ativo no momento.',
        'dns_ok'                => 'Seu DNS está apontando para os servidores de :app.',
        'not_active'            => 'Este domínio personalizado está ativo e atende aos requisitos nas configurações da campanha em :app.',
        'pending_activation'    => 'A equipe de :app ativou seu domínio personalizado. Você receberá uma notificação assim que ele estiver disponível.',
        'title'                 => 'Domínio personalizado inativo',
    ],
    'lead'          => 'Disponibilize sua campanha pública ou não listada em seu próprio domínio, no modo somente leitura.',
    'remove'        => [
        'description'   => 'Remover este domínio personalizado o desvincula desta campanha e libera a vaga da sua assinatura para outra campanha.',
        'submit'        => 'Remover domínio personalizado',
        'title'         => 'Remover domínio personalizado',
    ],
    'requirements'  => [
        'campaign_available'    => 'A campanha ainda não possui um domínio personalizado de outro assinante',
        'premium'               => 'A campanha possui recursos premium ativados',
        'single_campaign'       => 'Apenas uma campanha com domínio personalizado por assinante de cada vez',
        'tier'                  => 'Assinatura Elemental ativa',
        'title'                 => 'Requisitos',
        'visibility'            => 'A visibilidade da campanha é Pública ou Não listada',
    ],
    'status'        => [
        'current_domain'    => 'Domínio configurado',
        'grace_warning'     => 'Este domínio personalizado está em um período de carência até :date porque os requisitos de elegibilidade não são mais atendidos. Volte a atender aos requisitos antes dessa data para evitar a suspensão.',
        'labels'            => [
            'active'    => 'Ativo',
            'pending'   => 'Aguardando ativação',
            'suspended' => 'Suspenso',
        ],
        'owned_by_other'    => 'Este domínio personalizado é gerenciado atualmente por :user.',
        'private_warning'   => 'Esta campanha está privada no momento. Domínios personalizados servem apenas campanhas públicas ou não listadas.',
    ],
    'title'         => 'Domínio personalizado',
    'ui'            => [
        'open_in_app'   => 'Abrir em :app',
        'powered_by'    => 'Desenvolvido por :app',
    ],
    'validation'    => [
        'format'    => 'Insira um nome de domínio válido, sem protocolos, portas, caminhos ou endereços IP.',
        'reserved'  => 'Este domínio está reservado e não pode ser usado como domínio personalizado.',
        'taken'     => 'Este domínio já está sendo usado por outra campanha.',
    ],
];
