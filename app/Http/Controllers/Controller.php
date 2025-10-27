<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    description: 'API documentation for Laravel CRUD application',
    title: 'Laravel CRUD API'
)]
#[OA\Server(
    url: 'http://localhost:3002/api',
    description: 'Local API Server'
)]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    bearerFormat: 'JWT',
    scheme: 'bearer'
)]
abstract class Controller
{
    /**
     * Get authenticated user ID.
     */
    protected function userId(): string
    {
        return auth()->id();
    }

    /**
     * Return a no content response.
     */
    protected function noContentResponse(): JsonResponse
    {
        return response()->json(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * Filter null values from array.
     */
    protected function filterNullValues(array $data): array
    {
        return array_filter($data, fn($value) => $value !== null);
    }
}
