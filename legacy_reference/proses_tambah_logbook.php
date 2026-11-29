<?php

session_start();

require_once "koneksi.php";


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
   CEK METHOD POST
   ===================================================== */

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {

    header("Location: tambah_logbook.php");
    exit();

}


/* =====================================================
   DATA PETUGAS DARI SESSION
   ===================================================== */

$id_user = (int) $_SESSION['id_user'];

$nama_petugas = trim($_SESSION['nama'] ?? '');


if ($nama_petugas === '') {

    header(
        "Location: tambah_logbook.php?pesan=" .
        urlencode("Data petugas tidak ditemukan.")
    );

    exit();

}


/* =====================================================
   AMBIL DATA FORM
   ===================================================== */

$tanggal   = trim($_POST['tanggal'] ?? '');
$aktivitas = trim($_POST['aktivitas'] ?? '');
$lokasi    = trim($_POST['lokasi'] ?? '');
$status    = trim($_POST['status'] ?? '');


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
        "Location: tambah_logbook.php?pesan=" .
        urlencode("Semua data logbook wajib diisi.")
    );

    exit();

}


/* =====================================================
   VALIDASI STATUS
   ===================================================== */

$status_valid = [
    'Pending',
    'Proses',
    'Selesai'
];

if (!in_array($status, $status_valid, true)) {

    header(
        "Location: tambah_logbook.php?pesan=" .
        urlencode("Status logbook tidak valid.")
    );

    exit();

}


/* =====================================================
   VALIDASI TANGGAL
   ===================================================== */

$date_object = DateTime::createFromFormat('Y-m-d', $tanggal);

if (
    !$date_object ||
    $date_object->format('Y-m-d') !== $tanggal
) {

    header(
        "Location: tambah_logbook.php?pesan=" .
        urlencode("Format tanggal tidak valid.")
    );

    exit();

}


/* =====================================================
   KONFIGURASI UPLOAD
   ===================================================== */

$folder_upload = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' .
                 DIRECTORY_SEPARATOR . 'dokumentasi';


/*
 * Jika folder belum ada, buat otomatis.
 */

if (!is_dir($folder_upload)) {

    if (!mkdir($folder_upload, 0755, true)) {

        header(
            "Location: tambah_logbook.php?pesan=" .
            urlencode("Folder upload dokumentasi tidak dapat dibuat.")
        );

        exit();

    }

}


/* =====================================================
   VALIDASI FILE DOKUMENTASI
   ===================================================== */

$files_valid = [];

if (
    isset($_FILES['dokumentasi']) &&
    isset($_FILES['dokumentasi']['name'])
) {

    $jumlah_file = count($_FILES['dokumentasi']['name']);

    for ($i = 0; $i < $jumlah_file; $i++) {

        /*
         * Lewati jika tidak ada file.
         */

        if ($_FILES['dokumentasi']['error'][$i] === UPLOAD_ERR_NO_FILE) {
            continue;
        }


        /*
         * Cek error upload.
         */

        if ($_FILES['dokumentasi']['error'][$i] !== UPLOAD_ERR_OK) {

            header(
                "Location: tambah_logbook.php?pesan=" .
                urlencode("Salah satu file dokumentasi gagal diupload.")
            );

            exit();

        }


        /*
         * Cek ukuran file.
         * Maksimal 5 MB per file.
         */

        $ukuran_file = (int) $_FILES['dokumentasi']['size'][$i];

        if ($ukuran_file > 5 * 1024 * 1024) {

            header(
                "Location: tambah_logbook.php?pesan=" .
                urlencode("Ukuran setiap foto maksimal 5 MB.")
            );

            exit();

        }


        /*
         * Cek MIME type.
         */

        $tmp_file = $_FILES['dokumentasi']['tmp_name'][$i];

        $finfo = finfo_open(FILEINFO_MIME_TYPE);

        $mime_type = finfo_file(
            $finfo,
            $tmp_file
        );

        finfo_close($finfo);


        $mime_valid = [
            'image/jpeg',
            'image/png',
            'image/jpg'
        ];


        if (!in_array($mime_type, $mime_valid, true)) {

            header(
                "Location: tambah_logbook.php?pesan=" .
                urlencode(
                    "File dokumentasi hanya boleh berupa JPG, JPEG, atau PNG."
                )
            );

            exit();

        }


        /*
         * Tentukan ekstensi berdasarkan MIME.
         */

        if ($mime_type === 'image/png') {

            $extension = 'png';

        } else {

            $extension = 'jpg';

        }


        /*
         * Simpan informasi file sementara.
         */

        $files_valid[] = [
            'tmp_name' => $tmp_file,
            'extension' => $extension
        ];

    }

}


