<?php

return [
    'actions' => [
    ],
    'create' => [
        'success' => ':name criado.',
        'title' => 'Nova Campanha',
    ],
    'destroy' => [
    ],
    'edit' => [
        'success' => ':name atualizado.',
    ],
    'entity_note_visibility' => [
    ],
    'entity_personality_visibilities' => [
        'private' => 'Novos personagens tem sua personalidade privada por padrão.',
    ],
    'entity_visibilities' => [
        'private' => 'Novas entidades são privadas.',
    ],
    'errors' => [
        'access' => 'Você não tem acesso a esta campanha.',
        'premium' => 'Esse recurso está disponível somente para campanhas premium.',
        'unknown_id' => 'Campanha Desconhecida.',
    ],
    'export' => [
    ],
    'fields' => [
        'billboard' => 'Descrição da barra lateral',
        'boosted' => 'Impulsionada por',
        'entity_count' => 'Número de entidades',
        'entry' => 'Descrição do mundo',
        'followers' => 'Seguidores',
        'genre' => 'Gênero(s)',
        'header_image' => 'Background do dashboard da campanha',
        'image' => 'Imagem da barra lateral',
        'locale' => 'Local',
        'name' => 'Nome',
        'open' => 'Aberta a inscrições',
        'premium' => 'Premium desbloqueado por :name',
        'public' => 'Visibilidade da campanha',
        'public_campaign_filters' => 'Filtros de Campanhas Públicas',
        'superboosted' => 'Super-impulsionada por',
        'system' => 'Sistema',
        'theme' => 'Tema',
        'vanity' => 'URL personalizada',
    ],
    'following' => 'Seguindo',
    'helpers' => [
        'boosted' => 'Alguns recursos requerem que a campanha esteja sendo impulsionada. Mais informações na página :settings.',
        'css' => 'Escreva seu próprio CSS que será carregado nas páginas de sua campanha. Observe que qualquer abuso desse recurso pode levar à remoção do seu CSS personalizado. Ofensas repetidas ou graves podem levar à remoção de sua campanha.',
        'dashboard' => 'Personalize a forma como o widget do dashboard da campanha é exibido preenchendo os campos a seguir.',
        'excerpt' => 'O conteúdo deste campo será exibido no widget de banner do dashboard. Escreva algumas frases apresentando seu mundo. Se este campo estiver vazio, serão utilizados os primeiros 1000 caracteres do campo de descrição.',
        'header_image' => 'Imagem exibida como plano de fundo no widget cabeçalho da campanha do dashboard.',
        'hide_history' => 'Se ativado, apenas os membros do cargo :admin terão acesso ao histórico das entidades (registro de alterações).',
        'hide_members' => 'Se ativado, apenas os membros do cargo :admin terão acesso à lista de membros.',
        'locale' => 'O idioma em que sua campanha está escrita. É usado para gerar conteúdo e agrupar campanhas públicas.',
        'name' => 'Sua campanha/mundo pode ter qualquer nome, desde que contenha pelo menos 4 letras ou números.',
        'no_entry' => 'Parece que a campanha ainda não tem descrição! Vamos consertar isso.',
        'premium' => 'Alguns recursos estão disponíveis porque os recursos premium desta campanha estão desbloqueados. Saiba mais na página :settings.',
        'public_campaign_filters' => 'Ajude outras pessoas a encontrar a campanha entre outras campanhas públicas, fornecendo as seguintes informações.',
        'public_no_visibility' => 'Atenção! A campanha é pública, mas o cargo :public não pode acessar nada. :fix.',
        'system' => 'Se a sua campanha estiver publicamente visível, o sistema será mostrado na página :link.',
        'systems' => 'Para evitar sobrecarregar os usuários com opções, alguns recursos do Kanka estão disponíveis apenas com sistemas de RPG específicos (ou seja, o bloco de estatísticas do monstro D&D 5e). Adicionar sistemas suportados aqui habilitará esses recursos.',
        'theme' => 'Force o tema da campanha, substituindo a preferência do usuário.',
        'view_public' => 'Para visualizar sua campanha como um visualizador público faria, abra :link em uma janela anônima.',
    ],
    'index' => [
    ],
    'invites' => [
        'actions' => [
            'copy' => 'Copiar link para sua área de transferência',
            'link' => 'Convidar pessoas',
        ],
        'create' => [
            'buttons' => [
                'create' => 'Gerar link',
            ],
            'success_link' => 'Link criado: :link',
            'title' => 'Convide amigos para :campaign',
        ],
        'destroy' => [
            'success' => 'Convite removido.',
        ],
        'error' => [
            'inactive_token' => 'Esse token já foi utilizado, ou a campanha não existe mais.',
            'invalid_token' => 'Esse token não é mais válido.',
            'join' => 'Faça login ou registre uma nova conta para participar da :campaign.',
        ],
        'fields' => [
            'created' => 'Criado',
            'role' => 'Cargo',
            'token' => 'Token',
            'type' => 'Tipo',
            'usage' => 'Expira depois de',
        ],
        'helpers' => [
            'role' => 'Os usuários precisam ingressar na campanha antes de serem promovidos ao cargo de administrador.',
            'usage' => 'Quantas vezes o link de convite pode ser usado antes de se tornar inativo.',
        ],
        'unlimited_validity' => 'Ilimitado',
        'usages' => [
            'five' => '5 usos',
            'no_limit' => 'Nunca',
            'once' => '1 uso',
            'ten' => '10 usos',
        ],
    ],
    'leave' => [
        'action' => 'Sair da campanha',
        'confirm' => 'Você tem certeza que deseja sair da campanha :name? Você não poderá acessá-la novamente, a não ser que o dono da campanha te convide novamente.',
        'confirm-button' => 'Sim, sair da campanha',
        'error' => 'Não foi possível sair da campanha.',
        'fix' => 'Acesse os membros da campanha',
        'no-admin-left' => 'Não é possível sair da campanha porque isso a deixaria sem nenhum administrador. Adicione primeiro outro membro ao cargo de administrador.',
        'success' => 'Você saiu de :name.',
        'title' => 'Saindo da campanha',
    ],
    'members' => [
        'actions' => [
            'remove' => 'Remover da campanha',
            'switch' => 'Visualizar campanha como usuário',
            'switch-back' => 'Voltar para meu usuário',
            'switch-entity' => 'Visualizar como',
        ],
        'fields' => [
            'banned' => 'Usuário está banido',
            'joined' => 'Juntou-se em',
            'last_login' => 'Último login',
            'name' => 'Usuário',
            'role' => 'Cargo',
            'roles' => 'Cargos',
            'last_login_private' => 'Este usuário não compartilha a data e o horário do último acesso.',
        ],
        'invite' => [
            'description' => 'Convide amigos e jogadores para :campaign criando um link de convite e enviando a URL gerada! Ao aceitarem o convite, eles serão adicionados como membros com o cargo definido no convite.',
            'more' => 'Você pode adicionar novos cargos em :link',
            'title' => 'Convidar',
        ],
        'removal' => 'Você está removendo ":member" da campanha.',
        'roles' => [
            'member' => 'Membro',
            'owner' => 'Administrador',
            'player' => 'Jogador',
            'public' => 'Público',
            'viewer' => 'Espectador',
        ],
        'switch_back_success' => 'Você voltou para sua conta.',
        'impersonating' => [
            'acting_as' => 'Visualizando como :name',
            'acting_as_short' => 'Visualizando como…',
            'no_roles' => 'Nenhum cargo atribuído',
        ],
    ],
    'mentions' => [
    ],
    'modules' => [
    ],
    'open_campaign' => [
    ],
    'options' => [
    ],
    'overview' => [
        'entity-count' => '{0} Nenhuma entidade|{1} :amount entidade|[2,*] :amount entidades',
        'follower-count' => '{0} Nenhum seguidor|{1} :amount seguidor|[2,*] :amount seguidores',
    ],
    'panels' => [
        'dashboard' => 'Dashboard',
        'privacy' => 'Configurações de privacidade padrão',
        'setup' => 'Configuração',
        'sharing' => 'Compartilhamento',
        'systems' => 'Sistemas',
        'ui' => 'Interface',
    ],
    'placeholders' => [
        'locale' => 'Idioma',
        'name' => 'O nome da sua campanha',
        'system' => 'D&D, Pathfinder, Fate, DSA',
    ],
    'privacy' => [
        'hidden' => 'Escondido',
        'private' => 'Privado',
        'visible' => 'Visível',
    ],
    'public' => [
        'helpers' => [
            'introduction' => 'As campanhas são privadas por padrão e podem ser tornadas públicas. Isso permite que qualquer pessoa as acesse e as disponibiliza na página :public-campaigns se houver entidades visíveis para o cargo :public-role. Uma campanha pública é visível para todos, mas, para que seu conteúdo seja visível, o cargo :public-role precisa das permissões adequadas.',
        ],
    ],
    'roles' => [
        'actions' => [
            'add' => 'Criar cargo',
            'duplicate' => 'Duplicar cargo',
            'permissions' => 'Gerenciar permissões',
            'rename' => 'Renomear cargo',
            'save' => 'Salvar cargo',
        ],
        'admin_role' => 'cargo de administrador',
        'bulks' => [
            'delete' => '{1} Removido :count cargo.|[2,*] Removidos :count cargos.',
            'edit' => '{1} Atualizado :count cargo.|[2,*] Atualizados :count cargos.',
        ],
        'create' => [
            'success' => 'Cargo :name criado.',
            'title' => 'Novo cargo',
        ],
        'destroy' => [
            'success' => 'Cargo :name removido.',
        ],
        'edit' => [
            'success' => 'Cargo :name atualizado.',
            'title' => 'Editar cargo :name',
        ],
        'fields' => [
            'copy_permissions' => 'Copiar permissões',
            'name' => 'Nome',
            'permissions' => 'Permissões',
            'type' => 'Tipo',
            'users' => 'Usuários',
        ],
        'helper' => [
            '1' => 'Uma campanha é dividida em vários cargos. O cargo :admin tem acesso automático a tudo na campanha, mas os demais cargos podem ter permissões específicas em diferentes categorias (personagem, local etc.).',
            '2' => 'Entidades podem ter permissões mais refinadas visualizando a aba "Permissões" dessa entidade. Essa aba aparece uma vez que sua campanha tenha vários cargos ou membros.',
            '3' => 'Pode-se optar pelo sistema de "exclusão", onde o acesso para visualização de todas as entidades é dado aos cargos, e usar a caixa de seleção "Privado" nas entidades para escondê-las. Ou pode-se optar por não dar aos cargos muitas permissões, mas configurar cada entidade ser visível individualmente.',
            '4' => 'Campanhas impulsionadas podem ter uma quantidade ilimitada de cargos.',
            'permissions_helper' => 'Duplique todas as permissões do cargo, tanto nas categorias quanto nas entidades.',
        ],
        'hints' => [
            'campaign_not_public' => 'O cargo público tem permissões, mas a campanha é privada. Você pode alterar essa configuração na guia Compartilhamento ao editar a campanha.',
            'empty_role' => 'O cargo ainda não tem membros.',
            'role_admin' => 'O cargo :name concede automaticamente acesso a tudo na campanha para seus membros.',
            'role_permissions' => 'Configure o que os membros com o cargo :name podem fazer em cada categoria.',
        ],
        'members' => 'Membros',
        'modals' => [
            'details' => [
                'campaign' => 'As permissões da campanha permitem o seguinte:',
                'entities' => 'Veja um resumo do que os membros deste cargo podem fazer quando uma permissão é definida.',
                'more' => 'Para mais detalhes, veja nosso vídeo tutorial no Youtube',
                'title' => 'Detalhes da permissão',
            ],
        ],
        'permissions' => [
            'actions' => [
                'add' => 'Criar',
                'articles' => 'Artigos',
                'dashboard' => 'Dashboard',
                'delete' => 'Deletar',
                'edit' => 'Editar',
                'gallery' => [
                    'browse' => 'Navegar',
                    'manage' => 'Controle total',
                    'upload' => 'Carregar',
                ],
                'manage' => 'Gerenciar',
                'members' => 'Membros',
                'permission' => 'Permissões',
                'read' => 'Ver',
                'toggle' => 'Mudar para todos',
            ],
            'helpers' => [
                'add' => 'Permitir a criação de entidades desta categoria. Os membros terão permissão automática para visualizar e editar as entidades que criarem se não possuírem a permissão de visualização ou edição.',
                'articles' => 'Permite adicionar, editar e excluir artigos, mesmo que o membro não possa editar a entidade.',
                'dashboard' => 'Permitir editar os dashboards e os widgets dos dashboards.',
                'delete' => 'Permitir remover todas as entidades desta categoria.',
                'edit' => 'Permitir editar todas as entidades desta categoria.',
                'gallery' => [
                    'browse' => 'Permitir visualizar a galeria e definir a imagem de uma entidade da galeria.',
                    'manage' => 'Permita tudo na galeria que um administrador pode, incluindo edição e exclusão de imagens.',
                    'upload' => 'Permite fazer upload de imagens para a galeria. Só verão as imagens que enviaram se não forem combinadas com a permissão de navegar.',
                ],
                'manage' => 'Permitir a edição da campanha como um administrador de campanha faria, sem permitir que os membros excluam a campanha.',
                'members' => 'Permitir convidar novos membros para a campanha.',
                'not_public' => 'A campanha não é pública. Permissões para o cargo público podem ser definidas, mas serão ignoradas. Vá e edite a campanha para torná-la pública.',
                'permission' => 'Permitir definir permissões nas entidades desta categoria que os membros podem editar.',
                'read' => 'Permitir visualizar todas as entidades desta categoria que não sejam privadas.',
            ],
        ],
        'placeholders' => [
            'name' => 'Nome do cargo',
        ],
        'title' => 'Cargos - :name',
        'types' => [
            'owner' => 'Administrador',
            'public' => 'Público',
            'standard' => 'Padrão',
        ],
        'users' => [
            'actions' => [
                'add' => 'Adicionar membro',
                'remove' => ':user do cargo :role',
                'remove_user' => 'Remover usuário do cargo',
            ],
            'create' => [
                'success' => ':user foi adicionado ao cargo :role.',
                'title' => 'Adicione um membro para o cargo :name',
            ],
            'destroy' => [
                'success' => ':user foi removido do cargo :role.',
            ],
            'errors' => [
                'cant_kick_admins' => 'Para evitar abusos, não é possível remover outros membros do cargo de :admin da campanha. Em caso de problemas, entre em contato conosco no :discord ou no :email.',
                'needs_more_roles' => 'Você precisa se adicionar a outro cargo na campanha antes de poder se remover do cargo :admin.',
                'last_admin' => 'Você não pode remover o último membro do cargo :admin.',
            ],
            'fields' => [
                'name' => 'Nome',
            ],
        ],
    ],
    'settings' => [
        'actions' => [
            'enable' => 'Habilitar',
        ],
        'boosted' => 'Este recurso está em acesso antecipado e atualmente disponível apenas para :boosted.',
        'deprecated' => [
            'help' => 'Esta categoria está obsoleta, ou seja, não recebe mais manutenção e seus erros não são testados a cada atualização. Use esta categoria sabendo dessas limitações.',
            'title' => 'Descontinuado',
        ],
        'disabled' => 'A categoria :module está desativada.',
        'enabled' => 'A categoria :module está ativada.',
        'errors' => [
            'module-disabled' => 'A categoria solicitada está desativada nas configurações da campanha. :fix.',
        ],
        'helpers' => [
            'abilities' => 'Crie habilidades, sejam talentos, feitiços ou poderes que podem ser atribuídos a entidades.',
            'assets' => 'Carregue arquivos, defina links e defina pseudônimos para entidades individuais.',
            'bookmarks' => 'Crie marcadores para entidades ou listas filtradas que aparecem na barra lateral.',
            'calendars' => 'Um lugar para definir todos os calendários do seu mundo.',
            'characters' => 'O povo que habita seu mundo.',
            'conversations' => 'Conversas fictícias entre personagens ou entre membros.',
            'creatures' => 'Crie as criaturas, animais e monstros do seu mundo com a categoria de criaturas.',
            'dice_rolls' => 'Para aqueles que usam Kanka para campanhas de RPG, uma maneira de cuidar das rolagens de dados.',
            'entity_attributes' => 'Acompanhe as propriedades das entidades do mundo, por exemplo, PV ou DESLOCAMENTO.',
            'events' => 'Feriados, festivais, desastres, aniversários, guerras.',
            'families' => 'Clãs ou famílias, suas relações e seus membros.',
            'inventories' => 'Gerenciar inventários em suas entidades.',
            'items' => 'Armas, veículos, relíquias, poções.',
            'journals' => 'Observações escritas por personagens, ou preparações de sessões para o mestre do jogo.',
            'locations' => 'Planetas, planos, continentes, rios, estados, acampamentos, templos, tavernas.',
            'maps' => 'Faça upload de mapas com camadas e marcadores apontando para outras entidades na campanha.',
            'notes' => 'Conhecimento, natureza, história, magia, culturas.',
            'organisations' => 'Cultos, religiões, facções, guildas.',
            'quests' => 'Para manter controle de várias missões com personagens e locais.',
            'races' => 'Registre as origens, etnias e traços raciais dos personagens do mundo com a categoria de raças.',
            'tags' => 'Cada entidade pode ter várias tags. As tags podem pertencer a outras tags, e as entidades podem ser filtradas por tag.',
            'timelines' => 'Represente a história do seu mundo com Linhas do Tempo.',
            'whiteboards' => 'Desenhe e escreva em quadros brancos para planejar visualmente seu mundo e seus objetivos.',
        ],
    ],
    'sharing' => [
        'filters' => 'As campanhas públicas são visíveis na página :public-campaigns. O preenchimento desses campos facilita a descoberta da campanha.',
        'language' => 'O idioma no qual o conteúdo da campanha está escrito.',
        'system' => 'Se estiver jogando um TTRPG, o sistema usado para jogar na campanha.',
    ],
    'show' => [
        'actions' => [
            'edit' => 'Editar campanha',
        ],
        'tabs' => [
            'achievements' => 'Conquistas',
            'customisation' => 'Personalização',
            'danger' => 'Perigo',
            'data' => 'Dados',
            'default-images' => 'Thumbnails padrão',
            'defaults' => 'Padrões',
            'deletion' => 'Eliminação',
            'export' => 'Exportar',
            'import' => 'Importar',
            'logs' => 'Logs',
            'management' => 'Gerenciamento',
            'members' => 'Membros',
            'plugins' => 'Plugins',
            'recovery' => 'Restaurar',
            'roles' => 'Cargos',
            'sidebar' => 'Configurar barra lateral',
            'stats' => 'Status',
            'styles' => 'Temas',
            'webhooks' => 'Webhooks',
            'custom-domain' => 'Domínio personalizado',
        ],
        'title' => 'Visão Geral - :name',
    ],
    'status' => [
        'free' => 'Recursos premium desativados.',
        'legacy' => [
            'title' => 'Recursos impulsionados (legado)',
        ],
        'premium' => 'Recursos premium desbloqueados por :name.',
        'title' => 'Recursos premium',
        'sponsored' => 'Recursos premium patrocinados por :user.',
    ],
    'superboosted' => [
    ],
    'themes' => [
        'none' => 'Nenhum (padrão para configurações do usuário)',
    ],
    'ui' => [
        'entity_history' => [
            'hidden' => 'Apenas visível aos administradores da campanha.',
            'visible' => 'Visível aos membros',
        ],
        'fields' => [
            'entity_history' => 'Registro de histórico da entidade',
            'member_list' => 'Lista de membros da campanha',
        ],
        'helpers' => [
            'entity-history' => 'Controle quem pode ver as alterações recentes feitas em entidades individuais da campanha.',
            'member-list' => 'Controle quem pode ver quem está na campanha.',
            'theme' => 'Exiba a campanha no tema do usuário ou force-a a renderizar em um dos seguintes temas.',
        ],
        'members' => [
            'hidden' => 'Apenas visível aos administradores da campanha',
            'visible' => 'Visível aos membros',
        ],
    ],
    'visibilities' => [
        'private' => 'Campanha privada',
        'public' => 'Campanha pública',
        'unlisted' => 'Público (não listado)',
    ],
    'warning' => [
    ],
];
