<?php

return [
    'actions'                   => [
        'add_appearance'    => 'Adicionar uma aparência',
        'add_personality'   => 'Adicionar uma personalidade',
    ],
    'conversations'             => [],
    'create'                    => [
        'title' => 'Novo Personagem',
    ],
    'destroy'                   => [],
    'dice_rolls'                => [],
    'edit'                      => [],
    'families'                  => [
        'helper'    => 'Reordene e controle quais famílias de :name são visíveis ou ocultas para não administradores.',
        'reorder'   => [
            'success'   => 'Famílias de personagens atualizadas com sucesso.',
        ],
        'title2'    => 'Gerenciar famílias',
    ],
    'fields'                    => [
        'age'                       => 'Idade',
        'is_appearance_pinned'      => 'Visão geral da aparência',
        'is_dead'                   => 'Morto',
        'is_personality_pinned'     => 'Personalidade fixada',
        'is_personality_visible'    => 'Personalidade visível',
        'life'                      => 'Vida',
        'physical'                  => 'Físico',
        'pronouns'                  => 'Pronomes',
        'sex'                       => 'Gênero',
        'status'                    => 'Status',
        'title'                     => 'Título',
        'traits'                    => 'Características',
    ],
    'helpers'                   => [
        'age'   => 'Você pode vincular essa entidade a um calendário de sua campanha para calcular automaticamente sua idade. :more.',
    ],
    'hints'                     => [
        'is_appearance_pinned'      => 'Exiba os traços de aparência na página de visão geral.',
        'is_dead'                   => 'Este personagem está morto.',
        'is_missing'                => 'Esse personagem está desaparecido.',
        'is_personality_visible'    => 'Os traços de personalidade são visíveis para todos, não apenas para os membros do cargo :admin.',
        'personality_not_visible'   => 'Traços de personalidade deste personagem estão atualmente visíveis apenas para usuários Admin.',
        'personality_visible'       => 'Traços de personalidade deste personagem estão visíveis para todos.',
    ],
    'index'                     => [],
    'items'                     => [],
    'journals'                  => [],
    'labels'                    => [
        'appearance'    => [
            'entry' => 'Descrição da aparência',
            'name'  => 'Nome da aparência',
        ],
        'personality'   => [
            'entry' => 'Descrição do traço de personalidade',
            'name'  => 'Nome do traço de personalidade',
        ],
    ],
    'lists'                     => [
        'empty' => 'Crie seu primeiro herói, vilão ou ajudante para dar vida ao seu mundo.',
    ],
    'maps'                      => [],
    'organisations'             => [
        'create'    => [
            'success'   => ':character adicionado à :organisation.',
            'title'     => 'Filiação',
        ],
        'destroy'   => [
            'success'   => 'Filiação removida.',
        ],
        'edit'      => [
            'success'   => 'Filiação atualizada.',
            'title'     => 'Atualizar vínculo',
        ],
        'fields'    => [
            'role'  => 'Cargo',
        ],
        'form'      => [
            'add'           => 'Adicionar :organisation',
            'empty'         => 'Vincule este personagem a :organisations para registrar sua função e sua situação como membro.',
            'empty_title'   => 'Nenhum vínculo com organizações',
            'helper'        => 'Vincule este personagem a :organisations e registre sua função.',
            'pinned'        => 'Exibir nos destaques do perfil',
            'private'       => 'Vínculo privado',
            'private_hint'  => 'Apenas os membros do cargo :admin podem ver este vínculo.',
            'profile'       => 'Perfil de :module',
            'remove'        => 'Remover vínculo',
            'removed'       => 'O vínculo será removido ao salvar.',
            'save_hint'     => 'As alterações nos vínculos são salvas junto com o personagem.',
            'settings'      => 'Exibição e visibilidade',
            'title'         => 'Vínculos com organizações',
            'undo'          => 'Desfazer',
        ],
    ],
    'personality_visibility'    => [
        'admin' => 'Apenas membros com o cargo :admin',
        'all'   => 'Todos podem ver',
    ],
    'placeholders'              => [
        'age'               => 'Idade',
        'appearance_entry'  => 'Descrição',
        'appearance_name'   => 'Cabelo, Olhos, Pele, Altura',
        'name'              => 'Nome do personagem',
        'personality_entry' => 'Detalhes',
        'personality_name'  => 'Objetivos, Maneirismos, Medos, Vínculos',
        'physical'          => 'Físico',
        'pronouns'          => 'Ele/Seu, Ela/Sua, Eles/Seus',
        'sex'               => 'Gênero',
        'title'             => 'Título',
        'traits'            => 'Traços',
        'type'              => 'NPC, Personagem de Jogador, Divindade',
    ],
    'quests'                    => [
        'helpers'   => [
            'quest_giver'   => 'Missões das quais o personagem delegou.',
            'quest_member'  => 'Missões das quais o personagem é membro.',
        ],
    ],
    'races'                     => [
        'helper'    => 'Reordene e controle quais raças de :name são visíveis ou ocultas para não administradores.',
        'reorder'   => [
            'success'   => 'Raças de personagens atualizadas com sucesso',
        ],
        'title2'    => 'Gerenciar raças',
    ],
    'sections'                  => [
        'appearance'    => 'Aparência',
        'personality'   => 'Personalidade',
    ],
    'show'                      => [],
    'status'                    => [
        'alive'     => 'Vivo',
        'dead'      => 'Morto',
        'missing'   => 'Desaparecido',
    ],
    'warnings'                  => [
        'personality_hidden'    => 'Os traços de personalidade de :name foram bloqueados.',
    ],
];
