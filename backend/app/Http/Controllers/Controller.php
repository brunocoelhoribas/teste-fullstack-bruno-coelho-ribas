<?php

declare(strict_types=1);


namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

abstract class Controller
{
    protected function successResponse(mixed $data = null, mixed $meta = null, int $status = 200): JsonResponse
    {
        return response()->json([
            'data' => $data,
            'meta' => $meta,
            'errors' => null,
        ], $status);
    }

    protected function errorResponse(mixed $errors = null, int $status = 400): JsonResponse
    {
        return response()->json([
            'data' => null,
            'meta' => null,
            'errors' => $errors,
        ], $status);
    }
}
