<?php

namespace App\Http\Controllers\Api;

use App\Data\CDN\CreateCDNData;
use App\Data\CDN\UpdateCDNData;
use App\Http\Controllers\Controller;
use App\Http\Resources\CDNResource;
use App\Models\CDN;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response as ResponseAlias;

class CDNController extends Controller
{
    #[OA\Get(
        path: '/cdns',
        description: 'Get a paginated list of CDNs',
        summary: 'List CDNs',
        security: [['bearerAuth' => []]],
        tags: ['CDNs'],
        parameters: [
            new OA\Parameter(name: 'per_page', description: 'Items per page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 15)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Successfully retrieved paginated list of CDNs'),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
        ]
    )]
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 15);

        $cdns = CDN::query()
            ->forUser($this->userId())
            ->withCount('sites')
            ->with('credentials')
            ->paginate($perPage);

        return CDNResource::collection($cdns);
    }

    #[OA\Post(
        path: '/cdns',
        description: 'Create a CDN configuration for serving WordPress sites',
        summary: 'Create a new CDN',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'provider'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Cloudflare CDN'),
                    new OA\Property(property: 'provider', type: 'string', example: 'cloudflare'),
                    new OA\Property(property: 'zone_id', type: 'string', example: 'abc123xyz', nullable: true),
                    new OA\Property(property: 'description', type: 'string', example: 'Primary CDN', nullable: true),
                ]
            )
        ),
        tags: ['CDNs'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'CDN created successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'id', type: 'string', format: 'uuid', example: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11'),
                        new OA\Property(property: 'name', type: 'string', example: 'Cloudflare CDN'),
                        new OA\Property(property: 'provider', type: 'string', example: 'cloudflare'),
                        new OA\Property(property: 'zone_id', type: 'string', example: 'abc123xyz'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 422, description: 'Validation failed - Check request body for required fields and formats'),
        ]
    )]
    public function store(Request $request)
    {
        $data = CreateCDNData::from($request);

        $cdn = CDN::create([
            'user_id' => $this->userId(),
            'name' => $data->name,
            'provider' => $data->provider,
            'zone_id' => $data->zone_id,
            'description' => $data->description,
        ]);

        $cdn->loadCount('sites');
        $cdn->load('credentials');

        return (new CDNResource($cdn))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    #[OA\Get(
        path: '/cdns/{id}',
        description: 'Retrieve detailed information about a specific CDN',
        summary: 'Get a single CDN',
        security: [['bearerAuth' => []]],
        tags: ['CDNs'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'CDN ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'CDN details'),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'CDN not found or does not belong to you'),
        ]
    )]
    public function show(string $id)
    {
        $cdn = CDN::query()
            ->forUser($this->userId())
            ->withCount('sites')
            ->with('credentials')
            ->findOrFail($id);

        return new CDNResource($cdn);
    }

    #[OA\Put(
        path: '/cdns/{id}',
        description: 'Update CDN configuration details',
        summary: 'Update a CDN',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Updated CDN Name', nullable: true),
                    new OA\Property(property: 'provider', type: 'string', example: 'fastly', nullable: true),
                    new OA\Property(property: 'zone_id', type: 'string', example: 'xyz789', nullable: true),
                    new OA\Property(property: 'description', type: 'string', example: 'Updated description', nullable: true),
                ]
            )
        ),
        tags: ['CDNs'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'CDN ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'CDN updated successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'id', type: 'string', format: 'uuid', example: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11'),
                        new OA\Property(property: 'name', type: 'string', example: 'Updated CDN Name'),
                        new OA\Property(property: 'provider', type: 'string', example: 'fastly'),
                        new OA\Property(property: 'zone_id', type: 'string', example: 'xyz789'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'CDN not found or does not belong to you'),
            new OA\Response(response: 422, description: 'Validation failed - Check request body for required fields and formats'),
        ]
    )]
    public function update(Request $request, string $id)
    {
        $cdn = CDN::query()
            ->forUser($this->userId())
            ->findOrFail($id);

        $data = UpdateCDNData::from($request);

        $updateArray = array_filter([
            'name' => $data->name,
            'provider' => $data->provider,
            'zone_id' => $data->zone_id,
            'description' => $data->description,
        ], fn($value) => $value !== null);

        $cdn->update($updateArray);

        $cdn->loadCount('sites');
        $cdn->load('credentials');

        return new CDNResource($cdn);
    }

    #[OA\Delete(
        path: '/cdns/{id}',
        description: 'Delete a CDN configuration (sites will have cdn_id set to null)',
        summary: 'Delete a CDN',
        security: [['bearerAuth' => []]],
        tags: ['CDNs'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'CDN ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'CDN deleted successfully'),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'CDN not found or does not belong to you'),
        ]
    )]
    public function destroy(string $id)
    {
        $cdn = CDN::query()
            ->forUser($this->userId())
            ->findOrFail($id);

        $cdn->delete();

        return $this->noContentResponse();
    }
}
