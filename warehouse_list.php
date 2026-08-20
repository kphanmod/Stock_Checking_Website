<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'db.php';
$message = '';

// จัดการเพิ่มคลังสินค้าใหม่
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_warehouse'])) {
    $name = trim($_POST['name']);
    if (!empty($name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO warehouses (name) VALUES (?)");
            $stmt->execute([$name]);
            $message = '<div class="alert alert-success shadow-sm rounded-3"><i class="bi bi-check-circle-fill me-1"></i> เพิ่มคลังสินค้าเรียบร้อยแล้ว!</div>';
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger shadow-sm rounded-3">เกิดข้อผิดพลาด: ' . $e->getMessage() . '</div>';
        }
    }
}

// ดึงข้อมูลคลังสินค้าทั้งหมด
$warehouses = $pdo->query("SELECT * FROM warehouses ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการคลังสินค้า - TPOWER ENERGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">

    <?php include 'navbar_admin.php'; ?>

    <div class="container my-5">
        <div class="row g-4">
            <!-- ฟอร์มเพิ่มคลังสินค้าใหม่ (ด้านซ้าย) -->
            <div class="col-md-4">
                <div class="card shadow-sm border-0 rounded-4 p-4">
                    <h5 class="fw-bold text-dark mb-3"><i class="bi bi-plus-circle text-primary me-2"></i> เพิ่มคลังสินค้าใหม่</h5>
                    <?= $message ?>
                    
                    <?php if (isset($_SESSION['error_message'])): ?>
                        <div class="alert alert-danger shadow-sm rounded-3 small py-2">
                            <?= $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['success_message'])): ?>
                        <div class="alert alert-success shadow-sm rounded-3 small py-2">
                            <?= $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-bold small text-secondary">ชื่อคลังสินค้า / สาขา</label>
                            <input type="text" name="name" class="form-control" required placeholder="เช่น คลังบางนา หรือ คลังสินค้าสาขา 2">
                        </div>
                        <button type="submit" name="add_warehouse" class="btn btn-dark w-100 rounded-pill fw-bold shadow-sm">
                            <i class="bi bi-save me-1"></i> บันทึกคลังสินค้า
                        </button>
                    </form>
                </div>
            </div>

            <!-- ตารางแสดงรายชื่อคลังสินค้าทั้งหมด (ด้านขวา) -->
            <div class="col-md-8">
                <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
                    <div class="card-header bg-white py-3 px-4 border-bottom">
                        <h5 class="fw-bold text-dark mb-0"><i class="bi bi-building text-primary me-2"></i> รายชื่อคลังสินค้าในระบบ</h5>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="py-3 ps-4">ID</th>
                                    <th>ชื่อคลังสินค้า</th>
                                    <th class="text-end pe-4">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($warehouses) > 0): ?>
                                    <?php foreach ($warehouses as $w): ?>
                                    <tr>
                                        <td class="ps-4 text-muted">#<?= $w['id'] ?></td>
                                        <td class="fw-bold text-dark"><?= htmlspecialchars($w['name']) ?></td>
                                        <td class="text-end pe-4">
                                            <a href="delete_warehouse.php?id=<?= $w['id'] ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="return confirm('ยืนยันการลบคลังสินค้านี้?');">
                                                <i class="bi bi-trash me-1"></i> ลบ
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted">ยังไม่มีข้อมูลคลังสินค้า</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>