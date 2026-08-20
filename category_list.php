<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'db.php';
$message = '';

// 1. เพิ่มหมวดหมู่ใหม่
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_category'])) {
    $name = trim($_POST['name']);
    if (!empty($name)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO categories (name) VALUES (?)");
            $stmt->execute([$name]);
            $message = '<div class="alert alert-success shadow-sm rounded-3">เพิ่มหมวดหมู่สินค้าสำเร็จ!</div>';
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger shadow-sm rounded-3">เกิดข้อผิดพลาด: ชื่อหมวดหมู่นี้อาจมีอยู่แล้ว</div>';
        }
    }
}

// 2. ลบหมวดหมู่
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$id]);
    header("Location: category_list.php");
    exit;
}

// 3. ดึงรายชื่อหมวดหมู่ทั้งหมด
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการหมวดหมู่สินค้า - TPOWER ENERGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">

    <?php include 'navbar_admin.php'; ?>

    <div class="container my-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1"><i class="bi bi-collection text-primary me-2"></i>จัดการหมวดหมู่สินค้า</h3>
                <p class="text-muted small mb-0">เพิ่ม ลบ หรือจัดการหมวดหมู่สินค้าทั้งหมดในระบบ</p>
            </div>
        </div>

        <?= $message ?>

        <div class="row g-4">
            <!-- ฟอร์มเพิ่มหมวดหมู่ -->
            <div class="col-md-4">
                <div class="card shadow-sm border-0 rounded-4 p-4 bg-white">
                    <h5 class="fw-bold mb-3"><i class="bi bi-plus-circle me-1 text-primary"></i> เพิ่มหมวดหมู่ใหม่</h5>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">ชื่อหมวดหมู่ <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control rounded-3" placeholder="เช่น แผงโซล่าเซลล์, อินเวอร์เตอร์..." required>
                        </div>
                        <button type="submit" name="save_category" class="btn btn-primary w-100 py-2 rounded-pill fw-bold shadow-sm">
                            <i class="bi bi-save me-1"></i> บันทึกหมวดหมู่
                        </button>
                    </form>
                </div>
            </div>

            <!-- ตารางแสดงรายการหมวดหมู่ -->
            <div class="col-md-8">
                <div class="card shadow-sm border-0 rounded-4 p-4 bg-white">
                    <h5 class="fw-bold mb-3">รายการหมวดหมู่ทั้งหมด (<?= count($categories) ?>)</h5>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light text-uppercase fs-7">
                                <tr>
                                    <th class="py-3 px-3" style="width: 80px;">#</th>
                                    <th class="py-3 px-3">ชื่อหมวดหมู่</th>
                                    <th class="py-3 px-3 text-center" style="width: 120px;">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($categories)): ?>
                                    <tr>
                                        <td colspan="3" class="text-center py-4 text-muted">ยังไม่มีข้อมูลหมวดหมู่สินค้า</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($categories as $index => $c): ?>
                                    <tr>
                                        <td class="px-3 text-muted"><?= $index + 1 ?></td>
                                        <td class="px-3 fw-bold text-dark"><?= htmlspecialchars($c['name']) ?></td>
                                        <td class="px-3 text-center">
                                            <a href="category_list.php?delete=<?= $c['id'] ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="return confirm('คุณต้องการลบหมวดหมู่นี้ใช่หรือไม่?')">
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