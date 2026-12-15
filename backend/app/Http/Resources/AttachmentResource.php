<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttachmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $media = $this->media;

        return [
            'id' => $this->id,
            'media_id' => $media->id,
            'label' => $this->label ?? $media->label,
            'original_name' => $media->original_name,
            'mime_type' => $media->mime_type,
            'size_bytes' => $media->size_bytes,
            'alt_text' => $media->alt_text,
            'width' => $media->width,
            'height' => $media->height,
            'download_url' => route('api.v1.attachments.download', $this->id, false),
            'preview_url' => $media->isImage() ? route('api.v1.attachments.preview', $this->id, false) : null,
        ];
    }
}
