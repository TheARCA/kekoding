<?php

namespace App\Services;

use RuntimeException;

class AiProviderException extends RuntimeException
{
    public function __construct(
        public readonly string $outcome,
        public readonly int $httpStatus = 503,
        public readonly ?int $providerStatus = null,
        public readonly ?int $retryAfter = null,
    ) {
        parent::__construct(match ($httpStatus) {
            429 => 'Kuota AI sedang dibatasi. Silakan coba lagi nanti.',
            502 => 'Respons AI tidak dapat digunakan. Silakan coba lagi.',
            default => 'Layanan AI sedang tidak tersedia.',
        });
    }
}
