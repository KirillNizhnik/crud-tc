<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServerResource extends JsonResource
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
            'ip_address' => $this->ip_address,
            'hostname' => $this->hostname,
            'description' => $this->description,
            'sites_count' => $this->whenCounted('sites'),
            'credentials' => $this->whenLoaded('credentials', function () {
                return $this->credentials->map(function ($credential) {
                    return [
                        'id' => $credential->id,
                        'type' => $credential->type,
                        'username' => $credential->username,
                        'port' => $credential->port,
                        // Password and private_key are hidden by model
                    ];
                });
            }),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
