<?php

session_start();
require_once "../connect.php";
header('Content-Type: application/json'); // Tell the browser we are sending JSON

$username = $_POST['participantUsername'] ?? '';
$name = $_POST['participantName'] ?? '';
$password = $_POST['participantPassword'] ?? '';
$confirmPassword = $_POST['confirmParticipantPassword'] ?? '';
$age = $_POST['participantAge'] ?? '';
$email = $_POST['participantEmail'] ?? '';
$role     = $_POST['role'] ?? '';


// 1. Basic Validation
if ($password !== $confirmPassword) {
    echo json_encode(['status' => 'error', 'message' => 'Passwords do not match!']);
    exit;
}

$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

if ($role === 'participant'){
    
    //Check if username exists (Prepared Statement)
    $stmt = $con->prepare("SELECT usernamePeserta FROM user WHERE usernamePeserta = ?");
    $stmt->bind_param("s", $username); // "s" means string
    $stmt->execute();
    $result = $stmt->get_result();


    if ($result->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Username already taken.']);
        exit;
    } 

    $insert = $con->prepare("INSERT INTO user (usernamePeserta, namaPeserta, kataLaluanPeserta, umurPeserta, emelPeserta) VALUES (?, ?, ?, ?, ?)");
    $insert->bind_param("sssis", $username, $name, $hashedPassword, $age, $email);
    if ($insert->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Registration successful!']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error.']);
    }
}


elseif ($role === 'judge') {

    // Check if username exists
    $stmt = $con->prepare("SELECT judgeUsername FROM judges WHERE judgeUsername = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Username already taken.']);
        exit;
    }

    $insert = $con->prepare("
        INSERT INTO judges (judgeName, judgeUsername, judgePassword, judgeEmail, judgeAge)
        VALUES (?, ?, ?, ?, ?)
    ");
    $insert->bind_param("ssssi", $name, $username, $hashedPassword, $email, $age);

    if ($insert->execute()) {
        echo json_encode([
            'status' => 'pending',
            'message' => 'Your judge account is pending admin approval.'
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error.']);
    }
}
else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid role specified.']);
}

?>