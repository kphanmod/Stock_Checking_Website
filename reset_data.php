<?php
session_start();
// ตรวจสอบความปลอดภัย: ต้องล็อกอิน และต้องมีสิทธิ์เป็น Admin เท่านั้น
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'Admin') {
    header("Location: login.php");
    exit;
}
require_once 'db.php';
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirm_reset'])) {
    try {
        // ปิดการตรวจสอบ Foreign Key เพื่อให้ลบข้อมูลได้แม้มีความสัมพันธ์กัน
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

        // 1. ลบข้อมูลจากตารางต่างๆ
        $pdo->exec("DELETE FROM inventory_transactions");
        $pdo->exec("DELETE FROM product_images");
        $pdo->exec("DELETE FROM products");
        $pdo->exec("DELETE FROM warehouses");
        
        // 2. รีเซ็ต Auto Increment ID ให้กลับไปเริ่มที่ 1
        $pdo->exec("ALTER TABLE inventory_transactions AUTO_INCREMENT = 1");
        $pdo->exec("ALTER TABLE product_images AUTO_INCREMENT = 1");
        $pdo->exec("ALTER TABLE products AUTO_INCREMENT = 1");
        $pdo->exec("ALTER TABLE warehouses AUTO_INCREMENT = 1");

        // เปิดการตรวจสอบ Foreign Key กลับมา
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

        // 3. ลบไฟล์รูปภาพจริงออกจากโฟลเดอร์ uploads/
        $upload_dir = 'uploads/';
        if (is_dir($upload_dir)) {
            $files = glob($upload_dir . '*');
            foreach ($files as $file) {
                if (is_file($file)) {
                    unlink($file);
                }
            }
        }
        
        $message = '<div class="alert alert-success shadow-sm rounded-3"><i class="bi bi-check-circle-fill me-1"></i> ล้างข้อมูลและรีเซ็ต ID ระบบเรียบร้อยแล้ว!</div>';
    
    } catch (Exception $e) {
        // เปิด Foreign Key กลับมาแม้จะ Error
        $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
        $message = '<div class="alert alert-danger shadow-sm rounded-3">เกิดข้อผิดพลาด: ' . $e->getMessage() . '</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ล้างข้อมูลในระบบ - TPOWER ENERGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">

    <?php include 'navbar_admin.php'; ?>

    <div class="container my-5">
        <div class="col-md-7 mx-auto">
            <div class="card shadow-sm border-0 rounded-4 p-4 border-top border-danger border-4">
                <div class="text-center mb-4">
                    <div class="text-danger display-4 mb-2"><i class="bi bi-exclamation-triangle-fill"></i></div>
                    <h3 class="fw-bold text-dark">ระบบล้างข้อมูลและรีเซ็ต ID</h3>
                    <p class="text-muted small">ฟังก์ชันนี้สำหรับเคลียร์ข้อมูลทดสอบ และเริ่มเลข ID ใหม่</p>
                </div>

                <?= $message ?>

                <div class="alert alert-warning border-0 rounded-3 small mb-4">
                    <span class="fw-bold">⚠️ คำเตือนสำคัญ:</span> เมื่อกดยืนยันแล้ว ข้อมูลจะถูกลบและรีเซ็ต ID เริ่มที่ 1 ใหม่
                </div>

                <form method="POST" onsubmit="return confirm('❗ ยืนยันการล้างข้อมูลและรีเซ็ต ID ใช่หรือไม่? ข้อมูลจะถูกลบทิ้งทั้งหมด!');">
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="confirmCheck" required>
                        <label class="form-check-label text-danger fw-semibold small" for="confirmCheck">ฉันเข้าใจและยอมรับว่าข้อมูลทั้งหมดจะถูกลบและรีเซ็ต</label>
                    </div>

                    <button type="submit" name="confirm_reset" class="btn btn-danger w-100 py-2 rounded-pill fw-bold shadow-sm">
                        <i class="bi bi-trash-fill me-1"></i> ยืนยันการล้างและรีเซ็ตระบบ
                    </button>
                </form>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>