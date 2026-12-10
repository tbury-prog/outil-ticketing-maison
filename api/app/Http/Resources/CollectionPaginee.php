<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Collection paginée au format du § 8.1 :
 * { "data": [...], "meta": { "page": 1, "per_page": 50, "total": 128 } }
 */
abstract class CollectionPaginee extends ResourceCollection
{
    /**
     * @param  array<string, mixed>  $paginated
     * @param  array<string, mixed>  $default
     * @return array<string, mixed>
     */
    public function paginationInformation(Request $request, array $paginated, array $default): array
    {
        return [
            'meta' => [
                'page' => $paginated['current_page'],
                'per_page' => (int) $paginated['per_page'],
                'total' => $paginated['total'],
            ],
        ];
    }
}
