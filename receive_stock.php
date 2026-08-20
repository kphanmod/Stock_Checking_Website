<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'db.php';

$po_id = $_GET['id'] ?? 0;
$stmt = $pdo->prepare("SELECT po.*, p.name, p.sku FROM purchase_orders po JOIN products p ON po.product_id = p.id WHERE po.id = ?");
$stmt->execute([$po_id]);
$po = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$po) {
    header("Location: purchase_orders.php");
    exit;
}

if (isset($_POST['receive_po'])) {
    $received_date = $_POST['received_date'];
    $quantity = intval($_POST['received_quantity']);
    $warehouse_id = $_POST['warehouse_id'];
    
    try {
        $pdo->beginTransaction();

        // 1. บันทึกข้อมูลลงตารางประวัติ (inventory_transactions) พร้อมดึง vendor_quotation มาเก็บด้วย
        $stmt_trans = $pdo->prepare("
            INSERT INTO inventory_transactions 
            (product_id, warehouse_id, type, quantity, transaction_date, received_date, supplier_name, po_number, vendor_quotation, user_id, created_at) 
            VALUES (?, ?, 'IN', ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt_trans->execute([
            $po['product_id'], 
            $warehouse_id, 
            $quantity, 
            $received_date, 
            $received_date, 
            $po['supplier_name'], 
            $po['po_number'], 
            $po['vendor_quotation'], 
            $_SESSION['user_id']
        ]);
        
        // 2. ปรับสต็อกสินค้าเพิ่มขึ้น
        $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?")->execute([$quantity, $po['product_id']]);
        
        // 3. ปิดสถานะ PO เป็น Completed
        $pdo->prepare("UPDATE purchase_orders SET status = 'Completed', received_quantity = ? WHERE id = ?")->execute([$quantity, $po_id]);
        
        $pdo->commit();
        header("Location: purchase_orders.php");
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = $e->getMessage();
    }
}

$warehouses = $pdo->query("SELECT id, name FROM warehouses ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>รับสินค้าเข้าคลัง - TPOWER ENERGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">

    <?php include 'navbar_admin.php'; ?>

    <div class="container my-5">
        <div class="col-md-7 mx-auto">
            <div class="card shadow-sm border-0 rounded-4 p-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
                    <h4 class="fw-bold text-dark mb-0"><i class="bi bi-box-arrow-in-down text-success me-2"></i>ยืนยันรับสินค้าเข้าคลัง</h4>
                    <a href="purchase_orders.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                        <i class="bi bi-arrow-left me-1"></i> ย้อนกลับ
                    </a>
                </div>

                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger">เกิดข้อผิดพลาด: <?= htmlspecialchars($error_message) ?></div>
                <?php endif; ?>

                <!-- การ์ดแสดงข้อมูลสรุปจาก PO และ Vendor Quotation -->
                <div class="bg-light p-3 rounded-3 mb-4 border">
                    <h6 class="fw-bold text-primary mb-2"><i class="bi bi-info-circle me-1"></i> ข้อมูลใบสั่งซื้อต้นทาง</h6>
                    <div class="row small g-2">
                        <div class="col-6"><strong>เลขที่ PO:</strong> <?= htmlspecialchars($po['po_number']) ?></div>
                        <div class="col-6"><strong>Vendor Quotation:</strong> <?= !empty($po['vendor_quotation']) ? htmlspecialchars($po['vendor_quotation']) : '-' ?></div>
                        <div class="col-6"><strong>สินค้า:</strong> <?= htmlspecialchars($po['name']) ?></div>
                        <div class="col-6"><strong>ซัพพลายเออร์:</strong> <?= htmlspecialchars($po['supplier_name'] ?? '-') ?></div>
                        <div class="col-6"><strong>วันที่สั่งซื้อ:</strong> <?= date('d/m/Y', strtotime($po['order_date'])) ?></div>
                        <div class="col-6"><strong>จำนวนที่สั่งไว้:</strong> <span class="text-primary fw-bold"><?= number_format($po['expected_quantity']) ?></span></div>
                    </div>
                </div>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">เลือกคลังสินค้าที่รับเข้า <span class="text-danger">*</span></label>
                        <select name="warehouse_id" class="form-select rounded-3" required>
                            <option value="">-- เลือกคลังสินค้า --</option>
                            <?php foreach ($warehouses as $w): ?>
                                <option value="<?= $w['id'] ?>"><?= htmlspecialchars($w['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">วันที่รับสินค้าจริง <span class="text-danger">*</span></label>
                            <input type="date" name="received_date" class="form-control rounded-3" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold">จำนวนที่ได้รับจริง <span class="text-danger">*</span></label>
                            <input type="number" name="received_quantity" class="form-control rounded-3" min="1" value="<?= $po['expected_quantity'] ?>" required>
                        </div>
                    </div>

                    <button type="submit" name="receive_po" class="btn btn-success w-100 py-2 rounded-pill fw-bold shadow-sm mt-3">
                        <i class="bi bi-check-circle-fill me-1"></i> ยืนยันรับสินค้าและเพิ่มสต็อก
                    </button>
                </form>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>