<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'original_name' => $this->original_name,
            'mime_type' => $this->mime_type,
            'size_bytes' => $this->size_bytes,
            'alt_text' => $this->alt_text,
            'width' => $this->width,
            'height' => $this->height,
            'deletion_pending' => $this->purge_pending,
            'attachments_count' => $this->whenCounted('attachments'),
            'download_url' => $this->purge_pending ? null : route('api.v1.admin.media.download', $this->id, false),
            'preview_url' => !$this->purge_pending && $this->isImage() ? route('api.v1.admin.media.preview', $this->id, false) : null,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
