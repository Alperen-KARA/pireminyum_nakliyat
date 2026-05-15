<?php
session_start();
if (!isset($_SESSION['admin_giris'])) {
    header("Location: login.php");
    exit();
}

include 'baglan.php';

$allowedTables = [
    'teklifler' => ['key' => 'id', 'type' => 'i'],
    'stok' => ['key' => 'id', 'type' => 'i'],
    'iletisimler' => ['key' => 'id', 'type' => 'i'],
    'personel' => ['key' => 'email', 'type' => 's'],
    'araclar' => ['key' => 'id', 'type' => 'i']
];

$table = $_GET['tablo'] ?? '';
if (!isset($allowedTables[$table])) {
    header("Location: yonetim.php");
    exit();
}

$config = $allowedTables[$table];
$key = $config['key'];
if (!isset($_GET[$key])) {
    header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'yonetim.php'));
    exit();
}

$value = $config['type'] === 'i' ? (int) $_GET[$key] : trim($_GET[$key]);
$stmt = $conn->prepare("DELETE FROM {$table} WHERE {$key} = ?");
$stmt->bind_param($config['type'], $value);
$stmt->execute();
$stmt->close();

$redirect = $_SERVER['HTTP_REFERER'] ?? 'yonetim.php';
header("Location: " . $redirect);
exit();
?>
