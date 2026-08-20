<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit; }
require_once 'db.php';
$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo->beginTransaction();

        // 1. บันทึกข้อมูลสินค้าหลัก
        $sql = "INSERT INTO products (sku, name, power_capacity, brand_id, category_id) VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$_POST['sku'], $_POST['name'], $_POST['power_capacity'], $_POST['brand_id'], $_POST['category_id']]);
        
        // ดึง ID ล่าสุดของสินค้าที่เพิ่งเพิ่ม
        $product_id = $pdo->lastInsertId();

        // 2. จัดการอัปโหลดไฟล์รูปภาพหลายรูป
        if (!empty($_FILES['product_images']['name'][0])) {
            $upload_dir = 'uploads/';
            
            // ตรวจสอบว่ามีโฟลเดอร์ uploads หรือยัง ถ้ายังให้สร้างขึ้นมา
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $stmt_img = $pdo->prepare("INSERT INTO product_images (product_id, image_url) VALUES (?, ?)");

            foreach ($_FILES['product_images']['name'] as $key => $filename) {
                if ($_FILES['product_images']['error'][$key] == UPLOAD_ERR_OK) {
                    $tmp_name = $_FILES['product_images']['tmp_name'][$key];
                    
                    // ตั้งชื่อไฟล์ใหม่ไม่ให้ซ้ำกัน (ปั๊มเวลาและสุ่ม ID)
                    $file_ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    $new_filename = 'prod_' . $product_id . '_' . time() . '_' . $key . '.' . $file_ext;
                    $destination = $upload_dir . $new_filename;

                    // ย้ายไฟล์เข้ามาในโฟลเดอร์ uploads/
                    if (move_uploaded_file($tmp_name, $destination)) {
                        // บันทึก Path ลงตาราง product_images
                        $stmt_img->execute([$product_id, $destination]);
                    }
                }
            }
        }

        $pdo->commit();
        $message = '<div class="alert alert-success shadow-sm rounded-3"><i class="bi bi-check-circle-fill me-1"></i> เพิ่มสินค้าและอัปโหลดรูปภาพสำเร็จ!</div>';
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = '<div class="alert alert-danger shadow-sm rounded-3">เกิดข้อผิดพลาด: ' . $e->getMessage() . '</div>';
    }
}

$brands = $pdo->query("SELECT * FROM brands")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>เพิ่มสินค้าใหม่ - TPOWER ENERGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">

    <?php include 'navbar_admin.php'; ?>

    <div class="container my-5">
        <div class="col-md-8 mx-auto">
            <div class="card shadow-sm border-0 rounded-4 p-4">
                <h4 class="fw-bold mb-4 text-dark"><i class="bi bi-plus-circle text-primary me-2"></i> เพิ่มสินค้าใหม่เข้าสู่ระบบ</h4>
                <?= $message ?>
                
                <!-- เพิ่ม enctype="multipart/form-data" เพื่อให้ฟอร์มส่งไฟล์ได้ -->
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label fw-bold small text-secondary">ชื่อสินค้า</label>
                        <input type="text" name="name" class="form-control" required placeholder="ระบุชื่อสินค้า...">
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small text-secondary">รหัส SKU</label>
                            <input type="text" name="sku" class="form-control" required placeholder="ระบุรหัส SKU...">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small text-secondary">ขนาดสเปก (เช่น 645W หรือ 10kW)</label>
                            <input type="text" name="power_capacity" class="form-control" placeholder="ระบุขนาดหรือรายละเอียดสเปก...">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small text-secondary">แบรนด์</label>
                            <select name="brand_id" class="form-select" required>
                                <?php foreach ($brands as $b): ?>
                                    <option value="<?= $b['id'] ?>"><?= $b['name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold small text-secondary">หมวดหมู่</label>
                            <select name="category_id" class="form-select" required>
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= $c['id'] ?>"><?= $c['name'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <!-- ส่วนเลือกไฟล์รูปภาพ (รองรับเลือกหลายไฟล์พร้อมกัน) -->
                    <div class="mb-4">
                        <label class="form-label fw-bold small text-secondary">อัปโหลดรูปภาพสินค้า (เลือกได้หลายรูปพร้อมกัน)</label>
                        <input type="file" name="product_images[]" class="form-control" accept="image/*" multiple>
                        <div class="form-text text-muted mt-1">
                            <i class="bi bi-info-circle me-1"></i> สามารถกดปุ่ม Ctrl หรือ Shift ค้างไว้เพื่อเลือกรูปภาพหลายรูปในหน้าต่างเลือกไฟล์ได้ทันที
                        </div>
                    </div>

                    <button type="submit" class="btn btn-dark w-100 py-2 rounded-pill fw-bold shadow-sm">
                        <i class="bi bi-save me-1"></i> บันทึกสินค้าใหม่
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <?php include 'footer.php'; ?>
</body>
</html>