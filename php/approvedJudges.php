<?php
require_once __DIR__ . '/sessionGuard.php';
guardSession('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

require_once "../connect.php";

$id = $_POST['id'] ?? null;

$stmt = $con->prepare("UPDATE judges SET judgeStatus = 'approved' WHERE judgeId = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
?>