<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    // Login Google untuk pasien (lihat docs/DECISIONS.md).
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', '/auth/google/callback'),
    ],

    /*
    | Otak chatbot: endpoint OpenAI-compatible. Bawaannya 9Router lokal supaya demo jalan
    | tanpa mengisi .env; kunci dan nama model bisa ditimpa lewat .env.
    | Rancangan: docs/SPEC-BOOKING-CHATBOT.md
    */
    'llm' => [
        'base_url' => env('LLM_BASE_URL', 'http://127.0.0.1:20128/v1'),
        'key' => env('LLM_API_KEY', '9router-lokal'),
        // Dipilih ulang 21 Des 2026 dari /v1/models 9Router lalu diuji tool calling
        // (Gateway sudah tidak punya provider `cmc`). Hasil uji cepat: GLM-5.3-Flash:fast
        // 1,28 dtk · gemini-3.1-flash-lite 1,15 dtk · glm-5.3-flash 1,84 dtk ·
        // ocg/deepseek-v4.1-flash 3,23 dtk · MiniMax-M3.1-Flash 3,51 dtk.
        'model' => env('LLM_MODEL', 'spacehost/glm-5.3-flash:fast'),
        'model_fallback' => env('LLM_MODEL_FALLBACK', 'spacehost/ocg/deepseek-v4.1-flash'),
        'max_tokens' => (int) env('LLM_MAX_TOKENS', 800),
        // Kosongkan (bawaan) — jangan dikirim. Catatan uji 5 Nov 2026: menambahkan
        // reasoning_effort justru MEMICU jalur "berpikir" sehingga jawaban jadi 8-16 dtk,
        // sedangkan tanpa parameter itu hanya 1,5-2,5 dtk.
        'reasoning_effort' => env('LLM_REASONING_EFFORT'),
        // Jalur streaming (SSE) sudah tersedia, tapi di 9Router lokal ini terukur lebih
        // LAMBAT (8-17 dtk) daripada jalur biasa (1,5-2,2 dtk). Nyalakan hanya kalau
        // gateway-nya sudah membaik: CHAT_STREAM=true.
        'chat_stream' => (bool) env('CHAT_STREAM', false),
        // 60 dtk terlalu lama: kalau model utama menggantung, pasien menunggu satu menit
        // sebelum model cadangan dicoba (terukur 64 dtk pada uji 5 Nov 2026). 30 dtk sudah
        // jauh di atas waktu normal (2-8 dtk) dan tetap memberi ruang untuk jawaban panjang.
        'timeout' => (int) env('LLM_TIMEOUT', 30),
        // Batas pertanyaan chatbot per pasien (anti-spam). Satu pertanyaan bisa memicu
        // beberapa panggilan model (ronde tool calling), jadi batas dihitung per pesan.
        'batas_per_menit' => (int) env('CHAT_BATAS_PER_MENIT', 6),
        'batas_per_hari' => (int) env('CHAT_BATAS_PER_HARI', 60),
    ],

    /*
    | TTS native untuk panggilan antrean: endpoint /v1/audio/speech 9Router
    | (model Gemini TTS, suara Kore/Puck). Kalau gateway mati, halaman memakai
    | Web Speech API browser sebagai cadangan.
    */
    'tts' => [
        'base_url' => env('TTS_BASE_URL', env('LLM_BASE_URL', 'http://127.0.0.1:20128/v1')),
        'key' => env('TTS_API_KEY', env('LLM_API_KEY', '9router-lokal')),
        'model' => env('TTS_MODEL', 'gemini/gemini-2.5-flash-preview-tts'),
        'voice' => env('TTS_VOICE', 'Kore'),
        'voice_laki' => env('TTS_VOICE_PRIA', 'Puck'),
        'timeout' => (int) env('TTS_TIMEOUT', 25),
    ],

    /*
    | STT native chatbot: rekaman suara pasien ditranskripsi lewat endpoint
    | /v1/audio/transcriptions 9Router (model Gemini multimodal). Gagal → 503,
    | halaman memakai SpeechRecognition browser sebagai cadangan.
    */
    'stt' => [
        'base_url' => env('STT_BASE_URL', env('LLM_BASE_URL', 'http://127.0.0.1:20128/v1')),
        'key' => env('STT_API_KEY', env('LLM_API_KEY', '9router-lokal')),
        'model' => env('STT_MODEL', 'gemini/gemini-3.5-flash-lite'),
        'timeout' => (int) env('STT_TIMEOUT', 30),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
