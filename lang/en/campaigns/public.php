<?php

return [
    'helpers'   => [
        'new'           => 'Make it public for the community to discover, or keep it private for invited members only.',
        'permissions'   => 'Making :campaign public doesn\'t automatically share content. Configure what public viewers can see in the :public role settings.',
    ],
    'title'     => 'Control who can access the world',
    'update'    => [
        'private'   => ':campaign is now private, and only visible to its members.',
        'public'    => ':campaign is now public. It might take some time to appear on the :public-campaigns page.',
        'unlisted'  => ':campaign is now unlisted. Anyone with a link can access it, but it won\'t show up on the :public-campaigns page.',
    ],
];
