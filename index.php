<?php
require_once 'db.php';

// รับค่าจากช่องค้นหา
$search = trim($_GET['search'] ?? '');

// ปรับคำสั่ง SQL ให้รองรับการค้นหาและดึงรูปจากตาราง product_images
if (!empty($search)) {
    $sql = "
        SELECT p.*, b.name AS brand_name, c.name AS category_name, p.stock AS stock_balance,
        (SELECT image_path FROM product_images WHERE product_id = p.id LIMIT 1) AS image_path
        FROM products p
        LEFT JOIN brands b ON p.brand_id = b.id
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE p.name LIKE :search OR p.sku LIKE :search OR b.name LIKE :search
        ORDER BY p.id DESC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':search' => "%$search%"]);
} else {
    $sql = "
        SELECT p.*, b.name AS brand_name, c.name AS category_name, p.stock AS stock_balance,
        (SELECT image_path FROM product_images WHERE product_id = p.id LIMIT 1) AS image_path
        FROM products p
        LEFT JOIN brands b ON p.brand_id = b.id
        LEFT JOIN categories c ON p.category_id = c.id
        ORDER BY p.id DESC
    ";
    $stmt = $pdo->query($sql);
}
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>แคตตาล็อกสินค้า - TPOWER ENERGY</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <!-- เรียกใช้งานไฟล์ CSS ที่ปรับแต่งใหม่ -->
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- เรียกใช้งาน Navbar หน้าบ้าน -->
    <?php include 'navbar_front.php'; ?>

    <!-- ส่วนหัว Hero Banner พลังงานโซล่าเซลล์ (ดีไซน์กระจกฝ้าหรูหรา) -->
    <div class="hero-banner text-center">
        <div class="container py-4">
            <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold mb-3 shadow-sm">
                <i class="bi bi-lightning-charge-fill me-1"></i> SOLAR ENERGY CATALOG
            </span>
            <h1 class="fw-bold display-5 mb-2 text-white">TPOWER ENERGY</h1>
            <p class="lead text-white-50 mb-4">ระบบตรวจสอบสถานะสินค้า เช็คสต็อกแผงโซล่าเซลล์และอินเวอร์เตอร์แบบเรียลไทม์</p>
            
            <!-- ฟอร์มค้นหาดีไซน์ Glassmorphism -->
            <div class="row justify-content-center">
                <div class="col-md-7">
                    <form method="GET">
                        <div class="search-glass-container d-flex align-items-center">
                            <input type="text" class="form-control form-control-lg search-box-input" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="🔍 ค้นหาชื่อรุ่น, SKU หรือแบรนด์ (เช่น LONGi, Huawei)...">
                            <button class="btn btn-warning rounded-pill px-4 fw-bold text-dark shadow-sm ms-2" type="submit">ค้นหา</button>
                            <?php if (!empty($search)): ?>
                                <a href="index.php" class="btn btn-light rounded-pill px-3 fw-semibold text-dark ms-2">รีเซ็ต</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- ส่วนแสดงรายการสินค้า -->
    <div class="container my-5">
        
        <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
            <div>
                <h4 class="fw-bold text-dark mb-1"><i class="bi bi-grid-3x3-gap-fill text-primary me-2"></i> รายการสินค้าทั้งหมด</h4>
                <p class="text-muted small mb-0">เลือกดูสเปกและตรวจสอบสถานะคลังสินค้าปัจจุบัน</p>
            </div>
            <span class="badge bg-white text-dark border shadow-sm fs-6 px-3 py-2 rounded-pill">
                พบทั้งหมด <strong><?= count($products) ?></strong> รายการ
            </span>
        </div>

        <div class="row row-cols-1 row-cols-md-3 g-4">
            <?php if (empty($products)): ?>
                <div class="col-12 text-center py-5">
                    <div class="text-muted"><i class="bi bi-search fs-1"></i></div>
                    <h5 class="text-muted mt-2">ไม่พบสินค้าที่คุณค้นหา</h5>
                    <a href="index.php" class="btn btn-outline-primary btn-sm rounded-pill mt-3">ดูสินค้าทั้งหมด</a>
                </div>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <?php 
                        $stock = (int)($product['stock_balance'] ?? 0);
                        $statusColor = $stock > 10 ? "text-success bg-success-subtle" : ($stock > 0 ? "text-warning bg-warning-subtle" : "text-danger bg-danger-subtle");
                        $statusText = $stock > 10 ? "พร้อมส่ง" : ($stock > 0 ? "ใกล้หมด" : "สินค้าหมด");
                        $dotColor = $stock > 10 ? "bg-success" : ($stock > 0 ? "bg-warning" : "bg-danger");
                    ?>
                    <div class="col">
                        <!-- ลิงก์ครอบการ์ดสินค้าเพื่อคลิกเข้าไปดูรายละเอียด -->
                        <a href="product_detail.php?id=<?= $product['id'] ?>" class="text-decoration-none">
                            <div class="card product-card h-100 shadow-sm border-0 rounded-4 overflow-hidden">
                                
                                <!-- รูปภาพสินค้า -->
                                <div class="product-img-wrapper bg-white text-center p-3" style="height: 220px; display: flex; align-items: center; justify-content: center;">
                                    <?php if (!empty($product['image_path'])): ?>
                                        <img src="<?= htmlspecialchars($product['image_path']) ?>" class="product-img img-fluid" alt="รูปสินค้า" style="max-height: 190px; object-fit: contain;">
                                    <?php else: ?>
                                        <!-- ถ้าไม่มีรูป ให้โชว์ไอคอนรูปภาพ -->
                                        <div class="no-image-placeholder text-muted">
                                            <i class="bi bi-image fs-1"></i>
                                            <div class="small">ไม่มีรูปภาพ</div>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="card-body d-flex flex-column p-4">
                                    <div class="mb-2">
                                        <span class="badge bg-dark text-uppercase px-2.5 py-1"><?= htmlspecialchars($product['brand_name'] ?? '-') ?></span>
                                        <span class="badge bg-light text-muted border px-2.5 py-1"><?= htmlspecialchars($product['category_name'] ?? '-') ?></span>
                                    </div>
                                    
                                    <h5 class="card-title fw-bold text-dark mb-1"><?= htmlspecialchars($product['name']) ?></h5>
                                    <p class="text-muted small mb-3">สเปก: <span class="fw-semibold text-dark"><?= htmlspecialchars($product['power_capacity'] ?? '-') ?></span></p>
                                    
                                    <!-- กล่องแสดงสถานะสต็อกด้านล่างการ์ด -->
                                    <div class="mt-auto pt-3 border-top d-flex justify-content-between align-items-center">
                                        <span class="badge-status px-2.5 py-1 rounded-pill small fw-semibold <?= $statusColor ?>">
                                            <span class="spinner-grow spinner-grow-sm <?= $dotColor ?>" style="width: 8px; height: 8px;" role="status"></span> 
                                            <?= $statusText ?>
                                        </span>
                                        <div class="text-end">
                                            <span class="fs-4 fw-bold text-dark"><?= number_format($stock) ?></span> 
                                            <span class="text-muted small">หน่วย</span>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>

    <!-- Footer ด้านล่าง -->
    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>