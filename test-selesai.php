<?php

session_start();

require_once __DIR__ . "/koneksi.php";

/** @var mysqli $conn */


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
    die("ERROR: session id_user belum tersedia.");
}


$id_user = (int) $_SESSION["id_user"];


/* =========================================================
   PARAMETER
========================================================= */

$id_test = isset($_GET["id_test"])
    ? (int) $_GET["id_test"]
    : 0;

$id_riwayat_tes = isset(
    $_GET["id_riwayat_tes"]
)
    ? (int) $_GET["id_riwayat_tes"]
    : 0;


if ($id_test <= 0) {
    die("ID test tidak valid.");
}


/* =========================================================
   MODE PESERTA
========================================================= */

if ($id_riwayat_tes > 0) {


    $stmt = mysqli_prepare(
        $conn,
        "SELECT
            r.id_riwayat_tes,
            r.id_test,
            r.skor_akhir,
            r.jumlah_benar,
            r.jumlah_salah,
            r.status_pengerjaan,
            t.judul_test,
            t.kode_test
         FROM riwayat_tes r
         INNER JOIN test t
            ON r.id_test = t.id_test
         WHERE r.id_riwayat_tes = ?
         AND r.id_user = ?
         AND r.id_test = ?
         AND r.deleted_at IS NULL
         AND t.deleted_at IS NULL
         LIMIT 1"
    );


    if (!$stmt) {
        die("Gagal menyiapkan query hasil.");
    }


    mysqli_stmt_bind_param(
        $stmt,
        "iii",
        $id_riwayat_tes,
        $id_user,
        $id_test
    );


    mysqli_stmt_execute($stmt);

    $result =
        mysqli_stmt_get_result($stmt);

    $data =
        mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);


    if (!$data) {
        die("Riwayat test tidak ditemukan.");
    }


    if (
        $data["status_pengerjaan"]
        !== "selesai"
    ) {

        header(
            "Location: kerjakan-test.php?id_test=" .
            $id_test .
            "&id_riwayat_tes=" .
            $id_riwayat_tes
        );

        exit;
    }


    $mode_peserta = true;

    $judul_test =
        $data["judul_test"];

    $kode_test =
        $data["kode_test"];

    $nilai =
        (float) $data["skor_akhir"];

    $jumlah_benar =
        (int) $data["jumlah_benar"];

    $jumlah_salah =
        (int) $data["jumlah_salah"];


    /*
     * Ambil total soal.
     */
    $stmt_total = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total
         FROM soal
         WHERE id_test = ?
         AND deleted_at IS NULL"
    );


    $total_soal = 0;


    if ($stmt_total) {

        mysqli_stmt_bind_param(
            $stmt_total,
            "i",
            $id_test
        );

        mysqli_stmt_execute($stmt_total);

        $result_total =
            mysqli_stmt_get_result($stmt_total);

        $row_total =
            mysqli_fetch_assoc($result_total);

        $total_soal =
            (int) $row_total["total"];

        mysqli_stmt_close($stmt_total);
    }


/* =========================================================
   AMBIL SOAL YANG DIJAWAB SALAH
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
         <> UPPER(TRIM(s.kunci_jawaban))

     ORDER BY s.nomor_soal ASC"
);

if ($stmt_salah) {

    mysqli_stmt_bind_param(
        $stmt_salah,
        "i",
        $id_riwayat_tes
    );

    mysqli_stmt_execute($stmt_salah);

    $result_salah = mysqli_stmt_get_result(
        $stmt_salah
    );

    while ($row = mysqli_fetch_assoc($result_salah)) {

        $soal_salah[] = $row;

    }

    mysqli_stmt_close($stmt_salah);
}


/* =========================================================
   MODE PEMBUAT TEST
========================================================= */

} else {


    $stmt = mysqli_prepare(
        $conn,
        "SELECT
            id_test,
            judul_test,
            kode_test
         FROM test
         WHERE id_test = ?
         AND id_user = ?
         AND deleted_at IS NULL
         LIMIT 1"
    );


    if (!$stmt) {
        die("Gagal menyiapkan query test.");
    }


    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $id_test,
        $id_user
    );


    mysqli_stmt_execute($stmt);

    $result =
        mysqli_stmt_get_result($stmt);

    $data =
        mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);


    if (!$data) {
        die("Test tidak ditemukan atau bukan milik Anda.");
    }


    $mode_peserta = false;

    $judul_test =
        $data["judul_test"];

    $kode_test =
        $data["kode_test"];

}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        <?= $mode_peserta
            ? "Hasil Test - FloTest"
            : "Test Berhasil - FloTest" ?>
    </title>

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

                <a
                    href="home.php"
                    class="nav-link"
                >
                    Home
                </a>

                <a
                    href="test.php"
                    class="nav-link <?= !$mode_peserta ? "active" : "" ?>"
                >
                    Buat Test
                </a>

                <a
                    href="jawab-test.php"
                    class="nav-link <?= $mode_peserta ? "active" : "" ?>"
                >
                    Jawab Test
                </a>

                <a
                    href="index.php?logout=1"
                    class="nav-link"
                >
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


    <main class="test-selesai-content">

        <div class="test-selesai-card">


            <?php if (!$mode_peserta): ?>

                

                <!-- =================================================
                     PEMBUAT TEST
                ================================================== -->

                <div class="success-icon">
                    ✓
                </div>


                <h1>
                    Test berhasil dibuat!
                </h1>


                <p class="kode-label">
                    Kode Test Anda
                </p>


                <div class="kode-test">
                    <?= htmlspecialchars(
                        $kode_test
                    ) ?>
                </div>


                <p class="kode-info">

                    Bagikan kode ini kepada teman-teman
                    <br>
                    untuk mengakses test Anda.

                </p>


                <div class="test-selesai-buttons">

                    <a
                        href="test.php"
                        class="btn-secondary"
                    >
                        Kembali ke Test
                    </a>


                    <a
                        href="home.php"
                        class="btn-next"
                    >
                        Ke Home
                    </a>

                </div>


            <?php else: ?>


            
                <!-- =================================================
                     HASIL PESERTA
                ================================================== -->

                <div class="success-icon">
                    ✓
                </div>


                <h1>
                    Test Selesai!
                </h1>


                <p class="kode-info">

                    Kamu sudah menyelesaikan:

                    <strong>
                        <?= htmlspecialchars(
                            $judul_test
                        ) ?>
                    </strong>

                </p>


                <div class="nilai-box">

                    <span class="nilai-label">
                        Nilai Anda
                    </span>

                    <span class="nilai">
                        <?= htmlspecialchars(
                            number_format(
                                $nilai,
                                2
                            )
                        ) ?>
                    </span>

                </div>


                <div class="detail-nilai">

                    <div>

                        <strong>
                            <?= $jumlah_benar ?>
                        </strong>

                        <span>
                            Jawaban Benar
                        </span>

                    </div>


                    <div>

                        <strong>
                            <?= $jumlah_salah ?>
                        </strong>

                        <span>
                            Jawaban Salah
                        </span>

                    </div>


                    <div>

                        <strong>
                            <?= $total_soal ?>
                        </strong>

                        <span>
                            Total Soal
                        </span>


                    
                    </div>

                </div>


