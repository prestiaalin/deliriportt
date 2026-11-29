<?php
session_start();
require_once "koneksi.php";

if (!isset($_SESSION['id_user'], $_SESSION['role'])) die("Akses ditolak. Silakan login terlebih dahulu.");
if (strtolower(trim($_SESSION['role'])) !== 'supervisor') die("Akses ditolak. Halaman ini hanya untuk Supervisor.");

$nama_supervisor = $_SESSION['nama'] ?? 'Supervisor';

// Letakkan logo resmi dalam folder assets dengan nama logo-bandara.png.
// Jika nama/lokasi file berbeda, sesuaikan path ini.
$logo_path = __DIR__ . '/assets/logo-bandara.jpeg';
require_once __DIR__ . '/vendor/autoload.php';

$jenis_laporan = strtolower(trim($_GET['jenis_laporan'] ?? 'bulanan'));
if (!in_array($jenis_laporan, ['bulanan','tahunan'], true)) $jenis_laporan = 'bulanan';
$bulan = (int)($_GET['bulan'] ?? date('n'));
$tahun = (int)($_GET['tahun'] ?? date('Y'));
if ($bulan < 1 || $bulan > 12) $bulan = (int)date('n');
if ($tahun < 2000 || $tahun > 2100) $tahun = (int)date('Y');
$petugas = trim($_GET['petugas'] ?? '');
$status = trim($_GET['status'] ?? '');

$nama_bulan = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];

if ($jenis_laporan === 'bulanan') {
    $awal = sprintf('%04d-%02d-01',$tahun,$bulan);
    $akhir = date('Y-m-d',strtotime($awal.' +1 month'));
    $periode = $nama_bulan[$bulan].' '.$tahun;
} else {
    $awal = sprintf('%04d-01-01',$tahun);
    $akhir = sprintf('%04d-01-01',$tahun+1);
    $periode = 'Tahun '.$tahun;
}

$sql = "SELECT id_logbook,tanggal,aktivitas,lokasi,petugas,status FROM logbook WHERE tanggal >= :awal AND tanggal < :akhir";
$params = [':awal'=>$awal,':akhir'=>$akhir];
if ($petugas !== '') { $sql .= " AND petugas = :petugas"; $params[':petugas']=$petugas; }
if ($status !== '') { $sql .= " AND LOWER(status) = LOWER(:status)"; $params[':status']=$status; }
$sql .= " ORDER BY tanggal ASC,id_logbook ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll(PDO::FETCH_ASSOC);

$rekap = [];
foreach ($nama_bulan as $n=>$nama) $rekap[$n]=['nama'=>$nama,'total'=>0,'selesai'=>0,'proses'=>0,'pending'=>0];
foreach ($data as $r) {
    $m=(int)date('n',strtotime($r['tanggal']));
    $s=strtolower(trim($r['status']));
    if ($s === 'tertunda') $s = 'pending';   // status "tertunda" dihitung pada kolom Pending
    $rekap[$m]['total']++;
    if (isset($rekap[$m][$s])) $rekap[$m][$s]++;
}

function tglID($tanggal) {
    if (!$tanggal) return '-';
    $b=[1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];
    $t=strtotime($tanggal);
    return $t===false ? $tanggal : date('d',$t).' '.$b[(int)date('n',$t)].' '.date('Y',$t);
}
function kodeLB($id,$tanggal) {
    $t=strtotime($tanggal);
    return 'LB-'.($t===false?date('Y'):date('Y',$t)).'-'.str_pad($id,4,'0',STR_PAD_LEFT);
}
function fotoBase64($path) {
    if (!is_file($path)) return null;
    $info=@getimagesize($path);
    if (!$info || !in_array($info['mime'],['image/jpeg','image/png'],true)) return null;
    $bin=@file_get_contents($path);
    return $bin===false ? null : 'data:'.$info['mime'].';base64,'.base64_encode($bin);
}
function fotoLogbook($pdo,$id) {
    $q=$pdo->prepare("SELECT nama_file FROM dokumentasi WHERE id_logbook=? ORDER BY id_dokumentasi ASC");
    $q->execute([$id]);
    return $q->fetchAll(PDO::FETCH_ASSOC);
}
function fotoTabelLogbook($pdo,$id) {
    $fotos = fotoLogbook($pdo,$id);
    if (!$fotos) return '<span class="muted">Tidak ada foto</span>';

    $html = '';
    foreach ($fotos as $f) {
        $file = basename($f['nama_file']);
        $path = __DIR__.'/uploads/dokumentasi/'.$file;
        $img = fotoBase64($path);
        if ($img) {
            // Skala foto agar muat dalam kotak 60 x 76 pt dengan perbandingan sisi tetap
            $info = @getimagesize($path);
            $skala = min(60 / $info[0], 76 / $info[1]);
            $lebar = round($info[0] * $skala, 1);
            $tinggi = round($info[1] * $skala, 1);
            $html .= '<img class="photo-inline" src="'.$img.'" alt="Dokumentasi" style="width:'.$lebar.'pt;height:'.$tinggi.'pt;">';
        }
    }
    return $html !== '' ? $html : '<span class="muted">Foto tidak ditemukan</span>';
}

