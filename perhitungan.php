<?php
require 'config.php';

// ==========================================
// 1. PROTEKSI & PASTIKAN TABEL ADA
// ==========================================
$conn->query("CREATE TABLE IF NOT EXISTS posyandu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(5) NOT NULL,
    nama VARCHAR(150) NOT NULL,
    alamat TEXT NOT NULL,
    c1 DECIMAL(5,2) NOT NULL,
    c2 DECIMAL(5,2) NOT NULL,
    c3 DECIMAL(5,2) NOT NULL,
    c4 DECIMAL(5,2) NOT NULL
)");

$conn->query("CREATE TABLE IF NOT EXISTS kriteria (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode VARCHAR(5) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    bobot DECIMAL(5,2) NOT NULL,
    jenis VARCHAR(10) NOT NULL
)");

$conn->query("CREATE TABLE IF NOT EXISTS hasil_moora (
    id INT AUTO_INCREMENT PRIMARY KEY,
    posyandu_id INT NOT NULL,
    nilai_y DECIMAL(15,8) NOT NULL,
    ranking INT NOT NULL,
    tanggal_hitung DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// ==========================================
// 2. PROSES HAPUS DATA
// ==========================================
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);
    $conn->query("DELETE FROM posyandu WHERE id = $id");
    header("Location: perhitungan.php?pesan=hapus");
    exit;
}

// ==========================================
// 3. PROSES EDIT DATA
// ==========================================
if (isset($_POST['edit_posyandu'])) {
    $id = intval($_POST['id']);
    $nama = trim($_POST['nama']);
    $alamat = trim($_POST['alamat']);
    $c1   = is_numeric($_POST['c1']) ? (float)$_POST['c1'] : 0;
    $c2   = is_numeric($_POST['c2']) ? (float)$_POST['c2'] : 0;
    $c3   = is_numeric($_POST['c3']) ? (float)$_POST['c3'] : 0;
    $c4   = is_numeric($_POST['c4']) ? (float)$_POST['c4'] : 0;

    $stmt = $conn->prepare("UPDATE posyandu SET nama=?, alamat=?, c1=?, c2=?, c3=?, c4=? WHERE id=?");
    $stmt->bind_param("ssddddi", $nama, $alamat, $c1, $c2, $c3, $c4, $id);
    $stmt->execute();
    
    header("Location: perhitungan.php?pesan=edit");
    exit;
}

// ==========================================
// 4. AMBIL DATA DARI DATABASE
// ==========================================
$posyandu = [];
$res = $conn->query("SELECT * FROM posyandu ORDER BY id ASC");
while ($r = $res->fetch_assoc()) $posyandu[] = $r;

$kriteria = [];
$res = $conn->query("SELECT * FROM kriteria ORDER BY id ASC");
while ($r = $res->fetch_assoc()) $kriteria[] = $r;

$adaData = count($posyandu) > 0 && count($kriteria) > 0;

// Variabel penampung
$normal = [];
$terbobot = [];
$hasilYi = [];

