<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Batas pertanyaan chatbot per pasien: cegah spam yang membakar kuota model.
        // Angka bisa diatur lewat .env (CHAT_BATAS_PER_MENIT / CHAT_BATAS_PER_HARI).
        RateLimiter::for('chatbot', function (Request $request) {
            $kunci = (string) ($request->user()?->id ?? $request->ip());
            $balasan = fn (Request $r, array $headers) => $this->balasanBatas($r, $headers);

            return [
                Limit::perMinute((int) config('services.llm.batas_per_menit', 6))->by($kunci)->response($balasan),
                Limit::perDay((int) config('services.llm.batas_per_hari', 60))->by($kunci)->response($balasan),
            ];
        });
    }

    /** Balasan saat batas pertanyaan tercapai: JSON untuk fetch, error form untuk jalur biasa. */
    private function balasanBatas(Request $request, array $headers)
    {
        $pesan = 'Terlalu banyak pertanyaan dalam waktu singkat. Tunggu sebentar, lalu coba lagi.';

        if ($request->expectsJson()) {
            return response()->json(['pesan' => $pesan], 429, $headers);
        }

        return back()->withErrors(['pesan' => $pesan]);
    }
}
