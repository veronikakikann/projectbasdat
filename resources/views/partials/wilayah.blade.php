{{--
  Dropdown bertingkat Kecamatan -> Kelurahan (Kota Surabaya).
  Variabel:
    $kecamatanId, $kelurahanId : nilai awal (old() tetap diprioritaskan)
    $gaya                      : 'form' (default), 'register', atau 'admin'
    $wajib                     : true (default) -> atribut required
--}}
@php
    $gaya = $gaya ?? 'form';
    $wajib = $wajib ?? true;
    $pohonWilayah = \App\Support\Wilayah::pohon();
    $kecAwal = old('id_kecamatan', $kecamatanId ?? '');
    $kelAwal = old('id_kelurahan', $kelurahanId ?? '');
    $uid = 'wil' . substr(md5(uniqid('', true)), 0, 6);

    $kelasGrup = $gaya === 'admin' ? 'field' : 'form-group';
    $kelasLabel = $gaya === 'form' ? 'form-label' : '';
    $kelasInput = $gaya === 'form' ? 'form-control' : '';
@endphp

<div class="{{ $kelasGrup }}">
    <label class="{{ $kelasLabel }}" for="{{ $uid }}-kec">Kecamatan</label>
    <select id="{{ $uid }}-kec" name="id_kecamatan"
            class="{{ $kelasInput }} @error('id_kecamatan') is-invalid @enderror" {{ $wajib ? 'required' : '' }}>
        <option value="">Pilih kecamatan</option>
        @foreach ($pohonWilayah as $kec)
            <option value="{{ $kec['id'] }}" {{ (string) $kecAwal === (string) $kec['id'] ? 'selected' : '' }}>{{ $kec['nama'] }}</option>
        @endforeach
    </select>
    @error('id_kecamatan') <p style="color:#dc3545;font-size:13px;margin:4px 0 0;">{{ $message }}</p> @enderror
</div>

<div class="{{ $kelasGrup }}">
    <label class="{{ $kelasLabel }}" for="{{ $uid }}-kel">Kelurahan</label>
    <select id="{{ $uid }}-kel" name="id_kelurahan"
            class="{{ $kelasInput }} @error('id_kelurahan') is-invalid @enderror" {{ $wajib ? 'required' : '' }}>
        <option value="">Pilih kecamatan dulu</option>
    </select>
    @error('id_kelurahan') <p style="color:#dc3545;font-size:13px;margin:4px 0 0;">{{ $message }}</p> @enderror
</div>

<script>
    (function () {
        var pohon = @json($pohonWilayah);
        var kec = document.getElementById(@json($uid . '-kec'));
        var kel = document.getElementById(@json($uid . '-kel'));
        var kelAwal = @json((string) $kelAwal);

        function isiKelurahan(idKec, pilih) {
            kel.innerHTML = '';
            var awal = document.createElement('option');
            awal.value = '';
            var cari = pohon.filter(function (k) { return String(k.id) === String(idKec); })[0];
            awal.textContent = cari ? 'Pilih kelurahan' : 'Pilih kecamatan dulu';
            kel.appendChild(awal);
            if (!cari) { return; }
            cari.kelurahan.forEach(function (l) {
                var o = document.createElement('option');
                o.value = l.id;
                o.textContent = l.nama;
                if (String(l.id) === String(pilih)) { o.selected = true; }
                kel.appendChild(o);
            });
        }

        kec.addEventListener('change', function () { isiKelurahan(kec.value, ''); });
        isiKelurahan(kec.value, kelAwal);
    })();
</script>
