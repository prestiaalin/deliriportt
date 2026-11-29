<?php

session_start();

require_once "koneksi.php";


/* =====================================================
   DAFTAR STATUS
   Dibaca dari kolom status di database, sehingga status
   yang dikirim form (mis. "selesai" atau "tertunda") dikenali
   walaupun penulisannya berbeda huruf besar/kecil atau
   memakai istilah lain seperti "Pending".
   ===================================================== */

function alias_status()
{
    return [
        'pending' => ['pending', 'tertunda', 'menunggu'],
        'proses'  => ['proses', 'diproses'],
        'selesai' => ['selesai'],
    ];
}

function kunci_status($nilai)
{
    $nilai = strtolower(trim((string) $nilai));

    foreach (alias_status() as $kunci => $daftar) {
        if (in_array($nilai, $daftar, true)) {
            return $kunci;
        }
    }

    return '';
}

function daftar_status(PDO $pdo)
{
    $label = [
        'pending' => 'Pending',
        'proses'  => 'Proses',
        'selesai' => 'Selesai',
    ];

    $hasil = [];

    try {

        $kolom = $pdo->query("SHOW COLUMNS FROM logbook LIKE 'status'")->fetch();
        $tipe  = $kolom['Type'] ?? '';

        if (stripos($tipe, 'enum(') === 0) {

            // Kolom ENUM: pakai nilai yang benar-benar terdaftar di database
            preg_match_all("/'((?:[^']|'')*)'/", $tipe, $cocok);

            foreach ($cocok[1] as $nilai_enum) {

                $nilai_enum = str_replace("''", "'", $nilai_enum);
                $kunci      = kunci_status($nilai_enum);

                if ($kunci !== '' && !isset($hasil[$kunci])) {
                    $hasil[$kunci] = $nilai_enum;
                }

            }

        } else {

            // Kolom teks: ikuti cara penulisan data yang sudah ada
            $kapital = (bool) $pdo->query(
                "SELECT 1 FROM logbook
                 WHERE BINARY LEFT(status, 1) <> BINARY LOWER(LEFT(status, 1))
                 LIMIT 1"
            )->fetchColumn();

            foreach ($label as $kunci => $teks) {
                $hasil[$kunci] = $kapital ? $teks : $kunci;
            }

        }

    } catch (PDOException $e) {

        error_log("Gagal membaca daftar status: " . $e->getMessage());

        foreach ($label as $kunci => $teks) {
            $hasil[$kunci] = $teks;
        }

    }

    $opsi = [];

    foreach ($label as $kunci => $teks) {

        if (isset($hasil[$kunci])) {
            $opsi[$kunci] = [
                'nilai' => $hasil[$kunci],
                'label' => $teks,
            ];
        }

    }

    return $opsi;
}


/* =====================================================
   CEK LOGIN
   ===================================================== */

if (!isset($_SESSION['id_user']) || !isset($_SESSION['role'])) {

    header("Location: login.php");
    exit();

}


/* =====================================================
   CEK ROLE PETUGAS
   ===================================================== */

$role = strtolower(trim($_SESSION['role']));

if ($role !== 'petugas') {

    header("Location: login.php");
    exit();

}


/* =====================================================
   CEK METHOD
   ===================================================== */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header("Location: data_logbook_petugas.php");
    exit();

}


/* =====================================================
   DATA PETUGAS
   ===================================================== */

$id_user = (int) $_SESSION['id_user'];

$nama_petugas = trim($_SESSION['nama'] ?? '');

if ($nama_petugas === '') {

    header("Location: login.php");
    exit();

}


/* =====================================================
   AMBIL DATA FORM
   ===================================================== */

$id_logbook = (int) ($_POST['id_logbook'] ?? 0);

$tanggal = trim($_POST['tanggal'] ?? '');

$aktivitas = trim($_POST['aktivitas'] ?? '');

$lokasi = trim($_POST['lokasi'] ?? '');

$status = trim($_POST['status'] ?? '');


/* =====================================================
   VALIDASI ID
   ===================================================== */

if ($id_logbook <= 0) {

    header(
        "Location: data_logbook_petugas.php?pesan=" .
        urlencode("ID logbook tidak valid.")
    );

    exit();

}


/* =====================================================
   VALIDASI DATA
   ===================================================== */

if (
    $tanggal === '' ||
    $aktivitas === '' ||
    $lokasi === '' ||
    $status === ''
) {

    header(
        "Location: edit_logbook_petugas.php?id=" .
        $id_logbook .
        "&pesan=" .
        urlencode("Semua data logbook wajib diisi.")
    );

    exit();

}


