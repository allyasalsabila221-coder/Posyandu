<?php
require 'config.php';

// ===== Helper: set flash message =====
function setFlash($tipe, $pesan) {
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

// ===== Helper: ambil nilai numerik aman =====
function angka($val) {
    return is_numeric($val) ? (float) $val : 0;
}

// ==========================================
// AKSI HAPUS (via GET ?hapus=ID)
// ==========================================
if (isset($_GET['hapus'])) {
    $id = intval($_GET['hapus']);

    if ($id <= 0) {
        setFlash('danger', 'ID tidak valid.');
        header("Location: posyandu.php");
        exit;
    }

    // Ambil nama dulu untuk pesan notifikasi
    $stmt = $conn->prepare("SELECT nama FROM posyandu WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $hasil = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$hasil) {
        setFlash('warning', 'Data tidak ditemukan (mungkin sudah dihapus).');
        header("Location: posyandu.php");
        exit;
    }

    $stmt = $conn->prepare("DELETE FROM posyandu WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        setFlash('success', 'Posyandu <strong>' . htmlspecialchars($hasil['nama']) . '</strong> berhasil dihapus.');
    } else {
        setFlash('danger', 'Gagal menghapus data: ' . $stmt->error);
    }
    $stmt->close();

    header("Location: posyandu.php");
    exit;
}

// ==========================================
// AKSI TAMBAH / EDIT (via POST)
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $nama = trim($_POST['nama'] ?? '');
    $c1   = angka($_POST['c1'] ?? 0);
    $c2   = angka($_POST['c2'] ?? 0);
    $c3   = angka($_POST['c3'] ?? 0);
    $c4   = angka($_POST['c4'] ?? 0);

    // Validasi nama
    if ($nama === '') {
        setFlash('danger', 'Nama posyandu wajib diisi.');
        header("Location: posyandu.php");
        exit;
    }

    // ---------- TAMBAH ----------
    if ($aksi === 'tambah') {
        $stmt = $conn->prepare(
            "INSERT INTO posyandu (nama, c1, c2, c3, c4) VALUES (?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("sdddd", $nama, $c1, $c2, $c3, $c4);

        if ($stmt->execute()) {
            setFlash('success', 'Posyandu <strong>' . htmlspecialchars($nama) . '</strong> berhasil ditambahkan.');
        } else {
            setFlash('danger', 'Gagal menambah data: ' . $stmt->error);
        }
        $stmt->close();
    }

    // ---------- EDIT ----------
    elseif ($aksi === 'edit') {
        $id = intval($_POST['id'] ?? 0);

        if ($id <= 0) {
            setFlash('danger', 'ID tidak valid.');
            header("Location: posyandu.php");
            exit;
        }

        $stmt = $conn->prepare(
            "UPDATE posyandu SET nama = ?, c1 = ?, c2 = ?, c3 = ?, c4 = ? WHERE id = ?"
        );
        $stmt->bind_param("sddddi", $nama, $c1, $c2, $c3, $c4, $id);

        if ($stmt->execute()) {
            setFlash('success', 'Data <strong>' . htmlspecialchars($nama) . '</strong> berhasil diperbarui.');
        } else {
            setFlash('danger', 'Gagal memperbarui data: ' . $stmt->error);
        }
        $stmt->close();
    }

    // ---------- AKSI TIDAK DIKENAL ----------
    else {
        setFlash('warning', 'Aksi tidak dikenali.');
    }

    header("Location: posyandu.php");
    exit;
}

// Kalau file ini diakses langsung tanpa aksi apapun
header("Location: posyandu.php");
exit;