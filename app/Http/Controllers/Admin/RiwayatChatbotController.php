<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatConversation;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Riwayat percakapan chatbot pasien (baca saja) untuk admin. */
class RiwayatChatbotController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('cari', ''));

        $percakapan = ChatConversation::query()
            ->with(['user:id,name,email', 'patient:id,nama_lengkap,no_rm'])
            ->withCount('messages')
            ->when($cari !== '', function ($query) use ($cari) {
                $query->where(function ($q) use ($cari) {
                    $q->whereHas('user', function ($u) use ($cari) {
                        $u->where('name', 'like', "%{$cari}%")
                            ->orWhere('email', 'like', "%{$cari}%");
                    })->orWhereHas('patient', function ($p) use ($cari) {
                        $p->where('nama_lengkap', 'like', "%{$cari}%")
                            ->orWhere('no_rm', 'like', "%{$cari}%");
                    });
                });
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.riwayat-chatbot.index', [
            'percakapan' => $percakapan,
            'cari' => $cari,
        ]);
    }

    public function show(ChatConversation $percakapan): View
    {
        $percakapan->load(['user:id,name,email', 'patient:id,nama_lengkap,no_rm']);
        $pesan = $percakapan->messages()->orderBy('id')->get();

        return view('admin.riwayat-chatbot.show', [
            'percakapan' => $percakapan,
            'pesan' => $pesan,
        ]);
    }
}
