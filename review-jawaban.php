
<?php

session_start();

require_once __DIR__ . "/koneksi.php";

/* =========================================================
   CEK LOGIN
========================================================= */

if (
    !isset($_SESSION["login"]) ||
    $_SESSION["login"] !== true
) {
    header("Location: index.php");
    exit;
}

if (!isset($_SESSION["id_user"])) {
    die("Session pengguna tidak ditemukan.");
}

$id_user = (int) $_SESSION["id_user"];


/* =========================================================
   PARAMETER
========================================================= */

$id_test = isset($_GET["id_test"])
    ? (int) $_GET["id_test"]
    : 0;

$id_riwayat_tes = isset($_GET["id_riwayat_tes"])
    ? (int) $_GET["id_riwayat_tes"]
    : 0;

if ($id_test <= 0 || $id_riwayat_tes <= 0) {
    die("Data review tidak valid.");
}


/* =========================================================
   VERIFIKASI RIWAYAT TEST
========================================================= */

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        r.id_riwayat_tes,
        r.id_test,
        r.status_pengerjaan,
        t.judul_test

     FROM riwayat_tes r

     INNER JOIN test t
        ON r.id_test = t.id_test

     WHERE r.id_riwayat_tes = ?
       AND r.id_test = ?
       AND r.id_user = ?
       AND r.status_pengerjaan = 'selesai'
       AND r.deleted_at IS NULL
       AND t.deleted_at IS NULL

     LIMIT 1"
);

if (!$stmt) {
    die("Gagal memeriksa riwayat test.");
}

mysqli_stmt_bind_param(
    $stmt,
    "iii",
    $id_riwayat_tes,
    $id_test,
    $id_user
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$data_test = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$data_test) {
    die("Riwayat test tidak ditemukan.");
}

$judul_test = $data_test["judul_test"];


/* =========================================================
   AMBIL SOAL YANG SALAH ATAU TIDAK DIJAWAB
========================================================= */

$soal_salah = [];

$stmt_salah = mysqli_prepare(
    $conn,
    "SELECT
        s.nomor_soal,
        s.pertanyaan,
        s.pilihan_a,
        s.pilihan_b,
        s.pilihan_c,
        s.pilihan_d,
        s.kunci_jawaban,
        d.jawaban_siswa

     FROM detail_riwayat d

     INNER JOIN soal s
        ON d.id_soal = s.id_soal

     WHERE d.id_riwayat_tes = ?
       AND d.deleted_at IS NULL
       AND s.deleted_at IS NULL

       AND UPPER(TRIM(COALESCE(d.jawaban_siswa, '')))
           <> UPPER(TRIM(COALESCE(s.kunci_jawaban, '')))

     ORDER BY s.nomor_soal ASC"
);

if (!$stmt_salah) {
    die("Gagal mengambil data pembahasan.");
}

mysqli_stmt_bind_param(
    $stmt_salah,
    "i",
    $id_riwayat_tes
);

mysqli_stmt_execute($stmt_salah);

$result_salah = mysqli_stmt_get_result($stmt_salah);

while ($row = mysqli_fetch_assoc($result_salah)) {

    $soal_salah[] = $row;

}

mysqli_stmt_close($stmt_salah);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Review Jawaban - FloTest</title>

    <link
        rel="stylesheet"
        href="assets/css/style.css"
    >

</head>

<body>

