<?php

return [
    'helpers'   => [
        'new'           => 'Rends-la publique pour que la communauté puisse la découvrir, ou garde-la privée pour les membres invités uniquement.',
        'permissions'   => 'Rendre :campaign public ne partage pas automatiquement le contenu. Configure ce que les visiteurs publics peuvent voir dans les réglages du rôle :public.',
    ],
    'title'     => 'Changer la visibilité de la campagne',
    'update'    => [
        'private'   => ':campaign est dorénavant privé, et seuls ses membres y ont accès.',
        'public'    => ':campaign est dorénavant public. Ce changement peut prendre un peu de temps pour apparaître sur la page :public-campaigns.',
        'unlisted'  => ':campaign n\'est plus répertorié. Toute personne avec le lien peut y accéder, mais il n\'apparaît pas sur la page :public-campaigns.',
    ],
];
