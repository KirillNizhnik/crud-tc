<?php

namespace App\Http\Controllers\Api;

use App\Data\Site\CreateSiteData;
use App\Data\Site\UpdateSiteData;
use App\Http\Controllers\Controller;
use App\Http\Resources\SiteCollection;
use App\Http\Resources\SiteResource;
use App\Models\AdminUrl;
use App\Models\Site;
use App\Models\WpCredential;
use App\Services\UrlHealthCheckService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use OpenApi\Attributes as OA;

class SiteController extends Controller
{
    public function __construct(
        private UrlHealthCheckService $urlHealthCheck
    ) {
    }

    #[OA\Get(
        path: '/sites',
        description: 'Get a paginated list of WordPress sites',
        summary: 'List WordPress sites',
        security: [['bearerAuth' => []]],
        tags: ['Sites'],
        parameters: [
            new OA\Parameter(name: 'per_page', description: 'Items per page', in: 'query', required: false, schema: new OA\Schema(type: 'integer', default: 15)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Successfully retrieved paginated list of sites'),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
        ]
    )]
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 15);

        $sites = Site::query()
            ->forUser($this->userId())
            ->with(['server', 'cdn', 'wpCredentials', 'adminUrls'])
            ->paginate($perPage);

        return new SiteCollection($sites);
    }

    #[OA\Post(
        path: '/sites',
        description: 'Create a WordPress site with optional WP credentials and admin URL',
        summary: 'Create a new WordPress site',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['name', 'domain'],
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'My WordPress Site'),
                    new OA\Property(property: 'domain', type: 'string', example: 'example.com'),
                    new OA\Property(property: 'server_id', type: 'string', format: 'uuid', example: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11', nullable: true),
                    new OA\Property(property: 'cdn_id', type: 'string', format: 'uuid', example: 'b1ffcc99-9c0b-4ef8-bb6d-6bb9bd380a22', nullable: true),
                    new OA\Property(property: 'wp_version', type: 'string', example: '6.4.2', nullable: true),
                    new OA\Property(property: 'status', type: 'string', enum: ['active', 'inactive', 'maintenance'], example: 'active'),
                    new OA\Property(property: 'description', type: 'string', example: 'Production website', nullable: true),
                    new OA\Property(property: 'wp_username', type: 'string', example: 'admin', nullable: true),
                    new OA\Property(property: 'wp_password', type: 'string', example: 'secure_password', nullable: true),
                    new OA\Property(property: 'admin_url', type: 'string', format: 'url', example: 'https://example.com/wp-admin', nullable: true),
                ]
            )
        ),
        tags: ['Sites'],
        responses: [
            new OA\Response(
                response: 201,
                description: 'Site created successfully with optional WP credentials and admin URL - Returns new site with generated UUID',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'id', type: 'string', format: 'uuid', example: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11'),
                        new OA\Property(property: 'name', type: 'string', example: 'My WordPress Site'),
                        new OA\Property(property: 'domain', type: 'string', example: 'example.com'),
                        new OA\Property(property: 'status', type: 'string', example: 'active'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 422, description: 'Validation failed - Check request body for required fields and formats'),
        ]
    )]
    public function store(Request $request)
    {

        $data = CreateSiteData::from($request);

        $site = Site::create([
            'user_id' => $this->userId(),
            'name' => $data->name,
            'domain' => $data->domain,
            'server_id' => $data->server_id,
            'cdn_id' => $data->cdn_id,
            'wp_version' => $data->wp_version,
            'status' => $data->status ?? 'active',
            'description' => $data->description,
        ]);

        // Create WordPress credentials if provided
        if ($data->wp_username && $data->wp_password) {
            WpCredential::create([
                'site_id' => $site->id,
                'user_id' => $this->userId(),
                'username' => $data->wp_username,
                'password' => $data->wp_password,
            ]);
        }

        // Create admin URL if provided
        if ($data->admin_url) {
            AdminUrl::create([
                'site_id' => $site->id,
                'user_id' => $this->userId(),
                'url' => $data->admin_url,
                'label' => 'WordPress Admin',
            ]);
        }

        $site->load(['server', 'cdn', 'wpCredentials', 'adminUrls']);

        return (new SiteResource($site))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    #[OA\Get(
        path: '/sites/{id}',
        description: 'Retrieve detailed information about a specific WordPress site',
        summary: 'Get a single WordPress site',
        security: [['bearerAuth' => []]],
        tags: ['Sites'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Resource ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Successfully retrieved Site details with server, CDN, and credentials'),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'Site not found or does not belong to you'),
        ]
    )]
    public function show(string $id)
    {

        $site = Site::query()
            ->forUser($this->userId())
            ->with(['server', 'cdn', 'wpCredentials', 'adminUrls'])
            ->findOrFail($id);

        return new SiteResource($site);
    }

    #[OA\Put(
        path: '/sites/{id}',
        description: 'Update WordPress site details',
        summary: 'Update a WordPress site',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'name', type: 'string', example: 'Updated Site Name', nullable: true),
                    new OA\Property(property: 'domain', type: 'string', example: 'updated-example.com', nullable: true),
                    new OA\Property(property: 'server_id', type: 'string', format: 'uuid', example: 'c2ffcc99-9c0b-4ef8-bb6d-6bb9bd380a33', nullable: true),
                    new OA\Property(property: 'cdn_id', type: 'string', format: 'uuid', example: 'd3ffcc99-9c0b-4ef8-bb6d-6bb9bd380a44', nullable: true),
                    new OA\Property(property: 'wp_version', type: 'string', example: '6.5.0', nullable: true),
                    new OA\Property(property: 'status', type: 'string', enum: ['active', 'inactive', 'maintenance'], nullable: true),
                    new OA\Property(property: 'description', type: 'string', example: 'Updated description', nullable: true),
                ]
            )
        ),
        tags: ['Sites'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Resource ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Site updated successfully - Returns updated site data with relationships',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'id', type: 'string', format: 'uuid', example: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11'),
                        new OA\Property(property: 'name', type: 'string', example: 'Updated Site Name'),
                        new OA\Property(property: 'domain', type: 'string', example: 'updated-example.com'),
                        new OA\Property(property: 'status', type: 'string', example: 'active'),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'Site not found or does not belong to you'),
            new OA\Response(response: 422, description: 'Validation failed - Check request body for required fields and formats'),
        ]
    )]
    public function update(Request $request, string $id)
    {

        $site = Site::query()
            ->forUser($this->userId())
            ->findOrFail($id);

        $data = UpdateSiteData::from($request);

        $updateArray = $this->filterNullValues([
            'name' => $data->name,
            'domain' => $data->domain,
            'server_id' => $data->server_id,
            'cdn_id' => $data->cdn_id,
            'wp_version' => $data->wp_version,
            'status' => $data->status,
            'description' => $data->description,
        ]);

        $site->update($updateArray);

        $site->load(['server', 'cdn', 'wpCredentials', 'adminUrls']);

        return new SiteResource($site);
    }

    #[OA\Delete(
        path: '/sites/{id}',
        description: 'Delete a WordPress site and all associated credentials',
        summary: 'Delete a WordPress site',
        security: [['bearerAuth' => []]],
        tags: ['Sites'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Resource ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(response: 204, description: 'Site permanently deleted along with related credentials - No content returned'),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'Site not found or does not belong to you'),
        ]
    )]
    public function destroy(string $id)
    {

        $site = Site::query()
            ->forUser($this->userId())
            ->findOrFail($id);

        $site->delete();

        return $this->noContentResponse();
    }

    #[OA\Post(
        path: '/sites/{id}/check-url',
        description: 'Check WordPress admin URL accessibility and optionally verify login with WP credentials. If credential_id is provided, attempts to login to wp-admin. Otherwise, only checks URL reachability.',
        summary: 'Check WP admin URL and login',
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(
            required: false,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(
                        property: 'credential_id',
                        description: 'WP Credential ID to use for login test. If not provided, uses first available credential or just checks URL',
                        type: 'string',
                        format: 'uuid',
                        example: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11',
                        nullable: true
                    ),
                ]
            )
        ),
        tags: ['Sites'],
        parameters: [
            new OA\Parameter(name: 'id', description: 'Site ID', in: 'path', required: true, schema: new OA\Schema(type: 'string', format: 'uuid')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'URL check and login verification results',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'site_id', type: 'string', format: 'uuid', example: 'a0eebc99-9c0b-4ef8-bb6d-6bb9bd380a11'),
                        new OA\Property(property: 'site_name', type: 'string', example: 'My WordPress Site'),
                        new OA\Property(
                            property: 'credential_used',
                            properties: [
                                new OA\Property(property: 'id', type: 'string', format: 'uuid'),
                                new OA\Property(property: 'username', type: 'string', example: 'admin'),
                            ],
                            type: 'object',
                            nullable: true
                        ),
                        new OA\Property(
                            property: 'checks',
                            type: 'array',
                            items: new OA\Items(
                                properties: [
                                    new OA\Property(property: 'url', type: 'string', example: 'https://example.com/wp-admin'),
                                    new OA\Property(property: 'login_url', type: 'string', example: 'https://example.com/wp-login.php', nullable: true),
                                    new OA\Property(property: 'reachable', type: 'boolean', example: true),
                                    new OA\Property(property: 'login_successful', type: 'boolean', example: true, description: 'Only present when credentials provided'),
                                    new OA\Property(property: 'message', type: 'string', example: 'Login successful - Valid credentials'),
                                    new OA\Property(property: 'status_code', type: 'integer', example: 302),
                                    new OA\Property(property: 'has_auth_cookie', type: 'boolean', example: true),
                                    new OA\Property(property: 'response_time', type: 'number', example: 1.234),
                                    new OA\Property(property: 'checked_at', type: 'string', format: 'date-time'),
                                ]
                            )
                        ),
                    ]
                )
            ),
            new OA\Response(response: 401, description: 'Authentication required - Invalid or missing Bearer token'),
            new OA\Response(response: 404, description: 'Site not found, no admin URLs configured, or credential not found'),
        ]
    )]
    public function checkAdminUrl(Request $request, string $id)
    {
        $site = Site::query()
            ->forUser($this->userId())
            ->with(['adminUrls', 'wpCredentials'])
            ->findOrFail($id);

        if ($site->adminUrls->isEmpty()) {
            return response()->json([
                'message' => 'No admin URLs configured for this site',
                'site_id' => $site->id,
                'site_name' => $site->name,
            ], Response::HTTP_NOT_FOUND);
        }

        // Get credential_id from request or use first available
        $credentialId = $request->input('credential_id');

        if ($credentialId) {
            $credential = $site->wpCredentials()
                ->where('id', $credentialId)
                ->where('user_id', $this->userId())
                ->first();

            if (!$credential) {
                return response()->json([
                    'message' => 'WP credential not found for this site',
                    'site_id' => $site->id,
                ], Response::HTTP_NOT_FOUND);
            }
        } else {
            $credential = $site->wpCredentials->first();
        }

        $results = [];

        foreach ($site->adminUrls as $adminUrl) {
            if ($credential && $credential->username && $credential->password) {
                // Check with login if credentials available and valid
                $results[] = $this->urlHealthCheck->checkWpLogin(
                    $adminUrl->url,
                    $credential->username,
                    $credential->password
                );
            } else {
                // Just check URL availability if no credentials or credentials incomplete
                $results[] = $this->urlHealthCheck->check($adminUrl->url);
            }
        }

        $response = [
            'site_id' => $site->id,
            'site_name' => $site->name,
            'credential_used' => null,
            'checks' => $results,
        ];

        if ($credential) {
            $response['credential_used'] = [
                'id' => $credential->id,
                'username' => $credential->username,
                'has_password' => !empty($credential->password),
            ];

            if (!$credential->username || !$credential->password) {
                $response['warning'] = 'WP credentials found but incomplete - falling back to URL check only';
            }
        } else {
            $response['warning'] = 'No WP credentials configured for this site - performing URL check only';
        }

        return response()->json($response);
    }
}
