<?php

namespace App\Http\Controllers;

use App\Models\Lamaran;
use App\Models\Notifikasi;
use App\Support\StatusChat;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class LamaranChatController extends Controller
{
    private const CHAT_SELESAI = "lamaran.status_lamaran = 'selesai' AND COALESCE(
        lamaran.tanggal_selesai,
        (SELECT DATE(MAX(bukti.tanggal_upload)) FROM bukti_penyelesaian AS bukti WHERE bukti.id_lamaran = lamaran.id_lamaran),
        DATE(lamaran.tanggal_submit)
    ) < ?";

    public function index(Request $request): View
    {
        $role = session('role');
        $userId = (int) session('user_id');
        $filters = ['semua' => 'Semua', 'aktif' => 'Aktif', 'selesai' => 'Selesai'];
        $filter = $request->query('status', 'semua');
        $filter = is_string($filter) && isset($filters[$filter]) ? $filter : 'semua';
        $today = today()->toDateString();

        $threads = StatusChat::percakapan($role, $userId)->select('lamaran.*')
            ->with(['pencariKerja', 'pekerjaan.pemberiKerja'])
            ->selectSub(
                StatusChat::belumDibaca($role)->selectRaw('COUNT(*)')
                    ->whereColumn('pesan_lamaran.id_lamaran', 'lamaran.id_lamaran'),
                'belum_dibaca'
            )
            ->selectSub(
                DB::table('pesan_lamaran')->selectRaw('MAX(dikirim_pada)')
                    ->whereColumn('pesan_lamaran.id_lamaran', 'lamaran.id_lamaran'),
                'pesan_terakhir'
            )
            ->selectRaw('CASE WHEN '.self::CHAT_SELESAI.' THEN 1 ELSE 0 END AS chat_tertutup', [$today])
            ->when($filter === 'aktif', fn ($query) => $query->whereRaw('NOT ('.self::CHAT_SELESAI.')', [$today]))
            ->when($filter === 'selesai', fn ($query) => $query->whereRaw(self::CHAT_SELESAI, [$today]))
            ->orderByDesc('pesan_terakhir')
            ->orderByDesc('lamaran.tanggal_submit')
            ->orderByDesc('lamaran.id_lamaran')
            ->paginate(20)
            ->appends($filter === 'semua' ? [] : ['status' => $filter]);

        return view('lamaran-chat.index', compact('threads', 'role', 'filters', 'filter'));
    }

    public function show(Lamaran $lamaran): View
    {
        $role = $this->authorizeParticipant($lamaran);
        $lamaran->loadMissing(['pencariKerja', 'pekerjaan.pemberiKerja', 'buktiPenyelesaian']);
        $messages = $this->messages($lamaran);
        $baru = $this->pesanBaru($messages, $role);
        StatusChat::baca($lamaran, $role, (int) session('user_id'), $baru);

        return view('lamaran-chat.show', [
            'lamaran' => $lamaran,
            'role' => $role,
            'messages' => $messages,
            'baru' => $baru,
            'chatTertutup' => $this->chatTertutup($lamaran),
        ]);
    }

    public function pesan(Lamaran $lamaran): Response
    {
        $role = $this->authorizeParticipant($lamaran);
        $lamaran->loadMissing(['pencariKerja', 'pekerjaan.pemberiKerja']);

        $messages = $this->messages($lamaran);

        return response()->view('lamaran-chat.pesan', [
            'lamaran' => $lamaran,
            'messages' => $messages,
            'baru' => $this->pesanBaru($messages, $role),
            'role' => $role,
        ])->header('Cache-Control', 'private, no-store')
            ->header('X-Chat-Latest', (string) ($messages->items()[0]->id_pesan ?? 0))
            ->header('X-Chat-Closed', $this->chatTertutup($lamaran) ? '1' : '0');
    }

    public function ringkasan(): JsonResponse
    {
        return response()->json(StatusChat::ringkasan(session('role'), (int) session('user_id')))
            ->header('Cache-Control', 'private, no-store');
    }

    public function baca(Request $request, Lamaran $lamaran): JsonResponse
    {
        $role = $this->authorizeParticipant($lamaran);
        $data = $request->validate([
            'pesan' => ['required', 'array', 'list', 'max:50'],
            'pesan.*' => ['integer', 'min:1', 'distinct'],
        ]);
        StatusChat::baca($lamaran, $role, (int) session('user_id'), $data['pesan']);

        return response()->json(['ok' => true]);
    }

    public function store(Request $request, Lamaran $lamaran): RedirectResponse
    {
        $this->authorizeParticipant($lamaran);

        DB::transaction(function () use ($request, $lamaran): void {
            $current = Lamaran::lockForUpdate()->findOrFail($lamaran->getKey());
            $role = $this->authorizeParticipant($current);
            abort_if($this->chatTertutup($current), 403, 'Chat sudah ditutup. Riwayat pesan masih bisa dibaca.');

            $data = $request->validate([
                'pesan' => ['required', 'string', 'max:2000'],
            ]);

            $pesanId = DB::table('pesan_lamaran')->insertGetId([
                'id_lamaran' => $current->getKey(),
                'peran_pengirim' => $role,
                'pesan' => $data['pesan'],
                'dikirim_pada' => now(),
            ], 'id_pesan');

            $penerimaPencari = $role === 'pemberi_kerja';
            Notifikasi::kirim(
                $penerimaPencari ? (int) $current->id_pencari : (int) $current->pekerjaan->id_pemberi,
                $penerimaPencari ? 'pencari_kerja' : 'pemberi_kerja',
                'Pesan baru dari '.session('user_name', 'lawan chat').' tentang "'.$current->pekerjaan->nama_pekerjaan.'".',
                route('lamaran.chat.show', $current, false),
                'chat:'.$pesanId
            );
        });

        return to_route('lamaran.chat.show', $lamaran);
    }

    private function authorizeParticipant(Lamaran $lamaran): string
    {
        $lamaran->loadMissing('pekerjaan');
        $role = session('role');
        $userId = (int) session('user_id');
        $isParticipant = match ($role) {
            'pemberi_kerja' => $userId === (int) $lamaran->pekerjaan?->id_pemberi,
            'pencari_kerja' => $userId === (int) $lamaran->id_pencari,
            default => false,
        };

        abort_unless(
            $userId > 0 && $isParticipant && in_array($lamaran->status_lamaran, ['diterima', 'selesai'], true),
            403
        );

        return $role;
    }

    private function chatTertutup(Lamaran $lamaran): bool
    {
        return $lamaran->status_lamaran === 'selesai'
            && Lamaran::whereKey($lamaran->getKey())
                ->whereRaw(self::CHAT_SELESAI, [today()->toDateString()])
                ->exists();
    }

    private function pesanBaru(CursorPaginator $messages, string $role): array
    {
        return collect($messages->items())
            ->filter(fn ($message) => $message->peran_pengirim !== $role && $message->dibaca_pada === null)
            ->pluck('id_pesan')->map(fn ($id) => (int) $id)->values()->all();
    }

    private function messages(Lamaran $lamaran): CursorPaginator
    {
        return DB::table('pesan_lamaran')
            ->where('id_lamaran', $lamaran->getKey())
            ->orderByDesc('id_pesan')
            ->cursorPaginate(50);
    }
}
