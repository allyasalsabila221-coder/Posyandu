<?php
require 'config.php';

// ==== Ambil statistik ====
$jmlPosyandu = (int) $conn->query("SELECT COUNT(*) AS total FROM posyandu")->fetch_assoc()['total'];
$jmlKriteria = (int) $conn->query("SELECT COUNT(*) AS total FROM kriteria")->fetch_assoc()['total'];

$totalNilaiKriteria = (float) $conn->query("SELECT COALESCE(SUM(bobot),0) AS t FROM kriteria")->fetch_assoc()['t'];

// Pemenang / prioritas tertinggi
$prioritas = $conn->query("
    SELECT p.nama, h.nilai_y, h.ranking, h.tanggal_hitung
    FROM hasil_moora h
    JOIN posyandu p ON p.id = h.posyandu_id
    ORDER BY h.ranking ASC LIMIT 1
")->fetch_assoc();

// Top 3 prioritas
$top3 = $conn->query("
    SELECT p.nama, h.nilai_y, h.ranking
    FROM hasil_moora h
    JOIN posyandu p ON p.id = h.posyandu_id
    ORDER BY h.ranking ASC LIMIT 3
");

// Nilai max untuk progress bar
$nilaiMax = 0;
if ($prioritas) {
    $tmp = $conn->query("SELECT MAX(nilai_y) AS m FROM hasil_moora")->fetch_assoc();
    $nilaiMax = (float) ($tmp['m'] ?? 1);
    if ($nilaiMax <= 0) $nilaiMax = 1;
}

$sudahDihitung = $prioritas !== null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - MOORA Posyandu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1e3a8a;
            --primary-light: #2563eb;
            --bg: #f4f6fb;
        }
        body { background: var(--bg); font-family: 'Segoe UI', system-ui, sans-serif; }

        /* SIDEBAR */
        .sidebar {
            min-height: 100vh;
            width: 250px;
            background: linear-gradient(180deg, #1e3a8a 0%, #1e40af 100%);
            position: sticky;
            top: 0;
            transition: all 0.3s;
        }
        .sidebar-brand {
            color: #fff;
            padding: 22px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-brand h4 { margin: 0; font-weight: 700; }
        .sidebar-brand small { color: #93c5fd; font-size: 11px; letter-spacing: 1px; }
        .sidebar a {
            color: #cbd5e1;
            text-decoration: none;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 14px;
            border-left: 3px solid transparent;
            transition: 0.2s;
        }
        .sidebar a:hover {
            background: rgba(37,99,235,0.3);
            color: #fff;
            border-left-color: #60a5fa;
        }
        .sidebar a.active {
            background: var(--primary-light);
            color: #fff;
            border-left-color: #fbbf24;
            font-weight: 600;
        }
        .sidebar-footer {
            position: absolute;
            bottom: 0;
            width: 100%;
            padding: 15px 20px;
            color: #93c5fd;
            font-size: 11px;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        /* STAT CARDS */
        .card-stat {
            border: none;
            border-radius: 16px;
            color: #fff;
            position: relative;
            overflow: hidden;
            transition: transform 0.25s, box-shadow 0.25s;
        }
        .card-stat:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.15);
        }
        .card-stat .icon-bg {
            position: absolute;
            right: -15px;
            bottom: -15px;
            font-size: 90px;
            opacity: 0.15;
        }
        .card-stat h2 { font-weight: 700; margin: 4px 0 0; }
        .card-stat h6 {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 1px;
            opacity: 0.9;
        }
        .bg-1 { background: linear-gradient(135deg,#3b82f6,#1e40af); }
        .bg-2 { background: linear-gradient(135deg,#10b981,#047857); }
        .bg-3 { background: linear-gradient(135deg,#f59e0b,#b45309); }
        .bg-4 { background: linear-gradient(135deg,#ef4444,#991b1b); }

        /* WINNER PANEL */
        .winner-panel {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            border-radius: 16px;
            border-left: 6px solid #f59e0b;
            padding: 24px;
            position: relative;
            overflow: hidden;
        }
        .winner-medal {
            position: absolute;
            right: 20px;
            top: 20px;
            font-size: 70px;
            opacity: 0.25;
        }
        .winner-panel h3 {
            color: #78350f;
            font-weight: 700;
            margin: 8px 0;
        }
        .winner-panel .badge-y {
            background: #b45309;
            color: #fff;
            font-size: 13px;
            padding: 6px 14px;
            border-radius: 20px;
        }

        /* TOP 3 LIST */
        .top-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: 12px;
            background: #fff;
            margin-bottom: 10px;
            border: 1px solid #e5e7eb;
            transition: 0.2s;
        }
        .top-item:hover { border-color: #93c5fd; background: #f0f9ff; }
        .rank-badge {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: #fff;
            flex-shrink: 0;
        }
        .rank-1 { background: linear-gradient(135deg,#f59e0b,#b45309); }
        .rank-2 { background: linear-gradient(135deg,#9ca3af,#4b5563); }
        .rank-3 { background: linear-gradient(135deg,#fb923c,#c2410c); }
        .top-item .nama { font-weight: 600; color: #1f2937; }
        .top-item .nilai { font-size: 12px; color: #6b7280; }

        /* EMPTY STATE */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #9ca3af;
        }
        .empty-state i { font-size: 48px; opacity: 0.4; }

        /* HEADER */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .clock-box {
            background: #fff;
            padding: 8px 16px;
            border-radius: 10px;
            font-size: 13px;
            color: #4b5563;
            border: 1px solid #e5e7eb;
        }

        @media (max-width: 768px) {
            .sidebar { width: 70px; }
            .sidebar a span, .sidebar-brand small, .sidebar-brand h4, .sidebar-footer { display: none; }
            .sidebar a { justify-content: center; padding: 14px; }
        }
    </style>
</head>
<body>
<div class="d-flex">
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <h4><i class="bi bi-hospital"></i> MOORA</h4>
            <small>SISTEM PRIORITAS POSYANDU</small>
        </div>
        <a class="<?= isActive('index.php') ?>" href="index.php"><i class="bi bi-speedometer2"></i> <span>Dashboard</span></a>
        <a class="<?= isActive('posyandu.php') ?>" href="posyandu.php"><i class="bi bi-house-heart"></i> <span>Data Posyandu</span></a>
        <a class="<?= isActive('kriteria.php') ?>" href="kriteria.php"><i class="bi bi-sliders"></i> <span>Kriteria & Bobot</span></a>
        <a class="<?= isActive('perhitungan.php') ?>" href="perhitungan.php"><i class="bi bi-calculator"></i> <span>Perhitungan MOORA</span></a>
        <a class="<?= isActive('hasil.php') ?>" href="hasil.php"><i class="bi bi-trophy"></i> <span>Hasil Ranking</span></a>
        <div class="sidebar-footer">
            <i class="bi bi-c-circle"></i> <?= date('Y') ?> MOORA Posyandu
        </div>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="flex-grow-1 p-4">
        <!-- HEADER -->
        <div class="page-header">
            <div>
                <h3 class="mb-1 fw-bold text-dark">Dashboard</h3>
                <p class="text-muted mb-0 small">Selamat datang di Sistem Pendukung Keputusan MOORA</p>
            </div>
            <div class="clock-box">
                <i class="bi bi-calendar3"></i> <span id="tanggal"></span>
                &nbsp;|&nbsp;
                <i class="bi bi-clock"></i> <span id="jam"></span>
            </div>
        </div>

        <!-- STAT CARDS -->
        <div class="row g-4 mb-4">
            <div class="col-md-6 col-xl-3">
                <div class="card card-stat bg-1 p-4">
                    <h6>Jumlah Posyandu</h6>
                    <h2><?= $jmlPosyandu ?></h2>
                    <small><i class="bi bi-house-heart"></i> Posyandu terdaftar</small>
                    <i class="bi bi-house-heart icon-bg"></i>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="card card-stat bg-2 p-4">
                    <h6>Jumlah Kriteria</h6>
                    <h2><?= $jmlKriteria ?></h2>
                    <small>Total bobot: <?= number_format($totalNilaiKriteria*100,0) ?>%</small>
                    <i class="bi bi-sliders icon-bg"></i>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="card card-stat bg-3 p-4">
                    <h6>Metode</h6>
                    <h2>MOORA</h2>
                    <small><i class="bi bi-check-circle"></i> Multi-Objective Optimization</small>
                    <i class="bi bi-calculator icon-bg"></i>
                </div>
            </div>
            <div class="col-md-6 col-xl-3">
                <div class="card card-stat bg-4 p-4">
                    <h6>Status Perhitungan</h6>
                    <h2><?= $sudahDihitung ? 'AKTIF' : 'BELUM' ?></h2>
                    <small>
                        <?php if ($sudahDihitung): ?>
                            <i class="bi bi-clock-history"></i>
                            <?= date('d M Y', strtotime($prioritas['tanggal_hitung'])) ?>
                        <?php else: ?>
                            <i class="bi bi-exclamation-triangle"></i> Klik menu Perhitungan
                        <?php endif; ?>
                    </small>
                    <i class="bi bi-bar-chart-line icon-bg"></i>
                </div>
            </div>
        </div>

        <!-- WINNER + TOP 3 -->
        <div class="row g-4">
            <!-- KOLOM KIRI: Prioritas Tertinggi -->
            <div class="col-lg-6">
                <?php if ($prioritas): ?>
                    <div class="winner-panel h-100">
                        <i class="bi bi-trophy-fill winner-medal"></i>
                        <span class="badge bg-warning text-dark mb-2">🥇 PRIORITAS TERTINGGI</span>
                        <h3><?= htmlspecialchars($prioritas['nama']) ?></h3>
                        <div class="d-flex align-items-center gap-3 mt-3">
                            <span class="badge-y">
                                <i class="bi bi-graph-up-arrow"></i>
                                <!-- DIUBAH JADI 7 DESIMAL -->
                                Nilai Yi: <?= number_format($prioritas['nilai_y'], 7) ?>
                            </span>
                            <span class="badge bg-success">
                                Peringkat #<?= $prioritas['ranking'] ?>
                            </span>
                        </div>
                        <hr class="my-3">
                        <div class="progress" style="height: 10px;">
                            <?php
                            $persen = $nilaiMax > 0 ? ($prioritas['nilai_y'] / $nilaiMax) * 100 : 0;
                            ?>
                            <div class="progress-bar bg-warning" style="width: <?= $persen ?>%"></div>
                        </div>
                        <small class="text-muted mt-2 d-block">
                            Capaian relatif: <?= number_format($persen, 1) ?>% dari nilai maksimum
                        </small>
                    </div>
                <?php else: ?>
                    <div class="card p-4 h-100 d-flex justify-content-center align-items-center empty-state">
                        <i class="bi bi-hourglass-split"></i>
                        <h5 class="mt-3">Belum Ada Hasil</h5>
                        <p>Silakan jalankan perhitungan MOORA terlebih dahulu.</p>
                        <a href="perhitungan.php" class="btn btn-primary">
                            <i class="bi bi-calculator"></i> Hitung Sekarang
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <!-- KOLOM KANAN: Top 3 Prioritas -->
            <div class="col-lg-6">
                <div class="card p-4 h-100">
                    <h6 class="fw-bold text-dark mb-3">
                        <i class="bi bi-trophy-fill text-warning"></i> Top 3 Prioritas
                    </h6>
                    <?php
                    $rankList = [];
                    if ($sudahDihitung) {
                        $top3->data_seek(0);
                        while ($r = $top3->fetch_assoc()) $rankList[] = $r;
                    }
                    ?>
                    <?php if (!empty($rankList)): ?>
                        <?php foreach ($rankList as $r): ?>
                            <div class="top-item">
                                <div class="rank-badge rank-<?= $r['ranking'] ?>">
                                    #<?= $r['ranking'] ?>
                                </div>
                                <div class="flex-grow-1">
                                    <div class="nama"><?= htmlspecialchars($r['nama']) ?></div>
                                    <div class="nilai">
                                        <!-- DIUBAH JADI 7 DESIMAL -->
                                        Nilai Yi: <strong><?= number_format($r['nilai_y'], 7) ?></strong>
                                    </div>
                                </div>
                                <?php if ($r['ranking'] == 1): ?>
                                    <i class="bi bi-trophy-fill text-warning fs-5"></i>
                                <?php elseif ($r['ranking'] == 2): ?>
                                    <i class="bi bi-award-fill text-secondary fs-5"></i>
                                <?php else: ?>
                                    <i class="bi bi-award-fill text-warning fs-5"></i>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="empty-state">
                            <i class="bi bi-inbox"></i>
                            <p class="mt-2">Data top 3 belum tersedia</p>
                        </div>
                    <?php endif; ?>

                    <?php if ($sudahDihitung): ?>
                        <div class="mt-3 text-end">
                            <a href="hasil.php" class="btn btn-sm btn-outline-primary">
                                Lihat Semua Ranking <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- QUICK ACTION -->
        <div class="row g-3 mt-2">
            <div class="col-12">
                <div class="card p-3">
                    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
                        <span class="fw-bold text-dark">
                            <i class="bi bi-lightning-charge-fill text-warning"></i> Aksi Cepat
                        </span>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="posyandu.php" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-plus-circle"></i> Kelola Posyandu
                            </a>
                            <a href="kriteria.php" class="btn btn-sm btn-outline-success">
                                <i class="bi bi-sliders"></i> Atur Bobot
                            </a>
                            <a href="perhitungan.php" class="btn btn-sm btn-outline-warning">
                                <i class="bi bi-calculator"></i> Hitung MOORA
                            </a>
                            <a href="hasil.php" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-trophy"></i> Ranking
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
    // Jam realtime
    function updateJam() {
        const now = new Date();
        const hari = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
        const bulan = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

        document.getElementById('tanggal').textContent =
            `${hari[now.getDay()]}, ${now.getDate()} ${bulan[now.getMonth()]} ${now.getFullYear()}`;

        const pad = n => String(n).padStart(2, '0');
        document.getElementById('jam').textContent =
            `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
    }
    updateJam();
    setInterval(updateJam, 1000);
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>