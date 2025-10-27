<?php

namespace App\Http\Controllers\Api;

use App\Data\ServerCredential\CreateServerCredentialData;
use App\Data\ServerCredential\UpdateServerCredentialData;
use App\Http\Controllers\Controller;
use App\Http\Resources\ServerCredentialResource;
use App\Models\CredentialAccessLog;
use App\Models\ServerCredential;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;

class ServerCredentialController extends Controller
{
    #[OA\Get(
        path: '/server-credentials',
        description: 'Get a paginated list of server credentials',
        summary: 'List server credentials',
        security: [['bearerAuth' => []]],
        tags: ['Server Credentials'],
        parameters: [
            new OA\Parameter(name: 'per_page', description: 'Items per page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 15)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'List of server credentials with pagination'),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
        ]
    )]
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 15);

        $credentials = ServerCredential::query()
            ->forUser($this->userId())
            ->with('server')
            ->paginate($perPage);

        return ServerCredentialResource::collection($credentials);
    }

    #[OA\Post(
        path: '/server-credentials',
        description: 'Create server credentials (SSH, FTP, SFTP)',
        summary: 'Create new server credentials',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['server_id', 'type'],
                properties: [
                    new OA\Property(property: 'server_id', type: 'string', format: 'uuid', example: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11'),
                    new OA\Property(property: 'type', type: 'string', enum: ['ssh', 'ftp', 'sftp'], example: 'ssh'),
                    new OA\Property(property: 'username', type: 'string', example: 'root', nullable: true),
                    new OA\Property(property: 'password', type: 'string', example: 'secret', nullable: true),
                    new OA\Property(property: 'port', type: 'integer', example: 22, nullable: true),
                    new OA\Property(property: 'private_key', type: 'string', example: '-----BEGIN RSA PRIVATE KEY-----...', nullable: true),
                ]
            )
        ),
        tags: ['Server Credentials'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Server credentials created successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'id', type: 'string', format: 'uuid', example: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11'),
                        new OA\Property(property: 'server_id', type: 'string', format: 'uuid', example: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11'),
                        new OA\Property(property: 'type', type: 'string', example: 'ssh'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function store(Request $request)
    {
        $data = CreateServerCredentialData::from($request);

        $credential = ServerCredential::create([
            'user_id' => $this->userId(),
            'server_id' => $data->server_id,
            'type' => $data->type,
            'username' => $data->username,
            'password' => $data->password,
            'port' => $data->port,
            'private_key' => $data->private_key,
        ]);

        $credential->load('server');

        return (new ServerCredentialResource($credential))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    #[OA\Get(
        path: '/server-credentials/{id}',
        description: 'Retrieve detailed information about specific server credentials',
        summary: 'Get a single server credential',
        security: [['bearerAuth' => []]],
        tags: ['Server Credentials'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Resource ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Server credential details'),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'Server credential not found or does not belong to you'),
        ]
    )]
    public function show(string $id)
    {
        $credential = ServerCredential::query()
            ->forUser($this->userId())
            ->with('server')
            ->findOrFail($id);

        return new ServerCredentialResource($credential);
    }

    #[OA\Put(
        path: '/server-credentials/{id}',
        description: 'Update server credentials',
        summary: 'Update server credentials',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'type', type: 'string', enum: ['ssh', 'ftp', 'sftp'], example: 'ssh', nullable: true),
                    new OA\Property(property: 'username', type: 'string', example: 'admin', nullable: true),
                    new OA\Property(property: 'password', type: 'string', example: 'newsecret', nullable: true),
                    new OA\Property(property: 'port', type: 'integer', example: 2222, nullable: true),
                    new OA\Property(property: 'private_key', type: 'string', example: '-----BEGIN RSA PRIVATE KEY-----...', nullable: true),
                ]
            )
        ),
        tags: ['Server Credentials'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Resource ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Server credentials updated successfully'
            ),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'Server credential not found or does not belong to you'),
            new OA\Response(response: 422, description: 'Validation error'),
        ]
    )]
    public function update(Request $request, string $id)
    {
        $credential = ServerCredential::query()
            ->forUser($this->userId())
            ->findOrFail($id);

        $data = UpdateServerCredentialData::from($request);

        $updateArray = array_filter([
            'type' => $data->type,
            'username' => $data->username,
            'password' => $data->password,
            'port' => $data->port,
            'private_key' => $data->private_key,
        ], fn($value) => $value !== null);

        $credential->update($updateArray);

        $credential->load('server');

        return new ServerCredentialResource($credential);
    }

    #[OA\Delete(
        path: '/server-credentials/{id}',
        description: 'Delete server credentials',
        summary: 'Delete server credentials',
        security: [['bearerAuth' => []]],
        tags: ['Server Credentials'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Resource ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Server credentials deleted successfully'),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'Server credential not found or does not belong to you'),
        ]
    )]
    public function destroy(string $id)
    {
        $credential = ServerCredential::query()
            ->forUser($this->userId())
            ->findOrFail($id);

        $credential->delete();

        return $this->noContentResponse();
    }

    #[OA\Post(
        path: '/server-credentials/{id}/reveal',
        description: 'Reveal sensitive server credentials (rate limited)',
        summary: 'Reveal server credentials',
        security: [['bearerAuth' => []]],
        tags: ['Server Credentials'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Server Credential ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Sensitive credentials successfully revealed - Access logged for security audit'),
            new OA\Response(response: 429, description: 'Rate limit exceeded - Maximum 10 reveal requests per minute. Try again later'),
        ]
    )]
    public function reveal(string $id)
    {
        $credential = ServerCredential::query()
            ->forUser($this->userId())
            ->findOrFail($id);

        CredentialAccessLog::create([
            'user_id' => $this->userId(),
            'credential_type' => 'server',
            'credential_id' => $credential->id,
            'action' => 'reveal',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);

        return response()->json([
            'id' => $credential->id,
            'server_id' => $credential->server_id,
            'type' => $credential->type,
            'username' => $credential->username,
            'password' => $credential->password,
            'port' => $credential->port,
            'private_key' => $credential->private_key,
        ]);
    }
}
