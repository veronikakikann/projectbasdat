<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * 31 kecamatan dan 153 kelurahan Kota Surabaya.
 * Aman dijalankan berulang (upsert pada nama).
 * Jalankan: php artisan db:seed --class=WilayahSurabayaSeeder
 */
class WilayahSurabayaSeeder extends Seeder
{
    private const DATA = [
        'Asemrowo' => ['Asemrowo', 'Genting Kalianak', 'Tambak Sarioso'],
        'Benowo' => ['Kandangan', 'Romokalisari', 'Sememi', 'Tambak Osowilangun'],
        'Bubutan' => ['Alun-Alun Contong', 'Bubutan', 'Gundih', 'Jepara', 'Tembok Dukuh'],
        'Bulak' => ['Bulak', 'Kedungcowek', 'Kenjeran', 'Sukolilo Baru'],
        'Dukuh Pakis' => ['Dukuh Kupang', 'Dukuh Pakis', 'Gunung Sari', 'Pradah Kalikendal'],
        'Gayungan' => ['Dukuh Menanggal', 'Gayungan', 'Ketintang', 'Menanggal'],
        'Genteng' => ['Embong Kaliasin', 'Genteng', 'Kapasari', 'Ketabang', 'Peneleh'],
        'Gubeng' => ['Airlangga', 'Barata Jaya', 'Gubeng', 'Kertajaya', 'Mojo', 'Pucang Sewu'],
        'Gunung Anyar' => ['Gunung Anyar', 'Gunung Anyar Tambak', 'Rungkut Menanggal', 'Rungkut Tengah'],
        'Jambangan' => ['Jambangan', 'Karah', 'Kebonsari', 'Pagesangan'],
        'Karang Pilang' => ['Karang Pilang', 'Kebraon', 'Kedurus', 'Warugunung'],
        'Kenjeran' => ['Bulak Banteng', 'Tambak Wedi', 'Tanah Kali Kedinding', 'Sidotopo Wetan'],
        'Krembangan' => ['Dupak', 'Kemayoran', 'Krembangan Selatan', 'Morokrembangan', 'Perak Barat'],
        'Lakarsantri' => ['Bangkingan', 'Jeruk', 'Lakarsantri', 'Lidah Kulon', 'Lidah Wetan', 'Sumur Welut'],
        'Mulyorejo' => ['Dukuh Sutorejo', 'Kalijudan', 'Kalisari', 'Kejawan Putih Tambak', 'Manyar Sabrangan', 'Mulyorejo'],
        'Pabean Cantian' => ['Bongkaran', 'Krembangan Utara', 'Nyamplungan', 'Tanjung Perak'],
        'Pakal' => ['Babat Jerawat', 'Benowo', 'Pakal', 'Sumberejo'],
        'Rungkut' => ['Kali Rungkut', 'Kedung Baruk', 'Medokan Ayu', 'Penjaringan Sari', 'Rungkut Kidul', 'Wonorejo'],
        'Sambikerep' => ['Bringin', 'Lontar', 'Made', 'Sambikerep'],
        'Sawahan' => ['Banyu Urip', 'Kupang Krajan', 'Pakis', 'Patemon', 'Putat Jaya', 'Sawahan'],
        'Semampir' => ['Ampel', 'Pegirian', 'Sidotopo', 'Ujung', 'Wonokusumo'],
        'Simokerto' => ['Kapasan', 'Sidodadi', 'Simokerto', 'Simolawang', 'Tambakrejo'],
        'Sukolilo' => ['Gebang Putih', 'Keputih', 'Klampis Ngasem', 'Medokan Semampir', 'Menur Pumpungan', 'Nginden Jangkungan', 'Semolowaru'],
        'Sukomanunggal' => ['Putat Gede', 'Simomulyo', 'Simomulyo Baru', 'Sonokwijenan', 'Sukomanunggal', 'Tanjungsari'],
        'Tambaksari' => ['Dukuh Setro', 'Gading', 'Kapas Madya', 'Pacar Kembang', 'Pacar Keling', 'Ploso', 'Rangkah', 'Tambaksari'],
        'Tandes' => ['Balongsari', 'Banjar Sugihan', 'Karang Poh', 'Manukan Kulon', 'Manukan Wetan', 'Tandes'],
        'Tegalsari' => ['Dr. Sutomo', 'Kedungdoro', 'Keputran', 'Tegalsari', 'Wonorejo'],
        'Tenggilis Mejoyo' => ['Kendangsari', 'Kutisari', 'Panjang Jiwo', 'Tenggilis Mejoyo'],
        'Wiyung' => ['Babatan', 'Balas Klumprik', 'Jajar Tunggal', 'Wiyung'],
        'Wonocolo' => ['Bendul Merisi', 'Jemur Wonosari', 'Margorejo', 'Sidosermo', 'Siwalan Kerto'],
        'Wonokromo' => ['Darmo', 'Jagir', 'Ngagel', 'Ngagelrejo', 'Sawunggaling', 'Wonokromo'],
    ];

    public function run(): void
    {
        foreach (self::DATA as $kecamatan => $daftarKelurahan) {
            DB::table('kecamatan')->updateOrInsert(['nama' => $kecamatan], ['nama' => $kecamatan]);
            $idKecamatan = DB::table('kecamatan')->where('nama', $kecamatan)->value('id_kecamatan');

            foreach ($daftarKelurahan as $kelurahan) {
                DB::table('kelurahan')->updateOrInsert(
                    ['id_kecamatan' => $idKecamatan, 'nama' => $kelurahan],
                    ['id_kecamatan' => $idKecamatan, 'nama' => $kelurahan]
                );
            }
        }
    }
}
