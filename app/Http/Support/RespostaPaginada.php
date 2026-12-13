<?php

namespace App\Http\Support;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

/** Monta o envelope padrão de listagens: { data: [...], meta: { page, limit, total } }. */
final class RespostaPaginada
{
    /** @param class-string<\Illuminate\Http\Resources\Json\JsonResource> $resource */
    public static function de(LengthAwarePaginator $paginador, string $resource): JsonResponse
    {
        return response()->json([
            'data' => $resource::collection($paginador->getCollection())->resolve(),
            'meta' => [
                'page' => $paginador->currentPage(),
                'limit' => $paginador->perPage(),
                'total' => $paginador->total(),
            ],
        ]);
    }
}
