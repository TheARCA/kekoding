{{-- Values stay literal in this text/plain part, including URL query separators. --}}
KEKODING
Belajar. Ngoding. Berkembang.

{!! $title !!}

{!! $greeting !!}

{!! $intro !!}

@isset($otp)
KODE LOGIN SEKALI PAKAI: {!! $otp !!}
@else
{!! $action !!}:
{!! $actionUrl !!}
@endisset

{!! isset($otp) ? 'Kode berlaku paling lama' : 'Tautan berlaku selama' !!} {!! $expiration !!} menit. Jika kedaluwarsa, {!! isset($otp) ? 'mulai login kembali untuk meminta kode baru.' : 'minta tautan baru melalui website.' !!}

{!! $note !!}

{!! $security !!}

---
Email otomatis dari Kekoding. Tidak perlu membalas email ini.
@if ($contactEmail)
Perlu bantuan? {!! $contactEmail !!}
@endif
Website: {!! $homeUrl !!}
Privasi: {!! $privacyUrl !!}
© {!! $year !!} Kekoding
