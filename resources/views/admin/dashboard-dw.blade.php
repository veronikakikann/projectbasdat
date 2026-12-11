@extends('admin.layout')
@section('title', 'Dashboard Data Warehouse')

@section('styles')
<style>
    .dw-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1.25rem; }
    .dw-kpi { background: #fff; border: 1px solid var(--color-border); border-radius: 12px; padding: 1.1rem 1.3rem; min-width: 0; }
    .dw-kpi .lbl { font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; color: var(--color-ink-soft); }
    .dw-kpi .val { font-family: 'Manrope', sans-serif; font-size: 1.9rem; font-weight: 800; margin-top: .3rem; overflow-wrap: anywhere; }
    .dw-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem; }
    .dw-grid .panel { margin-bottom: 0; min-width: 0; }
    .dw-grid h3 { font-family: 'Manrope', sans-serif; font-size: 1rem; margin-bottom: .2rem; }
    .dw-grid .sub { font-size: .8rem; color: var(--color-ink-soft); margin-bottom: .8rem; }
    .chart-box { position: relative; height: 320px; }
    .chart-box.tall { height: 380px; }
    .dw-filter { display: flex; flex-wrap: wrap; gap: .8rem 1rem; align-items: flex-end; }
    .dw-filter .field { min-width: 150px; flex: 1 1 150px; }
    .dw-filter .btns { display: flex; gap: .5rem; }
    .crumbs { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; font-size: .9rem; margin-bottom: .2rem; }
    .crumbs a { color: var(--color-primary-dark); font-weight: 600; text-decoration: none; }
    .crumbs a:hover { text-decoration: underline; }
    .crumbs .now { font-weight: 700; }
    .crumbs .sep { color: var(--color-ink-soft); }
    .olap-note { font-size: .82rem; color: var(--color-ink-soft); margin-top: .5rem; }
    .num { text-align: right; font-variant-numeric: tabular-nums; }
    table.tbl tfoot td { font-weight: 700; border-top: 2px solid var(--color-border); border-bottom: none; }
</style>
@endsection

@section('content')
@php
    $judulUkuran = fn ($c, $k) => $c['ukuran'][$k][0];
    $format = function ($v, $tipe) {
        if ($v === null) { return '-'; }
        return match ($tipe) {
            'rp' => 'Rp' . number_format((float) $v, 0, ',', '.'),
            'dec' => number_format((float) $v, 2, ',', '.'),
            default => number_format((float) $v, 0, ',', '.'),
        };
    };
@endphp

<div class="tabs">
    @foreach($daftarDw as $kunci => $c)
        <a href="{{ $link(['dw' => $kunci, 'extra' => null, 'kec' => null, 'kel' => null]) }}" class="tab {{ $tab === $kunci ? 'is-active' : '' }}">{{ $c['judul'] }}</a>
    @endforeach
</div>

@if($dwError)
    <div class="panel">
        <h3 style="margin-bottom:.4rem">Data warehouse belum dapat dibaca</h3>
        <p class="muted">Database <strong>dw_bursa_kerja</strong> tidak ditemukan atau belum berisi tabel fakta. Buat tabelnya (folder <em>00_buat_tabel</em>), jalankan ETL, lalu muat ulang halaman ini. Bila nama database atau akunnya berbeda, atur <code>DW_DATABASE</code>, <code>DW_USERNAME</code>, dan <code>DW_PASSWORD</code> pada berkas <code>.env</code>.</p>
    </div>
