<?php

namespace Tests\Feature;

use App\Models\BuktiPenyelesaian;
use App\Models\Lamaran;
use App\Models\Notifikasi;
use App\Models\PemberiKerja;
use App\Models\PencariKerja;
use App\Models\Rating;
use Database\Seeders\NotifikasiDummySeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LamaranChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_accepted_participants_exchange_messages_and_view_work_and_payment_proof(): void
    {
        Storage::fake('local');
        $lamaran = Lamaran::factory()->create(['status_lamaran' => 'diterima']);
        $lamaran->pekerjaan->update(['status_pekerjaan' => 'sedang_dikerjakan']);
        $bukti = BuktiPenyelesaian::factory()->for($lamaran, 'lamaran')->create([
            'foto_bukti_kerja' => 'bukti/pengerjaan/kerja.pdf',
            'foto_bukti_bayar' => 'bukti/pembayaran/bayar.pdf',
            'catatan' => 'Pekerjaan sudah selesai.',
        ]);
        Storage::disk('local')->put($bukti->foto_bukti_kerja, '%PDF-1.4 bukti kerja');
        Storage::disk('local')->put($bukti->foto_bukti_bayar, '%PDF-1.4 bukti bayar');
        $room = route('lamaran.chat.show', $lamaran);
        $feed = route('lamaran.chat.pesan', $lamaran);
        $send = route('lamaran.chat.store', $lamaran);
        $workProof = route('dokumen.bukti', [$bukti, 'kerja']);
        $paymentProof = route('dokumen.bukti', [$bukti, 'bayar']);

        $this->loginAs('pemberi_kerja', $lamaran->pekerjaan->pemberiKerja);
        $this->get(route('pemberi.pelamar.index', $lamaran->id_pekerjaan))
            ->assertOk()->assertSee($room)->assertDontSee($lamaran->pencariKerja->email);
        $this->get(route('pemberi.pekerjaan.show', $lamaran->id_pekerjaan))
            ->assertOk()->assertSee($room)->assertSee($workProof)->assertSee($paymentProof);
        $this->get(route('pemberi.bukti.create', $lamaran->id_pekerjaan))
            ->assertOk()->assertSee($workProof)->assertSee('Pekerjaan sudah selesai.');
        $this->get($room)->assertOk()->assertSee('Belum ada pesan.')->assertSee($workProof)->assertSee($paymentProof);
        $this->post($send, ['pesan' => '   '])->assertSessionHasErrors('pesan');
        $this->post($send, ['pesan' => 'Jadwalnya besok ya.'])->assertRedirect($room);
        $this->get($workProof)->assertOk()->assertStreamedContent('%PDF-1.4 bukti kerja');
        $this->get($paymentProof)->assertOk();

        $this->loginAs('pencari_kerja', $lamaran->pencariKerja);
        foreach ([route('pencari.lamaran-saya'), route('pekerjaan.show', $lamaran->id_pekerjaan)] as $url) {
            $this->get($url)->assertOk()->assertSee($room)->assertSee($workProof)->assertSee($paymentProof)
                ->assertDontSee($lamaran->pekerjaan->pemberiKerja->email);
        }
        $this->get($room)->assertOk()->assertSee('Jadwalnya besok ya.')->assertSee($workProof)->assertSee($paymentProof)
            ->assertSee('<strong>'.e($lamaran->pekerjaan->pemberiKerja->nama).'</strong>', false);
        $this->post($send, ['pesan' => 'Siap! <b>Terima kasih</b>'])->assertRedirect($room);
        $this->get($workProof)->assertOk();
        $this->get($paymentProof)->assertOk()->assertStreamedContent('%PDF-1.4 bukti bayar');

        $lamaran->update(['status_lamaran' => 'selesai']);
        $this->loginAs('pemberi_kerja', $lamaran->pekerjaan->pemberiKerja);
        $this->get(route('pemberi.bukti.create', $lamaran->id_pekerjaan))
            ->assertOk()->assertSee($paymentProof);
        $this->get($room)->assertOk()->assertSee('Siap! <b>Terima kasih</b>');
        $this->get($feed)->assertOk()->assertSee('Siap! <b>Terima kasih</b>')->assertDontSee('<b>Terima kasih</b>', false)
            ->assertSee('<strong>'.e($lamaran->pencariKerja->nama).'</strong>', false)
            ->assertSee('<strong>'.e($lamaran->pekerjaan->pemberiKerja->nama).' (Anda)</strong>', false);
    }

    public function test_chat_is_closed_until_acceptance_and_denies_unrelated_accounts(): void
    {
        $lamaran = Lamaran::factory()->create();
        $room = route('lamaran.chat.show', $lamaran);
        $feed = route('lamaran.chat.pesan', $lamaran);
        $send = route('lamaran.chat.store', $lamaran);

        $this->loginAs('pencari_kerja', $lamaran->pencariKerja);
        $this->get($room)->assertForbidden();
        $this->post($send, ['pesan' => 'Halo'])->assertForbidden();
        $lamaran->update(['status_lamaran' => 'diterima']);

        $this->loginAs('pencari_kerja', PencariKerja::factory()->create());
        $this->get($room)->assertForbidden();
        $this->get($feed)->assertForbidden();
        $this->post($send, ['pesan' => 'Halo'])->assertForbidden();

        $this->loginAs('pemberi_kerja', PemberiKerja::factory()->create());
        $this->get($room)->assertForbidden();
        $this->get($feed)->assertForbidden();
        $this->post($send, ['pesan' => 'Halo'])->assertForbidden();
        $this->assertDatabaseCount('pesan_lamaran', 0);
    }

    public function test_inbox_filters_and_locks_sent_messages_at_midnight_for_both_participants(): void
    {
        $this->travelTo(Carbon::parse('2026-12-03 23:59:59', 'Asia/Jakarta'));
        $worker = PencariKerja::factory()->create(['nama' => 'Pekerja Uji']);
        $employer = PemberiKerja::factory()->create(['nama' => 'Pemberi Uji']);
        $today = Lamaran::factory()->for($worker, 'pencariKerja')->create([
            'status_lamaran' => 'selesai',
            'tanggal_selesai' => '2026-12-03',
        ]);
        $today->pekerjaan->update([
            'id_pemberi' => $employer->getKey(),
            'nama_pekerjaan' => 'Selesai Hari Ini',
            'lokasi' => 'Jalan Merdeka 12',
        ]);

        $yesterday = Lamaran::factory()->for($worker, 'pencariKerja')->create([
            'status_lamaran' => 'selesai',
            'tanggal_selesai' => null,
        ]);
        $yesterday->pekerjaan->update([
            'id_pemberi' => $employer->getKey(),
            'nama_pekerjaan' => 'Selesai Kemarin',
        ]);
        BuktiPenyelesaian::factory()->for($yesterday, 'lamaran')->create([
            'tanggal_upload' => '2026-12-02 17:00:00',
        ]);
        $active = Lamaran::factory()->for($worker, 'pencariKerja')->create(['status_lamaran' => 'diterima']);
        $active->pekerjaan->update([
            'id_pemberi' => $employer->getKey(),
            'nama_pekerjaan' => 'Pekerjaan Aktif',
        ]);
        $private = Lamaran::factory()->create(['status_lamaran' => 'diterima']);
        $private->pekerjaan->update(['nama_pekerjaan' => 'Percakapan Orang Lain']);

        DB::table('pesan_lamaran')->insert([
            ['id_lamaran' => $today->getKey(), 'peran_pengirim' => 'pemberi_kerja', 'pesan' => 'Pesan hari ini', 'dikirim_pada' => '2026-12-03 08:00:00'],
            ['id_lamaran' => $yesterday->getKey(), 'peran_pengirim' => 'pencari_kerja', 'pesan' => 'Riwayat kemarin', 'dikirim_pada' => '2026-12-02 15:00:00'],
        ]);

        foreach (['pencari_kerja' => $worker, 'pemberi_kerja' => $employer] as $role => $account) {
            $this->loginAs($role, $account);
            $this->get(route('lamaran.chat.index'))->assertOk()
                ->assertSeeInOrder(['Selesai Hari Ini', 'Selesai Kemarin', 'Pekerjaan Aktif'])
                ->assertSee('Jalan Merdeka 12')
                ->assertSee($role === 'pencari_kerja' ? $employer->nama : $worker->nama)
                ->assertDontSee('Percakapan Orang Lain');
            $this->get(route('lamaran.chat.index', ['status' => 'aktif']))
                ->assertOk()->assertSee('Selesai Hari Ini')->assertSee('Pekerjaan Aktif')->assertDontSee('Selesai Kemarin');
            $this->get(route('lamaran.chat.index', ['status' => 'selesai']))
                ->assertOk()->assertSee('Selesai Kemarin')->assertDontSee('Selesai Hari Ini');
            $this->get(route('lamaran.chat.show', $today))
                ->assertOk()->assertSee('Jalan Merdeka 12')->assertSee('Kirim Pesan');
            $this->get(route('lamaran.chat.show', $yesterday))
                ->assertOk()->assertSee('Riwayat kemarin')->assertDontSee('Kirim Pesan');
            $this->post(route('lamaran.chat.store', $today), ['pesan' => 'Sebelum tengah malam'])
                ->assertRedirect(route('lamaran.chat.show', $today));
        }

        $this->travelTo(Carbon::parse('2026-12-04 00:00:00', 'Asia/Jakarta'));
        foreach (['pencari_kerja' => $worker, 'pemberi_kerja' => $employer] as $role => $account) {
            $this->loginAs($role, $account);
            $this->get(route('lamaran.chat.index', ['status' => 'selesai']))
                ->assertOk()->assertSee('Selesai Hari Ini')->assertSee('Selesai Kemarin')->assertDontSee('Pekerjaan Aktif');
            $this->get(route('lamaran.chat.show', $today))
                ->assertOk()->assertSee('Sebelum tengah malam')->assertDontSee('Kirim Pesan');
            $this->get(route('lamaran.chat.pesan', $today))->assertOk()->assertHeader('X-Chat-Closed', '1');
            $this->post(route('lamaran.chat.store', $today), ['pesan' => 'Setelah tengah malam'])->assertForbidden();
        }
        $this->assertDatabaseMissing('pesan_lamaran', ['pesan' => 'Setelah tengah malam']);
    }

    public function test_payment_records_the_chat_completion_date(): void
    {
        Storage::fake('local');
        $this->travelTo(Carbon::parse('2026-12-03 17:00:00', 'Asia/Jakarta'));
        $lamaran = Lamaran::factory()->create(['status_lamaran' => 'diterima']);
        $job = $lamaran->pekerjaan;
        $job->update(['status_pekerjaan' => 'sedang_dikerjakan']);
        BuktiPenyelesaian::factory()->for($lamaran, 'lamaran')->create([
            'foto_bukti_kerja' => 'bukti/pengerjaan/bukti.pdf',
            'tanggal_upload' => '2026-12-01 10:00:00',
        ]);

        $this->loginAs('pemberi_kerja', $job->pemberiKerja);
        $this->post(route('pemberi.bukti.store', $job), [
            'id_lamaran' => $lamaran->getKey(),
            'foto_bukti_bayar' => UploadedFile::fake()->create('bayar.pdf', 20, 'application/pdf'),
        ])->assertRedirect(route('pemberi.pekerjaan.show', $job));

        $this->assertDatabaseHas('lamaran', [
            'id_lamaran' => $lamaran->getKey(),
            'status_lamaran' => 'selesai',
            'tanggal_selesai' => '2026-12-03',
        ]);
        $this->get(route('lamaran.chat.show', $lamaran))->assertOk()->assertSee('Kirim Pesan');
    }

    public function test_new_messages_are_counted_notified_and_marked_only_for_the_recipient(): void
    {
        $lamaran = Lamaran::factory()->create(['status_lamaran' => 'diterima']);
        $employer = $lamaran->pekerjaan->pemberiKerja;
        $worker = $lamaran->pencariKerja;
        $room = route('lamaran.chat.show', $lamaran);

        $this->loginAs('pemberi_kerja', $employer);
        foreach (['Pesan pertama', 'Pesan kedua', 'Pesan ketiga'] as $text) {
            $this->post(route('lamaran.chat.store', $lamaran), ['pesan' => $text])->assertRedirect($room);
        }
        $this->getJson(route('lamaran.chat.ringkasan'))->assertJsonPath('chat', 0)->assertJsonPath('notifikasi', 0);

        $this->loginAs('pencari_kerja', $worker);
        $this->getJson(route('lamaran.chat.ringkasan'))
            ->assertJsonPath('chat', 3)->assertJsonPath('notifikasi', 3)
            ->assertJsonPath('per_chat.'.$lamaran->getKey(), 3);
        $this->get(route('lamaran.chat.index'))->assertOk()->assertSee('3 pesan belum terbaca');
        $this->get(route('lamaran.chat.pesan', $lamaran))->assertOk()
            ->assertSeeInOrder(['3 pesan belum terbaca', 'Pesan pertama', 'Pesan kedua', 'Pesan ketiga']);
        $this->getJson(route('lamaran.chat.ringkasan'))->assertJsonPath('chat', 3);
        $this->get($room)->assertOk()->assertSeeInOrder(['3 pesan belum terbaca', 'Pesan pertama', 'Pesan ketiga']);
        $this->getJson(route('lamaran.chat.ringkasan'))->assertJsonPath('chat', 0)->assertJsonPath('notifikasi', 0);
        $this->get($room)->assertOk()->assertDontSee('3 pesan belum terbaca');

        $this->post(route('lamaran.chat.store', $lamaran), ['pesan' => 'Balasan pekerja'])->assertRedirect($room);
        $balasanId = DB::table('pesan_lamaran')->where('pesan', 'Balasan pekerja')->value('id_pesan');
        $this->postJson(route('lamaran.chat.baca', $lamaran), ['pesan' => [$balasanId]])->assertOk();
        $this->assertDatabaseHas('pesan_lamaran', ['id_pesan' => $balasanId, 'dibaca_pada' => null]);
        $this->loginAs('pemberi_kerja', PemberiKerja::factory()->create());
        $this->postJson(route('lamaran.chat.baca', $lamaran), ['pesan' => [$balasanId]])->assertForbidden();
        $this->loginAs('pemberi_kerja', $employer);
        $this->getJson(route('lamaran.chat.ringkasan'))->assertJsonPath('chat', 1)->assertJsonPath('notifikasi', 1);
        $this->postJson(route('lamaran.chat.baca', $lamaran), ['pesan' => [$balasanId]])->assertOk();
        $this->getJson(route('lamaran.chat.ringkasan'))->assertJsonPath('chat', 0)->assertJsonPath('notifikasi', 0);
    }

    public function test_worker_sees_the_rejection_reason_and_demo_history_is_not_duplicated(): void
    {
        $lamaran = Lamaran::factory()->create();
        $lamaran->pencariKerja->update(['nik' => '9999123400000001']);
        $lamaran->pekerjaan->pemberiKerja->update(['nik' => '9999123400000002']);
        $this->loginAs('pemberi_kerja', $lamaran->pekerjaan->pemberiKerja);

        $url = route('pemberi.lamaran.update', $lamaran);
        $this->patch($url, ['status_lamaran' => 'ditolak'])->assertSessionHasErrors('alasan_penolakan');
        $this->assertSame('menunggu', $lamaran->fresh()->status_lamaran);
        $this->patch($url, [
            'status_lamaran' => 'ditolak',
            'alasan_penolakan' => 'Jadwal tidak sesuai dengan kebutuhan lowongan.',
        ])->assertSessionHasNoErrors();

        $this->seed(NotifikasiDummySeeder::class);
        $this->seed(NotifikasiDummySeeder::class);
        $this->assertDatabaseCount('notifikasi', 2);
        $this->assertDatabaseHas('notifikasi', [
            'kunci_aktivitas' => 'lamaran:diajukan:'.$lamaran->getKey(),
            'status_baca' => true,
        ]);

        $this->loginAs('pencari_kerja', $lamaran->pencariKerja);
        foreach ([route('pencari.lamaran-saya'), route('pekerjaan.show', $lamaran->pekerjaan), route('pencari.notifikasi')] as $page) {
            $this->get($page)->assertOk()->assertSee('Jadwal tidak sesuai dengan kebutuhan lowongan.');
        }
        $this->assertSame('Jadwal tidak sesuai dengan kebutuhan lowongan.', $lamaran->fresh()->alasan_penolakan);
    }

    public function test_each_role_can_edit_its_rating_only_on_the_day_it_was_given(): void
    {
        $lamaran = Lamaran::factory()->create(['status_lamaran' => 'selesai']);
        $employer = $lamaran->pekerjaan->pemberiKerja;
        $worker = $lamaran->pencariKerja;
        $roles = [
            'pemberi_kerja' => [$employer, 'pemberi', 'pemberi_ke_pekerja', $worker, 'pencari_kerja'],
            'pencari_kerja' => [$worker, 'pencari', 'pekerja_ke_pemberi', $employer, 'pemberi_kerja'],
        ];

        $this->travelTo(Carbon::parse('2026-12-03 23:30:00', 'Asia/Jakarta'));
        foreach ($roles as $role => [$sender, $name, $arah, $recipient, $recipientRole]) {
            $this->loginAs($role, $sender);
            $this->post(route($name.'.rating.store', $lamaran), ['skor' => 5, 'kategori_komentar' => 'Komentar awal'])
                ->assertSessionHasNoErrors();
            $rating = Rating::where('arah_rating', $arah)->sole();
            $this->assertDatabaseHas('notifikasi', [
                'tipe_user' => $recipientRole,
                'id_user' => $recipient->getKey(),
                'kunci_aktivitas' => 'rating:'.$rating->getKey(),
            ]);
            $this->get(route($name.'.rating.form', $lamaran))->assertOk()
                ->assertSee(route($name.'.rating.update', $rating))->assertSee('Simpan Rating');
            $this->put(route($name.'.rating.update', $rating), ['skor' => 4, 'kategori_komentar' => 'Komentar diperbaiki'])
                ->assertSessionHasNoErrors();
        }

        $this->travelTo(Carbon::parse('2026-12-04 00:00:00', 'Asia/Jakarta'));
        foreach ($roles as $role => [$sender, $name, $arah]) {
            $this->loginAs($role, $sender);
            $rating = Rating::where('arah_rating', $arah)->sole();
            $this->get(route($name.'.rating.form', $lamaran))->assertOk()
                ->assertSee('Rating terkunci sejak H+1')->assertSee('Komentar diperbaiki')->assertDontSee('Simpan Rating');
            $this->put(route($name.'.rating.update', $rating), ['skor' => 1])->assertSessionHasErrors('skor');
            $this->assertSame(4, (int) $rating->fresh()->skor);
        }
        $this->assertSame(2, Notifikasi::count());
    }

    private function loginAs(string $role, Model $account): void
    {
        $this->withSession([
            'login' => true,
            'role' => $role,
            'user_id' => $account->getKey(),
            'user_name' => $account->nama,
        ]);
    }
}