// ==========================================
// 5. HITUNG MOORA & SIMPAN KE DATABASE
// ==========================================
if ($adaData) {
    // A. Hitung Divisor (Pembagi) -> √(Σ xij²)
    $divisor = [];
    foreach (['c1','c2','c3','c4'] as $c) {
        $sum = 0;
        foreach ($posyandu as $p) $sum += pow((float)$p[$c], 2);
        $divisor[$c] = $sum > 0 ? sqrt($sum) : 1;
    }

    // B. Normalisasi x*ij = xij / √(Σ xij²)
    foreach ($posyandu as $p) {
        $row = ['id'=>$p['id'], 'kode'=>$p['kode'], 'nama'=>$p['nama'], 'alamat'=>$p['alamat']];
        foreach (['c1','c2','c3','c4'] as $c) {
            $row[$c] = (float)$p[$c] / $divisor[$c];
        }
        $normal[] = $row;
    }

    // C. Terbobot & Yi
    foreach ($normal as $n) {
        $row = ['id'=>$n['id'], 'kode'=>$n['kode'], 'nama'=>$n['nama'], 'alamat'=>$n['alamat']];
        $yiMax = 0; $yiMin = 0;
        foreach ($kriteria as $k) {
            $col = strtolower($k['kode']);
            $nilai = $n[$col] * (float)$k['bobot'];
            $row[$col] = $nilai;
            if ($k['jenis'] === 'benefit') $yiMax += $nilai;
            else $yiMin += $nilai;
        }
        $row['yi_max'] = $yiMax;
        $row['yi_min'] = $yiMin;
        $row['yi'] = $yiMax - $yiMin; // Yi (Max-Min)
        
        $terbobot[] = $row;
        $hasilYi[] = [
            'id'=>$n['id'], 'kode'=>$n['kode'], 'nama'=>$n['nama'], 'alamat'=>$n['alamat'], 
            'yi_max'=>$yiMax, 'yi_min'=>$yiMin, 'yi'=>$row['yi']
        ];
    }

    // D. Ranking (Descending, Tie-Break pakai KODE A1-A13 seperti Excel)
    usort($hasilYi, function($a, $b) {
        if ($b['yi'] == $a['yi']) {
            return strcmp($a['kode'], $b['kode']);
        }
        return $b['yi'] <=> $a['yi'];
    });
    
    foreach ($hasilYi as $i => &$h) $h['ranking'] = $i + 1;
    unset($h);

    // E. Simpan Hasil ke Database
    $conn->query("DELETE FROM hasil_moora"); 
    $stmt = $conn->prepare("INSERT INTO hasil_moora (posyandu_id, nilai_y, ranking) VALUES (?, ?, ?)");
    foreach ($hasilYi as $h) {
        $id = intval($h['id']);
        $nilai = floatval($h['yi']);
        $rank = intval($h['ranking']);
        $stmt->bind_param("idi", $id, $nilai, $rank);
        $stmt->execute();
    }
    $stmt->close();
}

