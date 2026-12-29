<?php

return [
    'applied'       => [
        'actions'       => [
            'retract'   => 'Retirar candidatura',
        ],
        'description'   => 'Sua candidatura foi enviada e está em análise. Você receberá uma notificação quando ela for aprovada ou rejeitada.',
        'title'         => 'Candidatura enviada',
    ],
    'apply'         => [
        'errors'    => [
            'empty' => 'A pergunta :field precisa de mais conteúdo',
        ],
    ],
    'approved'      => [
        'description'   => 'Parabéns! Sua candidatura foi aprovada e agora está em destaque na página :spotlight.',
        'title'         => 'Candidatura aprovada',
    ],
    'faq'           => [
        'finisher'  => 'Enviar uma candidatura não garante a seleção. Lemos todas as candidaturas, mas não podemos destacar todas.',
        'how'       => [
            'a' => [
                'end'           => 'Não depende do número de seguidores, da popularidade ou do status de assinatura.',
                'lead'          => 'Selecionamos de 1 a 3 campanhas por mês.',
                'req1'          => 'Identidade e temas claros',
                'req2'          => 'Construção de mundo bem desenvolvida',
                'req3'          => 'Histórias ou abordagens interessantes',
                'requirements'  => 'A seleção é editorial, não competitiva. Buscamos:',
            ],
            'q' => 'Como as campanhas são selecionadas?',
        ],
        'reapply'   => [
            'a' => 'Sim. Se sua campanha não for selecionada, você pode se candidatar novamente mais tarde, especialmente se seu mundo tiver evoluído.',
            'q' => 'Posso me candidatar mais de uma vez?',
        ],
        'selected'  => [
            'a' => [
                'end'   => 'Você receberá uma notificação antes da publicação.',
                'lead'  => 'Se selecionada:',
                'req1'  => 'Sua campanha recebe a conquista de Campanha em Destaque',
                'req2'  => 'Publicamos uma matéria no :blog e na :showcase',
                'req3'  => 'Podemos editar levemente suas respostas para melhorar a clareza',
            ],
            'q' => 'O que acontece se minha campanha for selecionada?',
        ],
        'what'      => [
            'a' => 'O Destaque apresenta campanhas excepcionais criadas com o Kanka. As campanhas selecionadas são apresentadas na Vitrine do Kanka e em uma breve entrevista no blog.',
            'q' => 'O que é o Destaque?',
        ],
        'who'       => [
            'a' => [
                'end'           => 'Não há tamanho mínimo nem restrição de sistema.',
                'lead'          => 'Qualquer campanha pública no Kanka pode se candidatar',
                'req1'          => 'Estar acessível ao público',
                'req2'          => 'Demonstrar uso ativo (conteúdo, histórico ou jogadores)',
                'req3'          => 'Representar o tipo de mundo com que outras pessoas podem aprender',
                'requirements'  => 'Sua campanha deve:',
            ],
            'q' => 'Quem pode se candidatar?',
        ],
    ],
    'form'          => [
        'actions'       => [
            'apply'     => 'Enviar candidatura',
            'retract'   => 'Retirar candidatura',
            'save'      => 'Salvar rascunho',
        ],
        'draft'         => 'Este é um rascunho da sua candidatura. Você pode salvá-lo e voltar a ele mais tarde.',
        'not-public'    => 'Esta campanha não está visível ao público e não pode se candidatar ao Destaque.',
        'preset'        => 'Conte-nos um pouco sobre :campaign e por que você acha que ela merece destaque. Você pode salvar e voltar a estas perguntas mais tarde.',
        'required'      => 'Este campo é obrigatório.',
        'title'         => 'Formulário de candidatura ao Destaque',
    ],
    'overview'      => [
        'cta'           => 'Candidatar :name ao Destaque',
        'not-public'    => ':name não é uma campanha visível ao público.',
        'showcase'      => 'Ver Vitrine',
    ],
    'placeholders'  => [
        'inspiration'   => 'Livros, jogos, história, música, atmosfera',
        'kanka'         => 'Conte-nos um pouco sobre por que o Kanka acabou sendo a ferramenta ideal para seu mundo',
        'proud'         => 'Pode ser a história do mundo, os jogadores, a longevidade ou a situação atual',
        'stories'       => 'Tragédia, heroísmo, política, família escolhida, puro caos',
        'time'          => 'Meses, anos, décadas ou ao longo de várias gerações?',
        'world'         => 'Temas, emoções, conflitos (o ponto de partida)',
    ],
    'questions'     => [
        'inspiration'   => 'O que inspira este mundo?',
        'kanka'         => 'Por que você usa o Kanka para mestrar suas partidas?',
        'proud'         => 'Do que você mais se orgulha?',
        'share'         => 'Permitir que a equipe do Kanka use sua resposta em materiais de divulgação.',
        'stories'       => 'Que tipo de histórias surgem à mesa?',
        'time'          => 'Há quanto tempo você está construindo este mundo?',
        'world'         => 'Qual é a essência deste mundo?',
    ],
    'rejected'      => [
        'description'   => 'Sua candidatura foi rejeitada. Tente novamente mais tarde.',
        'title'         => 'Inscrição rejeitada.',
    ],
    'retract'       => [
        'success'   => 'Sua candidatura foi retirada com sucesso. Agora você pode editá-la novamente.',
    ],
    'rules'         => <<<'TEXT'
Selecionamos de 1 a 3 campanhas por mês para apresentar na :showcase do Kanka.
A seleção não é garantida. Campanhas em destaque recebem uma conquista permanente e uma entrevista publicada.
TEXT
,
    'started'       => 'Para começar, selecione uma de suas campanhas.',
    'title'         => 'Candidatar-se ao Destaque',
];
