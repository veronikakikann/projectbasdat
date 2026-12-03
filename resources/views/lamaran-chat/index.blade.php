@extends($role === 'pemberi_kerja' ? 'pemberi.layout' : 'pencari.layout')

@section('title', 'Chat')

@section('content')
<style>
    .chat-list {
        display: grid;
        gap: .75rem;
    }

    .chat-list-item {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: .5rem 1rem;
        padding: 1rem 1.25rem;
        background: var(--color-surface, #fff);
        border: 1px solid var(--color-border, #dbe3eb);
        border-radius: .75rem;
        color: var(--color-ink, #123047);
        text-decoration: none;
        overflow-wrap: anywhere;
    }

    .chat-list-item:hover,
    .chat-list-item:focus-visible {
        border-color: #26638a;
    }

    .chat-list-details {
        display: grid;
        gap: .2rem;
    }

    .chat-list-secondary {
        color: var(--color-ink-soft, #475569);
    }

    .chat-list-meta {
        display: grid;
        justify-items: end;
        align-content: start;
        gap: .25rem;
    }

    .chat-list-pagination {
        display: flex;
        gap: 1rem;
        margin-top: 1rem;
    }

    @media (max-width: 560px) {
        .chat-list-item {
            grid-template-columns: 1fr;
        }

        .chat-list-meta {
            justify-items: start;
        }
    }
</style>

<nav class="revision-tabs" aria-label="Filter chat">
    @foreach($filters as $key => $label)
        <a href="{{ route('lamaran.chat.index', $key === 'semua' ? [] : ['status' => $key]) }}"
            @if($key === $filter) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>

<div class="chat-list">
    @forelse($threads as $thread)
        @php
            $contact = $role === 'pemberi_kerja'
                ? $thread->pencariKerja->nama
                : $thread->pekerjaan->pemberiKerja->nama;
        @endphp
        <a class="chat-list-item" href="{{ route('lamaran.chat.show', $thread) }}">
            <div class="chat-list-details">
                <strong>{{ $contact }}</strong>
                <span>{{ $thread->pekerjaan->nama_pekerjaan }}</span>
                <span class="chat-list-secondary">Alamat pekerjaan: {{ $thread->pekerjaan->lokasi ?: 'Belum dicantumkan' }}</span>
            </div>
            <div class="chat-list-meta">
                <strong>{{ $thread->chat_tertutup ? 'Selesai' : 'Aktif' }}</strong>
                <span class="bursa-count" data-chat-count="{{ $thread->id_lamaran }}" @if(!$thread->belum_dibaca) hidden @endif
                    aria-label="{{ $thread->belum_dibaca }} pesan belum terbaca">{{ $thread->belum_dibaca }}</span>
                <span class="chat-list-secondary">
                    @if($thread->pesan_terakhir)
                        @php($sentAt = \Illuminate\Support\Carbon::parse($thread->pesan_terakhir))
                        <time datetime="{{ $sentAt->toIso8601String() }}">{{ $sentAt->translatedFormat('d M Y, H:i') }}</time>
                    @else
                        Belum ada pesan
                    @endif
                </span>
            </div>
        </a>
    @empty
        <p class="chat-list-secondary">{{ $filter === 'semua' ? 'Belum ada chat.' : 'Belum ada chat '.$filter.'.' }}</p>
    @endforelse
</div>

@if($threads->hasPages())
    <nav class="chat-list-pagination" aria-label="Halaman daftar chat">
        @if($threads->previousPageUrl())
            <a href="{{ $threads->previousPageUrl() }}">Sebelumnya</a>
        @endif
        @if($threads->nextPageUrl())
            <a href="{{ $threads->nextPageUrl() }}">Berikutnya</a>
        @endif
    </nav>
@endif
@endsection
