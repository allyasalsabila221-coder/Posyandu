<?php
require 'config.php';
$data = $conn->query("SELECT * FROM posyandu ORDER BY id ASC");

// Ambil nama kriteria untuk label dinamis (hanya untuk tampilan)
$kriteriaLabel = [];
$resK = $conn->query("SELECT kode, nama FROM kriteria ORDER BY id ASC");
while ($k = $resK->fetch_assoc()) {
    $kriteriaLabel[$k['kode']] = $k['nama'];
}

$total = $conn->query("SELECT COUNT(*) AS t FROM posyandu")->fetch_assoc()['t'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Posyandu - MOORA</title>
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
            min-height: 100vh; width: 250px;
            background: linear-gradient(180deg, #1e3a8a 0%, #1e40af 100%);
            position: sticky; top: 0; transition: all 0.3s;
        }
        .sidebar-brand { color: #fff; padding: 22px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-brand h4 { margin: 0; font-weight: 700; }
        .sidebar-brand small { color: #93c5fd; font-size: 11px; letter-spacing: 1px; }
        .sidebar a {
            color: #cbd5e1; text-decoration: none; padding: 12px 20px;
            display: flex; align-items: center; gap: 10px; font-size: 14px;
            border-left: 3px solid transparent; transition: 0.2s;
        }
        .sidebar a:hover { background: rgba(37,99,235,0.3); color: #fff; border-left-color: #60a5fa; }
        .sidebar a.active { background: var(--primary-light); color: #fff; border-left-color: #fbbf24; font-weight: 600; }
        .sidebar-footer {
            position: absolute; bottom: 0; width: 100%; padding: 15px 20px;
            color: #93c5fd; font-size: 11px; border-top: 1px solid rgba(255,255,255,0.1);
        }

        /* HEADER */
        .page-header { margin-bottom: 20px; }
        .page-header h3 { font-weight: 700; color: #1f2937; margin-bottom: 4px; }
        .page-header p { color: #6b7280; margin: 0; font-size: 13px; }

        /* MINI STAT */
        .mini-stat {
            background: #fff; border-radius: 12px; padding: 14px 18px;
            border: 1px solid #e5e7eb; display: flex; align-items: center; gap: 12px;
        }
        .mini-stat .icon {
            width: 42px; height: 42px; border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px; color: #fff;
        }
        .mini-stat .icon.blue { background: linear-gradient(135deg,#3b82f6,#1e40af); }
        .mini-stat .icon.green { background: linear-gradient(135deg,#10b981,#047857); }
        .mini-stat small { color: #6b7280; font-size: 11px; text-transform: uppercase; letter-spacing: 0.5px; }
        .mini-stat h5 { margin: 0; font-weight: 700; color: #1f2937; }

        /* TABLE CARD */
        .card-table { background: #fff; border-radius: 16px; border: 1px solid #e5e7eb; overflow: hidden; }
        .card-table .card-head {
            padding: 18px 22px; border-bottom: 1px solid #e5e7eb;
            display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap;
        }
        .card-table .card-head h5 { margin: 0; font-weight: 700; color: #1f2937; }
        
        .search-box { position: relative; max-width: 260px; width: 100%; }
        .search-box i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #9ca3af; }
        .search-box input { padding-left: 34px; border-radius: 10px; border: 1px solid #e5e7eb; }
        .search-box input:focus { border-color: #93c5fd; box-shadow: 0 0 0 3px rgba(59,130,246,0.15); }

        /* TABLE */
        .table thead th {
            background: #eff6ff; color: #1e40af; font-size: 12px;
            text-transform: uppercase; letter-spacing: 0.5px; font-weight: 700;
            border-bottom: 2px solid #bfdbfe; white-space: nowrap;
        }
        .table tbody tr:hover { background: #f0f9ff; }
        .table td { vertical-align: middle; }
        .badge-c { font-size: 10px; padding: 2px 6px; border-radius: 6px; background: #dbeafe; color: #1e40af; font-weight: 600; cursor: help; }
        .nilai-cell { font-weight: 600; color: #1f2937; }
        .btn-aksi { white-space: nowrap; }

        /* BUTTON TAMBAH */
        .btn-tambah {
            background: linear-gradient(135deg,#3b82f6,#1e40af); border: none;
            border-radius: 10px; padding: 8px 18px; font-weight: 600;
            box-shadow: 0 4px 10px rgba(37,99,235,0.3);
        }
        .btn-tambah:hover { box-shadow: 0 6px 16px rgba(37,99,235,0.4); }

        /* MODAL */
        .modal-header.bg-primary { background: linear-gradient(135deg,#3b82f6,#1e40af) !important; }
        .modal-header.bg-success { background: linear-gradient(135deg,#10b981,#047857) !important; }
        .modal-header h5 { color: #fff; font-weight: 700; }
        .modal-header .btn-close { filter: invert(1); }

        /* EMPTY STATE */
        .empty-state { text-align: center; padding: 40px 20px; color: #9ca3af; }
        .empty-state i { font-size: 48px; opacity: 0.4; }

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
        <!-- FLASH MESSAGE -->
        <?php if (!empty($_SESSION['flash'])): ?>
            <div class="alert alert-<?= $_SESSION['flash']['tipe'] ?> alert-dismissible fade show">
                <i class="bi bi-info-circle-fill"></i> <?= $_SESSION['flash']['pesan'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['flash']); ?>
        <?php endif; ?>

        <!-- HEADER -->
        <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h3>Data Posyandu</h3>
                <p>Kelola daftar posyandu beserta nilai kriteria (C1–C4)</p>
            </div>
            <button class="btn btn-primary btn-tambah" data-bs-toggle="modal" data-bs-target="#tambahModal">
                <i class="bi bi-plus-circle"></i> Tambah Posyandu
            </button>
        </div>

        <!-- MINI STATISTIK -->
        <div class="row g-3 mb-3">
            <div class="col-md-6 col-lg-3">
                <div class="mini-stat">
                    <div class="icon blue"><i class="bi bi-house-heart"></i></div>
                    <div>
                        <small>Total Posyandu</small>
                        <h5><?= $total ?></h5>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="mini-stat">
                    <div class="icon green"><i class="bi bi-sliders"></i></div>
                    <div>
                        <small>Kriteria Dinilai</small>
                        <h5><?= count($kriteriaLabel) ?></h5>
                    </div>
                </div>
            </div>
        </div>

        <!-- TABEL -->
        <div class="card-table">
            <div class="card-head">
                <h5><i class="bi bi-table text-primary"></i> Daftar Posyandu</h5>
                <div class="search-box">
                    <i class="bi bi-search"></i>
                    <input type="text" id="searchInput" class="form-control form-control-sm" placeholder="Cari nama posyandu...">
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="tabelPosyandu">
                    <thead>
                        <tr>
                            <th style="width:50px">No</th>
                            <th>Nama Posyandu & Alamat</th>
                            <th class="text-center">C1 <span class="badge-c" title="<?= htmlspecialchars($kriteriaLabel['C1'] ?? 'C1') ?>">?</span></th>
                            <th class="text-center">C2 <span class="badge-c" title="<?= htmlspecialchars($kriteriaLabel['C2'] ?? 'C2') ?>">?</span></th>
                            <th class="text-center">C3 <span class="badge-c" title="<?= htmlspecialchars($kriteriaLabel['C3'] ?? 'C3') ?>">?</span></th>
                            <th class="text-center">C4 <span class="badge-c" title="<?= htmlspecialchars($kriteriaLabel['C4'] ?? 'C4') ?>">?</span></th>
                            <th class="text-center" style="width:140px">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($total == 0): ?>
                        <tr><td colspan="7"><div class="empty-state"><i class="bi bi-inbox"></i><p class="mt-2 mb-0">Belum ada data posyandu.</p></div></td></tr>
                    <?php else: ?>
                        <?php $no=1; while($r = $data->fetch_assoc()): ?>
                            <tr class="row-data">
                                <td><?= $no++ ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($r['nama']) ?></strong><br>
                                    <small class="text-muted"><i class="bi bi-geo-alt"></i> <?= htmlspecialchars($r['alamat'] ?? '-') ?></small>
                                </td>
                                <td class="text-center nilai-cell"><?= number_format($r['c1'], 2) ?></td>
                                <td class="text-center nilai-cell"><?= number_format($r['c2'], 2) ?></td>
                                <td class="text-center nilai-cell"><?= number_format($r['c3'], 2) ?></td>
                                <td class="text-center nilai-cell"><?= number_format($r['c4'], 2) ?></td>
                                <td class="text-center btn-aksi">
                                    <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#edit<?= $r['id'] ?>"><i class="bi bi-pencil-square"></i> Edit</button>
                                    <a href="proses_posyandu.php?hapus=<?= $r['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus data posyandu: <?= htmlspecialchars($r['nama']) ?>?')"><i class="bi bi-trash"></i> Hapus</a>
                                </td>
                            </tr>

                            <!-- Modal Edit -->
                            <div class="modal fade" id="edit<?= $r['id'] ?>">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content border-0 shadow">
                                        <form method="post" action="proses_posyandu.php">
                                            <div class="modal-header bg-primary">
                                                <h5><i class="bi bi-pencil-square"></i> Edit Posyandu</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                                <input type="hidden" name="aksi" value="edit">
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Nama Posyandu</label>
                                                    <input class="form-control" name="nama" value="<?= htmlspecialchars($r['nama']) ?>" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label fw-semibold">Alamat</label>
                                                    <input class="form-control" name="alamat" value="<?= htmlspecialchars($r['alamat'] ?? '') ?>" placeholder="Contoh: Jl. Melati No. 12">
                                                </div>
                                                <div class="row g-2">
                                                    <div class="col"><label class="form-label fw-semibold">C1 <small class="text-muted"><?= htmlspecialchars($kriteriaLabel['C1'] ?? '') ?></small></label><input class="form-control" type="number" step="0.01" name="c1" value="<?= $r['c1'] ?>"></div>
                                                    <div class="col"><label class="form-label fw-semibold">C2 <small class="text-muted"><?= htmlspecialchars($kriteriaLabel['C2'] ?? '') ?></small></label><input class="form-control" type="number" step="0.01" name="c2" value="<?= $r['c2'] ?>"></div>
                                                </div>
                                                <div class="row g-2 mt-1">
                                                    <div class="col"><label class="form-label fw-semibold">C3 <small class="text-muted"><?= htmlspecialchars($kriteriaLabel['C3'] ?? '') ?></small></label><input class="form-control" type="number" step="0.01" name="c3" value="<?= $r['c3'] ?>"></div>
                                                    <div class="col"><label class="form-label fw-semibold">C4 <small class="text-muted"><?= htmlspecialchars($kriteriaLabel['C4'] ?? '') ?></small></label><input class="form-control" type="number" step="0.01" name="c4" value="<?= $r['c4'] ?>"></div>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                                                <button class="btn btn-success"><i class="bi bi-save"></i> Simpan Perubahan</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<!-- Modal Tambah -->
<div class="modal fade" id="tambahModal">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <form method="post" action="proses_posyandu.php">
                <div class="modal-header bg-success">
                    <h5><i class="bi bi-plus-circle"></i> Tambah Posyandu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="aksi" value="tambah">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Posyandu</label>
                        <input class="form-control" name="nama" placeholder="Contoh: Posyandu Melati" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Alamat</label>
                        <input class="form-control" name="alamat" placeholder="Contoh: Jl. Melati No. 12, RT 01/RW 02">
                    </div>
                    <div class="row g-2">
                        <div class="col"><label class="form-label fw-semibold">C1 <small class="text-muted"><?= htmlspecialchars($kriteriaLabel['C1'] ?? '') ?></small></label><input class="form-control" type="number" step="0.01" name="c1" value="0"></div>
                        <div class="col"><label class="form-label fw-semibold">C2 <small class="text-muted"><?= htmlspecialchars($kriteriaLabel['C2'] ?? '') ?></small></label><input class="form-control" type="number" step="0.01" name="c2" value="0"></div>
                    </div>
                    <div class="row g-2 mt-1">
                        <div class="col"><label class="form-label fw-semibold">C3 <small class="text-muted"><?= htmlspecialchars($kriteriaLabel['C3'] ?? '') ?></small></label><input class="form-control" type="number" step="0.01" name="c3" value="0"></div>
                        <div class="col"><label class="form-label fw-semibold">C4 <small class="text-muted"><?= htmlspecialchars($kriteriaLabel['C4'] ?? '') ?></small></label><input class="form-control" type="number" step="0.01" name="c4" value="0"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Fitur pencarian (Nama & Alamat)
    document.getElementById('searchInput').addEventListener('keyup', function () {
        const keyword = this.value.toLowerCase();
        document.querySelectorAll('#tabelPosyandu tbody tr.row-data').forEach(function (row) {
            const teksKolom2 = row.cells[1].textContent.toLowerCase();
            row.style.display = teksKolom2.includes(keyword) ? '' : 'none';
        });
    });
</script>
</body>
</html>