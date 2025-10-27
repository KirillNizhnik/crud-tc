<?php

namespace App\Http\Controllers\Api;

use App\Data\CDNCredential\CreateCDNCredentialData;
use App\Data\CDNCredential\UpdateCDNCredentialData;
use App\Http\Controllers\Controller;
use App\Http\Resources\CDNCredentialResource;
use App\Models\CDNCredential;
use App\Models\CredentialAccessLog;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;

class CDNCredentialController extends Controller
{
    #[OA\Get(
        path: '/cdn-credentials',
        description: 'Get a paginated list of CDN credentials',
        summary: 'List CDN credentials',
        security: [['bearerAuth' => []]],
        tags: ['CDN Credentials'],
        parameters: [
            new OA\Parameter(name: 'per_page', description: 'Items per page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 15)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Successfully retrieved paginated list of CDN credentials'),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
        ]
    )]
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 15);

        $credentials = CDNCredential::query()
            ->forUser($this->userId())
            ->with('cdn')
            ->paginate($perPage);

        return CDNCredentialResource::collection($credentials);
    }

    #[OA\Post(
        path: '/cdn-credentials',
        description: 'Create CDN credentials (API key and secret)',
        summary: 'Create new CDN credentials',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['cdn_id', 'api_key', 'api_secret'],
                properties: [
                    new OA\Property(property: 'cdn_id', type: 'string', format: 'uuid', example: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11'),
                    new OA\Property(property: 'api_key', type: 'string', example: 'your-api-key'),
                    new OA\Property(property: 'api_secret', type: 'string', example: 'your-api-secret'),
                    new OA\Property(property: 'additional_config', type: 'object', example: ['zone_id' => 'zone123'], nullable: true),
                ]
            )
        ),
        tags: ['CDN Credentials'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'CDN credentials created successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'id', type: 'string', format: 'uuid', example: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11'),
                        new OA\Property(property: 'cdn_id', type: 'string', format: 'uuid', example: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 422, description: 'Validation failed - Check required fields: cdn_id (must be your CDN), api_key, api_secret'),
        ]
    )]
    public function store(Request $request)
    {
        $data = CreateCDNCredentialData::from($request);

        $credential = CDNCredential::create([
            'user_id' => $this->userId(),
            'cdn_id' => $data->cdn_id,
            'api_key' => $data->api_key,
            'api_secret' => $data->api_secret,
            'additional_config' => $data->additional_config,
        ]);

        $credential->load('cdn');

        return (new CDNCredentialResource($credential))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    #[OA\Get(
        path: '/cdn-credentials/{id}',
        description: 'Retrieve detailed information about specific CDN credentials',
        summary: 'Get a single CDN credential',
        security: [['bearerAuth' => []]],
        tags: ['CDN Credentials'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Resource ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Successfully retrieved CDN credential details (sensitive data hidden)'),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'CDN credential not found or does not belong to you'),
        ]
    )]
    public function show(string $id)
    {
        $credential = CDNCredential::query()
            ->forUser($this->userId())
            ->with('cdn')
            ->findOrFail($id);

        return new CDNCredentialResource($credential);
    }

    #[OA\Put(
        path: '/cdn-credentials/{id}',
        description: 'Update CDN credentials',
        summary: 'Update CDN credentials',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'api_key', type: 'string', example: 'updated-api-key', nullable: true),
                    new OA\Property(property: 'api_secret', type: 'string', example: 'updated-api-secret', nullable: true),
                    new OA\Property(property: 'additional_config', type: 'object', example: ['zone_id' => 'zone456'], nullable: true),
                ]
            )
        ),
        tags: ['CDN Credentials'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Resource ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'CDN credentials updated successfully - Returns updated credential data'
            ),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'CDN credential not found or does not belong to you'),
            new OA\Response(response: 422, description: 'Validation failed - Check field formats for api_key, api_secret, additional_config'),
        ]
    )]
    public function update(Request $request, string $id)
    {
        $credential = CDNCredential::query()
            ->forUser($this->userId())
            ->findOrFail($id);

        $data = UpdateCDNCredentialData::from($request);

        $updateArray = array_filter([
            'api_key' => $data->api_key,
            'api_secret' => $data->api_secret,
            'additional_config' => $data->additional_config,
        ], fn($value) => $value !== null);

        $credential->update($updateArray);

        $credential->load('cdn');

        return new CDNCredentialResource($credential);
    }

    #[OA\Delete(
        path: '/cdn-credentials/{id}',
        description: 'Delete CDN credentials',
        summary: 'Delete CDN credentials',
        security: [['bearerAuth' => []]],
        tags: ['CDN Credentials'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Resource ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'CDN credentials permanently deleted - No content returned'),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'CDN credential not found or does not belong to you'),
        ]
    )]
    public function destroy(string $id)
    {
        $credential = CDNCredential::query()
            ->forUser($this->userId())
            ->findOrFail($id);

        $credential->delete();

        return $this->noContentResponse();
    }

    #[OA\Post(path: '/cdn-credentials/{id}/reveal',
        description: 'Reveal sensitive CDN credentials (rate limited to 10 requests per minute)',
        summary: 'Reveal CDN credentials',
        security: [['bearerAuth' => []]],
        tags: ['CDN Credentials'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'CDN Credential ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Sensitive credentials successfully revealed - Access logged for security audit',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'api_key', type: 'string'),
                        new OA\Property(property: 'api_secret', type: 'string'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'CDN credential not found or does not belong to you'),
            new OA\Response(response: 429, description: 'Rate limit exceeded - Maximum 10 reveal requests per minute. Try again later'),
        ]
    )]
    public function reveal(string $id)
    {
        $credential = CDNCredential::query()
            ->forUser($this->userId())
            ->findOrFail($id);

        // Log access
        CredentialAccessLog::create([
            'user_id' => $this->userId(),
            'credential_type' => 'cdn',
            'credential_id' => $credential->id,
            'action' => 'reveal',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return response()->json([
            'id' => $credential->id,
            'cdn_id' => $credential->cdn_id,
            'api_key' => $credential->api_key,
            'api_secret' => $credential->api_secret,
            'additional_config' => $credential->additional_config,
        ]);
    }
}
