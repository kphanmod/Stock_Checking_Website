<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'db.php';
$products = $pdo->query("SELECT id, name, sku FROM products ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);

if (isset($_POST['save_po'])) {
    $stmt = $pdo->prepare("INSERT INTO purchase_orders (po_number, product_id, supplier_name, vendor_quotation, order_date, expected_quantity, status) VALUES (?,?,?,?,?,?, 'Pending')");
    $stmt->execute([
        $_POST['po_number'], 
        $_POST['product_id'], 
        $_POST['supplier_name'], 
        $_POST['vendor_quotation'], 
        $_POST['order_date'], 
        $_POST['expected_quantity']
    ]);
    header("Location: purchase_orders.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>สร้างใบสั่งซื้อใหม่ (PO) - TPOWER ENERGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">

    <?php include 'navbar_admin.php'; ?>

    <div class="container my-5">
        <div class="col-md-8 mx-auto">
            <div class="card shadow-sm border-0 rounded-4 p-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
                    <h4 class="fw-bold text-dark mb-0"><i class="bi bi-file-earmark-plus text-primary me-2"></i>สร้างใบสั่งซื้อใหม่ (PO)</h4>
                    <a href="purchase_orders.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                        <i class="bi bi-arrow-left me-1"></i> กลับไปรายการรอรับ
                    </a>
                </div>

                <form method="POST">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">เลขที่ PO <span class="text-danger">*</span></label>
                            <input type="text" name="po_number" class="form-control rounded-3" placeholder="ระบุเลขที่ PO..." required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">ใบเสนอราคาจาก Vendor</label>
                            <input type="text" name="vendor_quotation" class="form-control rounded-3" placeholder="ระบุเลขที่ Vendor Quotation...">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">เลือกสินค้า <span class="text-danger">*</span></label>
                        <select name="product_id" class="form-select rounded-3" required>
                            <option value="">-- เลือกสินค้า --</option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?> (SKU: <?= htmlspecialchars($p['sku']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">ซัพพลายเออร์</label>
                        <input type="text" name="supplier_name" class="form-control rounded-3" placeholder="ระบุชื่อซัพพลายเออร์...">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">วันที่สั่งซื้อ <span class="text-danger">*</span></label>
                            <input type="date" name="order_date" class="form-control rounded-3" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">จำนวนที่สั่ง <span class="text-danger">*</span></label>
                            <input type="number" name="expected_quantity" class="form-control rounded-3" min="1" placeholder="ระบุจำนวน..." required>
                        </div>
                    </div>

                    <button type="submit" name="save_po" class="btn btn-primary w-100 py-2 rounded-pill fw-bold shadow-sm mt-3">
                        <i class="bi bi-save me-1"></i> บันทึกใบสั่งซื้อ
                    </button>
                </form>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>