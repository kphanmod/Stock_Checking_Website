<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'db.php';
$message = '';

// จัดการการบันทึก (แยกตามปุ่มที่กด)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['save_brand'])) {
        $name = trim($_POST['name']);
        if (!empty($name)) {
            try {
                $pdo->prepare("INSERT INTO brands (name) VALUES (?)")->execute([$name]);
                $message = '<div class="alert alert-success shadow-sm rounded-3">เพิ่มแบรนด์สำเร็จ!</div>';
            } catch (PDOException $e) {
                $message = '<div class="alert alert-danger shadow-sm rounded-3">เกิดข้อผิดพลาด: ชื่อแบรนด์นี้อาจมีอยู่แล้ว</div>';
            }
        }
    } elseif (isset($_POST['save_category'])) {
        $name = trim($_POST['name']);
        if (!empty($name)) {
            try {
                $pdo->prepare("INSERT INTO categories (name) VALUES (?)")->execute([$name]);
                $message = '<div class="alert alert-success shadow-sm rounded-3">เพิ่มหมวดหมู่สำเร็จ!</div>';
            } catch (PDOException $e) {
                $message = '<div class="alert alert-danger shadow-sm rounded-3">เกิดข้อผิดพลาด: ชื่อหมวดหมู่นี้อาจมีอยู่แล้ว</div>';
            }
        }
    }
}

// จัดการการลบ (ผ่าน GET)
if (isset($_GET['delete_brand'])) {
    $pdo->prepare("DELETE FROM brands WHERE id = ?")->execute([$_GET['delete_brand']]);
    header("Location: master_data.php?tab=brand"); 
    exit;
}
if (isset($_GET['delete_category'])) {
    $pdo->prepare("DELETE FROM categories WHERE id = ?")->execute([$_GET['delete_category']]);
    header("Location: master_data.php?tab=category"); 
    exit;
}

$brands = $pdo->query("SELECT * FROM brands ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$active_tab = $_GET['tab'] ?? 'brand';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการข้อมูลหลัก - TPOWER ENERGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">

    <?php include 'navbar_admin.php'; ?>

    <div class="container my-4">
        <h3 class="fw-bold mb-4"><i class="bi bi-database me-2 text-primary"></i> จัดการข้อมูลสินค้า (แบรนด์และหมวดหมู่)</h3>
        <?= $message ?>
        
        <!-- Tab Navigation -->
        <ul class="nav nav-pills mb-3 gap-2" id="myTab">
            <li class="nav-item">
                <a class="nav-link rounded-pill px-4 fw-semibold <?= $active_tab == 'brand' ? 'active shadow-sm' : 'bg-white text-dark border' ?>" href="?tab=brand">
                    <i class="bi bi-tags me-1"></i> แบรนด์สินค้า
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link rounded-pill px-4 fw-semibold <?= $active_tab == 'category' ? 'active shadow-sm' : 'bg-white text-dark border' ?>" href="?tab=category">
                    <i class="bi bi-collection me-1"></i> หมวดหมู่สินค้า
                </a>
            </li>
        </ul>

        <div class="card shadow-sm border-0 rounded-4 p-4 bg-white">
            <?php if ($active_tab == 'brand'): ?>
                <!-- ส่วนแบรนด์ -->
                <h5 class="fw-bold mb-3 text-dark"><i class="bi bi-plus-circle me-1 text-primary"></i> เพิ่มแบรนด์สินค้าใหม่</h5>
                <form method="POST" class="row g-3 mb-4 pb-3 border-bottom">
                    <div class="col-md-4">
                        <input type="text" name="name" class="form-control rounded-3" placeholder="ระบุชื่อแบรนด์ใหม่..." required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" name="save_brand" class="btn btn-primary w-100 rounded-pill fw-bold shadow-sm">
                            <i class="bi bi-save me-1"></i> เพิ่มแบรนด์
                        </button>
                    </div>
                </form>

                <h5 class="fw-bold mb-3 text-dark">รายการแบรนด์ทั้งหมด (<?= count($brands) ?>)</h5>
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
                                <tr><td colspan="3" class="text-center py-4 text-muted">ยังไม่มีข้อมูลแบรนด์สินค้า</td></tr>
                            <?php else: ?>
                                <?php foreach ($brands as $index => $b): ?>
                                <tr>
                                    <td class="px-3 text-muted"><?= $index + 1 ?></td>
                                    <td class="px-3 fw-bold text-dark"><?= htmlspecialchars($b['name']) ?></td>
                                    <td class="px-3 text-center">
                                        <a href="?delete_brand=<?= $b['id'] ?>&tab=brand" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="return confirm('คุณต้องการลบแบรนด์นี้ใช่หรือไม่?')">
                                            <i class="bi bi-trash"></i> ลบ
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            <?php else: ?>
                <!-- ส่วนหมวดหมู่ -->
                <h5 class="fw-bold mb-3 text-dark"><i class="bi bi-plus-circle me-1 text-primary"></i> เพิ่มหมวดหมู่สินค้าใหม่</h5>
                <form method="POST" class="row g-3 mb-4 pb-3 border-bottom">
                    <div class="col-md-4">
                        <input type="text" name="name" class="form-control rounded-3" placeholder="ระบุชื่อหมวดหมู่ใหม่..." required>
                    </div>
                    <div class="col-md-2">
                        <button type="submit" name="save_category" class="btn btn-primary w-100 rounded-pill fw-bold shadow-sm">
                            <i class="bi bi-save me-1"></i> เพิ่มหมวดหมู่
                        </button>
                    </div>
                </form>

                <h5 class="fw-bold mb-3 text-dark">รายการหมวดหมู่ทั้งหมด (<?= count($categories) ?>)</h5>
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
                                <tr><td colspan="3" class="text-center py-4 text-muted">ยังไม่มีข้อมูลหมวดหมู่สินค้า</td></tr>
                            <?php else: ?>
                                <?php foreach ($categories as $index => $c): ?>
                                <tr>
                                    <td class="px-3 text-muted"><?= $index + 1 ?></td>
                                    <td class="px-3 fw-bold text-dark"><?= htmlspecialchars($c['name']) ?></td>
                                    <td class="px-3 text-center">
                                        <a href="?delete_category=<?= $c['id'] ?>&tab=category" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="return confirm('คุณต้องการลบหมวดหมู่นี้ใช่หรือไม่?')">
                                            <i class="bi bi-trash"></i> ลบ
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- เรียกใช้งาน Footer และ Bootstrap JavaScript เพื่อให้เมนูดรอปดาวน์ทำงานได้ -->
    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>