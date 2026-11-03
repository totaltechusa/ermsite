<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

abstract class Controller
{
    protected function successResponse(string $message, array $payload = [], int $httpStatus = 200): JsonResponse
    {
        return response()->json(array_merge([
            'status' => 'success',
            'message' => $message,
        ], $payload), $httpStatus);
    }

    protected function failureResponse(string $message, int $httpStatus = 400, array $payload = []): JsonResponse
    {
        return response()->json(array_merge([
            'status' => 'error',
            'message' => $message,
        ], $payload), $httpStatus);
    }
}
