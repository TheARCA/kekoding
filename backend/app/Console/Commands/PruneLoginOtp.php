<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneLoginOtp extends Command
{
    protected $signature = 'app:prune-login-otp';
    protected $description = 'Hapus tantangan OTP login yang sudah kedaluwarsa';

    public function handle(): int
    {
        $count = DB::table('login_otp_challenges')->where('expires_at', '<=', now())->delete();
        $verification = DB::table('email_verification_requests')->where('expires_at', '<=', now())->delete();
        $this->info($count.' tantangan login dan '.$verification.' permintaan verifikasi kedaluwarsa dihapus.');
        return self::SUCCESS;
    }
}
