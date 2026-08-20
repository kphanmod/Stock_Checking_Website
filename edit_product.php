<?php
session_start();
if (!isset($_SESSION['user_id'])) { 
    header("Location: login.php"); 
    exit; 
}
require_once 'db.php';

$id = $_GET['id'] ?? 0;
$message = '';

// ดึงข้อมูลสินค้าเดิม
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
$stmt->execute([':id' => $id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) { 
    header("Location: product_list.php"); 
    exit; 
}

// จัดการการบันทึกข้อมูลและการอัปโหลดรูปภาพ
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $sku = $_POST['sku'];
    $power = $_POST['power'];
    $brand_id = $_POST['brand_id'];
    $category_id = $_POST['category_id'];

    try {
        $pdo->beginTransaction();

        // 1. อัปเดตข้อมูลทั่วไปของสินค้า
        $sql = "UPDATE products SET name = :name, sku = :sku, power_capacity = :power, brand_id = :brand, category_id = :cat WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':name' => $name, 
            ':sku' => $sku, 
            ':power' => $power,
            ':brand' => $brand_id, 
            ':cat' => $category_id, 
            ':id' => $id
        ]);

        // 2. ลบรูปภาพที่ผู้ใช้ติ๊กเลือก ให้ออกจากระบบ
        if (!empty($_POST['delete_images']) && is_array($_POST['delete_images'])) {
            foreach ($_POST['delete_images'] as $img_id) {
                // ค้นหา path รูปเพื่อลบไฟล์จริงออกจากโฟลเดอร์
                $stmt_img = $pdo->prepare("SELECT image_path FROM product_images WHERE id = ? AND product_id = ?");
                $stmt_img->execute([$img_id, $id]);
                $img_to_delete = $stmt_img->fetch(PDO::FETCH_ASSOC);

                if ($img_to_delete) {
                    if (file_exists($img_to_delete['image_path'])) {
                        unlink($img_to_delete['image_path']);
                    }
                    // ลบจากฐานข้อมูล
                    $pdo->prepare("DELETE FROM product_images WHERE id = ?")->execute([$img_id]);
                }
            }
        }

        // 3. อัปโหลดรูปภาพใหม่หลายรูปพร้อมกัน
        if (isset($_FILES['product_images']) && !empty($_FILES['product_images']['name'][0])) {
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            foreach ($_FILES['product_images']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['product_images']['error'][$key] == 0) {
                    $file_extension = pathinfo($_FILES['product_images']['name'][$key], PATHINFO_EXTENSION);
                    $new_filename = 'prod_' . $id . '_' . time() . '_' . mt_rand(1000, 9999) . '.' . $file_extension;
                    $target_file = $upload_dir . $new_filename;

                    if (move_uploaded_file($tmp_name, $target_file)) {
                        // บันทึกลงตาราง product_images
                        $stmt_ins = $pdo->prepare("INSERT INTO product_images (product_id, image_path) VALUES (?, ?)");
                        $stmt_ins->execute([$id, $target_file]);
                    }
                }
            }
        }

        $pdo->commit();
        $message = '<div class="alert alert-success shadow-sm rounded-3"><i class="bi bi-check-circle-fill me-1"></i> อัปเดตข้อมูลและจัดการรูปภาพเรียบร้อยแล้ว!</div>';
    } catch (Exception $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        $message = '<div class="alert alert-danger shadow-sm rounded-3">เกิดข้อผิดพลาด: ' . $e->getMessage() . '</div>';
    }
}

// โหลดข้อมูลสินค้าและรูปภาพล่าสุด
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = :id");
$stmt->execute([':id' => $id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt_images = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ?");
$stmt_images->execute([$id]);
$product_images = $stmt_images->fetchAll(PDO::FETCH_ASSOC);

$brands = $pdo->query("SELECT * FROM brands ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>แก้ไขข้อมูลสินค้า - TPOWER ENERGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">
    <?php include 'navbar_admin.php'; ?>
    <div class="container my-5">
        <div class="col-md-9 mx-auto">
            <div class="card shadow-sm border-0 rounded-4 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4 class="fw-bold text-dark mb-0"><i class="bi bi-pencil-square me-2"></i>แก้ไขข้อมูลสินค้าและจัดการรูปภาพ</h4>
                    <a href="product_list.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                        <i class="bi bi-arrow-left me-1"></i> กลับหน้ารายการ
                    </a>
                </div>

                <?= $message ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">ชื่อสินค้า <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control rounded-3" value="<?= htmlspecialchars($product['name']) ?>" required>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">รหัสสินค้า (SKU) <span class="text-danger">*</span></label>
                            <input type="text" name="sku" class="form-control rounded-3" value="<?= htmlspecialchars($product['sku']) ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">สเปก / กำลังไฟ (เช่น 645W)</label>
                            <input type="text" name="power" class="form-control rounded-3" value="<?= htmlspecialchars($product['power_capacity']) ?>">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">แบรนด์</label>
                            <select name="brand_id" class="form-select rounded-3">
                                <option value="">-- เลือกแบรนด์ --</option>
                                <?php foreach ($brands as $b): ?>
                                    <option value="<?= $b['id'] ?>" <?= $product['brand_id'] == $b['id'] ? 'selected' : '' ?>><?= htmlspecialchars($b['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">หมวดหมู่</label>
                            <select name="category_id" class="form-select rounded-3">
                                <option value="">-- เลือกหมวดหมู่ --</option>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $c['id'] ?>" <?= $product['category_id'] == $c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- ส่วนจัดการรูปภาพหลายรูป -->
                    <div class="card bg-light border-0 rounded-3 p-3 mb-4">
                        <label class="form-label fw-semibold text-dark mb-2"><i class="bi bi-images me-1"></i> รูปภาพสินค้าทั้งหมด (เลือกติ๊กรูปที่ต้องการลบ หรืออัปโหลดเพิ่ม)</label>
                        
                        <?php if (empty($product_images)): ?>
                            <p class="text-muted small fst-italic mb-3">ยังไม่มีรูปภาพสินค้าในระบบ</p>
                        <?php else: ?>
                            <div class="row g-2 mb-3">
                                <?php foreach ($product_images as $img): ?>
                                    <div class="col-md-3 col-6 text-center">
                                        <div class="card p-2 border shadow-sm rounded-3 position-relative">
                                            <img src="<?= htmlspecialchars($img['image_path']); ?>" alt="Product Image" class="img-fluid rounded-2 mb-2" style="height: 100px; object-fit: cover;">
                                            <div class="form-check text-danger small d-flex justify-content-center align-items-center gap-1">
                                                <input class="form-check-input" type="checkbox" name="delete_images[]" value="<?= $img['id'] ?>" id="del_img_<?= $img['id'] ?>">
                                                <label class="form-check-label text-danger fw-semibold" for="del_img_<?= $img['id'] ?>">ลบรูปนี้</label>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="mt-2">
                            <label class="form-label small fw-semibold text-secondary">อัปโหลดรูปภาพเพิ่ม (สามารถเลือกหลายรูปพร้อมกันได้):</label>
                            <input type="file" name="product_images[]" class="form-control rounded-3" accept="image/*" multiple>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-bold shadow-sm mb-2">
                        <i class="bi bi-save me-1"></i> บันทึกการแก้ไข
                    </button>
                    <a href="product_list.php" class="btn btn-outline-secondary w-100 py-2 rounded-pill">ยกเลิก</a>
                </form>
            </div>
        </div>
    </div>
    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>