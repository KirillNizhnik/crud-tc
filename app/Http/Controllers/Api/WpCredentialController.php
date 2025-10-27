<?php

namespace App\Http\Controllers\Api;

use App\Data\WpCredential\CreateWpCredentialData;
use App\Data\WpCredential\UpdateWpCredentialData;
use App\Http\Controllers\Controller;
use App\Http\Resources\WpCredentialResource;
use App\Models\WpCredential;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;

class WpCredentialController extends Controller
{
    #[OA\Get(
        path: '/wp-credentials',
        description: 'Get a paginated list of WordPress admin credentials',
        summary: 'List WordPress credentials',
        security: [['bearerAuth' => []]],
        tags: ['WordPress Credentials'],
        parameters: [
            new OA\Parameter(name: 'per_page', description: 'Items per page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 15)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'List of WordPress credentials with pagination'),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
        ]
    )]
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 15);

        $credentials = WpCredential::query()
            ->forUser($this->userId())
            ->with('site')
            ->paginate($perPage);

        return WpCredentialResource::collection($credentials);
    }

    #[OA\Post(
        path: '/wp-credentials',
        description: 'Create WordPress admin credentials',
        summary: 'Create new WordPress credentials',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['site_id', 'username', 'password'],
                properties: [
                    new OA\Property(property: 'site_id', type: 'string', format: 'uuid', example: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11'),
                    new OA\Property(property: 'username', type: 'string', example: 'admin'),
                    new OA\Property(property: 'password', type: 'string', example: 'secure-password'),
                ]
            )
        ),
        tags: ['WordPress Credentials'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'WordPress credentials created successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'id', type: 'string', format: 'uuid', example: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11'),
                        new OA\Property(property: 'site_id', type: 'string', format: 'uuid', example: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11'),
                        new OA\Property(property: 'username', type: 'string', example: 'admin'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function store(Request $request)
    {
        $data = CreateWpCredentialData::from($request);

        $credential = WpCredential::create([
            'user_id' => $this->userId(),
            'site_id' => $data->site_id,
            'username' => $data->username,
            'password' => $data->password,
        ]);

        $credential->load('site');

        return (new WpCredentialResource($credential))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    #[OA\Get(
        path: '/wp-credentials/{id}',
        description: 'Retrieve detailed information about specific WordPress credentials',
        summary: 'Get a single WordPress credential',
        security: [['bearerAuth' => []]],
        tags: ['WordPress Credentials'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Resource ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'WordPress credential details'),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'WordPress credential not found or does not belong to you'),
        ]
    )]
    public function show(string $id)
    {
        $credential = WpCredential::query()
            ->forUser($this->userId())
            ->with('site')
            ->findOrFail($id);

        return new WpCredentialResource($credential);
    }

    #[OA\Put(
        path: '/wp-credentials/{id}',
        description: 'Update WordPress admin credentials',
        summary: 'Update WordPress credentials',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'username', type: 'string', example: 'newadmin', nullable: true),
                    new OA\Property(property: 'password', type: 'string', example: 'new-secure-password', nullable: true),
                ]
            )
        ),
        tags: ['WordPress Credentials'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Resource ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'WordPress credentials updated successfully'
            ),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'WordPress credential not found or does not belong to you'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function update(Request $request, string $id)
    {
        $credential = WpCredential::query()
            ->forUser($this->userId())
            ->findOrFail($id);

        $data = UpdateWpCredentialData::from($request);

        $updateArray = array_filter([
            'username' => $data->username,
            'password' => $data->password,
        ], fn($value) => $value !== null);

        $credential->update($updateArray);

        $credential->load('site');

        return new WpCredentialResource($credential);
    }

    #[OA\Delete(
        path: '/wp-credentials/{id}',
        description: 'Delete WordPress admin credentials',
        summary: 'Delete WordPress credentials',
        security: [['bearerAuth' => []]],
        tags: ['WordPress Credentials'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Resource ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'WordPress credentials deleted successfully'),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'WordPress credential not found or does not belong to you'),
        ]
    )]
    public function destroy(string $id)
    {
        $credential = WpCredential::query()
            ->forUser($this->userId())
            ->findOrFail($id);

        $credential->delete();

        return $this->noContentResponse();
    }

    #[OA\Post(
        path: '/wp-credentials/{id}/reveal',
        description: 'Reveal sensitive WordPress credentials (rate limited)',
        summary: 'Reveal WP credentials',
        security: [['bearerAuth' => []]],
        tags: ['WordPress Credentials'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'WP Credential ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Sensitive credentials successfully revealed - Access logged for security audit'),
            new OA\Response(response: 429, description: 'Rate limit exceeded - Maximum 10 reveal requests per minute. Try again later'),
        ]
    )]
    public function reveal(string $id)
    {
        $credential = WpCredential::query()
            ->forUser($this->userId())
            ->findOrFail($id);

        \App\Models\CredentialAccessLog::create([
            'user_id' => $this->userId(),
            'credential_type' => 'wp',
            'credential_id' => $credential->id,
            'action' => 'reveal',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return response()->json([
            'id' => $credential->id,
            'site_id' => $credential->site_id,
            'username' => $credential->username,
            'password' => $credential->password,
        ]);
    }
}
