<?php
session_start();
header('Content-Type: application/json');
require_once "../connect.php";



$userIn = $_POST['participantUsername'] ?? '';
$passIn = $_POST['participantPassword'] ?? '';


// DEFINE THE ADMIN
define('ADMIN_USERNAME', 'jeevan');
define('ADMIN_PASSWORD_HASH', '$2y$10$oeWHVoqXjZTWjJ1SeQNbVuA0rdRDd1YQlbIh9pGOaIvIdvNfu5YRy'); //admin123

if ($userIn === ADMIN_USERNAME) {
    if (password_verify($passIn, ADMIN_PASSWORD_HASH)) {
        session_regenerate_id(true);
        $_SESSION['username'] = ADMIN_USERNAME;
        $_SESSION['name']     = 'Jeevan';
        $_SESSION['role']     = 'admin';
        echo json_encode([
            'status' => 'success',
            'url'    => '../html/adminDashboard.php'
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Invalid username or password.']);
    }
    exit;
}

// ----------------------------------------------------------------
// 1. CHECK STUDENT TABLE
// ----------------------------------------------------------------
$stmt = $con->prepare("SELECT kataLaluanPeserta, namaPeserta FROM user WHERE usernamePeserta = ?");
$stmt->bind_param("s", $userIn);
$stmt->execute();
$res = $stmt->get_result();

if ($res->num_rows === 1) {
    $row = $res->fetch_assoc();
    if (password_verify($passIn, $row['kataLaluanPeserta'])) {
        session_regenerate_id(true);
        // Store everything the rest of the site needs about this student
        $_SESSION['username'] = $userIn;
        $_SESSION['name']     = $row['namaPeserta'];
        $_SESSION['role']     = 'student';
        echo json_encode([
            'status' => 'success',  
            'url'    => '../html/participant-results.php'  // student dashboard
        ]);
        exit;
    }
}

// ----------------------------------------------------------------
// 2. CHECK JUDGES TABLE
// ----------------------------------------------------------------
$stmtJudge = $con->prepare("
    SELECT judgePassword, judgeName, judgeStatus 
    FROM judges 
    WHERE judgeUsername = ?
");
$stmtJudge->bind_param("s", $userIn);
$stmtJudge->execute();
$resJudge = $stmtJudge->get_result();

if ($resJudge->num_rows === 1) {
    $rowJudge = $resJudge->fetch_assoc();

    if (password_verify($passIn, $rowJudge['judgePassword'])) {

        // Correct password — now check approval status
        if ($rowJudge['judgeStatus'] === 'pending') {
            session_regenerate_id(true);
            $_SESSION['username']     = $userIn;
            $_SESSION['name']         = $rowJudge['judgeName'];
            $_SESSION['role']         = 'judge';
            $_SESSION['judgeStatus']  = 'pending';
            echo json_encode([
                'status' => 'success',
                'url'    => '../html/intro.php'
            ]);
            exit;
        }

        if ($rowJudge['judgeStatus'] === 'rejected') {
            echo json_encode([
                'status'  => 'error',
                'message' => 'Your judge application was not approved. Please contact the administrator.'
            ]);
            exit;
        }

        // judgeStatus === 'approved' — grant access
        session_regenerate_id(true);
        $_SESSION['username'] = $userIn;
        $_SESSION['name']     = $rowJudge['judgeName'];
        $_SESSION['role']     = 'judge';
        $_SESSION['judgeStatus'] = 'approved';
        echo json_encode([
            'status' => 'success',
            'url'    => '../html/judgeDashboard.php'  // judge dashboard
        ]);
        exit;
    }
}

// ----------------------------------------------------------------
// 3. NO MATCH FOUND
// ----------------------------------------------------------------
echo json_encode([
    'status'  => 'error',
    'message' => 'Invalid username or password.'
]);
