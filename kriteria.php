<?php
require 'config.php';
$data = $conn->query("SELECT * FROM kriteria ORDER BY id ASC");

// ==========================================
// DI SINI ANDA BISA MENGUBAH NAMA C1-C4 MANUAL
// ==========================================
$namaKriteriaManual = [
    'C1' => 'Kekurangan Fasilitas',
    'C2' => 'Kondisi Fasilitas',
    'C3' => 'Jumlah Pasien per-hari',
    'C4' => 'Kapasitas yang bisa dilayani'
];
// ==========================================

// Kumpulkan data dulu untuk statistik (tanpa ubah query)
$listKriteria = [];
$totalBobot = 0;
$jmlBenefit = 0;
$jmlCost = 0;
while ($k = $data->fetch_assoc()) {
    // Timpa nama dari database dengan nama manual yang kita buat di atas
    if (isset($namaKriteriaManual[$k['kode']])) {
        $k['nama'] = $namaKriteriaManual[$k['kode']];
    }
    
    $listKriteria[] = $k;
    $totalBobot += (float) $k['bobot'];
    if ($k['jenis'] === 'benefit') $jmlBenefit++;
    elseif ($k['jenis'] === 'cost') $jmlCost++;
}

$bobotValid = abs($totalBobot - 1.0) < 0.0001; // toleransi floating point
$totalPersen = $totalBobot * 100;