/* =====================================================
   TRANSACTION DATABASE
   ===================================================== */

try {

    $pdo->beginTransaction();


    /* =================================================
       SIMPAN DATA LOGBOOK
       ================================================= */

    $stmt = $pdo->prepare("
        INSERT INTO logbook
        (
            tanggal,
            aktivitas,
            lokasi,
            petugas,
            status
        )
        VALUES
        (
            ?,
            ?,
            ?,
            ?,
            ?
        )
    ");


    $stmt->execute([
        $tanggal,
        $aktivitas,
        $lokasi,
        $nama_petugas,
        $status
    ]);


    /* =================================================
       AMBIL ID LOGBOOK YANG BARU
       ================================================= */

    $id_logbook = (int) $pdo->lastInsertId();


    if ($id_logbook <= 0) {

        throw new Exception(
            "ID logbook tidak berhasil diperoleh."
        );

    }


    /* =================================================
       SIMPAN DOKUMENTASI
       ================================================= */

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


    $file_yang_disimpan = [];


    foreach ($files_valid as $file) {


        /*
         * Buat nama file unik.
         */

        $nama_file = 'logbook_' .
                     $id_logbook . '_' .
                     date('YmdHis') . '_' .
                     uniqid() . '.' .
                     $file['extension'];


        $path_file = $folder_upload .
                     DIRECTORY_SEPARATOR .
                     $nama_file;


        /*
         * Pindahkan file ke folder upload.
         */

        if (!move_uploaded_file(
            $file['tmp_name'],
            $path_file
        )) {

            throw new Exception(
                "Gagal menyimpan file dokumentasi."
            );

        }


        /*
         * Simpan nama file ke database.
         */

        $stmt_dokumentasi->execute([
            $id_logbook,
            $nama_file
        ]);


        $file_yang_disimpan[] = $path_file;

    }


    /* =================================================
       CATAT AKTIVITAS
       ================================================= */

    catat_aktivitas(
        $pdo,
        $id_user,
        "Menambahkan data logbook ID " . $id_logbook
    );


    /* =================================================
       COMMIT
       ================================================= */

    $pdo->commit();


    /* =================================================
       REDIRECT BERHASIL
       ================================================= */

    header(
        "Location: data_logbook_petugas.php?pesan=" .
        urlencode("Data logbook berhasil ditambahkan.")
    );

    exit();


} catch (Throwable $ex) {


    /* =================================================
       ROLLBACK
       ================================================= */

    if ($pdo->inTransaction()) {

        $pdo->rollBack();

    }


    /*
     * Jika ada file yang sudah berhasil dipindahkan
     * sebelum terjadi error, hapus file tersebut.
     */

    if (!empty($file_yang_disimpan)) {

        foreach ($file_yang_disimpan as $file_path) {

            if (file_exists($file_path)) {

                @unlink($file_path);

            }

        }

    }


    /*
     * Catat error ke log server.
     */

    error_log(
        "Gagal menambahkan logbook: " .
        $ex->getMessage()
    );


    /* =================================================
       REDIRECT ERROR
       ================================================= */

    header(
        "Location: tambah_logbook.php?pesan=" .
        urlencode(
            "Data logbook gagal disimpan. Silakan coba lagi."
        )
    );

    exit();

}

?>