<?php

return [
    'buttons'   => [
        'copy'          => 'Copiar link',
        'make_public'   => 'Tornar a campanha pública',
    ],
    'fields'    => [
        'campaign_access'   => 'Configurações da campanha',
        'visibility_mode'   => 'Corrigir visibilidade',
    ],
    'helpers'   => [
        'campaign_access'               => 'Para compartilhar isto com o público, primeiro é necessário tornar a campanha pública.',
        'entity_permissions_warning'    => 'Tornar esta campanha pública permite que qualquer pessoa a visualize. As entidades marcadas como privadas permanecem ocultas.',
        'hidden_explanation'            => 'A campanha é pública, mas esta entidade está oculta para quem não é membro.',
        'hidden_unlisted_explanation'   => 'A campanha não está listada; apenas pessoas com o link podem encontrá-la.',
        'member-link'                   => 'Compartilhar apenas com membros',
        'private_explanation'           => 'Apenas membros podem acessar esta entidade.',
        'public_explanation'            => 'A campanha e esta entidade são públicas. Qualquer pessoa com o link pode visualizá-la.',
        'unlisted_explanation'          => 'A campanha não está listada e esta entidade está visível. Qualquer pessoa com o link pode visualizá-la.',
    ],
    'labels'    => [
        'member_link'   => 'Link exclusivo para membros',
        'public_link'   => 'Link público',
        'share_link'    => 'Link de compartilhamento',
    ],
    'options'   => [
        'keep_private'          => 'Manter campanha privada',
        'make_all_public'       => 'Exibir todos os :module para quem não é membro',
        'make_campaign_public'  => 'Tornar campanha pública',
        'make_entity_public'    => 'Exibir :name para quem não é membro',
    ],
    'status'    => [
        'hidden'    => 'Não visível para quem não é membro',
        'private'   => 'Esta campanha é privada',
        'public'    => 'Visível para quem não é membro',
        'unlisted'  => 'Visível para qualquer pessoa com o link',
    ],
    'success'   => [
        'copied'            => 'Link copiado para a área de transferência!',
        'copied_members'    => 'Link exclusivo para membros copiado.',
        'copied_public'     => 'Link público copiado. Qualquer pessoa com o link pode visualizar a entidade.',
        'updated'           => 'Configurações de visibilidade atualizadas com sucesso.',
    ],
    'title'     => 'Compartilhar entidade',
];
