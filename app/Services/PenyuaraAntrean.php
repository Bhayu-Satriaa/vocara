<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * TTS native panggilan antrean: teks panggilan diubah jadi audio lewat endpoint
 * OpenAI-compatible 9Router (/v1/audio/speech, model Gemini TTS).
 *
 * Kalau gateway mati/gagal, kembalikan null supaya halaman memakai Web Speech API
 * browser sebagai cadangan. Audio yang sama disimpan di cache 30 menit supaya
 * tombol "Ulangi panggilan" tidak perlu memanggil model lagi.
 */
class PenyuaraAntrean
{
    private const TTL_MENIT = 30;

    /** @return array{audio: string, tipe: string}|null */
    public function buat(string $teks, string $jenis = 'perempuan'): ?array
    {
        $suara = $jenis === 'laki'
            ? (string) config('services.tts.voice_laki')
            : (string) config('services.tts.voice');

        $kunci = 'tts.antrean.'.md5($teks.'|'.$suara.'|'.config('services.tts.model').'|'.config('services.tts.base_url'));
        $tersimpan = Cache::get($kunci);

        if (is_array($tersimpan)) {
            return [
                'audio' => (string) base64_decode($tersimpan['audio'] ?? '', true),
                'tipe' => (string) ($tersimpan['tipe'] ?? 'audio/wav'),
            ];
        }

        try {
            $respon = Http::withToken((string) config('services.tts.key'))
                ->timeout((int) config('services.tts.timeout'))
                ->withHeaders(['Accept' => 'audio/mpeg'])
                ->post(rtrim((string) config('services.tts.base_url'), '/').'/audio/speech', [
                    'model' => config('services.tts.model'),
                    'input' => $teks,
                    'voice' => $suara,
                ]);
        } catch (\Throwable $e) {
            Log::warning('TTS antrean tidak bisa dihubungi', ['pesan' => $e->getMessage()]);

            return null;
        }

        if (! $respon->successful() || $respon->body() === '') {
            Log::warning('TTS antrean gagal', [
                'status' => $respon->status(),
                'body' => substr((string) $respon->body(), 0, 200),
            ]);

            return null;
        }

        $tipe = (string) (strtok((string) ($respon->header('Content-Type') ?: 'audio/wav'), ';') ?: 'audio/wav');
        $audio = $respon->body();

        Cache::put($kunci, ['audio' => base64_encode($audio), 'tipe' => $tipe], now()->addMinutes(self::TTL_MENIT));

        return ['audio' => $audio, 'tipe' => $tipe];
    }
}
