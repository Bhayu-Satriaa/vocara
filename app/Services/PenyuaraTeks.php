<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * TTS & STT native lewat gateway 9Router (endpoint OpenAI-compatible):
 * - buat(): teks → audio (/v1/audio/speech, model Gemini TTS), dipakai panggilan antrean
 *   dan pembacaan jawaban chatbot.
 * - dengar(): rekaman suara → teks (/v1/audio/transcriptions, model Gemini multimodal),
 *   dipakai tombol 🎤 chatbot.
 *
 * Kalau gateway mati/gagal, kembalikan null supaya halaman memakai Web Speech API browser
 * sebagai cadangan. Audio yang sama disimpan di cache 30 menit.
 */
class PenyuaraTeks
{
    private const TTL_MENIT = 30;

    /** @return array{audio: string, tipe: string}|null */
    public function buat(string $teks, string $jenis = 'perempuan'): ?array
    {
        $suara = $jenis === 'laki'
            ? (string) config('services.tts.voice_laki')
            : (string) config('services.tts.voice');

        $kunci = 'tts.teks.'.md5($teks.'|'.$suara.'|'.config('services.tts.model').'|'.config('services.tts.base_url'));
        // Cache tidak boleh menggagalkan TTS: kalau store cache bermasalah, tetap sintesis.
        try {
            $tersimpan = Cache::get($kunci);
        } catch (\Throwable $e) {
            $tersimpan = null;
        }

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
            Log::warning('TTS native tidak bisa dihubungi', ['pesan' => $e->getMessage()]);

            return null;
        }

        if (! $respon->successful() || $respon->body() === '') {
            Log::warning('TTS native gagal', [
                'status' => $respon->status(),
                'body' => substr((string) $respon->body(), 0, 200),
            ]);

            return null;
        }

        $tipe = (string) (strtok((string) ($respon->header('Content-Type') ?: 'audio/wav'), ';') ?: 'audio/wav');
        $audio = $respon->body();

        try {
            Cache::put($kunci, ['audio' => base64_encode($audio), 'tipe' => $tipe], now()->addMinutes(self::TTL_MENIT));
        } catch (\Throwable $e) {
            // abaikan: cache hanya penghemat panggilan model
        }

        return ['audio' => $audio, 'tipe' => $tipe];
    }

    /** Transkripsi rekaman suara jadi teks; null kalau gateway gagal. */
    public function dengar(UploadedFile $audio): ?string
    {
        $isi = file_get_contents($audio->getRealPath());

        if ($isi === false || $isi === '') {
            return null;
        }

        try {
            $respon = Http::withToken((string) config('services.stt.key'))
                ->timeout((int) config('services.stt.timeout'))
                ->acceptJson()
                ->attach('file', $isi, $audio->getClientOriginalName() ?: 'suara.webm', [
                    'Content-Type' => $audio->getMimeType() ?: 'audio/webm',
                ])
                ->post(rtrim((string) config('services.stt.base_url'), '/').'/audio/transcriptions', [
                    'model' => config('services.stt.model'),
                ]);
        } catch (\Throwable $e) {
            Log::warning('STT native tidak bisa dihubungi', ['pesan' => $e->getMessage()]);

            return null;
        }

        if (! $respon->successful()) {
            Log::warning('STT native gagal', [
                'status' => $respon->status(),
                'body' => substr((string) $respon->body(), 0, 200),
            ]);

            return null;
        }

        $teks = trim((string) ($respon->json('text') ?? ''));

        return $teks === '' ? null : $teks;
    }
}
