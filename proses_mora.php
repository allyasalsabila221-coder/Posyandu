<?php
require 'config.php';

// 1. Ambil data
$posyandu = [];
$res = $conn->query("SELECT * FROM posyandu ORDER BY id ASC");
while ($r = $res->fetch_assoc()) $posyandu[] = $r;

$kriteria = [];
$res = $conn->query("SELECT * FROM kriteria ORDER BY id ASC");
while ($r = $res->fetch_assoc()) $kriteria[] = $r;

// Cek jika data kosong (biar ga error)
if (count($posyandu) === 0 || count($kriteria) === 0) {
    header("Location: perhitungan.php?error=kosong");
    exit;
}

// 2. Hitung divisor
$divisor = [];
foreach (['c1','c2','c3','c4'] as $c) {
    $sum = 0;
    foreach ($posyandu as $p) $sum += pow($p[$c], 2);
    $divisor[$c] = $sum > 0 ? sqrt($sum) : 1;
}

// 3. Hitung Yi
$hasil = [];
foreach ($posyandu as $p) {
    $yi = 0;
    foreach ($kriteria as $k) {
        $col = strtolower($k['kode']);
        $norm = $p[$col] / $divisor[$col];
        $nilai = $norm * $k['bobot'];
        $yi += $k['jenis'] === 'benefit' ? $nilai : -$nilai;
    }
    $hasil[] = ['id'=>$p['id'], 'yi'=>$yi];
}

// 4. Ranking
usort($hasil, fn($a,$b) => $b['yi'] <=> $a['yi']);

// 5. Simpan ke DB dengan Prepared Statement (Lebih Aman)
$conn->query("DELETE FROM hasil_moora"); // Hapus hasil lama

$stmt = $conn->prepare("INSERT INTO hasil_moora (posyandu_id, nilai_y, ranking) VALUES (?, ?, ?)");

foreach ($hasil as $i => $h) {
    $rank = $i + 1;
    $id   = intval($h['id']);
    $yi   = floatval($h['yi']);
    $stmt->bind_param("idi", $id, $yi, $rank); // i = integer, d = double
    $stmt->execute();
}
$stmt->close();

// 6. Kembali ke halaman perhitungan dengan status sukses
header("Location: perhitungan.php?success=1");
exit;