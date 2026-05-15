<?php
$host = "gateway01.eu-central-1.prod.aws.tidbcloud.com";
$user = "j9hnLWBxsqhZz3j.root";
$password = getenv('DB_PASSWORD');
$db = "karasoy_nakliyat";
$port = 4000;

ini_set('default_charset', 'UTF-8');
if (function_exists('mb_internal_encoding')) {
    mb_internal_encoding('UTF-8');
}
if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $conn = new mysqli($host, $user, $pass, $db);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    die("Veritaban&#305; ba&#287;lant&#305;s&#305; kurulamad&#305;: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}
?>
