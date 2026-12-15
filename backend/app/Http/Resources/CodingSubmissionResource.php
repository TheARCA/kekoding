<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CodingSubmissionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'challenge_id' => $this->challenge_id,
            'code' => $this->whenHas('code'),
            'result' => $this->result,
            'passed_cases' => $this->passed_cases,
            'total_cases' => $this->total_cases,
            'public_results' => $this->whenHas('public_results'),
            'submitted_at' => $this->created_at?->toISOString(),
        ];
    }
}
