<?php

namespace App\Http\Resources;

class TicketCollection extends CollectionPaginee
{
    public $collects = TicketResource::class;
}
