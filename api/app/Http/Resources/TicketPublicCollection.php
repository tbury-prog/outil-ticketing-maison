<?php

namespace App\Http\Resources;

class TicketPublicCollection extends CollectionPaginee
{
    public $collects = TicketPublicResource::class;
}