/* =====================================================
   VALIDASI STATUS
   Status harus salah satu opsi yang sah, lalu disamakan
   dengan penulisan di database sebelum disimpan.
   ===================================================== */

$opsi_status = daftar_status($pdo);

$kunci_status_post = kunci_status($status);

if (!isset($opsi_status[$kunci_status_post])) {

    header(
        "Location: edit_logbook_petugas.php?id=" .
        $id_logbook .
        "&pesan=" .
        urlencode("Status logbook tidak valid.")
    );

    exit();

}

$status = $opsi_status[$kunci_status_post]['nilai'];


/* =====================================================
   VALIDASI TANGGAL
   ===================================================== */

$date_object = DateTime::createFromFormat(
    'Y-m-d',
    $tanggal
);

if (
    !$date_object ||
    $date_object->format('Y-m-d') !== $tanggal
) {

    header(
        "Location: edit_logbook_petugas.php?id=" .
        $id_logbook .
        "&pesan=" .
        urlencode("Format tanggal tidak valid.")
    );

    exit();

}


/* =====================================================
   CEK KEPEMILIKAN LOGBOOK
   ===================================================== */

$stmt = $pdo->prepare("
    SELECT
        id_logbook,
        tanggal,
        aktivitas,
        lokasi,
        petugas,
        status
    FROM logbook
    WHERE id_logbook = ?
    AND petugas = ?
    LIMIT 1
");

$stmt->execute([
    $id_logbook,
    $nama_petugas
]);

$logbook_lama = $stmt->fetch();


/* =====================================================
   JIKA BUKAN MILIK PETUGAS
   ===================================================== */

if (!$logbook_lama) {

    header(
        "Location: data_logbook_petugas.php?pesan=" .
        urlencode(
            "Data logbook tidak ditemukan atau bukan milik Anda."
        )
    );

    exit();

}


/* =====================================================
   KONFIGURASI UPLOAD
   ===================================================== */

$folder_upload = __DIR__
    . DIRECTORY_SEPARATOR . 'uploads'
    . DIRECTORY_SEPARATOR . 'dokumentasi';


/*
 * Buat folder jika belum tersedia.
 */

if (!is_dir($folder_upload)) {

    if (!mkdir($folder_upload, 0755, true)) {

        header(
            "Location: edit_logbook_petugas.php?id=" .
            $id_logbook .
            "&pesan=" .
            urlencode("Folder dokumentasi tidak dapat dibuat.")
        );

        exit();

    }

}


/* =====================================================
   VALIDASI DOKUMENTASI BARU
   ===================================================== */

$files_valid = [];


if (
    isset($_FILES['dokumentasi']) &&
    isset($_FILES['dokumentasi']['name'])
) {

    $jumlah_file = count($_FILES['dokumentasi']['name']);


    for ($i = 0; $i < $jumlah_file; $i++) {


        /* ---------------------------------------------
           Tidak ada file
           --------------------------------------------- */

        if (
            $_FILES['dokumentasi']['error'][$i]
            === UPLOAD_ERR_NO_FILE
        ) {

            continue;

        }


        /* ---------------------------------------------
           Error upload
           --------------------------------------------- */

        if (
            $_FILES['dokumentasi']['error'][$i]
            !== UPLOAD_ERR_OK
        ) {

            header(
                "Location: edit_logbook_petugas.php?id=" .
                $id_logbook .
                "&pesan=" .
                urlencode(
                    "Salah satu dokumentasi gagal diupload."
                )
            );

            exit();

        }


        /* ---------------------------------------------
           Maksimal 5 MB
           --------------------------------------------- */

        $ukuran_file = (int)
            $_FILES['dokumentasi']['size'][$i];


        if ($ukuran_file > 5 * 1024 * 1024) {

            header(
                "Location: edit_logbook_petugas.php?id=" .
                $id_logbook .
                "&pesan=" .
                urlencode(
                    "Ukuran setiap foto maksimal 5 MB."
                )
            );

            exit();

        }


        /* ---------------------------------------------
           Validasi MIME
           --------------------------------------------- */

        $tmp_file =
            $_FILES['dokumentasi']['tmp_name'][$i];


        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        $mime_type = finfo_file(
            $finfo,
            $tmp_file
        );

        finfo_close($finfo);


        $mime_valid = [
            'image/jpeg',
            'image/png'
        ];


        if (!in_array($mime_type, $mime_valid, true)) {

            header(
                "Location: edit_logbook_petugas.php?id=" .
                $id_logbook .
                "&pesan=" .
                urlencode(
                    "Dokumentasi hanya boleh berupa JPG, JPEG, atau PNG."
                )
            );

            exit();

        }


        /* ---------------------------------------------
           Tentukan ekstensi
           --------------------------------------------- */

        if ($mime_type === 'image/png') {

            $extension = 'png';

        } else {

            $extension = 'jpg';

        }


        $files_valid[] = [
            'tmp_name' => $tmp_file,
            'extension' => $extension
        ];

    }

}


/* =====================================================
   TRANSACTION
   ===================================================== */

$files_yang_disimpan = [];


try {

    $pdo->beginTransaction();


    /* =================================================
       UPDATE DATA LOGBOOK
       ================================================= */

    $stmt_update = $pdo->prepare("
        UPDATE logbook
        SET
            tanggal = ?,
            aktivitas = ?,
            lokasi = ?,
            status = ?
        WHERE id_logbook = ?
        AND petugas = ?
    ");


    $stmt_update->execute([
        $tanggal,
        $aktivitas,
        $lokasi,
        $status,
        $id_logbook,
        $nama_petugas
    ]);


    /* =================================================
       SIMPAN DOKUMENTASI BARU
       ================================================= */

    if (!empty($files_valid)) {


        $stmt_dokumentasi = $pdo->prepare("
            INSERT INTO dokumentasi
            (
                id_logbook,
                nama_file
            )
            VALUES
            (
                ?,
                ?
            )
        ");


        foreach ($files_valid as $file) {


            /* -----------------------------------------
               Buat nama file unik
               ----------------------------------------- */

            $nama_file =
                'logbook_' .
                $id_logbook . '_' .
                date('YmdHis') . '_' .
                uniqid() . '.' .
                $file['extension'];


            $path_file =
                $folder_upload .
                DIRECTORY_SEPARATOR .
                $nama_file;


            /* -----------------------------------------
               Pindahkan file
               ----------------------------------------- */

            if (!move_uploaded_file(
                $file['tmp_name'],
                $path_file
            )) {

                throw new Exception(
                    "Gagal menyimpan dokumentasi."
                );

            }


            /* -----------------------------------------
               Simpan nama file ke database
               ----------------------------------------- */

            $stmt_dokumentasi->execute([
                $id_logbook,
                $nama_file
            ]);


            $files_yang_disimpan[] = $path_file;

        }

    }


    /* =================================================
       CATAT AKTIVITAS
       Memakai catat_aktivitas() jika tersedia; jika tidak,
       dicatat langsung ke tabel activity_logs. Kegagalan
       mencatat tidak membatalkan penyimpanan logbook.
       ================================================= */

    $teks_aktivitas = "Mengedit data logbook ID " . $id_logbook;

    try {

        if (function_exists('catat_aktivitas')) {

            catat_aktivitas(
                $pdo,
                $id_user,
                $teks_aktivitas
            );

        } else {

            $stmt_log = $pdo->prepare("
                INSERT INTO activity_logs (id_user, aktivitas)
                VALUES (?, ?)
            ");

            $stmt_log->execute([
                $id_user,
                $teks_aktivitas
            ]);

        }

    } catch (Throwable $e_log) {

        error_log(
            "Gagal mencatat aktivitas: " .
            $e_log->getMessage()
        );

    }


    /* =================================================
       COMMIT
       ================================================= */

    $pdo->commit();


    /* =================================================
       REDIRECT BERHASIL
       ================================================= */

    header(
        "Location: data_logbook_petugas.php?pesan=" .
        urlencode(
            "Data logbook berhasil diperbarui."
        )
    );

    exit();


} catch (Throwable $ex) {


    /* =================================================
       ROLLBACK
       ================================================= */

    if ($pdo->inTransaction()) {

        $pdo->rollBack();

    }


    /* =================================================
       HAPUS FILE YANG SUDAH TERUPLOAD
       ================================================= */

    if (!empty($files_yang_disimpan)) {

        foreach ($files_yang_disimpan as $file_path) {

            if (file_exists($file_path)) {

                @unlink($file_path);

            }

        }

    }


    /* =================================================
       CATAT ERROR
       ================================================= */

    error_log(
        "Gagal mengedit logbook: " .
        $ex->getMessage()
    );


    /* =================================================
       REDIRECT ERROR
       ================================================= */

    header(
        "Location: edit_logbook_petugas.php?id=" .
        $id_logbook .
        "&pesan=" .
        urlencode(
            "Data logbook gagal diperbarui. Silakan coba lagi."
        )
    );

    exit();

}

?>