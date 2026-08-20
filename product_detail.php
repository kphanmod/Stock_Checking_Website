<?php
session_start();
require_once 'db.php';

$product_id = $_GET['id'] ?? 0;

// 1. ดึงข้อมูลสินค้าหลัก (ปรับ transaction_type เป็น type ให้ตรงกับตารางจริง)
$sql = "
    SELECT 
        p.*, 
        b.name AS brand_name, 
        c.name AS category_name,
        (
            COALESCE((SELECT SUM(quantity) FROM inventory_transactions WHERE product_id = p.id AND type = 'IN'), 0) - 
            COALESCE((SELECT SUM(quantity) FROM inventory_transactions WHERE product_id = p.id AND type IN ('OUT', 'RESERVE')), 0)
        ) AS stock_balance
    FROM products p
    LEFT JOIN brands b ON p.brand_id = b.id
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.id = :id
";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $product_id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) { header("Location: index.php"); exit; }

// 2. ดึงรูปภาพทั้งหมดจากตาราง product_images (แก้จาก image_url เป็น image_path)
$stmt_images = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = :id");
$stmt_images->execute([':id' => $product_id]);
$all_images = $stmt_images->fetchAll(PDO::FETCH_COLUMN);

// Fallback: ถ้าไม่มีรูปในตารางใหม่ ให้ดึงจากคอลัมน์ image_url เดิม (เผื่อสินค้าเก่า)
if (empty($all_images) && !empty($product['image_url'])) {
    $all_images[] = $product['image_url'];
}

$stock = (int)$product['stock_balance'];
$statusColor = $stock > 10 ? "text-success bg-success-subtle" : ($stock > 0 ? "text-warning bg-warning-subtle" : "text-danger bg-danger-subtle");
$statusText = $stock > 10 ? "พร้อมส่ง" : ($stock > 0 ? "ใกล้หมด" : "สินค้าหมด");
$dotColor = $stock > 10 ? "bg-success" : ($stock > 0 ? "bg-warning" : "bg-danger");
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title><= htmlspecialchars($product['name']) ?> - TPOWER ENERGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body style="background-color: #f8fafc;">

    <?php include 'navbar_front.php'; ?>

    <div class="container my-5">
        <div class="mb-4"><a href="index.php" class="text-decoration-none text-muted fw-semibold"><i class="bi bi-arrow-left me-1"></i> ย้อนกลับ</a></div>

        <div class="mb-4">
            <span class="badge bg-dark text-uppercase px-3 py-1 mb-2"><?= htmlspecialchars($product['brand_name'] ?? '-') ?></span>
            <h2 class="fw-bold text-dark"><?= htmlspecialchars($product['name']) ?></h2>
        </div>

        <div class="row g-4">
            <!-- ส่วนรูปภาพ (Carousel) -->
            <div class="col-md-5">
                <div class="card shadow-sm border-0 p-3 bg-white rounded-4 h-100">
                    <?php if (!empty($all_images)): ?>
                        <div id="productCarousel" class="carousel slide" data-bs-ride="carousel">
                            <div class="carousel-indicators">
                                <?php foreach ($all_images as $index => $img): ?>
                                    <button type="button" data-bs-target="#productCarousel" data-bs-slide-to="<?= $index ?>" class="<?= $index === 0 ? 'active' : '' ?>"></button>
                                <?php endforeach; ?>
                            </div>
                            <div class="carousel-inner rounded">
                                <?php foreach ($all_images as $index => $img): ?>
                                    <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                                        <img src="<?= htmlspecialchars($img) ?>" class="d-block w-100" style="height: 350px; object-fit: contain;" alt="รูปสินค้า">
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button class="carousel-control-prev" type="button" data-bs-target="#productCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon bg-dark rounded-circle"></span></button>
                            <button class="carousel-control-next" type="button" data-bs-target="#productCarousel" data-bs-slide="next"><span class="carousel-control-next-icon bg-dark rounded-circle"></span></button>
                        </div>
                        <div class="text-muted small mt-2 text-center">สามารถเลื่อนสไลด์ดูรูปเพิ่มเติมได้</div>
                    <?php else: ?>
                        <div class="text-muted py-5 text-center">
                            <i class="bi bi-image fs-1 d-block mb-2"></i>
                            ไม่มีรูปภาพประกอบ
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- ข้อมูลสินค้า -->
            <div class="col-md-7">
                <div class="card shadow-sm border-0 p-4 bg-white rounded-4 h-100">
                    <h5 class="fw-bold text-dark mb-4 pb-2 border-bottom"><i class="bi bi-info-circle text-primary me-2"></i> ข้อมูลจำเพาะสินค้า</h5>
                    <table class="table table-borderless align-middle">
                        <tbody>
                            <tr><td class="text-muted w-25">ประเภทสินค้า:</td><td class="fw-semibold"><span class="badge bg-light text-dark border px-3 py-2"><?= htmlspecialchars($product['category_name'] ?? '-') ?></span></td></tr>
                            <tr><td class="text-muted">ชื่อรุ่น (Model):</td><td class="fw-bold"><?= htmlspecialchars($product['name']) ?></td></tr>
                            <tr><td class="text-muted">รหัส SKU:</td><td class="fw-semibold text-primary"><?= htmlspecialchars($product['sku']) ?></td></tr>
                            <tr><td class="text-muted">แบรนด์:</td><td class="fw-semibold"><?= htmlspecialchars($product['brand_name'] ?? '-') ?></td></tr>
                            <tr><td class="text-muted">ขนาดสเปก:</td><td class="fw-semibold"><?= htmlspecialchars($product['power_capacity'] ?? '-') ?></td></tr>
                        </tbody>
                    </table>
                    <div class="mt-auto pt-4 border-top d-flex justify-content-between align-items-center bg-light p-3 rounded-3">
                        <div>
                            <span class="text-muted small d-block mb-1">สถานะสต็อก</span>
                            <span class="badge px-3 py-2 fw-bold fs-6 <?= $statusColor ?>"><span class="spinner-grow spinner-grow-sm <?= $dotColor ?>" style="width: 8px; height: 8px;"></span> <?= $statusText ?></span>
                        </div>
                        <div class="text-end"><span class="fs-2 fw-bold text-dark"><?= number_format($stock) ?></span> <span class="text-muted fw-semibold">หน่วย</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>