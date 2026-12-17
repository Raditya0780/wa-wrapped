<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_FILES['chat_file'])) {
    header('Location: index.php');
    exit;
}

$uploadDir = __DIR__ . '/uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

$file = $_FILES['chat_file'];
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$targetTxt = '';

// 1. Jika file berupa ZIP, ekstrak otomatis dan cari file .txt di dalamnya
if ($ext === 'zip') {
    $zipPath = $uploadDir . uniqid('wa_') . '.zip';
    move_uploaded_file($file['tmp_name'], $zipPath);

    $zip = new ZipArchive;
    if ($zip->open($zipPath) === TRUE) {
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entryName = $zip->getNameIndex($i);
            if (strtolower(pathinfo($entryName, PATHINFO_EXTENSION)) === 'txt') {
                $targetTxt = $uploadDir . uniqid('chat_') . '.txt';
                copy("zip://{$zipPath}#{$entryName}", $targetTxt);
                break;
            }
        }
        $zip->close();
    }
    unlink($zipPath); // Hapus file zip sementara
} elseif ($ext === 'txt') {
    $targetTxt = $uploadDir . uniqid('chat_') . '.txt';
    move_uploaded_file($file['tmp_name'], $targetTxt);
}

if (!$targetTxt || !file_exists($targetTxt)) {
    die("Gagal menemukan file .txt di dalam unggahan. Pastikan ekspor chat tanpa media.");
}

// 2. Panggil script Python
$scriptPath = escapeshellarg(__DIR__ . '/analisis.py');
$fileArg = escapeshellarg($targetTxt);
$command = "python {$scriptPath} {$fileArg} 2>&1";
$output = shell_exec($command);

// Hapus file txt setelah dianalisis agar privasi aman
unlink($targetTxt);

$hasil = json_decode($output, true);

if (!$hasil || isset($hasil['error'])) {
    echo "<h3>Gagal memproses chat:</h3>";
    echo "<pre>" . htmlspecialchars($output) . "</pre>";
    echo "<a href='index.php'>Kembali</a>";
    exit;
}

// Simpan hasil ke session dan arahkan ke halaman slide
$_SESSION['wa_wrapped'] = $hasil;
header('Location: hasil.php');
exit;