// Ambil Juara 1, 2, 3 untuk Podium
$juara1 = $adaData ? ($hasilYi[0] ?? null) : null;
$juara2 = ($adaData && count($hasilYi) > 1) ? $hasilYi[1] : null;
$juara3 = ($adaData && count($hasilYi) > 2) ? $hasilYi[2] : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perhitungan & Ranking MOORA</title>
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
        
        .btn-hitung { background: linear-gradient(135deg,#3b82f6,#1e40af); border: none; border-radius: 12px; padding: 12px 28px; font-weight: 700; font-size: 15px; color: #fff; box-shadow: 0 6px 16px rgba(37,99,235,0.35); transition: 0.2s; }
        .btn-hitung:hover { transform: translateY(-2px); box-shadow: 0 10px 24px rgba(37,99,235,0.45); color: #fff; }

        .section-title { display: flex; align-items: center; gap: 10px; margin: 28px 0 14px; padding: 12px 18px; border-radius: 12px; color: #fff; font-weight: 700; }
        .section-title .badge-num { background: rgba(255,255,255,0.25); width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 14px; flex-shrink: 0; }
        .st-blue   { background: linear-gradient(135deg,#3b82f6,#1e40af); }
        .st-green  { background: linear-gradient(135deg,#10b981,#047857); }
        .st-yellow { background: linear-gradient(135deg,#f59e0b,#b45309); }
        .st-gold   { background: linear-gradient(135deg,#fbbf24,#b45309); }
        .st-red    { background: linear-gradient(135deg,#ef4444,#b91c1c); }

        .card-table { background: #fff; border-radius: 16px; border: 1px solid #e5e7eb; overflow: hidden; margin-bottom: 8px; }
        .table { margin-bottom: 0; }
        .table thead th { font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700; border-bottom: 2px solid; white-space: nowrap; position: sticky; top: 0; z-index: 2; }
        .tbl-blue thead th   { background: #eff6ff; color: #1e40af; border-color: #bfdbfe; }
        .tbl-green thead th  { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
        .tbl-yellow thead th { background: #fffbeb; color: #b45309; border-color: #fde68a; }
        .tbl-gold thead th   { background: #fef3c7; color: #92400e; border-color: #fde68a; }
        .tbl-red thead th    { background: #fef2f2; color: #991b1b; border-color: #fecaca; }
        
        .table tbody tr:hover { background: #f8fafc; }
        .table td { vertical-align: middle; }
        .val-cell { font-variant-numeric: tabular-nums; font-weight: 600; }
        .val-yi { font-size: 16px; font-weight: 800; }

        /* PODIUM */
        .podium-wrapper { display: flex; align-items: flex-end; justify-content: center; gap: 15px; margin: 20px 0 30px; padding-top: 20px; }
        .podium-card { background: #fff; border-radius: 16px; padding: 20px; text-align: center; width: 220px; position: relative; transition: 0.3s; box-shadow: 0 4px 15px rgba(0,0,0,0.05); border: 1px solid #e5e7eb; }
        .podium-card:hover { transform: translateY(-5px); box-shadow: 0 12px 25px rgba(0,0,0,0.1); z-index: 10; }
        .podium-card.rank-1 { border: 2px solid #fbbf24; background: linear-gradient(180deg, #fffbeb, #fff); margin-bottom: 20px; z-index: 3; }
        .podium-card.rank-2 { border: 2px solid #9ca3af; background: linear-gradient(180deg, #f9fafb, #fff); z-index: 2; }
        .podium-card.rank-3 { border: 2px solid #d97706; background: linear-gradient(180deg, #fff7ed, #fff); z-index: 1; }
        
        .medal-icon { width: 64px; height: 64px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 28px; color: #fff; margin: -45px auto 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.2); }
        .rank-1 .medal-icon { background: linear-gradient(135deg, #fbbf24, #d97706); width: 80px; height: 80px; font-size: 36px; margin-top: -55px;}
        .rank-2 .medal-icon { background: linear-gradient(135deg, #9ca3af, #6b7280); }
        .rank-3 .medal-icon { background: linear-gradient(135deg, #fb923c, #c2410c); }

        .podium-card .posyandu-name { font-weight: 700; color: #1f2937; font-size: 14px; margin-bottom: 4px; min-height: 40px; display: flex; align-items: center; justify-content: center;}
        .podium-card .posyandu-yi { font-size: 22px; font-weight: 800; color: #1e40af; }
        .podium-card.rank-1 .posyandu-yi { color: #b45309; }
        .podium-card small { color: #6b7280; font-size: 11px; text-transform: uppercase; letter-spacing: 1px; }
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
        <?php if (isset($_GET['pesan'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle-fill"></i> Data berhasil <?= $_GET['pesan'] == 'hapus' ? 'dihapus' : 'diperbarui' ?> dan perhitungan MOORA telah disesuaikan!
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <h3>Perhitungan & Ranking MOORA</h3>
                <p>Sistem Pendukung Keputusan Prioritas Posyandu</p>
            </div>
            <a href="perhitungan.php" class="btn btn-hitung">
                <i class="bi bi-arrow-clockwise"></i> Hitung Ulang
            </a>
        </div>

        <?php if (!$adaData): ?>
            <div class="alert alert-warning">Data Posyandu atau Kriteria masih kosong.</div>
        <?php else: ?>
            
            <!-- TAHAP 1 -->
            <div class="section-title st-blue">
                <div class="badge-num">1</div>
                <span>Matriks Keputusan Awal</span>
                <small>Data Posyandu & Alamat</small>
            </div>
            <div class="card-table">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm tbl-blue">
                        <thead>
                            <tr>
                                <th style="width:50px">No</th>
                                <th>Nama Posyandu</th>
                                <th>Lokasi/Dusun</th>
                                <th class="text-center">C1</th>
                                <th class="text-center">C2</th>
                                <th class="text-center">C3</th>
                                <th class="text-center">C4</th>
                                <th class="text-center" style="width:120px">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no=1; foreach ($posyandu as $p): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= htmlspecialchars($p['nama']) ?></strong></td>
                                    <td><small><?= htmlspecialchars($p['alamat']) ?></small></td>
                                    <td class="text-center val-cell"><?= $p['c1'] ?></td>
                                    <td class="text-center val-cell"><?= $p['c2'] ?></td>
                                    <td class="text-center val-cell"><?= $p['c3'] ?></td>
                                    <td class="text-center val-cell"><?= $p['c4'] ?></td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#edit<?= $p['id'] ?>"><i class="bi bi-pencil"></i></button>
                                        <a href="perhitungan.php?hapus=<?= $p['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus <?= htmlspecialchars($p['nama']) ?>?')"><i class="bi bi-trash"></i></a>
                                    </td>
                                </tr>

                                <!-- Modal Edit -->
                                <div class="modal fade" id="edit<?= $p['id'] ?>">
                                    <div class="modal-dialog modal-dialog-centered modal-lg">
                                        <div class="modal-content">
                                            <form method="post">
                                                <div class="modal-header bg-warning">
                                                    <h5 class="modal-title text-dark fw-bold">Edit Data Posyandu</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Nama Posyandu</label>
                                                        <input type="text" name="nama" class="form-control" value="<?= htmlspecialchars($p['nama']) ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Lokasi/Dusun</label>
                                                        <input type="text" name="alamat" class="form-control" value="<?= htmlspecialchars($p['alamat']) ?>" required>
                                                    </div>
                                                    <div class="row g-2">
                                                        <div class="col"><label class="form-label">C1</label><input type="number" step="0.01" name="c1" class="form-control" value="<?= $p['c1'] ?>"></div>
                                                        <div class="col"><label class="form-label">C2</label><input type="number" step="0.01" name="c2" class="form-control" value="<?= $p['c2'] ?>"></div>
                                                    </div>
                                                    <div class="row g-2 mt-1">
                                                        <div class="col"><label class="form-label">C3</label><input type="number" step="0.01" name="c3" class="form-control" value="<?= $p['c3'] ?>"></div>
                                                        <div class="col"><label class="form-label">C4</label><input type="number" step="0.01" name="c4" class="form-control" value="<?= $p['c4'] ?>"></div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                    <button type="submit" name="edit_posyandu" class="btn btn-warning text-dark fw-bold">Simpan & Hitung</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAHAP 2 -->
            <div class="section-title st-green">
                <div class="badge-num">2</div>
                <span>Hasil Normalisasi</span>
                <small>x / √Σx²</small>
            </div>
            <div class="card-table">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm tbl-green">
                        <thead>
                            <tr>
                                <th width="50">No</th>
                                <th>Nama Posyandu</th>
                                <th class="text-center">C1</th>
                                <th class="text-center">C2</th>
                                <th class="text-center">C3</th>
                                <th class="text-center">C4</th>
                                <th class="text-center" style="width:120px">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no=1; foreach ($normal as $n): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= htmlspecialchars($n['nama']) ?></strong></td>
                                    <td class="text-center val-cell"><?= number_format($n['c1'], 7) ?></td>
                                    <td class="text-center val-cell"><?= number_format($n['c2'], 7) ?></td>
                                    <td class="text-center val-cell"><?= number_format($n['c3'], 7) ?></td>
                                    <td class="text-center val-cell"><?= number_format($n['c4'], 7) ?></td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#edit<?= $n['id'] ?>"><i class="bi bi-pencil"></i></button>
                                        <a href="perhitungan.php?hapus=<?= $n['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus <?= htmlspecialchars($n['nama']) ?>?')"><i class="bi bi-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAHAP 3 -->
            <div class="section-title st-yellow">
                <div class="badge-num">3</div>
                <span>Normalisasi × Bobot</span>
            </div>
            <div class="card-table">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm tbl-yellow">
                        <thead>
                            <tr>
                                <th width="50">No</th>
                                <th>Nama Posyandu</th>
                                <th class="text-center">C1</th>
                                <th class="text-center">C2</th>
                                <th class="text-center">C3</th>
                                <th class="text-center">C4</th>
                                <th class="text-center" style="width:120px">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no=1; foreach ($terbobot as $t): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= htmlspecialchars($t['nama']) ?></strong></td>
                                    <td class="text-center val-cell"><?= number_format($t['c1'], 7) ?></td>
                                    <td class="text-center val-cell"><?= number_format($t['c2'], 7) ?></td>
                                    <td class="text-center val-cell"><?= number_format($t['c3'], 7) ?></td>
                                    <td class="text-center val-cell"><?= number_format($t['c4'], 7) ?></td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#edit<?= $t['id'] ?>"><i class="bi bi-pencil"></i></button>
                                        <a href="perhitungan.php?hapus=<?= $t['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus <?= htmlspecialchars($t['nama']) ?>?')"><i class="bi bi-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAHAP 4: TABEL HASIL AKHIR MAX-MIN & RANKING -->
            <div class="section-title st-red">
                <div class="badge-num">4</div>
                <span>Hasil Akhir Preferensi (Yi) & Ranking</span>
            </div>
            <div class="card-table mb-4">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm tbl-red">
                        <thead>
                            <tr>
                                <th class="text-center" style="width:80px;">Kode</th>
                                <th class="text-center">Maximum</th>
                                <th class="text-center">Minimum</th>
                                <th class="text-center">Yi (Max-Min)</th>
                                <th class="text-center">Ranking</th>
                                <th>Nama Alternatif</th>
                                <th class="text-center">Urutan (tie-break)</th>
                                <th class="text-center" style="width:120px">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($hasilYi as $h): ?>
                                <tr>
                                    <td class="text-center fw-bold"><?= htmlspecialchars($h['kode']) ?></td>
                                    <!-- DIUBAH KE 7 DESIMAL SESUAI EXCEL -->
                                    <td class="text-center val-cell"><?= number_format($h['yi_max'], 7) ?></td>
                                    <td class="text-center val-cell"><?= number_format($h['yi_min'], 7) ?></td>
                                    <td class="text-center val-cell fw-bold text-primary"><?= number_format($h['yi'], 7) ?></td>
                                    <td class="text-center fw-bold"><?= $h['ranking'] ?></td>
                                    <td><strong><?= htmlspecialchars($h['nama']) ?></strong></td>
                                    <td class="text-center"><?= $h['ranking'] ?></td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#edit<?= $h['id'] ?>"><i class="bi bi-pencil"></i></button>
                                        <a href="perhitungan.php?hapus=<?= $h['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus <?= htmlspecialchars($h['nama']) ?>?')"><i class="bi bi-trash"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- PODIUM (DIUBAH KE 7 DESIMAL SESUAI EXCEL) -->
            <div class="podium-wrapper mt-5">
                <?php if ($juara2): ?>
                <div class="podium-card rank-2">
                    <div class="medal-icon"><i class="bi bi-award-fill"></i></div>
                    <div class="posyandu-name"><?= htmlspecialchars($juara2['nama']) ?></div>
                    <div class="posyandu-yi"><?= number_format($juara2['yi'], 7) ?></div>
                    <small>Peringkat 2</small>
                </div>
                <?php endif; ?>

                <?php if ($juara1): ?>
                <div class="podium-card rank-1">
                    <div class="medal-icon"><i class="bi bi-trophy-fill"></i></div>
                    <div class="posyandu-name"><?= htmlspecialchars($juara1['nama']) ?></div>
                    <div class="posyandu-yi"><?= number_format($juara1['yi'], 7) ?></div>
                    <small>Peringkat 1</small>
                </div>
                <?php endif; ?>

                <?php if ($juara3): ?>
                <div class="podium-card rank-3">
                    <div class="medal-icon"><i class="bi bi-award-fill"></i></div>
                    <div class="posyandu-name"><?= htmlspecialchars($juara3['nama']) ?></div>
                    <div class="posyandu-yi"><?= number_format($juara3['yi'], 7) ?></div>
                    <small>Peringkat 3</small>
                </div>
                <?php endif; ?>
            </div>

        <?php endif; ?>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>