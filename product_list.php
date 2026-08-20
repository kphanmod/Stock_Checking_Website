<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'db.php';

// ดึงข้อมูลสินค้าทั้งหมดพร้อมคำนวณสต็อกคงเหลือ (ปรับ transaction_type เป็น type ให้ตรงกับตารางจริง)
$sql = "
    SELECT p.*, b.name AS brand_name, c.name AS category_name,
    (
        COALESCE((SELECT SUM(quantity) FROM inventory_transactions WHERE product_id = p.id AND type = 'IN'), 0) - 
        COALESCE((SELECT SUM(quantity) FROM inventory_transactions WHERE product_id = p.id AND type IN ('OUT', 'RESERVE')), 0)
    ) AS stock_balance
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    LEFT JOIN categories c ON p.category_id = c.id
    ORDER BY p.id DESC
";
$products = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>รายการสินค้าทั้งหมด - TPOWER ENERGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">

    <?php include 'navbar_admin.php'; ?>

    <div class="container my-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h4 class="fw-bold text-dark mb-0"><i class="bi bi-box-seam text-primary me-2"></i> รายการสินค้าทั้งหมด</h4>
            <a href="add_product.php" class="btn btn-dark rounded-pill px-4 fw-bold shadow-sm">
                <i class="bi bi-plus-circle me-1"></i> เพิ่มสินค้าใหม่
            </a>
        </div>

        <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="py-3 ps-4">รูปภาพ</th>
                            <th>รหัส SKU</th>
                            <th>ชื่อสินค้า</th>
                            <th>แบรนด์ / หมวดหมู่</th>
                            <th class="text-center">คงเหลือ</th>
                            <th class="text-end pe-4">จัดการ / ประวัติ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($products) > 0): ?>
                            <?php foreach ($products as $p): ?>
                            <?php 
                                $stock = (int)$p['stock_balance'];
                                $statusColor = $stock > 10 ? "text-success" : ($stock > 0 ? "text-warning" : "text-danger");
                            ?>
                            <tr>
                                <td class="ps-4">
                                    <?php 
                                        // แก้ไขจาก image_url เป็น image_path ให้ตรงกับตาราง product_images
                                        $stmt_img = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ? LIMIT 1");
                                        $stmt_img->execute([$p['id']]);
                                        $img_row = $stmt_img->fetch(PDO::FETCH_ASSOC);
                                        $img_path = $img_row['image_path'] ?? ($p['image_url'] ?? '');
                                    ?>
                                    <?php if (!empty($img_path)): ?>
                                        <img src="<?= htmlspecialchars($img_path) ?>" width="50" height="50" style="object-fit:contain;" class="rounded bg-white border p-1 shadow-sm">
                                    <?php else: ?>
                                        <div class="bg-light border text-muted rounded d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;"><i class="bi bi-image"></i></div>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-semibold text-secondary"><?= htmlspecialchars($p['sku']) ?></td>
                                <td>
                                    <!-- คลิกที่ชื่อสินค้าเพื่อดูประวัติสต็อกได้ทันที -->
                                    <a href="product_history.php?id=<?= $p['id'] ?>" class="fw-bold text-dark text-decoration-none product-name-link">
                                        <?= htmlspecialchars($p['name']) ?>
                                    </a>
                                    <div class="text-muted small">สเปก: <?= htmlspecialchars($p['power_capacity']) ?></div>
                                </td>
                                <td>
                                    <span class="badge bg-dark mb-1"><?= htmlspecialchars($p['brand_name'] ?? '-') ?></span>
                                    <span class="badge bg-light text-muted border"><?= htmlspecialchars($p['category_name'] ?? '-') ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="fw-bold fs-5 <?= $statusColor ?>"><?= number_format($stock) ?></span> 
                                    <small class="text-muted">หน่วย</small>
                                </td>
                                <td class="text-end pe-4">
                                    <!-- ปุ่มดูประวัติสต็อก -->
                                    <a href="product_history.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold me-1" title="ดูประวัติสต็อก">
                                        <i class="bi bi-clock-history"></i> ประวัติ
                                    </a>
                                    <!-- ปุ่มแก้ไข -->
                                    <a href="edit_product.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-warning rounded-pill px-2.5" title="แก้ไขสินค้า">
                                        <i class="bi bi-pencil-square"></i>
                                    </a>
                                    <!-- ปุ่มลบ -->
                                    <a href="delete_product.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-danger rounded-pill px-2.5" title="ลบสินค้า" onclick="return confirm('ยืนยันการลบสินค้ารุ่นนี้?');">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">ยังไม่มีรายการสินค้าในระบบ</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <?php include 'footer.php'; ?>
</body>
</html>