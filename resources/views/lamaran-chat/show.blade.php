@extends($role === 'pemberi_kerja' ? 'pemberi.layout' : 'pencari.layout')

@section('title', 'Chat Lamaran')

@section('content')
@php
    $isEmployer = $role === 'pemberi_kerja';
    $contactName = $isEmployer ? $lamaran->pencariKerja->nama : $lamaran->pekerjaan->pemberiKerja->nama;
    $bukti = $lamaran->buktiPenyelesaian;
@endphp

<style>
    .chat-room {
        max-width: 760px;
        margin-inline: auto;
        padding: clamp(1rem, 3vw, 1.5rem);
        border: 1px solid var(--color-border);
        border-radius: 16px;
        background: var(--color-surface);
    }

    .chat-room h2 {
        margin: .75rem 0 .25rem;
        font-family: 'Manrope', sans-serif;
        color: var(--color-ink);
    }

    .chat-room a {
        color: var(--color-ink);
        font-weight: 600;
    }

    .chat-context, .chat-message-meta, .chat-empty {
        color: var(--color-ink-soft);
        font-size: .875rem;
    }

    .chat-proof, .chat-history-nav {
        display: flex;
        flex-wrap: wrap;
        gap: .5rem 1rem;
        margin: .75rem 0;
        font-size: .875rem;
    }

    .chat-history {
        height: clamp(14rem, 48vh, 30rem);
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: .75rem;
        margin-block: 1rem;
        padding: .875rem;
        border: 1px solid var(--color-border);
        border-radius: 12px;
        background: var(--color-bg);
    }

    .chat-message {
        align-self: flex-start;
        max-width: 92%;
        padding: .75rem;
        border: 1px solid var(--color-border);
        border-radius: 12px;
        background: var(--color-surface);
    }

    .chat-unread-divider {
        align-self: center;
        padding: .35rem .75rem;
        background: #dff3e9;
        border-radius: 1rem;
        color: #14583b;
        font-size: .875rem;
        font-weight: 700;
    }

    .chat-message-own {
        align-self: flex-end;
        border-color: var(--color-primary);
    }

    .chat-message-meta {
        display: flex;
        flex-wrap: wrap;
        gap: .25rem .75rem;
    }

    .chat-message p {
        margin: .3rem 0 0;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .chat-composer {
        display: flex;
        flex-direction: column;
        gap: .45rem;
    }

    .chat-composer textarea, .chat-composer button {
        font: inherit;
        border-radius: 8px;
    }

    .chat-composer textarea {
        padding: .75rem;
        resize: vertical;
        border: 1px solid var(--color-border);
        background: var(--color-surface);
        color: var(--color-ink);
    }

    .chat-composer button {
        align-self: flex-end;
        padding: .6rem 1.25rem;
        background: #123047;
        color: #fff;
        border: 0;
        font-weight: 700;
        cursor: pointer;
    }

    .chat-composer button:hover {
        background: #234d69;
    }

    .chat-composer button:focus-visible {
        outline: 2px solid #123047;
        outline-offset: 2px;
    }
</style>

<section class="chat-room">
    <a href="{{ route('lamaran.chat.index', $chatTertutup ? ['status' => 'selesai'] : []) }}">← Kembali ke Chat</a>
    <h2>{{ $contactName }}</h2>
    <p class="chat-context">{{ $lamaran->pekerjaan->nama_pekerjaan }}</p>
    <p class="chat-context">Alamat pekerjaan: {{ $lamaran->pekerjaan->lokasi ?: 'Belum dicantumkan' }}</p>

    @if($bukti?->foto_bukti_kerja || $bukti?->foto_bukti_bayar)
        <div class="chat-proof">
            @include('partials.bukti-links')
        </div>
    @endif

    <div id="chat-history" class="chat-history" tabindex="0" aria-label="Riwayat chat"
        data-feed="{{ route('lamaran.chat.pesan', $lamaran) }}"
        data-read="{{ route('lamaran.chat.baca', $lamaran) }}"
        data-latest="{{ $messages->items()[0]->id_pesan ?? 0 }}">
        @include('lamaran-chat.pesan')
    </div>

    <p id="chat-closed" class="revision-note" role="status" @unless($chatTertutup) hidden @endunless>
        Chat ditutup mulai H+1 setelah pekerjaan selesai. Riwayat pesan tetap bisa dibaca.
    </p>

    @unless($chatTertutup)
    <form id="chat-composer" class="chat-composer" method="POST" action="{{ route('lamaran.chat.store', $lamaran) }}">
        @csrf
        <label for="pesan">Pesan</label>
        <textarea id="pesan" name="pesan" rows="2" maxlength="2000" required>{{ old('pesan') }}</textarea>
        @error('pesan')
            <p role="alert">{{ $message }}</p>
        @enderror
        <button type="submit">Kirim Pesan</button>
    </form>
    @endunless
</section>

@if(!$chatTertutup && !request()->has('cursor'))
    <script>
        (() => {
            const history = document.getElementById('chat-history');
            const composer = document.getElementById('chat-composer');
            const csrfToken = @json(csrf_token());
            let latest = history.dataset.latest;

            async function readVisibleMessages() {
                const unread = [...history.querySelectorAll('[data-unread-id]')];
                if (!unread.length) return;

                const response = await fetch(history.dataset.read, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    body: JSON.stringify({ pesan: unread.map(message => Number(message.dataset.unreadId)) }),
                });
                if (response.ok && !response.redirected) {
                    unread.forEach(message => message.removeAttribute('data-unread-id'));
                    document.dispatchEvent(new Event('bursa-inbox-update'));
                }
            }
            let closed = false;
            const atBottom = () => history.scrollHeight - history.clientHeight - history.scrollTop < 32;
            const scrollToLatest = () => { history.scrollTop = history.scrollHeight; };

            scrollToLatest();

            async function refreshMessages() {
                try {
                    if (document.hidden) return;
                    const response = await fetch(history.dataset.feed, { cache: 'no-store' });
                    if (!response.ok || response.redirected) return;
                    if (response.headers.get('X-Chat-Closed') === '1') {
                        closed = true;
                        composer.remove();
                        document.getElementById('chat-closed').hidden = false;
                    }
                    const newLatest = response.headers.get('X-Chat-Latest');
                    if (newLatest !== latest && atBottom() && !history.contains(document.activeElement)) {
                        history.innerHTML = await response.text();
                        latest = newLatest;
                        scrollToLatest();
                    }
                    if (atBottom()) await readVisibleMessages();
                } catch {
                    // Keep the current conversation visible when the connection drops.
                } finally {
                    if (!closed) window.setTimeout(refreshMessages, 5000);
                }
            }

            window.setTimeout(refreshMessages, 5000);
        })();
    </script>
@endif
@endsection
