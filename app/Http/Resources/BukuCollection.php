<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class BukuCollection extends ResourceCollection
{
    public $collects = BukuResource::class;

    public function toArray(Request $request): array
    {
        return $this->collection->map->resolve($request)->values()->all();
    }

    public function with(Request $request): array
    {
        return [
            'success' => true,
            'message' => 'Daftar buku berhasil diambil.',
        ];
    }

    public function paginationInformation(Request $request, array $paginated, array $default): array
    {
        return [
            'meta' => [
                'current_page' => $paginated['current_page'],
                'last_page' => $paginated['last_page'],
                'per_page' => $paginated['per_page'],
                'total' => $paginated['total'],
            ],
        ];
    }
}