<?php

namespace App\Http\Resources\Admin;

use App\Http\Resources\CollectionPaginee;

class LivraisonCollection extends CollectionPaginee
{
    public $collects = LivraisonResource::class;
}
