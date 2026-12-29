<?php

namespace App\Modules\Support\Enums;

/** Valeurs de conversations.status. */
enum ConversationStatus: string
{
    /** L'équipe doit répondre. */
    case Open = 'open';

    /** Réponse envoyée, le client doit revenir. */
    case Pending = 'pending';

    case Closed = 'closed';
}
