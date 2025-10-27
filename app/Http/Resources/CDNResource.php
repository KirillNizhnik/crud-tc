<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CDNResource extends JsonResource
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
            'provider' => $this->provider,
            'zone_id' => $this->zone_id,
            'description' => $this->description,
            'sites_count' => $this->whenCounted('sites'),
            'credentials' => $this->whenLoaded('credentials', function () {
                return $this->credentials->map(function ($credential) {
                    return [
                        'id' => $credential->id,
                        'additional_config' => $credential->additional_config,
                        // api_key and api_secret are hidden by model
                    ];
                });
            }),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