<!-- =========================================
     REVIEW JAWABAN SALAH
========================================= -->

<section class="review-jawaban">

   
<div class="test-selesai-buttons">

    <a
        href="jawab-test.php"
        class="btn-secondary"
    >
        Kembali ke Riwayat
    </a>

    <a
        href="review-jawaban.php?id_test=<?= (int) $id_test ?>&id_riwayat_tes=<?= (int) $id_riwayat_tes ?>"
        class="btn-secondary"
    >
        Review Soal
    </a>

    <a
        href="home.php"
        class="btn-next"
    >
        Ke Home
    </a>

</div>



<div class="test-selesai-buttons">


<!-- =========================================
     REVIEW JAWABAN
========================================= -->

<section class="review-jawaban">

    <div class="review-header">

        <h2>Review Jawaban</h2>

        <p>
            Pelajari kembali soal dan jawaban
            untuk meningkatkan pemahamanmu.
        </p>

    </div>


    <?php if (count($soal_salah) > 0): ?>

        <?php foreach ($soal_salah as $item): ?>

            <?php

            // Daftar pilihan jawaban
            $pilihan = [
                "A" => $item["pilihan_a"],
                "B" => $item["pilihan_b"],
                "C" => $item["pilihan_c"],
                "D" => $item["pilihan_d"]
            ];

            // Jawaban pengguna dan kunci jawaban
            $jawaban_user = strtoupper(
                trim($item["jawaban_siswa"] ?? "")
            );

            $kunci = strtoupper(
                trim($item["kunci_jawaban"] ?? "")
            );

            ?>

                <!-- Pertanyaan -->

                <p class="review-pertanyaan">

                    <?= nl2br(
                        htmlspecialchars(
                            $item["pertanyaan"],
                            ENT_QUOTES,
                            "UTF-8"
                        )
                    ) ?>

                </p>


                <!-- Semua Pilihan Jawaban -->

                <div class="review-pilihan">

                    <strong class="review-pilihan-title">
                        Pilihan Jawaban
                    </strong>


                    <?php foreach ($pilihan as $huruf => $isi): ?>

                        <?php

                        $kelas = "";

                        if ($huruf === $kunci) {

                            $kelas = "pilihan-benar";

                        } elseif (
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
                                    $isi ?? "",
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>

                            </span>


                            <?php if ($huruf === $kunci): ?>

                                <span class="review-label-benar">
                                    ✓ Jawaban Benar
                                </span>

                            <?php elseif (
                                $huruf === $jawaban_user
                            ): ?>

                                <span class="review-label-salah">
                                    ✕ Jawaban Kamu
                                </span>

                            <?php endif; ?>


                        </div>


                    <?php endforeach; ?>

                </div>


                <!-- Keterangan Jawaban -->

                <div class="review-keterangan">


                    <div class="review-jawaban-box jawaban-user">

                        <span>Jawaban Kamu</span>

                        <strong>

                            <?php if (
                                isset($pilihan[$jawaban_user])
                            ): ?>

                                <?= $jawaban_user ?> -
                                <?= htmlspecialchars(
                                    $pilihan[$jawaban_user],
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

                            <?php if (isset($pilihan[$kunci])): ?>

                                <?= $kunci ?> -
                                <?= htmlspecialchars(
                                    $pilihan[$kunci],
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

            <h3>Hebat! Semua jawaban benar.</h3>

            <p>
                Kamu berhasil menjawab semua soal dengan benar.
                Pertahankan hasil belajarmu!
            </p>

        </div>


    <?php endif; ?>

</section>

                    <a
                        href="jawab-test.php"
                        class="btn-secondary"
                    >
                        Kembali ke Riwayat
                    </a>


                    <a
                        href="home.php"
                        class="btn-next"
                    >
                        Ke Home
                    </a>

                </div>


            <?php endif; ?>


        </div>

    </main>

</div>


<script src="assets/js/script.js"></script>

</body>

</html>