<?php
require 'config.php';

// ==========================================
// PROTEKSI: PASTIKAN TABEL HASIL MOORA ADA
// ==========================================
$conn->query("CREATE TABLE IF NOT EXISTS hasil_moora (
    id INT AUTO_INCREMENT PRIMARY KEY,
    posyandu_id INT NOT NULL,
    nilai_y DECIMAL(15,8) NOT NULL,
    ranking INT NOT NULL,
    tanggal_hitung DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// Ambil data hasil ranking
$hasil = [];
$res = $conn->query("
    SELECT p.id, p.nama, p.alamat, h.nilai_y, h.ranking 
    FROM hasil_moora h 
    JOIN posyandu p ON h.posyandu_id = p.id 
    ORDER BY h.ranking ASC
");
while ($r = $res->fetch_assoc()) $hasil[] = $r;

$adaData = count($hasil) > 0;

$juara1 = $adaData ? $hasil[0] : null;
$juara2 = ($adaData && count($hasil) > 1) ? $hasil[1] : null;
$juara3 = ($adaData && count($hasil) > 2) ? $hasil[2] : null;

// Ambil total posyandu
$res = $conn->query("SELECT COUNT(*) as total FROM posyandu");
$totalPosyandu = $res->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hasil Ranking - SPK Posyandu MOORA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --primary: #1e3a8a; --bg: #f4f6fb; }
        body { background: var(--bg); font-family: 'Segoe UI', system-ui, sans-serif; }
        .sidebar { min-height: 100vh; width: 250px; background: linear-gradient(180deg, #1e3a8a 0%, #1e40af 100%); position: sticky; top: 0; }
        .sidebar-brand { color: #fff; padding: 22px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar a { color: #cbd5e1; text-decoration: none; padding: 12px 20px; display: flex; align-items: center; gap: 10px; font-size: 14px; border-left: 3px solid transparent; }
        .sidebar a:hover, .sidebar a.active { background: rgba(37,99,235,0.8); color: #fff; border-left-color: #fbbf24; }
        
        .page-header h3 { font-weight: 700; color: #1f2937; margin-bottom: 4px; }
        .page-header p { color: #6b7280; margin: 0; font-size: 13px; }

        .btn-cetak { background: #fff; border: 1px solid #3b82f6; color: #3b82f6; border-radius: 12px; padding: 10px 24px; font-weight: 600; transition: 0.2s; }
        .btn-cetak:hover { background: #eff6ff; color: #1e40af; }

        /* PODIUM STYLE (SESUAI GAMBAR) */
        .podium-wrapper { display: flex; align-items: flex-end; justify-content: center; gap: 25px; margin: 30px 0 50px; padding-top: 20px; }
        .podium-card { background: #fff; border-radius: 20px; padding: 30px 20px; text-align: center; width: 250px; position: relative; transition: 0.3s; box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: 1px solid #e5e7eb; }
        .podium-card:hover { transform: translateY(-5px); box-shadow: 0 15px 35px rgba(0,0,0,0.1); z-index: 10; }
        
        .podium-card.rank-1 { border: 2px solid #10b981; background: linear-gradient(180deg, #ecfdf5, #fff); margin-bottom: 20px; z-index: 3; }
        .podium-card.rank-2 { border: 2px solid #9ca3af; background: linear-gradient(180deg, #f9fafb, #fff); z-index: 2; }
        .podium-card.rank-3 { border: 2px solid #d97706; background: linear-gradient(180deg, #fff7ed, #fff); z-index: 1; }
        
        .medal-icon { width: 70px; height: 70px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 32px; color: #fff; margin: -65px auto 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.15); }
        .rank-1 .medal-icon { background: linear-gradient(135deg, #10b981, #047857); width: 90px; height: 90px; font-size: 42px; margin-top: -75px; border: 4px solid #fff; }
        .rank-2 .medal-icon { background: linear-gradient(135deg, #9ca3af, #4b5563); border: 4px solid #fff; }
        .rank-3 .medal-icon { background: linear-gradient(135deg, #f97316, #c2410c); border: 4px solid #fff; }

        .podium-card .posyandu-name { font-weight: 700; color: #1f2937; font-size: 15px; margin-bottom: 8px; min-height: 45px; display: flex; align-items: center; justify-content: center; }
        .podium-card .posyandu-yi { font-size: 26px; font-weight: 800; color: #1e3a8a; }
        .podium-card.rank-1 .posyandu-yi { color: #047857; }
        .podium-card small { color: #6b7280; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; font-weight: 600; margin-top: 5px; display: block; }

        /* TABLE STYLE */
        .card-table { background: #fff; border-radius: 16px; border: 1px solid #e5e7eb; overflow: hidden; }
        .table thead th { background: #f8fafc; color: #4b5563; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; border-bottom: 2px solid #e5e7eb; padding: 15px; }
        .table tbody td { padding: 15px; vertical-align: middle; }
        .table tbody tr:hover { background: #f8fafc; }
        
        .rank-circle { width: 32px; height: 32px; border-radius: 50%; background: #e0e7ff; color: #3730a3; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 14px; margin: 0 auto; }
        .rank-circle.rank-1 { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .rank-circle.rank-2 { background: #f3f4f6; color: #4b5563; border: 1px solid #d1d5db; }
        .rank-circle.rank-3 { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
    </style>
</head>
<body>
<div class="d-flex">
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
    </aside>

    <main class="flex-grow-1 p-4">
        <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <h3>Hasil Ranking Posyandu</h3>
                <p>Urutan prioritas berdasarkan perhitungan metode MOORA</p>
            </div>
            <button onclick="window.print()" class="btn btn-cetak">
                <i class="bi bi-printer"></i> Cetak Laporan
            </button>
        </div>

        <?php if (!$adaData): ?>
            <div class="alert alert-warning">Data hasil perhitungan belum tersedia. Silakan buka menu <b>Perhitungan MOORA</b> terlebih dahulu.</div>
        <?php else: ?>

            <!-- PODIUM -->
            <div class="podium-wrapper">
                <?php if ($juara2): ?>
                <div class="podium-card rank-2">
                    <div class="medal-icon"><i class="bi bi-person-fill"></i></div>
                    <div class="posyandu-name"><?= htmlspecialchars($juara2['nama']) ?></div>
                    <div class="posyandu-yi"><?= number_format($juara2['nilai_y'], 7) ?></div>
                    <small>Nilai Yi</small>
                </div>
                <?php endif; ?>

                <?php if ($juara1): ?>
                <div class="podium-card rank-1">
                    <div class="medal-icon"><i class="bi bi-check-lg"></i></div>
                    <div class="posyandu-name"><?= htmlspecialchars($juara1['nama']) ?></div>
                    <div class="posyandu-yi"><?= number_format($juara1['nilai_y'], 7) ?></div>
                    <small>Nilai Yi</small>
                </div>
                <?php endif; ?>

                <?php if ($juara3): ?>
                <div class="podium-card rank-3">
                    <div class="medal-icon"><i class="bi bi-person-fill"></i></div>
                    <div class="posyandu-name"><?= htmlspecialchars($juara3['nama']) ?></div>
                    <div class="posyandu-yi"><?= number_format($juara3['nilai_y'], 7) ?></div>
                    <small>Nilai Yi</small>
                </div>
                <?php endif; ?>
            </div>

            <!-- TABEL PERINGKAT -->
            <div class="card-table mb-5">
                <div class="d-flex justify-content-between align-items-center p-4 border-bottom">
                    <h5 class="fw-bold mb-0 text-primary"><i class="bi bi-list-stars"></i> Tabel Peringkat Lengkap</h5>
                    <span class="badge bg-primary rounded-pill px-3 py-2">Total: <?= $totalPosyandu ?> Posyandu</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th width="100" class="text-center">Peringkat</th>
                                <th>Nama Posyandu & Alamat</th>
                                <th class="text-center" width="150">Nilai Yi</th>
                                <th class="text-center" width="150">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($hasil as $h): ?>
                                <tr>
                                    <td class="text-center">
                                        <div class="rank-circle <?= $h['ranking'] == 1 ? 'rank-1' : ($h['ranking'] == 2 ? 'rank-2' : ($h['ranking'] == 3 ? 'rank-3' : '')) ?>">
                                            <?= $h['ranking'] == 1 ? '<i class="bi bi-check-lg"></i>' : $h['ranking'] ?>
                                        </div>
                                    </td>
                                    <td>
                                        <strong class="text-dark" style="font-size:15px;"><?= htmlspecialchars($h['nama']) ?></strong><br>
                                        <small class="text-muted"><?= htmlspecialchars($h['alamat']) ?></small>
                                    </td>
                                    <td class="text-center">
                                        <span class="fw-bold text-primary" style="font-size:16px;"><?= number_format($h['nilai_y'], 7) ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?php if($h['ranking'] == 1): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill"><i class="bi bi-check-circle-fill"></i> Prioritas Utama</span>
                                        <?php elseif($h['ranking'] <= 3): ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-3 py-2 rounded-pill"><i class="bi bi-exclamation-circle-fill"></i> Prioritas Tinggi</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-2 rounded-pill"><i class="bi bi-info-circle-fill"></i> Prioritas Normal</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        <?php endif; ?>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>