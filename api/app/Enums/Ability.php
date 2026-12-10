<?php

namespace App\Enums;

/** Droits d'une clé d'API de service (§ 8.2). */
enum Ability: string
{
    case TicketsCreate = 'tickets:create';
    case TicketsReadOwn = 'tickets:read-own';
    case TicketsRead = 'tickets:read';
    case CommentsCreate = 'comments:create';
}