@else
    <div class="panel">
        <form method="GET" action="{{ route('admin.dashboard-dw') }}" class="dw-filter" id="formFilter">
            <input type="hidden" name="dw" value="{{ $tab }}">
            <div class="field">
                <label for="fTahun">Tahun</label>
                <select name="tahun" id="fTahun" onchange="document.getElementById('fBulan') && (document.getElementById('fBulan').value=''); this.form.submit();">
                    <option value="">Semua tahun</option>
                    @foreach($tahunOpsi as $t)<option value="{{ $t }}" @selected($filter['tahun'] === (int) $t)>{{ $t }}</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label for="fBulan">Bulan</label>
                <select name="bulan" id="fBulan" onchange="this.form.submit()" @disabled($filter['tahun'] === null)>
                    <option value="">Semua bulan</option>
                    @foreach($bulanOpsi as $b)<option value="{{ $b['id'] }}" @selected($filter['bulan'] === $b['id'])>{{ $b['nama'] }}</option>@endforeach
                </select>
            </div>
            <div class="field">
                <label for="fAhli">Keahlian</label>
                <select name="keahlian" id="fAhli" onchange="this.form.submit()">
                    <option value="">Semua keahlian</option>
                    @foreach($ahliOpsi as $a)<option value="{{ $a->id }}" @selected($filter['keahlian'] === (int) $a->id)>{{ $a->nama }}</option>@endforeach
                </select>
            </div>
            @if($cfg['extra'])
                <div class="field">
                    <label for="fExtra">{{ $cfg['extra']['label'] }}</label>
                    <select name="extra" id="fExtra" onchange="this.form.submit()">
                        <option value="">Semua</option>
                        @foreach($extraOpsi as $x)<option value="{{ $x->id }}" @selected($filter['extra'] === (int) $x->id)>{{ $x->nama }}</option>@endforeach
                    </select>
                </div>
            @endif
            @if(!empty($cfg['wilayah']))
                <div class="field">
                    <label for="fKec">Kecamatan</label>
                    <select name="kec" id="fKec" onchange="document.getElementById('fKel') && (document.getElementById('fKel').value=''); this.form.submit();">
                        <option value="">Semua kecamatan</option>
                        @foreach($kecOpsi as $k)<option value="{{ $k }}" @selected($filter['kec'] === $k)>{{ $k }}</option>@endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="fKel">Kelurahan</label>
                    <select name="kel" id="fKel" onchange="this.form.submit()" @disabled($filter['kec'] === null)>
                        <option value="">Semua kelurahan</option>
                        @foreach($kelOpsi as $k)<option value="{{ $k }}" @selected($filter['kel'] === $k)>{{ $k }}</option>@endforeach
                    </select>
                </div>
            @endif
            @if($adaFilter)
                <div class="btns"><a href="{{ route('admin.dashboard-dw', ['dw' => $tab]) }}" class="btn btn-ghost">Atur ulang</a></div>
            @endif
        </form>
        <div class="olap-note">
            Slice: pilih satu nilai pada satu dimensi. Dice: pilih beberapa dimensi sekaligus. Drill-down: klik batang pada grafik waktu untuk turun dari tahun ke bulan ke tanggal. Roll-up: klik tingkat di jalur di bawah untuk naik lagi.
        </div>
    </div>

    <div class="panel" style="padding:.9rem 1.5rem">
        <div class="crumbs">
            <span class="muted">Tingkat waktu:</span>
            @foreach($jalur as $i => [$nama, $url])
                @if($i > 0)<span class="sep">&rsaquo;</span>@endif
                @if($url)<a href="{{ $url }}">{{ $nama }}</a>@else<span class="now">{{ $nama }}</span>@endif
            @endforeach
        </div>
        @if(!empty($cfg['wilayah']))
            <div class="crumbs" style="margin-top:.5rem">
                <span class="muted">Tingkat wilayah:</span>
                @foreach($jalurWilayah as $i => [$nama, $url])
                    @if($i > 0)<span class="sep">&rsaquo;</span>@endif
                    @if($url)<a href="{{ $url }}">{{ $nama }}</a>@else<span class="now">{{ $nama }}</span>@endif
                @endforeach
            </div>
        @endif
    </div>

    @if(session('success'))
       <p style="color:green;font-weight:bold">{{ session('success') }}</p>
    @endif
    @if(!empty($insight))
    <div class="dw-kpi" style="margin-bottom:1rem">
       <div class="lbl">Insight</div>
    @foreach($insight as $i)<p>{{ $i }}</p>@endforeach
    </div>
    @endif
    <form method="POST" action="{{ route('admin.dashboard-dw.refresh') }}" style="margin-bottom:1rem">
        @csrf
        <button type="submit" class="dw-kpi" style="cursor:pointer">Perbarui DW</button>
    </form>
    <div class="dw-kpis">
        @foreach($cfg['ukuran'] as $kolom => [$label, , $tipe])
            <div class="dw-kpi">
                <div class="lbl">{{ $label }}</div>
                <div class="val">{{ $format($kpi->$kolom ?? null, $tipe) }}</div>
            </div>
        @endforeach
    </div>

    @if($seri->isEmpty())
        <div class="panel"><p class="empty-row">Tidak ada data pada irisan yang dipilih.</p></div>
    @else
        @php
            $levelNama = ['tahun' => 'tahun', 'bulan' => 'bulan', 'hari' => 'tanggal'][$level];
            $utamaLabel = $judulUkuran($cfg, $cfg['utama']);
        @endphp
        <div class="dw-grid">
            <div class="panel">
                <h3>{{ $utamaLabel }} per {{ $levelNama }}</h3>
                <p class="sub">@if($level !== 'hari')Klik sebuah batang untuk drill-down ke tingkat berikutnya.@else Tingkat paling rinci (tanggal).@endif</p>
                <div class="chart-box"><canvas id="cWaktu" aria-label="Grafik {{ $utamaLabel }} per {{ $levelNama }}" role="img"></canvas></div>
            </div>
            <div class="panel">
                <h3>{{ $utamaLabel }} per keahlian</h3>
                <p class="sub">@if($perArah)Dipisah menurut arah penilaian.@else Diurutkan dari yang terbesar.@endif</p>
                <div class="chart-box tall"><canvas id="cAhli" aria-label="Grafik {{ $utamaLabel }} per keahlian" role="img"></canvas></div>
            </div>
            @if($cfg['extra'] || !empty($cfg['wilayah']))
                @php $labelExtra = !empty($cfg['wilayah']) ? $tingkatWilayah : strtolower($cfg['extra']['label']); @endphp
                <div class="panel">
                    <h3>{{ $utamaLabel }} menurut {{ $labelExtra }}</h3>
                    <p class="sub">
                        @if($tab !== 'lowongan') Porsi jumlah rating per arah.
                        @elseif(!$tingkatWilayah) Sepuluh lokasi teratas.
                        @elseif($tingkatWilayah === 'alamat') Lima belas alamat teratas.
                        @else Lima belas teratas. Klik wilayah yang sudah dipetakan untuk melihat rinciannya.
                        @endif
                    </p>
                    <div class="chart-box"><canvas id="cExtra" aria-label="Grafik menurut {{ $labelExtra }}" role="img"></canvas></div>
                </div>
            @endif
        </div>

        <div class="panel">
            <h3 style="font-family:'Manrope',sans-serif;font-size:1rem;margin-bottom:.8rem">Rincian per keahlian</h3>
            <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Keahlian</th>
                            @if($perArah)<th>Arah penilaian</th>@endif
                            @foreach($cfg['ukuran'] as [$label])<th class="num">{{ $label }}</th>@endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($ahli as $r)
                            <tr>
                                <td>{{ $r->nama }}</td>
                                @if($perArah)<td>{{ $r->arah }}</td>@endif
                                @foreach($cfg['ukuran'] as $kolom => [, , $tipe])<td class="num">{{ $format($r->$kolom, $tipe) }}</td>@endforeach
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td>Total irisan</td>
                            @if($perArah)<td></td>@endif
                            @foreach($cfg['ukuran'] as $kolom => [, , $tipe])<td class="num">{{ $format($kpi->$kolom ?? null, $tipe) }}</td>@endforeach
                        </tr>
                    </tfoot>
                </table>
            </div>
            <p class="olap-note">Sumber: tabel fakta <strong>{{ $sumber }}</strong> pada database dw_bursa_kerja, digabung dengan dimensi waktu dan keahlian.</p>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
        <script>
            (function () {
                var tipe = @json($cfg['ukuran'][$cfg['utama']][2]);
                var utama = @json($cfg['utama']);
                var utamaLabel = @json($utamaLabel);
                var seri = @json($seri);
                var ahli = @json($ahli);
                var extra = @json($extra);
                var drill = @json($drill);
                var drillWilayah = @json($drillWilayah ?? []);
                var perArah = @json($perArah);
                var tab = @json($tab);
                var biru = '#3D91C7', oranye = '#FF8A5B', abu = '#718096';

                function fmt(v) {
                    v = Number(v);
                    if (tipe === 'rp') return 'Rp' + v.toLocaleString('id-ID');
                    if (tipe === 'dec') return v.toLocaleString('id-ID', {minimumFractionDigits: 2, maximumFractionDigits: 2});
                    return v.toLocaleString('id-ID');
                }
                function ringkas(v) {
                    if (tipe === 'rp') return v >= 1e6 ? (v / 1e6).toLocaleString('id-ID') + ' jt' : v.toLocaleString('id-ID');
                    return v;
                }
                var skala = function (horizontal) {
                    var nilai = {beginAtZero: true, ticks: {callback: ringkas, precision: 0}, grid: {color: '#EEF2F7'}};
                    if (tipe === 'dec') { nilai.ticks.precision = 1; }
                    if (tipe === 'dec') { nilai.min = 0; nilai.max = 5; }
                    var kategori = {grid: {display: false}};
                    return horizontal ? {x: nilai, y: kategori} : {x: kategori, y: nilai};
                };
                var tooltip = {callbacks: {label: function (c) { return ' ' + c.dataset.label + ': ' + fmt(c.parsed[c.chart.options.indexAxis === 'y' ? 'x' : 'y']); }}};

                // 1. Seri waktu (drill-down dengan klik)
                var elWaktu = document.getElementById('cWaktu');
                new Chart(elWaktu, {
                    type: tab === 'rating' ? 'line' : 'bar',
                    data: {
                        labels: seri.map(function (s) { return s.label; }),
                        datasets: [{
                            label: utamaLabel,
                            data: seri.map(function (s) { return Number(s[utama]); }),
                            backgroundColor: biru, borderColor: biru, borderRadius: 6, tension: 0, pointRadius: 5
                        }]
                    },
                    options: {
                        maintainAspectRatio: false,
                        scales: skala(false),
                        plugins: {legend: {display: false}, tooltip: tooltip},
                        onHover: function (e, el) { elWaktu.style.cursor = el.length && drill[el[0].index] ? 'pointer' : 'default'; },
                        onClick: function (e, el) { if (el.length && drill[el[0].index]) { window.location.href = drill[el[0].index]; } }
                    }
                });

                // 2. Per keahlian
                var nama = Array.from(new Set(ahli.map(function (r) { return r.nama; })));
                var dsAhli;
                if (perArah) {
                    var arahList = Array.from(new Set(ahli.map(function (r) { return r.arah; })));
                    var warna = [biru, oranye];
                    dsAhli = arahList.map(function (a, i) {
                        return {label: a, backgroundColor: warna[i % 2], borderRadius: 4,
                            data: nama.map(function (n) {
                                var r = ahli.find(function (x) { return x.nama === n && x.arah === a; });
                                return r ? Number(r[utama]) : null;
                            })};
                    });
                } else {
                    dsAhli = [{label: utamaLabel, backgroundColor: oranye, borderRadius: 4,
                        data: nama.map(function (n) { return Number(ahli.find(function (x) { return x.nama === n; })[utama]); })}];
                }
                new Chart(document.getElementById('cAhli'), {
                    type: 'bar',
                    data: {labels: nama, datasets: dsAhli},
                    options: {indexAxis: 'y', maintainAspectRatio: false, scales: skala(true),
                        plugins: {legend: {display: perArah, position: 'bottom'}, tooltip: tooltip}}
                });

                // 3. Dimensi tambahan
                var elExtra = document.getElementById('cExtra');
                if (elExtra) {
                    if (tab === 'rating') {
                        var jumlah = extra.map(function (e) { return Number(e.jumlah_rating); });
                        new Chart(elExtra, {
                            type: 'doughnut',
                            data: {labels: extra.map(function (e) { return e.nama; }),
                                datasets: [{data: jumlah, backgroundColor: [biru, oranye]}]},
                            options: {maintainAspectRatio: false, plugins: {legend: {position: 'bottom'},
                                tooltip: {callbacks: {label: function (c) { return ' ' + c.label + ': ' + c.parsed.toLocaleString('id-ID') + ' rating'; }}}}}
                        });
                    } else {
                        new Chart(elExtra, {
                            type: 'bar',
                            data: {labels: extra.map(function (e) { return e.nama; }),
                                datasets: [{label: utamaLabel, data: extra.map(function (e) { return Number(e[utama]); }), backgroundColor: biru, borderRadius: 4}]},
                            options: {indexAxis: 'y', maintainAspectRatio: false, scales: skala(true),
                                plugins: {legend: {display: false}, tooltip: tooltip},
                                onHover: function (e, el) { elExtra.style.cursor = el.length && drillWilayah[el[0].index] ? 'pointer' : 'default'; },
                                onClick: function (e, el) { if (el.length && drillWilayah[el[0].index]) { window.location.href = drillWilayah[el[0].index]; } }}
                        });
                    }
                }
            })();
        </script>
    @endif
@endif
@endsection
