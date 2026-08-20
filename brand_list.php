<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'db.php';
$message = '';

// 1. เพิ่มแบรนด์ใหม่
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_brand'])) {
    $name = trim($_POST['name']);
    if (!empty($name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO brands (name) VALUES (?)");
            $stmt->execute([$name]);
            $message = '<div class="alert alert-success shadow-sm rounded-3">เพิ่มแบรนด์สินค้าสำเร็จ!</div>';
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger shadow-sm rounded-3">เกิดข้อผิดพลาด: ชื่อแบรนด์นี้อาจมีอยู่แล้ว</div>';
        }
    }
}

// 2. ลบแบรนด์
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $pdo->prepare("DELETE FROM brands WHERE id = ?")->execute([$id]);
    header("Location: brand_list.php");
    exit;
}

// 3. ดึงรายชื่อแบรนด์ทั้งหมด
$brands = $pdo->query("SELECT * FROM brands ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการแบรนด์สินค้า - TPOWER ENERGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">

    <?php include 'navbar_admin.php'; ?>

    <div class="container my-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1"><i class="bi bi-tags text-primary me-2"></i>จัดการแบรนด์สินค้า</h3>
                <p class="text-muted small mb-0">เพิ่ม ลบ หรือจัดการแบรนด์สินค้าทั้งหมดในระบบ</p>
            </div>
        </div>

        <?= $message ?>

        <div class="row g-4">
            <!-- ฟอร์มเพิ่มแบรนด์ -->
            <div class="col-md-4">
                <div class="card shadow-sm border-0 rounded-4 p-4 bg-white">
                    <h5 class="fw-bold mb-3"><i class="bi bi-plus-circle me-1 text-primary"></i> เพิ่มแบรนด์ใหม่</h5>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">ชื่อแบรนด์ <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control rounded-3" placeholder="เช่น Trina, LONGi, Huawei..." required>
                        </div>
                        <button type="submit" name="save_brand" class="btn btn-primary w-100 py-2 rounded-pill fw-bold shadow-sm">
                            <i class="bi bi-save me-1"></i> บันทึกแบรนด์
                        </button>
                    </form>
                </div>
            </div>

            <!-- ตารางแสดงรายการแบรนด์ -->
            <div class="col-md-8">
                <div class="card shadow-sm border-0 rounded-4 p-4 bg-white">
                    <h5 class="fw-bold mb-3">รายการแบรนด์ทั้งหมด (<?= count($brands) ?>)</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-uppercase fs-7">
                                <tr>
                                    <th class="py-3 px-3" style="width: 80px;">#</th>
                                    <th class="py-3 px-3">ชื่อแบรนด์</th>
                                    <th class="py-3 px-3 text-center" style="width: 120px;">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($brands)): ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted">ยังไม่มีข้อมูลแบรนด์สินค้า</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($brands as $index => $b): ?>
                                    <tr>
                                        <td class="px-3 text-muted"><?= $index + 1 ?></td>
                                        <td class="px-3 fw-bold text-dark"><?= htmlspecialchars($b['name']) ?></td>
                                        <td class="px-3 text-center">
                                            <a href="brand_list.php?delete=<?= $b['id'] ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="return confirm('คุณต้องการลบแบรนด์นี้ใช่หรือไม่?')">
                                                <i class="bi bi-trash"></i> ลบ
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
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