<?php

namespace App\Support;

/**
 * Memetakan teks alamat bebas (mis. "Jl. Raya Gubeng 30") ke kelurahan Surabaya.
 * Murni logika, tanpa akses database, supaya mudah diuji.
 *
 * Urutan pencocokan:
 *  1. nama kelurahan yang tertulis di alamat (nama terpanjang menang)
 *  2. nama kecamatan yang tertulis di alamat -> kelurahan bernama sama,
 *     kalau tidak ada, kelurahan pertama (urut abjad) di kecamatan itu
 *  3. satu kata khas yang hanya dimiliki satu kelurahan (mis. "Menur")
 * Tidak cocok -> null (dibiarkan "Belum dipetakan", tidak ditebak acak).
 */
class WilayahPemeta
{
    private const KATA_UMUM = [
        'jl', 'jalan', 'raya', 'no', 'nomor', 'rt', 'rw', 'gang', 'gg',
        'utara', 'selatan', 'timur', 'barat', 'tengah', 'baru', 'lama',
        'madya', 'jaya', 'permai', 'indah', 'kali', 'kulon', 'wetan', 'surabaya',
    ];

    /** @var array<int, array{id:int, nama:string, kec_id:int, kec:string}> */
    private array $kelurahan = [];

    /** @var array<int, string> id_kecamatan => nama */
    private array $kecamatan = [];

    /**
     * @param  iterable<object{id_kelurahan:int, id_kecamatan:int, kelurahan:string, kecamatan:string}>  $baris
     */
    public function __construct(iterable $baris)
    {
        foreach ($baris as $b) {
            $this->kelurahan[] = [
                'id' => (int) $b->id_kelurahan,
                'nama' => $this->normal($b->kelurahan),
                'kec_id' => (int) $b->id_kecamatan,
                'kec' => $this->normal($b->kecamatan),
            ];
            $this->kecamatan[(int) $b->id_kecamatan] = $this->normal($b->kecamatan);
        }
        usort($this->kelurahan, fn ($a, $b) => [strlen($b['nama']), $a['id']] <=> [strlen($a['nama']), $b['id']]);
    }

    /** @return array{id_kecamatan:int, id_kelurahan:int}|null */
    public function cocokkan(?string $alamat): ?array
    {
        $teks = $this->normal((string) $alamat);
        if ($teks === '') {
            return null;
        }

        $kecDisebut = [];
        foreach ($this->kecamatan as $id => $nama) {
            if ($this->memuat($teks, $nama)) {
                $kecDisebut[$id] = strlen($nama);
            }
        }

        // 1. kelurahan; yang terpanjang dulu, bila kembar nama pilih yang kecamatannya ikut disebut
        $terbaik = null;
        foreach ($this->kelurahan as $k) {
            if ($terbaik !== null && strlen($k['nama']) < strlen($terbaik[0]['nama'])) {
                break;
            }
            if ($this->memuat($teks, $k['nama'])) {
                $terbaik ??= [$k];
                if ($terbaik[0]['nama'] === $k['nama'] && $k !== $terbaik[0]) {
                    $terbaik[] = $k;
                }
            }
        }
        if ($terbaik !== null) {
            foreach ($terbaik as $k) {
                if (isset($kecDisebut[$k['kec_id']])) {
                    return $this->hasil($k);
                }
            }

            return $this->hasil($terbaik[0]);
        }

        // 2. kecamatan (yang namanya terpanjang)
        if ($kecDisebut) {
            arsort($kecDisebut);
            $idKec = (int) array_key_first($kecDisebut);
            $anak = array_values(array_filter($this->kelurahan, fn ($k) => $k['kec_id'] === $idKec));
            usort($anak, fn ($a, $b) => strcmp($a['nama'], $b['nama']));
            foreach ($anak as $k) {
                if ($k['nama'] === $this->kecamatan[$idKec]) {
                    return $this->hasil($k);
                }
            }

            return $anak ? $this->hasil($anak[0]) : null;
        }

        // 3. satu kata khas milik tepat satu kelurahan
        foreach (array_unique(explode(' ', $teks)) as $kata) {
            if (strlen($kata) < 4 || in_array($kata, self::KATA_UMUM, true)) {
                continue;
            }
            $cocok = array_values(array_filter(
                $this->kelurahan,
                fn ($k) => in_array($kata, explode(' ', $k['nama']), true)
            ));
            if (count($cocok) === 1) {
                return $this->hasil($cocok[0]);
            }
        }

        return null;
    }

    private function hasil(array $k): array
    {
        return ['id_kecamatan' => $k['kec_id'], 'id_kelurahan' => $k['id']];
    }

    private function memuat(string $teks, string $nama): bool
    {
        return $nama !== '' && preg_match('/(?<![a-z0-9])'.preg_quote($nama, '/').'(?![a-z0-9])/u', $teks) === 1;
    }

    private function normal(string $s): string
    {
        $s = mb_strtolower($s);
        $s = preg_replace('/[^a-z\s]/u', ' ', $s);   // buang angka, titik, tanda baca
        $s = preg_replace('/\b(jl|jalan|raya|no|nomor|rt|rw|gg|gang)\b/u', ' ', $s);

        return trim(preg_replace('/\s+/u', ' ', $s));
    }
}