// Warna per kriteria (untuk progress bar)
$warnaKriteria = ['#3b82f6', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kriteria & Bobot - MOORA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1e3a8a;
            --primary-light: #2563eb;
            --bg: #f4f6fb;
        }
        body { background: var(--bg); font-family: 'Segoe UI', system-ui, sans-serif; }

        /* SIDEBAR (konsisten) */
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

        /* HEADER */
        .page-header { margin-bottom: 20px; }
        .page-header h3 { font-weight: 700; color: #1f2937; margin-bottom: 4px; }
        .page-header p { color: #6b7280; margin: 0; font-size: 13px; }

        /* MINI STAT */
        .mini-stat {
            background: #fff;
            border-radius: 12px;
            padding: 16px 18px;
            border: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            gap: 12px;
            height: 100%;
        }
        .mini-stat .icon {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: #fff;
            flex-shrink: 0;
        }
        .mini-stat .icon.blue { background: linear-gradient(135deg,#3b82f6,#1e40af); }
        .mini-stat .icon.green { background: linear-gradient(135deg,#10b981,#047857); }
        .mini-stat .icon.orange { background: linear-gradient(135deg,#f59e0b,#b45309); }
        .mini-stat .icon.red { background: linear-gradient(135deg,#ef4444,#991b1b); }
        .mini-stat small { color: #6b7280; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; }
        .mini-stat h5 { margin: 0; font-weight: 700; color: #1f2937; }

        /* CARD KRITERIA */
        .kriteria-card {
            background: #fff;
            border-radius: 16px;
            border: 1px solid #e5e7eb;
            padding: 20px;
            height: 100%;
            transition: 0.25s;
            position: relative;
            overflow: hidden;
        }
        .kriteria-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.08);
            border-color: #93c5fd;
        }
        .kriteria-card .kode-badge {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 13px;
            color: #fff;
            margin-bottom: 10px;
        }
        .kriteria-card h6 {
            font-weight: 700;
            color: #1f2937;
            font-size: 15px;
            margin-bottom: 12px;
            min-height: 40px;
        }
        .kriteria-card .bobot-besar {
            font-size: 32px;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 4px;
        }
        .kriteria-card .bobot-label {
            font-size: 12px;
            color: #6b7280;
            margin-bottom: 14px;
        }

        /* BADGE JENIS */
        .badge-benefit {
            background: #d1fae5;
            color: #065f46;
            font-size: 11px;
            padding: 4px 10px;
            border-radius: 20px;
            font-weight: 600;
        }
        .badge-cost {
            background: #fee2e2;
            color: #991b1b;
            font-size: 11px;
            padding: 4px 10px;
            border-radius: 20px;
            font-weight: 600;
        }

        /* PROGRESS */
        .progress { border-radius: 20px; background: #e5e7eb; }
        .progress-bar { border-radius: 20px; }

        /* TABEL DETAIL */
        .card-table {
            background: #fff;
            border-radius: 16px;
            border: 1px solid #e5e7eb;
            overflow: hidden;
        }
        .card-table .card-head {
            padding: 18px 22px;
            border-bottom: 1px solid #e5e7eb;
        }
        .card-table .card-head h5 { margin: 0; font-weight: 700; color: #1f2937; font-size: 15px; }
        .table thead th {
            background: #eff6ff;
            color: #1e40af;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 700;
            border-bottom: 2px solid #bfdbfe;
            white-space: nowrap;
        }
        .table tbody tr:hover { background: #f0f9ff; }
        .table td { vertical-align: middle; }

        /* INFO BOX */
        .info-box {
            background: linear-gradient(135deg, #eff6ff, #dbeafe);
            border-left: 5px solid #3b82f6;
            border-radius: 12px;
            padding: 18px 22px;
        }
        .info-box h6 { color: #1e40af; font-weight: 700; margin-bottom: 10px; }
        .info-box code {
            background: #fff;
            color: #1e40af;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 12.5px;
        }

        /* ALERT VALIDASI */
        .alert-valid {
            background: linear-gradient(135deg, #d1fae5, #a7f3d0);
            border-left: 5px solid #10b981;
            color: #065f46;
            border-radius: 12px;
        }
        .alert-invalid {
            background: linear-gradient(135deg, #fef3c7, #fde68a);
            border-left: 5px solid #f59e0b;
            color: #78350f;
            border-radius: 12px;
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
            <h3>Kriteria & Bobot</h3>
            <p>Daftar kriteria penilaian yang digunakan pada metode MOORA</p>
        </div>

        <!-- MINI STATISTIK -->
        <div class="row g-3 mb-4">
            <div class="col-md-6 col-lg-3">
                <div class="mini-stat">
                    <div class="icon blue"><i class="bi bi-sliders"></i></div>
                    <div>
                        <small>Jumlah Kriteria</small>
                        <h5><?= count($listKriteria) ?></h5>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="mini-stat">
                    <div class="icon green"><i class="bi bi-arrow-up-circle"></i></div>
                    <div>
                        <small>Kriteria Benefit</small>
                        <h5><?= $jmlBenefit ?></h5>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="mini-stat">
                    <div class="icon red"><i class="bi bi-arrow-down-circle"></i></div>
                    <div>
                        <small>Kriteria Cost</small>
                        <h5><?= $jmlCost ?></h5>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="mini-stat">
                    <div class="icon orange"><i class="bi bi-percent"></i></div>
                    <div>
                        <small>Total Bobot</small>
                        <h5><?= number_format($totalPersen, 0) ?>%</h5>
                    </div>
                </div>
            </div>
        </div>

        <!-- VALIDASI BOBOT -->
        <?php if ($bobotValid): ?>
            <div class="alert alert-valid d-flex align-items-center gap-2 mb-4">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div><strong>Bobot Valid!</strong> Total bobot seluruh kriteria = 100%. Siap untuk perhitungan MOORA.</div>
            </div>
        <?php else: ?>
            <div class="alert alert-invalid d-flex align-items-center gap-2 mb-4">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <div>
                    <strong>Perhatian!</strong> Total bobot saat ini <strong><?= number_format($totalPersen, 2) ?>%</strong>,
                    seharusnya <strong>100%</strong>. Perhitungan MOORA tetap bisa dijalankan, namun hasil kurang ideal.
                </div>
            </div>
        <?php endif; ?>

        <!-- CARD KRITERIA (visual) -->
        <div class="row g-3 mb-4">
            <?php foreach ($listKriteria as $i => $k):
                $warna = $warnaKriteria[$i % count($warnaKriteria)];
                $persen = $k['bobot'] * 100;
            ?>
                <div class="col-md-6 col-lg-3">
                    <div class="kriteria-card">
                        <span class="kode-badge" style="background: <?= $warna ?>;">
                            <?= htmlspecialchars($k['kode']) ?>
                        </span>
                        <h6><?= htmlspecialchars($k['nama']) ?></h6>

                        <div class="bobot-besar" style="color: <?= $warna ?>;">
                            <?= number_format($persen, 0) ?>%
                        </div>
                        <div class="bobot-label">Bobot kriteria</div>

                        <div class="progress mb-2" style="height: 8px;">
                            <div class="progress-bar"
                                 role="progressbar"
                                 style="width: <?= $persen ?>%; background: <?= $warna ?>;"
                                 aria-valuenow="<?= $persen ?>"
                                 aria-valuemin="0"
                                 aria-valuemax="100"></div>
                        </div>

                        <?php if ($k['jenis'] === 'benefit'): ?>
                            <span class="badge-benefit">
                                <i class="bi bi-arrow-up"></i> Benefit
                            </span>
                        <?php elseif ($k['jenis'] === 'cost'): ?>
                            <span class="badge-cost">
                                <i class="bi bi-arrow-down"></i> Cost
                            </span>
                        <?php else: ?>
                            <span class="badge bg-secondary"><?= ucfirst(htmlspecialchars($k['jenis'])) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- TABEL DETAIL -->
        <div class="card-table mb-4">
            <div class="card-head d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5><i class="bi bi-table text-primary"></i> Detail Kriteria & Bobot</h5>
                <span class="badge bg-primary">
                    <i class="bi bi-list-check"></i> <?= count($listKriteria) ?> kriteria
                </span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th style="width:60px">No</th>
                            <th style="width:80px">Kode</th>
                            <th>Nama Kriteria</th>
                            <th style="width:120px" class="text-center">Bobot</th>
                            <th style="width:120px" class="text-center">Jenis</th>
                            <th style="width:180px">Visualisasi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($listKriteria)): ?>
                        <tr>
                            <td colspan="6" class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-3 d-block mb-2"></i>
                                Belum ada data kriteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php $no = 1; foreach ($listKriteria as $i => $k):
                            $warna = $warnaKriteria[$i % count($warnaKriteria)];
                            $persen = $k['bobot'] * 100;
                        ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td>
                                    <span class="badge" style="background: <?= $warna ?>; padding: 6px 10px;">
                                        <?= htmlspecialchars($k['kode']) ?>
                                    </span>
                                </td>
                                <td><strong><?= htmlspecialchars($k['nama']) ?></strong></td>
                                <td class="text-center">
                                    <strong style="color: <?= $warna ?>;"><?= number_format($persen, 0) ?>%</strong>
                                </td>
                                <td class="text-center">
                                    <?php if ($k['jenis'] === 'benefit'): ?>
                                        <span class="badge-benefit"><i class="bi bi-arrow-up"></i> Benefit</span>
                                    <?php elseif ($k['jenis'] === 'cost'): ?>
                                        <span class="badge-cost"><i class="bi bi-arrow-down"></i> Cost</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary"><?= ucfirst(htmlspecialchars($k['jenis'])) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar"
                                             style="width: <?= $persen ?>%; background: <?= $warna ?>;"></div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- INFO RUMUS -->
        <div class="info-box">
            <h6><i class="bi bi-info-circle-fill"></i> Catatan Metode MOORA</h6>
            <ul class="mb-0 small" style="color: #1e40af;">
                <li><strong>Benefit</strong> = kriteria yang semakin besar nilainya semakin baik (menambah prioritas).</li>
                <li><strong>Cost</strong> = kriteria yang semakin kecil nilainya semakin baik (mengurangi prioritas).</li>
                <li>Rumus nilai akhir:
                    <code>Yi = Σ (x_ij_normalisasi × w_j) &nbsp;[benefit]</code>
                    <code>Yi = Σ (x_ij_normalisasi × w_j) &nbsp;[cost dikurangi]</code>
                </li>
                <li>Total bobot ideal = <strong>100%</strong> (1.00). Jika tidak 100%, hasil tetap dihitung namun kurang proporsional.</li>
            </ul>
        </div>

    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>