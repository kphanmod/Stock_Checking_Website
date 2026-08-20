<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'db.php';
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    if (!empty($full_name) && !empty($username) && !empty($password) && !empty($role)) {
        try {
            // ตรวจสอบว่า Username ซ้ำหรือไม่
            $stmt_check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt_check->execute([$username]);
            
            if ($stmt_check->rowCount() > 0) {
                $message = '<div class="alert alert-danger shadow-sm rounded-3"><i class="bi bi-exclamation-triangle-fill me-1"></i> ชื่อผู้ใช้งาน (Username) นี้ถูกใช้งานไปแล้ว กรุณาใช้ชื่ออื่น</div>';
            } else {
                // เข้ารหัสรหัสผ่านเพื่อความปลอดภัยสูงสุด
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                $sql = "INSERT INTO users (full_name, username, password, role) VALUES (?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$full_name, $username, $hashed_password, $role]);

                $message = '<div class="alert alert-success shadow-sm rounded-3"><i class="bi bi-check-circle-fill me-1"></i> เพิ่มผู้ใช้งานสำเร็จเรียบร้อยแล้ว!</div>';
            }
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger shadow-sm rounded-3">เกิดข้อผิดพลาด: ' . $e->getMessage() . '</div>';
        }
    } else {
        $message = '<div class="alert alert-warning shadow-sm rounded-3">กรุณากรอกข้อมูลให้ครบทุกช่อง</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>เพิ่มผู้ใช้งานใหม่ - TPOWER ENERGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">

    <?php include 'navbar_admin.php'; ?>

    <div class="container my-5">
        <div class="col-md-7 mx-auto">
            <div class="card shadow-sm border-0 rounded-4 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="fw-bold text-dark mb-0"><i class="bi bi-person-plus-fill text-primary me-2"></i> เพิ่มผู้ใช้งานใหม่</h4>
                    <a href="user_list.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold">
                        <i class="bi bi-arrow-left me-1"></i> กลับหน้ารายชื่อ
                    </a>
                </div>

                <?= $message ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-secondary">ชื่อ - นามสกุล</label>
                        <input type="text" name="full_name" class="form-control" required placeholder="ระบุชื่อและนามสกุลพนักงาน...">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-secondary">ชื่อผู้ใช้งาน (Username สำหรับเข้าสู่ระบบ)</label>
                        <input type="text" name="username" class="form-control" required placeholder="ระบุ Username...">
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold small text-secondary">รหัสผ่าน (Password)</label>
                        <input type="password" name="password" class="form-control" required placeholder="ระบุรหัสผ่าน...">
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold small text-secondary">สิทธิ์การใช้งาน (Role)</label>
                        <select name="role" class="form-select" required>
                            <option value="Staff">Staff (พนักงานทั่วไป)</option>
                            <option value="Admin">Admin (ผู้ดูแลระบบสูงสุด)</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-dark w-100 py-2 rounded-pill fw-bold shadow-sm">
                        <i class="bi bi-save me-1"></i> บันทึกผู้ใช้งาน
                    </button>
                </form>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>