// Subjudul di bawah judul laporan. Jika laporan difilter, keterangan filter ikut ditulis.
$subjudul = ($jenis_laporan==='bulanan' ? 'Laporan Bulanan - ' : 'Rekapitulasi Tahunan - ') . $periode;
$ket_filter = [];
if ($petugas !== '') $ket_filter[] = 'Petugas: '.$petugas;
if ($status !== '')  $ket_filter[] = 'Status: '.ucfirst($status);
if ($ket_filter) $subjudul .= ' ('.implode(', ', $ket_filter).')';

// Kepala tabel logbook (dipakai laporan bulanan dan rincian tahunan)
$thead_logbook = '<thead><tr>'
    .'<th style="width:4%">No</th><th style="width:11%">ID Logbook</th><th style="width:12%">Tanggal</th>'
    .'<th style="width:24%">Aktivitas</th><th style="width:10%">Lokasi</th><th style="width:11%">Petugas</th>'
    .'<th style="width:9%">Status</th><th style="width:19%">Dokumentasi</th>'
    .'</tr></thead>';
?>
<?php ob_start(); ?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="UTF-8">
<style>
@page { margin: 34pt 38pt 58pt 38pt; }
* { box-sizing: border-box; }
body {
    font-family: "Times New Roman", times, serif;
    font-size: 10pt;
    color: #1F2937;
    line-height: 1.4;
    margin: 0;
}

