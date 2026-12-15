<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Lesson;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ContentWrite
{
    public static function transaction(Closure $callback): mixed
    {
        try {
            return DB::transaction($callback, attempts: 3);
        } catch (UniqueConstraintViolationException) {
            abort(409, 'Data dengan identitas yang sama sudah ada.');
        } catch (QueryException $exception) {
            $errorCode = (int) ($exception->errorInfo[1] ?? 0);
            $isSqliteForeignKey = $errorCode === 19
                && str_contains($exception->getPrevious()?->getMessage() ?? '', 'FOREIGN KEY constraint failed');

            if (in_array($errorCode, [1451, 1452], true) || $isSqliteForeignKey) {
                abort(409, 'Perubahan bertentangan dengan relasi konten atau riwayat belajar.');
            }

            throw $exception;
        }
    }

    public static function keepSlug(string $slug, array $data, bool $locked): void
    {
        if ($locked && isset($data['slug']) && $data['slug'] !== $slug) {
            throw ValidationException::withMessages(['slug' => ['Slug terkunci setelah publikasi pertama.']]);
        }
    }

    public static function requireText(Course|Lesson $entry): void
    {
        $field = $entry instanceof Course ? 'description' : 'content';
        if ($entry instanceof Lesson && $entry->activity) {
            app(\App\Services\ActivitySchema::class)->validate(app(\App\Services\ActivitySchema::class)->editable($entry->activity), publish: true);
            return;
        }
        if (blank($entry->{$field})) {
            throw ValidationException::withMessages([$field => ['Isi field ini untuk menerbitkan atau memperbarui konten terbit.']]);
        }
    }

    public static function publication(Course|Lesson $entry, bool $published): void
    {
        if ($published) {
            self::requireText($entry);
            $entry->published_at ??= now();
        }

        $entry->status = $published ? 'published' : 'draft';
        $entry->save();
    }
}
