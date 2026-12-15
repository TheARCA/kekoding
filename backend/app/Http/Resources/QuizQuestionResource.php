<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QuizQuestionResource extends JsonResource
{
    public function __construct($resource, private bool $answerKey = false)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'prompt' => $this->prompt,
            'points' => $this->points,
            'position' => $this->position,
            'explanation' => $this->when($this->answerKey, $this->explanation),
            'options' => $this->options->map(fn ($option) => [
                'id' => $option->id,
                'text' => $option->text,
            ] + ($this->answerKey ? ['is_correct' => $option->is_correct] : [])),
        ];
    }
}