/* ===== Kop surat ===== */
.header-table {
    width: 100%;
    border-collapse: collapse;
    border-bottom: 2.5pt solid #17365D;
    margin-bottom: 3pt;
}
.header-table td { border: none; vertical-align: middle; padding: 3pt 5pt 9pt; }
.logo-cell { width: 145pt; text-align: left; }
.logo { width: 112pt; max-height: 62pt; height: auto; }
.header-spacer { width: 145pt; }
.header-text { text-align: center; }
.header-text .company { font-size: 11pt; font-weight: bold; margin: 0 0 3pt; letter-spacing: .3pt; }
.header-text .unit { font-size: 12pt; font-weight: bold; margin: 0 0 3pt; }
.header-text h1 { font-size: 13pt; font-weight: bold; margin: 0 0 3pt; }
.header-text p { font-size: 10pt; margin: 0; }
.garis-tipis { border-top: .7pt solid #64748B; margin-top: 2pt; }

/* ===== Judul ===== */
.judul { text-align: center; font-size: 15pt; font-weight: bold; letter-spacing: .35pt; margin: 17pt 0 4pt; color: #172B4D; }
.judul span { text-decoration: underline; }
.subjudul { text-align: center; font-size: 10.5pt; margin: 0 0 17pt; color: #374151; }

/* ===== Tabel ===== */
table.data { width: 100%; border-collapse: collapse; table-layout: fixed; margin: 0 0 13pt; }
table.data thead { display: table-header-group; }
table.data tr { page-break-inside: avoid; }
table.data th {
    border: .6pt solid #334155;
    background: #17365D;
    color: #FFFFFF;
    padding: 7pt 5pt;
    text-align: center;
    vertical-align: middle;
    font-size: 9pt;
    font-weight: bold;
}
table.data td {
    border: .6pt solid #64748B;
    padding: 7pt 5pt;
    vertical-align: middle;
    font-size: 9pt;
    word-wrap: break-word;
}
table.data td.photo-cell { text-align: center; vertical-align: middle; line-height: 1; padding: 6pt; }
.photo-inline { margin: 1pt 2pt; border: .6pt solid #94A3B8; vertical-align: top; }
.center { text-align: center; }
.bold { font-weight: bold; }
.muted { font-style: italic; color: #475569; }
.total-row td { font-weight: bold; }
table.rekap td { padding: 3.5pt 6pt; }
table.rekap th { padding: 5pt 6pt; }

/* ===== Judul bagian (laporan tahunan) ===== */
.heading { font-size: 11pt; font-weight: bold; color: #17365D; border-left: 3pt solid #2E7D65; padding: 2pt 0 2pt 7pt; margin: 15pt 0 7pt; }
.month { font-size: 10pt; font-weight: bold; color: #17365D; background: #EEF2F6; border-left: 3pt solid #2E7D65; padding: 6pt 8pt; margin: 13pt 0 6pt; }

/* ===== Tanda tangan ===== */
.sign { margin-top: 25pt; width: 100%; page-break-inside: avoid; border-collapse: collapse; }
.sign td { width: 50%; text-align: center; vertical-align: top; border: none; font-size: 10pt; }
.sign .jabatan { font-weight: bold; }
.sign .space { height: 52pt; }
.sign .nama { font-weight: bold; text-decoration: underline; }
.footer-note { border-top: .6pt solid #CBD5E1; margin-top: 15pt; padding-top: 5pt; text-align: center; font-size: 8pt; color: #64748B; }
</style></head><body>

<table class="header-table">
<tr>
    <td class="logo-cell">
        <?php $logo = fotoBase64($logo_path); ?>
        <?php if ($logo): ?>
            <img class="logo" src="<?= $logo ?>" alt="Logo Instansi">
        <?php else: ?>
            <span style="font-size:8pt;color:#64748B;">LOGO INSTANSI</span>
        <?php endif; ?>
    </td>
    <td class="header-text">
        <p class="company">PT ANGKASA PURA INDONESIA</p>
        <p class="unit">UNIT AIRPORT TECHNICAL</p>
        <h1>BANDAR UDARA SULTAN MAHMUD BADARUDDIN II PALEMBANG</h1>
        <p>SISTEM MANAJEMEN LOGBOOK DELIRIPORT</p>
    </td>
    <td class="header-spacer"></td>
</tr>
</table>
<div class="garis-tipis"></div>

<div class="judul"><span>LAPORAN DATA LOGBOOK</span></div>
<div class="subjudul"><?= htmlspecialchars($subjudul) ?></div>

<?php if ($jenis_laporan==='tahunan'): ?>
<div class="heading">Rekap Jumlah Logbook per Bulan</div>
<table class="data rekap">
<thead><tr><th>Bulan</th><th>Total Logbook</th><th>Selesai</th><th>Proses</th><th>Pending</th></tr></thead>
<tbody>
<?php foreach($rekap as $r): ?>
<tr><td><?= htmlspecialchars($r['nama']) ?></td><td class="center"><?= $r['total'] ?></td><td class="center"><?= $r['selesai'] ?></td><td class="center"><?= $r['proses'] ?></td><td class="center"><?= $r['pending'] ?></td></tr>
<?php endforeach; ?>
<tr class="total-row"><td>Total Tahun <?= $tahun ?></td><td class="center"><?= count($data) ?></td><td class="center"><?= array_sum(array_column($rekap,'selesai')) ?></td><td class="center"><?= array_sum(array_column($rekap,'proses')) ?></td><td class="center"><?= array_sum(array_column($rekap,'pending')) ?></td></tr>
</tbody></table>

<div class="heading">Rincian Logbook Berdasarkan Bulan</div>
<?php foreach($rekap as $nomor=>$r): ?>
<div class="month"><?= htmlspecialchars($r['nama'].' '.$tahun) ?> - <?= $r['total'] ?> logbook</div>
<?php
$rows=array_values(array_filter($data,function($item)use($nomor){return (int)date('n',strtotime($item['tanggal']))===$nomor;}));
?>
<?php if(!$rows): ?><p class="muted">Tidak ada data logbook pada bulan ini.</p>
<?php else: ?>
<table class="data"><?= $thead_logbook ?><tbody>
<?php foreach($rows as $i=>$r2): ?>
<tr><td class="center"><?= $i+1 ?></td><td class="center bold"><?= htmlspecialchars(kodeLB($r2['id_logbook'],$r2['tanggal'])) ?></td><td class="center"><?= htmlspecialchars(tglID($r2['tanggal'])) ?></td><td><?= nl2br(htmlspecialchars($r2['aktivitas'])) ?></td><td class="center"><?= htmlspecialchars($r2['lokasi']) ?></td><td class="center"><?= htmlspecialchars($r2['petugas']) ?></td><td class="center"><?= htmlspecialchars(ucfirst($r2['status'])) ?></td><td class="photo-cell"><?= fotoTabelLogbook($pdo,$r2['id_logbook']) ?></td></tr>
<?php endforeach; ?></tbody></table>
<?php endif; endforeach; ?>

<?php else: ?>
<table class="data"><?= $thead_logbook ?><tbody>
<?php if(!$data): ?><tr><td colspan="8" class="center">Tidak ada data logbook pada periode ini.</td></tr>
<?php else: foreach($data as $i=>$r): ?>
<tr><td class="center"><?= $i+1 ?></td><td class="center bold"><?= htmlspecialchars(kodeLB($r['id_logbook'],$r['tanggal'])) ?></td><td class="center"><?= htmlspecialchars(tglID($r['tanggal'])) ?></td><td><?= nl2br(htmlspecialchars($r['aktivitas'])) ?></td><td class="center"><?= htmlspecialchars($r['lokasi']) ?></td><td class="center"><?= htmlspecialchars($r['petugas']) ?></td><td class="center"><?= htmlspecialchars(ucfirst($r['status'])) ?></td><td class="photo-cell"><?= fotoTabelLogbook($pdo,$r['id_logbook']) ?></td></tr>
<?php endforeach; endif; ?></tbody></table>
<?php endif; ?>

<table class="sign"><tr>
<td>Mengetahui,<br><span class="jabatan">Supervisor</span><div class="space"></div><span class="nama"><?= htmlspecialchars($nama_supervisor) ?></span></td>
<td>Palembang, <?= date('d').' '.$nama_bulan[(int)date('n')].' '.date('Y') ?><br><span class="jabatan">Unit Airport Technical</span><div class="space"></div>( .............................. )</td>
</tr></table>

<div class="footer-note">
    Sistem Manajemen Logbook Deliriport | Unit Airport Technical |
    Bandar Udara Sultan Mahmud Badaruddin II Palembang
</div>

</body></html>
<?php
$html=ob_get_clean();
$options=new \Dompdf\Options();
$options->set('isHtml5ParserEnabled',true);
$options->set('isRemoteEnabled',true);
$options->set('defaultFont','times');
$dompdf=new \Dompdf\Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4','landscape');
$dompdf->render();

// Footer otomatis pada setiap halaman PDF.
$canvas = $dompdf->getCanvas();
$fontMetrics = $dompdf->getFontMetrics();
$footerFont = $fontMetrics->getFont('times', 'normal') ?: $fontMetrics->getFont('DejaVu Sans', 'normal');
$canvas->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) use ($footerFont) {
    $width = $canvas->get_width();
    $height = $canvas->get_height();
    $warna = [0.28, 0.33, 0.41];
    $canvas->line(38, $height - 43, $width - 38, $height - 43, $warna, 0.5);
    $teksKiri = 'DOKUMEN INTERNAL - DELIRIPORT';
    $canvas->text(38, $height - 35, $teksKiri, $footerFont, 8, $warna);
    $teksKanan = 'Halaman '.$pageNumber.' dari '.$pageCount;
    $lebar = $fontMetrics->getTextWidth($teksKanan, $footerFont, 8);
    $canvas->text($width - 38 - $lebar, $height - 35, $teksKanan, $footerFont, 8, $warna);
});
$suffix=$jenis_laporan==='bulanan'?$nama_bulan[$bulan].'_'.$tahun:'Tahun_'.$tahun;
$filename='Laporan_Logbook_'.ucfirst($jenis_laporan).'_'.$suffix.'.pdf';
$dompdf->stream($filename,['Attachment'=>false]);
exit;
?>