<?php
session_start();
require_once 'db.php';

// ถ้าล็อกอินอยู่แล้ว ให้เด้งไปหน้า Dashboard เลย
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username");
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && $password === $user['password_hash']) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['role'] = $user['role'];
        
        header("Location: dashboard.php");
        exit;
    } else {
        $error_message = '<div class="alert alert-danger py-2 text-center small">ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง!</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>เข้าสู่ระบบ - TPOWER ENERGY</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <!-- เรียกใช้งานไฟล์ CSS กลาง -->
    <link rel="stylesheet" href="style.css">
    <style>
        body { 
            background-color: #f4f7f6; 
            height: 100vh; 
            display: flex; 
            flex-direction: column; 
        }
        .login-container { 
            flex: 1; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
        }
        .login-card { 
            border: none; 
            border-radius: 16px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.06); 
            background: #ffffff; 
        }
    </style>
</head>
<body>

    <!-- แถบหัวเว็บแบบเรียบง่าย (Minimal Header) -->
    <nav class="navbar navbar-light bg-white shadow-sm py-2 border-bottom">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <img src="logo.jpg" alt="TPOWER ENERGY Logo" style="height: 38px; width: auto; object-fit: contain;">
            </a>
            <a href="index.php" class="btn btn-outline-dark btn-sm rounded-pill fw-bold px-3">
                <i class="bi bi-house-door me-1"></i> กลับหน้าแคตตาล็อก
            </a>
        </div>
    </nav>

    <!-- กล่องฟอร์มล็อกอินตรงกลาง -->
    <div class="login-container container my-4">
        <div class="row justify-content-center w-100">
            <div class="col-md-4">
                <div class="card login-card p-4">
                    <div class="text-center mb-4">
                        <h4 class="fw-bold text-dark mb-1">เข้าสู่ระบบหลังบ้าน</h4>
                        <p class="text-muted small">TPOWER ENERGY Stock Management</p>
                    </div>

                    <?= $error_message ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small text-secondary">ชื่อผู้ใช้งาน (Username)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-person text-muted"></i></span>
                                <input type="text" name="username" class="form-control border-start-0 bg-light" required placeholder="กรอกชื่อผู้ใช้งาน" autofocus>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label fw-semibold small text-secondary">รหัสผ่าน (Password)</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-muted"></i></span>
                                <input type="password" name="password" class="form-control border-start-0 bg-light" required placeholder="กรอกรหัสผ่าน">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-dark w-100 py-2 rounded-pill fw-bold shadow-sm">
                            <i class="bi bi-box-arrow-in-right me-1"></i> เข้าสู่ระบบ
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <!-- Footer ด้านล่าง -->
    <?php include 'footer.php'; ?>

</body>
</html>