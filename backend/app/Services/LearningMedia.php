<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Lesson;
use App\Models\MediaAsset;
use App\Support\ContentWrite;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class LearningMedia
{
    private const DISK = 'learning_media';

    private const EXTENSIONS = [
        'application/pdf' => ['pdf'],
        'image/png' => ['png'],
        'image/jpeg' => ['jpg', 'jpeg'],
    ];

    public static function uploadRules(bool $required): array
    {
        return [
            $required ? 'required' : 'nullable', 'file',
            'max:'.max(1, config('media.max_upload_kib')),
            'mimetypes:application/pdf,image/png,image/jpeg',
        ];
    }

    public function upload(UploadedFile $file, array $input, ?Lesson $lesson = null): MediaAsset|Attachment
    {
        $mime = $file->getMimeType();
        $extension = strtolower($file->getClientOriginalExtension());
        if (!in_array($extension, self::EXTENSIONS[$mime] ?? [], true)) {
            throw ValidationException::withMessages(['file' => ['Ekstensi file harus sesuai dengan jenis file yang terdeteksi.']]);
        }

        $dimensions = [null, null];
        if (in_array($mime, MediaAsset::IMAGE_TYPES, true)) {
            $image = @getimagesize($file->getPathname());
            if (!$image || $image['mime'] !== $mime || $image[0] < 1 || $image[1] < 1
                || $image[0] > 8192 || $image[1] > 8192) {
                throw ValidationException::withMessages(['file' => ['Gambar harus valid dengan lebar dan tinggi maksimal 8192 piksel.']]);
            }

            $dimensions = [$image[0], $image[1]];
        } else {
            $this->checkAltText(false, $input);
        }

        $path = Str::uuid().'.'.self::EXTENSIONS[$mime][0];
        $disk = Storage::disk(self::DISK);

        try {
            abort_unless($disk->putFileAs('', $file, $path), 503, 'Penyimpanan file sedang tidak tersedia.');

            return ContentWrite::transaction(function () use ($file, $input, $lesson, $mime, $path, $dimensions) {
                $media = MediaAsset::create([
                    'label' => $lesson ? null : ($input['label'] ?? null),
                    'alt_text' => $input['alt_text'] ?? null,
                    'original_name' => $this->filename($file->getClientOriginalName()),
                    'disk' => self::DISK,
                    'path' => $path,
                    'mime_type' => $mime,
                    'size_bytes' => $file->getSize(),
                    'width' => $dimensions[0],
                    'height' => $dimensions[1],
                    'upload_id' => $input['upload_id'] ?? null,
                ]);

                return $lesson ? $lesson->attachments()->create([
                    'media_asset_id' => $media->id, 'label' => $input['label'] ?? null,
                ])->setRelation('media', $media) : $media;
            });
        } catch (Throwable $exception) {
            try {
                if (!$disk->delete($path)) {
                    Log::warning('File dari upload yang gagal perlu dibersihkan.', ['path' => $path]);
                }
            } catch (FilesystemException) {
                Log::warning('File dari upload yang gagal perlu dibersihkan.', ['path' => $path]);
            }

            if ($exception instanceof FilesystemException) {
                abort(503, 'Penyimpanan file sedang tidak tersedia.');
            }

            throw $exception;
        }
    }

    public function checkAltText(bool $isImage, array $input): void
    {
        if (!$isImage && isset($input['alt_text'])) {
            throw ValidationException::withMessages(['alt_text' => ['Teks alternatif hanya tersedia untuk gambar.']]);
        }
    }

    public function send(MediaAsset $media, bool $inline = false): StreamedResponse
    {
        abort_if($media->purge_pending || ($inline && !$media->isImage()), 404);
        $disk = Storage::disk($media->disk);
        try {
            abort_unless($disk->exists($media->path), 404);
            $stream = $disk->readStream($media->path);
        } catch (FilesystemException) {
            abort(503, 'Penyimpanan file sedang tidak tersedia.');
        }
        abort_unless(is_resource($stream), 404);

        $contentType = isset(self::EXTENSIONS[$media->mime_type]) ? $media->mime_type : 'application/octet-stream';
        $name = $this->filename($media->original_name);
        $fallback = str_replace('%', '', Str::ascii($name));
        $response = response()->stream(function () use ($stream) {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 200, [
            'Content-Type' => $contentType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);

        $response->headers->set('Content-Disposition', $response->headers->makeDisposition(
            $inline ? 'inline' : 'attachment', $name, $fallback !== '' ? $fallback : 'lampiran'
        ));

        return $response;
    }

    public function purge(MediaAsset $media): void
    {
        $media = ContentWrite::transaction(function () use ($media) {
            $media = MediaAsset::lockForUpdate()->findOrFail($media->id);
            abort_if($media->attachments()->exists(), 409, 'Lepas file dari semua lesson sebelum menghapusnya.');
            $media->purge_pending = true;
            $media->save();

            return $media;
        });

        // Keep the pending record if a storage failure requires a retry.
        try {
            $disk = Storage::disk($media->disk);
            if (!$disk->delete($media->path) && $disk->exists($media->path)) {
                abort(503, 'Penghapusan file tertunda. Silakan coba kembali.');
            }
        } catch (FilesystemException) {
            abort(503, 'Penghapusan file tertunda. Silakan coba kembali.');
        }

        $media->delete();
    }

    private function filename(string $name): string
    {
        $name = preg_replace('~[\p{C}/\\\\]+~u', '_', mb_scrub($name, 'UTF-8')) ?? '';

        return Str::limit(trim($name, " ."), 200, '') ?: 'lampiran';
    }
}
