<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SiteResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'domain' => $this->domain,
            'wp_version' => $this->wp_version,
            'status' => $this->status,
            'description' => $this->description,
            'server' => new ServerResource($this->whenLoaded('server')),
            'cdn' => new CDNResource($this->whenLoaded('cdn')),
            'wp_credentials' => $this->whenLoaded('wpCredentials', function () {
                return $this->wpCredentials->map(function ($credential) {
                    return [
                        'id' => $credential->id,
                        'username' => $credential->username,
                    ];
                });
            }),
            'admin_urls' => $this->whenLoaded('adminUrls', function () {
                return $this->adminUrls->map(function ($adminUrl) {
                    return [
                        'id' => $adminUrl->id,
                        'url' => $adminUrl->url,
                        'label' => $adminUrl->label,
                    ];
                });
            }),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