<div class="home-page">


    <!-- =====================================================
         NAVBAR
    ====================================================== -->

    <header class="home-navbar">

        <div class="logo">
            <span>Flo</span>Test
        </div>

        <div class="navbar-wrapper">

            <nav class="navbar-menu">

                <a href="home.php" class="nav-link">
                    Home
                </a>

                <a href="jawab-test.php" class="nav-link active">
                    Jawab Test
                </a>

                <a href="index.php?logout=1" class="nav-link">
                    Logout
                </a>

            </nav>

            <button
                type="button"
                class="menu-toggle"
                onclick="toggleMenu()"
                aria-label="Buka menu"
            >
                ☰
            </button>

        </div>

    </header>


    <!-- =====================================================
         KONTEN REVIEW
    ====================================================== -->

    <main class="test-selesai-content">

        <div class="test-selesai-card">


            <div class="review-page-header">

                <h1>Review Jawaban</h1>

                <p>
                    Pembahasan soal dari test:
                </p>

                <h3>
                    <?= htmlspecialchars(
                        $judul_test,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>
                </h3>

                <p class="review-description">
                    Pelajari kembali jawaban yang masih
                    perlu diperbaiki.
                </p>

            </div>


            <?php if (count($soal_salah) > 0): ?>

                <?php foreach ($soal_salah as $item): ?>

                    <?php

                    $pilihan = [
                        "A" => $item["pilihan_a"] ?? "",
                        "B" => $item["pilihan_b"] ?? "",
                        "C" => $item["pilihan_c"] ?? "",
                        "D" => $item["pilihan_d"] ?? ""
                    ];

                    $jawaban_user = strtoupper(
                        trim($item["jawaban_siswa"] ?? "")
                    );

                    $kunci = strtoupper(
                        trim($item["kunci_jawaban"] ?? "")
                    );

                    $kunci_valid = isset($pilihan[$kunci]);

                    ?>


                    <div class="review-soal">


                        <!-- HEADER SOAL -->

                        <div class="review-soal-header">

                            <h3>
                                Soal Nomor
                                <?= (int) $item["nomor_soal"] ?>
                            </h3>

                            <span class="review-status">

                                <?php if ($jawaban_user === ""): ?>

                                    Tidak dijawab

                                <?php else: ?>

                                    Jawaban salah

                                <?php endif; ?>

                            </span>

                        </div>


                        <!-- PERTANYAAN -->

                        <p class="review-pertanyaan">

                            <?= nl2br(
                                htmlspecialchars(
                                    $item["pertanyaan"] ?? "",
                                    ENT_QUOTES,
                                    "UTF-8"
                                )
                            ) ?>

                        </p>


                        <!-- PILIHAN JAWABAN -->

                        <div class="review-pilihan">

                            <strong class="review-pilihan-title">
                                Pilihan Jawaban
                            </strong>


                            <?php foreach ($pilihan as $huruf => $isi): ?>

                                <?php

                                $kelas = "";

                                if (
                                    $kunci_valid &&
                                    $huruf === $kunci
                                ) {

                                    $kelas = "pilihan-benar";

                                } elseif (
                                    $jawaban_user !== "" &&
                                    $huruf === $jawaban_user
                                ) {

                                    $kelas = "pilihan-salah";

                                }

                                ?>


                                <div class="review-pilihan-item <?= $kelas ?>">

                                    <span class="review-huruf">
                                        <?= $huruf ?>
                                    </span>

                                    <span class="review-isi">

                                        <?= htmlspecialchars(
                                            (string) $isi,
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    </span>


                                    <?php if (
                                        $kunci_valid &&
                                        $huruf === $kunci
                                    ): ?>

                                        <span class="review-label-benar">
                                            ✓ Jawaban Benar
                                        </span>

                                    <?php elseif (
                                        $jawaban_user !== "" &&
                                        $huruf === $jawaban_user
                                    ): ?>

                                        <span class="review-label-salah">
                                            ✕ Jawaban Kamu
                                        </span>

                                    <?php endif; ?>

                                </div>


                            <?php endforeach; ?>

                        </div>


                        <!-- RINGKASAN JAWABAN -->

                        <div class="review-keterangan">


                            <div class="review-jawaban-box jawaban-user">

                                <span>Jawaban Kamu</span>

                                <strong>

                                    <?php if (
                                        isset($pilihan[$jawaban_user])
                                    ): ?>

                                        <?= $jawaban_user ?> -

                                        <?= htmlspecialchars(
                                            (string) $pilihan[$jawaban_user],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    <?php else: ?>

                                        Tidak dijawab

                                    <?php endif; ?>

                                </strong>

                            </div>


                            <div class="review-jawaban-box jawaban-kunci">

                                <span>Jawaban Benar</span>

                                <strong>

                                    <?php if ($kunci_valid): ?>

                                        <?= $kunci ?> -

                                        <?= htmlspecialchars(
                                            (string) $pilihan[$kunci],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    <?php else: ?>

                                        Kunci jawaban tidak tersedia

                                    <?php endif; ?>

                                </strong>

                            </div>


                        </div>

                    </div>


                <?php endforeach; ?>


            <?php else: ?>


                <div class="review-semua-benar">

                    <div class="review-icon-benar">
                        ✓
                    </div>

                    <h3>
                        Hebat! Semua jawaban benar.
                    </h3>

                    <p>
                        Kamu berhasil menjawab semua soal
                        dengan benar. Pertahankan hasil belajarmu!
                    </p>

                </div>


            <?php endif; ?>


            <!-- TOMBOL NAVIGASI -->

            <div class="test-selesai-buttons">

                <a
                    href="test-selesai.php?id_test=<?= (int) $id_test ?>&id_riwayat_tes=<?= (int) $id_riwayat_tes ?>"
                    class="btn-secondary"
                >
                    Kembali ke Hasil
                </a>

                <a
                    href="jawab-test.php"
                    class="btn-next"
                >
                    Kembali ke Riwayat
                </a>

            </div>


        </div>

    </main>

</div>


<script src="assets/js/script.js"></script>

</body>

</html>
