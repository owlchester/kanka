<?php

namespace App\Enums;

enum ConversationMessageKind: string
{
    case Message = 'message';
    case Scene = 'scene';
    case Narrator = 'narrator';
    case Roll = 'roll';
}
