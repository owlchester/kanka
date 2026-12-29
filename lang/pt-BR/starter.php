<?php

return [
    'campaign'      => [
        'name'  => 'mundo do :user',
    ],
    'character1'    => [
        'age'           => '[20/30/40 anos]',
        'background'    => [
            'cur'       => 'Atualmente [ocupação/função]',
            'loc'       => 'Cresceu em [cidade natal/região]',
            'seeking'   => 'Em busca de [objetivo/motivação]',
            'title'     => 'Histórico',
        ],
        'description'   => [
            'intro'     => '[Uma breve introdução ao seu personagem: quem é, de onde vem e o que deseja.]',
            'template'  => 'Este é um modelo de personagem que você pode personalizar. Substitua os dados de exemplo abaixo pelas informações do seu próprio personagem. Você poderá adicionar mais campos depois.',
            'tip'       => 'Dica: comece apenas com um nome e uma descrição de uma frase. Você pode desenvolver os detalhes à medida que seu mundo evolui.',
        ],
        'name'          => '[Nome do seu personagem]',
        'personality'   => [
            'trait1'    => [
                'name'  => 'Traço 1',
                'value' => '[Corajoso/Cauteloso/Ambicioso]',
            ],
            'trait2'    => [
                'name'  => 'Traço 2',
                'value' => '[Leal/Independente/Astuto]',
            ],
            'trait3'    => [
                'name'  => 'Traço 3',
                'value' => '[Otimista/Cínico/Pragmático]',
            ],
        ],
        'physical'      => [
            'build'     => [
                'name'  => 'Constituição física',
                'value' => '[Magro/Mediano/Musculoso]',
            ],
            'features'  => [
                'name'  => 'Características marcantes',
                'value' => '[Cicatrizes, tatuagens, roupas distintas]',
            ],
        ],
    ],
    'character2'    => [
        'description'   => [
            'first' => 'Um personagem coadjuvante que ajuda ou viaja com :mention. Personalize estes detalhes para adaptá-los à sua história.',
            'second'=> 'Dica: personagens coadjuvantes não precisam ter tantos detalhes quanto os protagonistas. Concentre-se no que os torna úteis ou interessantes para sua história.',
        ],
        'name'          => '[Nome do personagem aliado]',
        'relation'      => '[Amigo/Mentor/Rival]',
        'skills'        => [
            'first' => '[Habilidade 1: Combate/Magia/Cura/Fabricação]',
            'second'=> '[Habilidade 2: Social/Conhecimento/Técnica]',
            'third' => '[Habilidade 3: Talento único ou especialidade]',
            'title' => 'Perícias e habilidades',
        ],
    ],
    'city'          => [
        'description'   => 'O coração do reino, onde mercadores, nobres e pessoas comuns se misturam em mercados movimentados e grandes praças. As antigas muralhas ainda estão de pé, embora a cidade há muito tenha crescido além delas.',
        'districts'     => [
            'first' => 'Bairro Nobre: mansões e jardins',
            'fourth'=> 'Zona Portuária: porto fluvial e armazéns',
            'second'=> 'Bairro Comercial: comércio, artesanato e tavernas',
            'third' => 'Cidade Velha: cidade murada original',
            'title' => 'Bairros',
        ],
        'locations'     => [
            'first' => 'O Palácio Real (centro do Bairro Nobre)',
            'second'=> 'O Grande Bazar (Bairro Comercial)',
            'third' => 'A Estalagem da Espada Enferrujada (ponto de encontro popular entre aventureiros)',
            'title' => 'Locais notáveis',
        ],
        'name'          => '[Nome da sua capital]',
        'type'          => 'Capital',
    ],
    'item1'         => [],
    'kingdom'       => [
        'description'   => 'Um reino próspero, conhecido por suas terras agrícolas férteis e florestas antigas. A família real governa há três gerações, mantendo a paz por meio da diplomacia e do comércio.',
        'features'      => [
            'capital'   => [
                'name'  => 'Capital',
            ],
            'exp'       => [
                'name'  => 'Principal exportação',
                'value' => 'Grãos, madeira',
            ],
            'gov'       => [
                'name'  => 'Governo',
                'value' => 'Monarquia hereditária',
            ],
            'pop'       => [
                'name'  => 'População',
                'value' => '~50.000',
            ],
            'title'     => 'Características notáveis',
        ],
        'name'          => '[Nome do seu reino]',
        'recent'        => [
            'first' => 'Aumento da atividade de bandidos nas estradas do leste',
            'second'=> 'Colheita perdida nas províncias do sul',
            'title' => 'Eventos recentes',
        ],
        'type'          => 'Reino',
    ],
    'kingdom1'      => [],
    'kingdom2'      => [],
    'name'          => ':name (exemplo)',
    'note1'         => [],
];
