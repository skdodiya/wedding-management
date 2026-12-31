<?php

namespace App\Enums;

enum InvitationSendStatus: string
{
    case Prepared = 'prepared';
    case ShareStarted = 'share_started';
    case SentConfirmed = 'sent_confirmed';
    case Cancelled = 'cancelled';
    case Failed = 'failed';
}
