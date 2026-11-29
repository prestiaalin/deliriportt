<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pratinjau Laporan · AeroTrack</title>
    <link rel="icon" href="{{ asset('assets/logo-bandara.jpeg') }}">
    @include('partials.head-assets')
    <style>
        html, body { height: 100%; margin: 0; }
        body { display: flex; flex-direction: column; background: #e9edf3; }
        .pv-bar {
            display: flex; align-items: center; gap: .75rem; flex-wrap: wrap;
            padding: .7rem 1.1rem; background: #fff; border-bottom: 1px solid var(--dp-border);
            box-shadow: 0 1px 3px rgba(15,47,87,.06);
        }
        .pv-title { margin-right: auto; min-width: 0; }
        .pv-title strong { display: block; font-size: 1rem; color: var(--dp-navy-900); }
        .pv-title span { display: block; font-size: .78rem; color: var(--dp-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .pv-actions { display: flex; gap: .5rem; }
        .pv-frame { flex: 1 1 auto; width: 100%; border: 0; background: #e9edf3; }
        @media (max-width: 575.98px) {
            .pv-bar { padding: .6rem .75rem; }
            .pv-title span { max-width: 62vw; }
        }
    </style>
</head>
<body>
    <header class="pv-bar">
        <a href="{{ $kembali }}" class="btn btn-light" title="Kembali ke laporan"><i class="bi bi-arrow-left"></i><span class="d-none d-md-inline ms-1">Kembali</span></a>
        <div class="pv-title">
            <strong>Pratinjau Laporan Logbook</strong>
            <span>Periode: {{ $periode }}</span>
        </div>
        <div class="pv-actions">
            <a href="{{ $unduh }}" class="btn btn-gold" title="Unduh PDF"><i class="bi bi-download"></i><span class="d-none d-sm-inline ms-1">Unduh PDF</span></a>
            <button type="button" id="btnCetak" class="btn btn-primary" title="Cetak"><i class="bi bi-printer"></i><span class="d-none d-sm-inline ms-1">Cetak</span></button>
        </div>
    </header>

    <iframe id="pdfFrame" class="pv-frame" src="{{ $src }}" title="Pratinjau laporan PDF"></iframe>

<script>
document.getElementById('btnCetak').addEventListener('click', function () {
    var frame = document.getElementById('pdfFrame');
    try {
        frame.contentWindow.focus();
        frame.contentWindow.print();
    } catch (e) {
        window.open(frame.src, '_blank');
    }
});
</script>
</body>
</html>
