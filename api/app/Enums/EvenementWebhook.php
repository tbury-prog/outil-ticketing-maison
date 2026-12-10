<?php

namespace App\Enums;

/** Événements envoyés aux webhooks (§ 9). */
enum EvenementWebhook: string
{
    case TicketCree = 'ticket.cree';
    case StatutChange = 'ticket.statut_change';
    case CommentairePublicAjoute = 'commentaire.public_ajoute';
}
