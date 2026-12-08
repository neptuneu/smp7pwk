<?php
declare(strict_types=1);
require_once _DIR_ . '/auth.php';
require_once _DIR_ . '/koneksi.php';

$user = require_login('admin');   // hanya admin yang bisa membuka
$run  = ($_GET['run'] ?? '') === '1';
$tables = ['users', 'data_guru', 'data_siswa'];

header('Content-Type: text/plain; charset=utf-8');
echo $run ? "=== MODE EKSEKUSI ===\n\n" : "=== MODE CEK (belum mengubah apa pun) ===\n\n";

foreach ($tables as $t) {
    $col = $koneksi->query("SHOW COLUMNS FROM $t WHERE Field = 'id'")->fetch_assoc();
    if (!$col) { echo "[$t] kolom id tidak ditemukan\n"; continue; }

    $isAuto = stripos((string) $col['Extra'], 'auto_increment') !== false;
    $isPri  = $col['Key'] === 'PRI';
    echo "[$t] type={$col['Type']} key={$col['Key']} extra={$col['Extra']} => "
       . (($isAuto && $isPri) ? "OK\n" : "PERLU DIPERBAIKI\n");

    if ($isAuto && $isPri) continue;
    if (!$run) continue;

    try {
        // Bersihkan baris rusak (id = 0) lebih dulu
        if ($t === 'users') {
            $koneksi->query("DELETE FROM data_guru  WHERE user_id = 0");
            $koneksi->query("DELETE FROM data_siswa WHERE user_id = 0");
        }
        $koneksi->query("DELETE FROM $t WHERE id = 0");

        // Tambah PRIMARY KEY bila belum ada, lalu AUTO_INCREMENT
        if (!$isPri) {
            $koneksi->query("ALTER TABLE $t ADD PRIMARY KEY (id)");
        }
        $type = preg_replace('/\s+/', ' ', $col['Type']);   // pakai tipe asli kolom
        $koneksi->query("ALTER TABLE $t MODIFY id $type NOT NULL AUTO_INCREMENT");
        echo "   -> [$t] BERHASIL diperbaiki\n";
    } catch (Throwable $e) {
        echo "   -> [$t] GAGAL: " . $e->getMessage() . "\n";
    }
}