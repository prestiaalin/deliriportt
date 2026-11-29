<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Laporan Data Logbook</title>
<style>
    @page { margin: 30pt 40pt 60pt 40pt; }
    * { box-sizing: border-box; }
    body { font-family: Helvetica, Arial, sans-serif; font-size: 9pt; color: #1F2937; line-height: 1.4; margin: 0; }
    .serif { font-family: "Times New Roman", times, serif; }

    /* ---------- Kop surat ---------- */
    .kop { width: 100%; border-collapse: collapse; }
    .kop td { border: none; vertical-align: middle; padding: 0 5pt 6pt; }
    .kop .logo-cell { width: 130pt; }
    .kop .logo { width: 100pt; max-height: 52pt; }
    .kop .spacer { width: 130pt; }
    .kop .teks { text-align: center; font-family: "Times New Roman", times, serif; }
    .kop .company { font-size: 10.5pt; font-weight: bold; margin: 0; letter-spacing: .4pt; }
    .kop .unit { font-size: 11.5pt; font-weight: bold; margin: 0; }
    .kop .bandara { font-size: 12pt; font-weight: bold; margin: 0; }
    .kop .sistem { font-size: 8.5pt; margin: 1pt 0 0; color: #475569; letter-spacing: .3pt; }
    .garis-tebal { border-top: 3pt solid #17365D; }
    .garis-emas { border-top: 1.2pt solid #C9A14A; margin-top: 2pt; }

    /* ---------- Judul ---------- */
    .judul { text-align: center; font-family: "Times New Roman", times, serif; font-size: 15pt; font-weight: bold; letter-spacing: .6pt; color: #17365D; margin: 11pt 0 1pt; text-transform: uppercase; }
    .nomor { text-align: center; font-size: 8.5pt; color: #475569; margin: 0 0 8pt; }
    .nomor b { color: #17365D; }

    /* ---------- Identitas ---------- */
    .box { width: 100%; border-collapse: collapse; border: .6pt solid #D3DDEA; background: #F6F9FC; margin-bottom: 8pt; }
    .box td { border: none; padding: 2.2pt 8pt; font-size: 8.8pt; vertical-align: top; }
    .box .k { width: 82pt; color: #64748B; }
    .box .t { width: 8pt; color: #64748B; }
    .box .v { font-weight: bold; color: #1F2937; }
    .box .sp { width: 24pt; }

    /* ---------- Kartu ringkasan ---------- */
    .cards { width: 100%; border-collapse: separate; border-spacing: 5pt 0; margin: 0 -5pt 6pt; table-layout: fixed; }
    .cards td { background: #F6F9FC; border: .6pt solid #D3DDEA; padding: 5pt 4pt 4pt; text-align: center; }
    .cards .n { font-size: 17pt; font-weight: bold; line-height: 1.1; }
    .cards .l { font-size: 7.5pt; color: #64748B; text-transform: uppercase; letter-spacing: .5pt; margin-top: 1pt; }
    .c-total  { border-top: 3pt solid #17365D !important; } .c-total .n  { color: #17365D; }
    .c-selesai{ border-top: 3pt solid #2E9D6A !important; } .c-selesai .n{ color: #2E9D6A; }
    .c-proses { border-top: 3pt solid #2F80C9 !important; } .c-proses .n { color: #2F80C9; }
    .c-pending{ border-top: 3pt solid #C9A14A !important; } .c-pending .n{ color: #A47F33; }
    .c-petugas{ border-top: 3pt solid #64748B !important; } .c-petugas .n{ color: #475569; }

    /* ---------- Bar penyelesaian ---------- */
    .pb { width: 100%; border-collapse: collapse; margin-bottom: 9pt; }
    .pb td { border: none; padding: 0; vertical-align: middle; }
    .pb .lbl { width: 130pt; font-size: 8.3pt; color: #475569; }
    .pb .pct { width: 40pt; text-align: right; font-size: 9pt; font-weight: bold; color: #2E9D6A; }
    .bar { width: 100%; border-collapse: collapse; }
    .bar td { height: 7pt; padding: 0; border: none; }
    .bar .on { background: #2E9D6A; }
    .bar .off { background: #DDE5EF; }

    /* ---------- Judul bagian ---------- */
    .bagian { font-size: 10pt; font-weight: bold; color: #17365D; margin: 0 0 4pt; padding-left: 6pt; border-left: 3pt solid #C9A14A; line-height: 1.2; }

    /* ---------- Rekap per petugas ---------- */
    table.rekap { width: 100%; border-collapse: collapse; margin-bottom: 10pt; table-layout: fixed; }
    table.rekap th { background: #E8EDF4; color: #17365D; border: .6pt solid #B9C7DA; padding: 4pt 4pt; font-size: 8.3pt; text-align: center; }
    table.rekap td { border: .6pt solid #C9D4E3; padding: 3.5pt 5pt; font-size: 8.8pt; text-align: center; }
    table.rekap td.nm { text-align: left; font-weight: bold; }

    /* ---------- Tabel data per petugas ---------- */
    table.data { width: 100%; border-collapse: collapse; table-layout: fixed; margin-bottom: 10pt; }
    table.data thead { display: table-header-group; }
    table.data tr { page-break-inside: avoid; }
    table.data th.grup { background: #17365D; color: #FFFFFF; text-align: left; font-size: 9.5pt; padding: 5pt 8pt; border: .6pt solid #17365D; }
    table.data th.grup .sub { font-weight: normal; font-size: 8pt; color: #C9D8EC; }
    table.data th.grup-r { background: #17365D; color: #DCE7F5; text-align: right; font-size: 8pt; font-weight: normal; padding: 5pt 8pt; border: .6pt solid #17365D; }
    table.data th.kol { background: #E8EDF4; color: #17365D; border: .6pt solid #B9C7DA; padding: 4.5pt 4pt; text-align: center; vertical-align: middle; font-size: 8.3pt; font-weight: bold; }
    table.data td { border: .6pt solid #C9D4E3; padding: 4.5pt 5pt; vertical-align: middle; font-size: 8.8pt; word-wrap: break-word; }
    table.data tbody tr:nth-child(even) td { background: #F7F9FC; }
    table.data td.foto { text-align: center; line-height: 1; padding: 3pt; }
    .foto img { margin: 1pt 2pt; border: .6pt solid #94A3B8; vertical-align: top; }
    .center { text-align: center; }
    .bold { font-weight: bold; }
    .id { font-weight: bold; color: #17365D; }
    .muted { font-style: italic; color: #64748B; font-size: 8pt; }

    /* ---------- Status ---------- */
    .chip { display: inline-block; padding: 2pt 7pt; border-radius: 8pt; font-size: 7.8pt; font-weight: bold; }
    .st-selesai { background: #E3F5EC; color: #1F7A50; }
    .st-proses  { background: #E4F1FC; color: #1F65A8; }
    .st-pending { background: #FFF4DC; color: #93670F; }
    .st-lain    { background: #EEF1F5; color: #4B5B70; }

    /* ---------- Penutup & tanda tangan (selalu satu kesatuan) ---------- */
    .akhir { page-break-inside: avoid; margin-top: 6pt; }
    .penutup { margin: 0; font-size: 9pt; text-align: justify; color: #374151; }
    .ttd { margin-top: 8pt; width: 100%; border-collapse: collapse; }
    .ttd td { border: none; vertical-align: top; font-size: 9.5pt; }
    .ttd .kiri { width: 62%; }
    .ttd .kanan { width: 38%; text-align: center; font-family: "Times New Roman", times, serif; }
    .ttd .jabatan { font-weight: bold; }
    .ttd .ruang { height: 38pt; }
    .ttd .nama { font-weight: bold; text-decoration: underline; }
</style>
</head>
<body>

@php
    $awal = \App\Support\Tanggal::indo($filter['tanggal_awal']);
    $akhir = \App\Support\Tanggal::indo($filter['tanggal_akhir']);
    $nomor = 'LAP/LB/'.now()->format('Y/m').'/'.now()->format('dHi');
    $total = (int) $ringkasan['total'];
    $pct = $total > 0 ? (int) round($ringkasan['selesai'] / $total * 100) : 0;
    $grup = $logs->groupBy('petugas')->sortKeys(SORT_NATURAL | SORT_FLAG_CASE);
    $kolom = $filter['foto'] ? 7 : 6;
    $hitung = function ($items) {
        $c = ['selesai' => 0, 'proses' => 0, 'pending' => 0];
        foreach ($items as $it) {
            $k = \App\Support\LogbookStatus::key($it->status);
            if (isset($c[$k])) { $c[$k]++; }
        }
        return $c;
    };
@endphp

{{-- ============ KOP SURAT ============ --}}
<table class="kop">
    <tr>
        <td class="logo-cell">
            @if ($logo)
                <img class="logo" src="{{ $logo }}" alt="Logo">
            @else
                <span style="font-size:8pt;color:#64748B;">LOGO INSTANSI</span>
            @endif
        </td>
        <td class="teks">
            <p class="company">{{ $instansi['nama'] }}</p>
            <p class="unit">{{ $instansi['unit'] }}</p>
            <p class="bandara">{{ $instansi['bandara'] }}</p>
            <p class="sistem">{{ $instansi['sistem'] }}</p>
        </td>
        <td class="spacer"></td>
    </tr>
</table>
<div class="garis-tebal"></div>
<div class="garis-emas"></div>

{{-- ============ JUDUL ============ --}}
<div class="judul">Laporan Data Logbook Kegiatan</div>
<div class="nomor">Nomor: <b>{{ $nomor }}</b> &nbsp;&middot;&nbsp; Periode: <b>{{ $awal }} s.d. {{ $akhir }}</b></div>

{{-- ============ IDENTITAS ============ --}}
<table class="box">
    <tr>
        <td class="k">Petugas</td><td class="t">:</td><td class="v">{{ $filter['petugas'] ?: 'Semua Petugas' }}</td>
        <td class="sp"></td>
        <td class="k">Tanggal Cetak</td><td class="t">:</td><td class="v">{{ $tanggalCetak }}</td>
    </tr>
    <tr>
        <td class="k">Status Kegiatan</td><td class="t">:</td><td class="v">{{ $filter['status'] ? \App\Support\LogbookStatus::label($filter['status']) : 'Semua Status' }}</td>
        <td class="sp"></td>
        <td class="k">Dicetak Oleh</td><td class="t">:</td><td class="v">{{ $pencetak->nama }} ({{ $pencetak->role_label }})</td>
    </tr>
</table>

{{-- ============ RINGKASAN ============ --}}
<table class="cards">
    <tr>
        <td class="c-total"><div class="n">{{ $ringkasan['total'] }}</div><div class="l">Total Kegiatan</div></td>
        <td class="c-selesai"><div class="n">{{ $ringkasan['selesai'] }}</div><div class="l">Selesai</div></td>
        <td class="c-proses"><div class="n">{{ $ringkasan['proses'] }}</div><div class="l">Proses</div></td>
        <td class="c-pending"><div class="n">{{ $ringkasan['pending'] }}</div><div class="l">Pending</div></td>
        <td class="c-petugas"><div class="n">{{ $ringkasan['petugas'] }}</div><div class="l">Petugas Terlibat</div></td>
    </tr>
</table>

<table class="pb">
    <tr>
        <td class="lbl">Tingkat penyelesaian</td>
        <td>
            <table class="bar"><tr>
                @if ($pct >= 100)
                    <td class="on"></td>
                @elseif ($pct <= 0)
                    <td class="off"></td>
                @else
                    <td class="on" style="width: {{ $pct }}%"></td><td class="off"></td>
                @endif
            </tr></table>
        </td>
        <td class="pct">{{ $pct }}%</td>
    </tr>
</table>

{{-- ============ REKAP PER PETUGAS (hanya bila lebih dari satu petugas) ============ --}}
@if ($grup->count() > 1)
    <div class="bagian">Rekap Per Petugas</div>
    <table class="rekap" style="margin-top:4pt;">
        <thead>
        <tr>
            <th style="width:5%">No</th>
            <th style="width:33%">Nama Petugas</th>
            <th style="width:12%">Total</th>
            <th style="width:12%">Selesai</th>
            <th style="width:12%">Proses</th>
            <th style="width:12%">Pending</th>
            <th style="width:14%">Penyelesaian</th>
        </tr>
        </thead>
        <tbody>
        @foreach ($grup as $namaPetugas => $items)
            @php($c = $hitung($items))
            <tr>
                <td>{{ $loop->iteration }}</td>
                <td class="nm">{{ $namaPetugas ?: '-' }}</td>
                <td class="bold">{{ $items->count() }}</td>
                <td>{{ $c['selesai'] }}</td>
                <td>{{ $c['proses'] }}</td>
                <td>{{ $c['pending'] }}</td>
                <td class="bold">{{ $items->count() > 0 ? round($c['selesai'] / $items->count() * 100) : 0 }}%</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endif

{{-- ============ RINCIAN KEGIATAN PER PETUGAS ============ --}}
<div class="bagian" style="margin-bottom:5pt;">Rincian Kegiatan</div>

@forelse ($grup as $namaPetugas => $items)
    @php($c = $hitung($items))
    <table class="data">
        <thead>
        <tr>
            <th class="grup" colspan="{{ $kolom - 2 }}">
                Petugas: {{ $namaPetugas ?: '-' }} &nbsp;<span class="sub">&middot; {{ $items->count() }} kegiatan</span>
            </th>
            <th class="grup-r" colspan="2">Selesai {{ $c['selesai'] }} &middot; Proses {{ $c['proses'] }} &middot; Pending {{ $c['pending'] }}</th>
        </tr>
        <tr>
            <th class="kol" style="width:5%">No</th>
            <th class="kol" style="width:12%">ID Logbook</th>
            <th class="kol" style="width:13%">Tanggal</th>
            <th class="kol" style="width:{{ $filter['foto'] ? '31%' : '46%' }}">Aktivitas</th>
            <th class="kol" style="width:12%">Lokasi</th>
            <th class="kol" style="width:9%">Status</th>
            @if ($filter['foto'])<th class="kol" style="width:18%">Dokumentasi</th>@endif
        </tr>
        </thead>
        <tbody>
        @foreach ($items as $i => $l)
            @php($sk = \App\Support\LogbookStatus::key($l->status))
            <tr>
                <td class="center">{{ $i + 1 }}</td>
                <td class="center id">{{ $l->kode }}</td>
                <td class="center">{{ \App\Support\Tanggal::indo($l->tanggal) }}</td>
                <td>{!! nl2br(e($l->aktivitas)) !!}</td>
                <td class="center">{{ $l->lokasi }}</td>
                <td class="center"><span class="chip {{ in_array($sk, ['selesai', 'proses', 'pending'], true) ? 'st-'.$sk : 'st-lain' }}">{{ \App\Support\LogbookStatus::label($l->status) }}</span></td>
                @if ($filter['foto'])
                    <td class="foto">
                        @forelse ($fotoPerLog[$l->id_logbook] ?? [] as $f)
                            <img src="{{ $f['src'] }}" style="width:{{ $f['w'] }}pt;height:{{ $f['h'] }}pt;" alt="Dokumentasi">
                        @empty
                            <span class="muted">Tidak ada foto</span>
                        @endforelse
                        @if ($l->dokumentasi->count() > 4)
                            <div class="muted">+{{ $l->dokumentasi->count() - 4 }} foto lainnya</div>
                        @endif
                    </td>
                @endif
            </tr>
        @endforeach
        </tbody>
    </table>
@empty
    <table class="data">
        <tbody>
        <tr><td class="center" style="padding:10pt;">Tidak ada data logbook pada periode ini.</td></tr>
        </tbody>
    </table>
@endforelse

{{-- ============ PENUTUP & TANDA TANGAN ============ --}}
<div class="akhir">
    <p class="penutup">Demikian laporan data logbook kegiatan ini dibuat berdasarkan catatan yang tersimpan pada {{ ucwords(strtolower($instansi['sistem'])) }}, untuk dapat dipergunakan sebagaimana mestinya.</p>

    <table class="ttd">
        <tr>
            <td class="kiri"></td>
            <td class="kanan">
                {{ $instansi['kota'] }}, {{ \App\Support\Tanggal::indo(now()) }}<br>
                <span class="jabatan">Supervisor {{ ucwords(strtolower($instansi['unit'])) }}</span>
                <div class="ruang"></div>
                <span class="nama">{{ $pencetak->nama }}</span>
            </td>
        </tr>
    </table>
</div>

</body>
</html>
