
<?php
session_start();

require_once __DIR__ . "/koneksi.php";

/* =========================================================
   CEK LOGIN
========================================================= */
if (!isset($_SESSION["login"]) || $_SESSION["login"] !== true) {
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
$id_test = isset($_GET["id_test"]) ? (int) $_GET["id_test"] : 0;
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
     INNER JOIN test t ON r.id_test = t.id_test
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
   AMBIL SEMUA SOAL DAN JAWABAN SISWA
========================================================= */
$semua_soal = [];

$stmt_soal = mysqli_prepare(
    $conn,
    "SELECT
        s.id_soal,
        s.nomor_soal,
        s.pertanyaan,
        s.pilihan_a,
        s.pilihan_b,
        s.pilihan_c,
        s.pilihan_d,
        s.kunci_jawaban,
        d.jawaban_siswa
     FROM soal s
     LEFT JOIN detail_riwayat d
        ON d.id_soal = s.id_soal
       AND d.id_riwayat_tes = ?
       AND d.deleted_at IS NULL
     WHERE s.id_test = ?
       AND s.deleted_at IS NULL
     ORDER BY s.nomor_soal ASC"
);

if (!$stmt_soal) {
    die("Gagal mengambil data soal review.");
}

mysqli_stmt_bind_param(
    $stmt_soal,
    "ii",
    $id_riwayat_tes,
    $id_test
);

mysqli_stmt_execute($stmt_soal);
$result_soal = mysqli_stmt_get_result($stmt_soal);

while ($row = mysqli_fetch_assoc($result_soal)) {
    $semua_soal[] = $row;
}

mysqli_stmt_close($stmt_soal);

/* =========================================================
   HITUNG STATUS JAWABAN
========================================================= */
$total_soal = count($semua_soal);
$total_benar = 0;
$total_salah = 0;
$total_belum = 0;

foreach ($semua_soal as $item) {
    $jawaban = strtoupper(trim($item["jawaban_siswa"] ?? ""));
    $kunci = strtoupper(trim($item["kunci_jawaban"] ?? ""));

    if ($jawaban === "") {
        $total_belum++;
    } elseif ($jawaban === $kunci) {
        $total_benar++;
    } else {
        $total_salah++;
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Review Jawaban - FloTest</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .review-page-header {
            text-align: center;
            margin-bottom: 28px;
        }

        .review-page-header h1 {
            margin-bottom: 8px;
        }

        .review-page-header h3 {
            margin: 10px 0;
        }

        .review-description {
            color: #687386;
            margin-top: 8px;
        }

        .review-ringkasan {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 12px;
            margin: 22px 0 28px;
        }

        .review-ringkasan-item {
            padding: 10px 16px;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            background: #fff;
            font-size: 14px;
        }

        .review-soal {
            padding: 22px;
            margin-bottom: 20px;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            background: #fff;
        }

        .review-soal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            margin-bottom: 16px;
        }

        .review-soal-header h3 {
            margin: 0;
        }

        .review-status {
            display: inline-flex;
            align-items: center;
            padding: 7px 13px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
        }

        .review-status.benar {
            color: #166534;
            background: #dcfce7;
        }

        .review-status.salah {
            color: #991b1b;
            background: #fee2e2;
        }

        .review-status.belum-dijawab {
            color: #92400e;
            background: #fef3c7;
        }

        .review-pertanyaan {
            line-height: 1.7;
            margin: 0 0 18px;
            overflow-wrap: anywhere;
        }

        .review-pilihan {
            display: grid;
            gap: 10px;
        }

        .review-pilihan-title {
            margin-bottom: 2px;
        }

        .review-pilihan-item {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 12px 14px;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
            background: #fff;
        }

        .review-huruf {
            display: inline-flex;
            flex: 0 0 28px;
            width: 28px;
            height: 28px;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #f1f5f9;
            font-weight: 700;
        }

        .review-isi {
            flex: 1;
            line-height: 1.5;
            overflow-wrap: anywhere;
        }

        .review-pilihan-item.pilihan-benar {
            border-color: #86efac;
            background: #f0fdf4;
        }

        .review-pilihan-item.pilihan-benar .review-huruf {
            color: #166534;
            background: #dcfce7;
        }

        .review-pilihan-item.pilihan-salah {
            border-color: #fca5a5;
            background: #fef2f2;
        }

        .review-pilihan-item.pilihan-salah .review-huruf {
            color: #991b1b;
            background: #fee2e2;
        }

        .review-label-benar,
        .review-label-salah {
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .review-label-benar {
            color: #15803d;
        }

        .review-label-salah {
            color: #b91c1c;
        }

        .review-keterangan {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin-top: 18px;
        }

        .review-jawaban-box {
            padding: 13px 15px;
            border-radius: 10px;
            background: #f8fafc;
            min-width: 0;
        }

        .review-jawaban-box span {
            display: block;
            margin-bottom: 5px;
            color: #64748b;
            font-size: 13px;
        }

        .review-jawaban-box strong {
            display: block;
            overflow-wrap: anywhere;
            line-height: 1.5;
        }

        .review-jawaban-box.jawaban-user {
            border: 1px solid #e2e8f0;
        }

        .review-jawaban-box.jawaban-kunci {
            border: 1px solid #bbf7d0;
            background: #f0fdf4;
        }

        .review-kosong {
            padding: 24px;
            text-align: center;
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
        }

        @media (max-width: 600px) {
            .review-soal {
                padding: 16px;
            }

            .review-keterangan {
                grid-template-columns: 1fr;
            }

            .review-pilihan-item {
                flex-wrap: wrap;
            }

            .review-label-benar,
            .review-label-salah {
                width: 100%;
                margin-left: 40px;
            }
        }
    </style>
</head>

<body>

<div class="home-page">

    <!-- NAVBAR -->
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

    <!-- KONTEN REVIEW -->
    <main class="test-selesai-content">

        <div class="test-selesai-card">

            <div class="review-page-header">

                <h1>Review Jawaban</h1>

                <p>Pembahasan seluruh soal dari test:</p>

                <h3>
                    <?= htmlspecialchars($judul_test, ENT_QUOTES, "UTF-8") ?>
                </h3>

                <p class="review-description">
                    Periksa jawaban yang kamu pilih dan bandingkan
                    dengan kunci jawaban.
                </p>

            </div>

            <!-- RINGKASAN -->
            <div class="review-ringkasan">

                <div class="review-ringkasan-item">
                    Total Soal:
                    <strong><?= $total_soal ?></strong>
                </div>

                <div class="review-ringkasan-item">
                    <strong style="color:#15803d;">
                        <?= $total_benar ?>
                    </strong>
                    Benar
                </div>

                <div class="review-ringkasan-item">
                    <strong style="color:#b91c1c;">
                        <?= $total_salah ?>
                    </strong>
                    Salah
                </div>

                <div class="review-ringkasan-item">
                    <strong style="color:#b45309;">
                        <?= $total_belum ?>
                    </strong>
                    Belum dijawab
                </div>

            </div>

            <!-- DAFTAR SEMUA SOAL -->
            <?php if ($total_soal > 0): ?>

                <?php foreach ($semua_soal as $item): ?>

                    <?php
                    $pilihan = [
                        "A" => $item["pilihan_a"] ?? "",
                        "B" => $item["pilihan_b"] ?? "",
                        "C" => $item["pilihan_c"] ?? "",
                        "D" => $item["pilihan_d"] ?? ""
                    ];

                    $jawaban_siswa = strtoupper(
                        trim($item["jawaban_siswa"] ?? "")
                    );

                    $kunci_jawaban = strtoupper(
                        trim($item["kunci_jawaban"] ?? "")
                    );

                    $kunci_valid = isset($pilihan[$kunci_jawaban]);
                    $jawaban_valid = isset($pilihan[$jawaban_siswa]);

                    if ($jawaban_siswa === "") {
                        $status = "Belum dijawab";
                        $status_class = "belum-dijawab";
                    } elseif ($jawaban_siswa === $kunci_jawaban) {
                        $status = "Benar";
                        $status_class = "benar";
                    } else {
                        $status = "Salah";
                        $status_class = "salah";
                    }
                    ?>

                    <section class="review-soal">

                        <!-- HEADER SOAL -->
                        <div class="review-soal-header">

                            <h3>
                                Soal Nomor
                                <?= (int) $item["nomor_soal"] ?>
                            </h3>

                            <span class="review-status <?= $status_class ?>">
                                <?= htmlspecialchars($status, ENT_QUOTES, "UTF-8") ?>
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
                                    $huruf === $kunci_jawaban
                                ) {
                                    $kelas = "pilihan-benar";
                                } elseif (
                                    $jawaban_siswa !== "" &&
                                    $jawaban_valid &&
                                    $huruf === $jawaban_siswa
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
                                        $huruf === $kunci_jawaban
                                    ): ?>

                                        <span class="review-label-benar">
                                            ✓ Jawaban Benar
                                        </span>

                                    <?php elseif (
                                        $jawaban_siswa !== "" &&
                                        $jawaban_valid &&
                                        $huruf === $jawaban_siswa
                                    ): ?>

                                        <span class="review-label-salah">
                                            ✕ Jawaban Kamu
                                        </span>

                                    <?php endif; ?>

                                </div>

                            <?php endforeach; ?>

                        </div>

                        <!-- KETERANGAN JAWABAN -->
                        <div class="review-keterangan">

                            <div class="review-jawaban-box jawaban-user">

                                <span>Jawaban Kamu</span>

                                <strong>
                                    <?php if ($jawaban_valid): ?>

                                        <?= $jawaban_siswa ?> -

                                        <?= htmlspecialchars(
                                            (string) $pilihan[$jawaban_siswa],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    <?php else: ?>

                                        Belum dijawab

                                    <?php endif; ?>
                                </strong>

                            </div>

                            <div class="review-jawaban-box jawaban-kunci">

                                <span>Kunci Jawaban</span>

                                <strong>
                                    <?php if ($kunci_valid): ?>

                                        <?= $kunci_jawaban ?> -

                                        <?= htmlspecialchars(
                                            (string) $pilihan[$kunci_jawaban],
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    <?php else: ?>

                                        Kunci jawaban tidak tersedia

                                    <?php endif; ?>
                                </strong>

                            </div>

                        </div>

                    </section>

                <?php endforeach; ?>

            <?php else: ?>

                <div class="review-kosong">
                    Belum ada soal yang tersedia untuk test ini.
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
