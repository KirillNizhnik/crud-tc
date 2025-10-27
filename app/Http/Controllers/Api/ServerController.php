<?php

namespace App\Http\Controllers\Api;

use App\Data\Server\CreateServerData;
use App\Data\Server\UpdateServerData;
use App\Http\Controllers\Controller;
use App\Http\Resources\ServerResource;
use App\Models\Server;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;

class ServerController extends Controller
{
    #[OA\Get(
        path: '/servers',
        description: 'Get a paginated list of servers',
        summary: 'List servers',
        security: [['bearerAuth' => []]],
        tags: ['Servers'],
        parameters: [
            new OA\Parameter(name: 'per_page', description: 'Items per page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 15)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Successfully retrieved paginated list of servers'),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
        ]
    )]
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 15);

        $servers = Server::query()
            ->forUser($this->userId())
            ->withCount('sites')
            ->with('credentials')
            ->paginate($perPage);

        return ServerResource::collection($servers);
    }

    #[OA\Post(
        path: '/servers',
        description: 'Create a server that can host WordPress sites',
        summary: 'Create a new server',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Production Server'),
                    new OA\Property(property: 'ip_address', type: 'string', format: 'ipv4', example: '192.168.1.100', nullable: true),
                    new OA\Property(property: 'hostname', type: 'string', example: 'server1.example.com', nullable: true),
                    new OA\Property(property: 'description', type: 'string', example: 'Main production server', nullable: true),
                ]
            )
        ),
        tags: ['Servers'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Server created successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'id', type: 'string', format: 'uuid', example: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11'),
                        new OA\Property(property: 'name', type: 'string', example: 'Production Server'),
                        new OA\Property(property: 'ip_address', type: 'string', example: '192.168.1.100'),
                        new OA\Property(property: 'hostname', type: 'string', example: 'server1.example.com'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 422, description: 'Validation failed - Check request body for required fields and formats'),
        ]
    )]
    public function store(Request $request)
    {

        $data = CreateServerData::from($request);

        $server = Server::create([
            'user_id' => $this->userId(),
            'name' => $data->name,
            'ip_address' => $data->ip_address,
            'hostname' => $data->hostname,
            'description' => $data->description,
        ]);

        $server->loadCount('sites');
        $server->load('credentials');

        return (new ServerResource($server))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    #[OA\Get(
        path: '/servers/{id}',
        description: 'Retrieve detailed information about a specific server',
        summary: 'Get a single server',
        security: [['bearerAuth' => []]],
        tags: ['Servers'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Resource ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Successfully retrieved Server details with relationships'),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'Server not found or does not belong to you'),
        ]
    )]
    public function show(string $id)
    {

        $server = Server::query()
            ->forUser($this->userId())
            ->withCount('sites')
            ->with('credentials')
            ->findOrFail($id);

        return new ServerResource($server);
    }

    #[OA\Put(
        path: '/servers/{id}',
        description: 'Update server details',
        summary: 'Update a server',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Updated Server Name', nullable: true),
                    new OA\Property(property: 'ip_address', type: 'string', format: 'ipv4', example: '192.168.1.101', nullable: true),
                    new OA\Property(property: 'hostname', type: 'string', example: 'server2.example.com', nullable: true),
                    new OA\Property(property: 'description', type: 'string', example: 'Updated description', nullable: true),
                ]
            )
        ),
        tags: ['Servers'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Resource ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Server updated successfully - Returns updated server data',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'id', type: 'string', format: 'uuid', example: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11'),
                        new OA\Property(property: 'name', type: 'string', example: 'Updated Server Name'),
                        new OA\Property(property: 'ip_address', type: 'string', example: '192.168.1.101'),
                        new OA\Property(property: 'hostname', type: 'string', example: 'server2.example.com'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'Server not found or does not belong to you'),
            new OA\Response(response: 422, description: 'Validation failed - Check request body for required fields and formats'),
        ]
    )]
    public function update(Request $request, string $id)
    {

        $server = Server::query()
            ->forUser($this->userId())
            ->findOrFail($id);

        $data = UpdateServerData::from($request);

        $updateArray = array_filter([
            'name' => $data->name,
            'ip_address' => $data->ip_address,
            'hostname' => $data->hostname,
            'description' => $data->description,
        ], fn($value) => $value !== null);

        $server->update($updateArray);

        $server->loadCount('sites');
        $server->load('credentials');

        return new ServerResource($server);
    }

    #[OA\Delete(
        path: '/servers/{id}',
        description: 'Delete a server (sites will have server_id set to null)',
        summary: 'Delete a server',
        security: [['bearerAuth' => []]],
        tags: ['Servers'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Resource ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Server permanently deleted - No content returned'),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'Server not found or does not belong to you'),
        ]
    )]
    public function destroy(string $id)
    {

        $server = Server::query()
            ->forUser($this->userId())
            ->findOrFail($id);

        $server->delete();

        return $this->noContentResponse();
    }
}
