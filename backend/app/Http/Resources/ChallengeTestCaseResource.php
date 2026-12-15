<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChallengeTestCaseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'arguments' => $this->arguments,
            'expected' => $this->expected,
            'is_public' => $this->is_public,
            'position' => $this->position,
        ];
    }
}
