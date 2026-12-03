@php
    $roomUrl = route('lamaran.chat.show', $lamaran);
    $namaPengirim = [
        'pemberi_kerja' => $lamaran->pekerjaan->pemberiKerja->nama,
        'pencari_kerja' => $lamaran->pencariKerja->nama,
    ];
    $awalPesanBaru = $baru === [] ? null : min($baru);
@endphp

@if($messages->nextCursor() || $messages->previousCursor())
    <nav class="chat-history-nav" aria-label="Riwayat pesan">
        @if($messages->nextCursor())
            <a href="{{ $roomUrl }}?cursor={{ $messages->nextCursor()->encode() }}">Pesan sebelumnya</a>
        @endif
        @if($messages->previousCursor())
            <a href="{{ $roomUrl }}?cursor={{ $messages->previousCursor()->encode() }}">Pesan lebih baru</a>
            <a href="{{ $roomUrl }}">Pesan terbaru</a>
        @endif
    </nav>
@endif

@forelse(collect($messages->items())->reverse() as $message)
    @if((int) $message->id_pesan === $awalPesanBaru)
        <p class="chat-unread-divider" role="status">{{ count($baru) }} pesan belum terbaca</p>
    @endif
    <article class="chat-message {{ $message->peran_pengirim === $role ? 'chat-message-own' : '' }}"
        @if(in_array((int) $message->id_pesan, $baru, true)) data-unread-id="{{ $message->id_pesan }}" @endif>
        <div class="chat-message-meta">
            @php($sentAt = \Illuminate\Support\Carbon::parse($message->dikirim_pada))
            <strong>{{ $namaPengirim[$message->peran_pengirim] }}{{ $message->peran_pengirim === $role ? ' (Anda)' : '' }}</strong>
            <time datetime="{{ $sentAt->toIso8601String() }}">{{ $sentAt->format('d/m/Y H:i') }}</time>
        </div>
        <p>{{ $message->pesan }}</p>
    </article>
@empty
    <p class="chat-empty">Belum ada pesan.</p>
@endforelse
