<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminActivityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'actor_id' => $this->actor_id,
            'actor' => $this->whenLoaded('actor', fn () => $this->actor->only(['id', 'name'])),
            'action' => $this->action,
            'method' => $this->method,
            'status' => $this->status,
            'targets' => $this->targets,
            'created_at' => $this->created_at?->toISOString(),
        ];
    }
}
