<?php

namespace App\Enums;

enum ChatModerationAction: string
{
    case DeleteMessage = 'delete_message';
    case MuteParticipant = 'mute_participant';
    case UnmuteParticipant = 'unmute_participant';
    case EnableChat = 'enable_chat';
    case DisableChat = 'disable_chat';
}
