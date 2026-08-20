<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'db.php';
$message = '';

// ดึงรายการสินค้าและคลังสินค้า
try {
    $products = $pdo->query("SELECT id, name, sku FROM products ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
    $warehouses = $pdo->query("SELECT id, name FROM warehouses ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $products = []; $warehouses = [];
}

// บันทึกข้อมูล
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_transaction'])) {
    $product_id = $_POST['product_id'];
    $warehouse_id = $_POST['warehouse_id'];
    $type = $_POST['type']; 
    $quantity = intval($_POST['quantity']);
    $transaction_date = $_POST['transaction_date'];
    
    // วันที่ต่างๆ (กรณีรับเข้า)
    $order_date = !empty($_POST['order_date']) ? $_POST['order_date'] : null;
    $received_date = !empty($_POST['received_date']) ? $_POST['received_date'] : null;
    
    // ฟิลด์ข้อมูลฝั่งรับเข้า (IN)
    $vendor_quotation = trim($_POST['vendor_quotation'] ?? ''); 
    $supplier_name = trim($_POST['supplier_name'] ?? '');
    $po_number = trim($_POST['po_number'] ?? '');
    
    // ฟิลด์ข้อมูลฝั่งขายออก (OUT)
    $bill_number = trim($_POST['bill_number'] ?? '');
    $customer_name = trim($_POST['customer_name'] ?? '');
    $salesperson = trim($_POST['salesperson'] ?? '');
    $user_id = $_SESSION['user_id'];

    if (empty($product_id) || empty($warehouse_id) || empty($type) || $quantity <= 0 || empty($transaction_date)) {
        $message = '<div class="alert alert-danger shadow-sm rounded-3">กรุณากรอกข้อมูลที่มีเครื่องหมายดาว (*) ให้ครบถ้วน</div>';
    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                INSERT INTO inventory_transactions 
                (product_id, warehouse_id, type, quantity, transaction_date, order_date, received_date, supplier_name, po_number, vendor_quotation, bill_number, customer_name, salesperson, user_id, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            $stmt->execute([
                $product_id, $warehouse_id, $type, $quantity, $transaction_date, 
                ($type == 'IN' ? $order_date : null),
                ($type == 'IN' ? $received_date : null), 
                ($type == 'IN' ? $supplier_name : null), 
                ($type == 'IN' ? $po_number : null), 
                $vendor_quotation, 
                ($type == 'OUT' ? $bill_number : null), 
                ($type == 'OUT' ? $customer_name : null), 
                ($type == 'OUT' ? $salesperson : null), 
                $user_id
            ]);

            // อัปเดตสต็อกสินค้า
            if ($type == 'IN') {
                $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?")->execute([$quantity, $product_id]);
            } else {
                $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")->execute([$quantity, $product_id]);
            }

            $pdo->commit();
            $message = '<div class="alert alert-success shadow-sm rounded-3"><i class="bi bi-check-circle-fill me-1"></i> บันทึกรายการสำเร็จเรียบร้อยแล้ว!</div>';
        } catch (Exception $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $message = '<div class="alert alert-danger shadow-sm rounded-3">เกิดข้อผิดพลาด: ' . $e->getMessage() . '</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>บันทึกรับเข้า-เบิกจ่ายสินค้า - TPOWER ENERGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">

    <?php include 'navbar_admin.php'; ?>

    <div class="container my-5">
        <div class="col-md-10 mx-auto">
            <div class="card shadow-sm border-0 rounded-4 p-4 bg-white">
                <div class="d-flex justify-content-between align-items-center mb-4 pb-2 border-bottom">
                    <div>
                        <h3 class="fw-bold text-dark mb-1"><i class="bi bi-arrow-left-right me-2 text-primary"></i>ระบบบันทึกซื้อขายและเคลื่อนไหวสต็อก</h3>
                        <p class="text-muted small mb-0">บันทึกข้อมูลการรับเข้าจากซัพพลายเออร์ หรือการขายออกให้ลูกค้าในหน้าเดียว</p>
                    </div>
                    <a href="product_history.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                        <i class="bi bi-clock-history me-1"></i> ดูประวัติทั้งหมด
                    </a>
                </div>

                <?= $message ?>

                <form method="POST" id="stockForm">
                    <!-- ส่วนที่ 1: ข้อมูลหลัก -->
                    <div class="row bg-light p-3 border rounded-3 mb-3">
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">ประเภทรายการ <span class="text-danger">*</span></label>
                            <select name="type" id="transactionType" class="form-select rounded-3 fw-bold text-primary" required onchange="toggleFields()">
                                <option value="IN">🟢 รับเข้าสินค้า (ซื้อ / นำเข้า)</option>
                                <option value="OUT" selected>🔴 เบิกจ่าย / ขายสินค้า (ออก)</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">วันที่เอกสาร / บันทึก <span class="text-danger">*</span></label>
                            <input type="date" name="transaction_date" class="form-control rounded-3" value="<?= date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label fw-semibold">เลือกคลังสินค้า <span class="text-danger">*</span></label>
                            <select name="warehouse_id" class="form-select rounded-3" required>
                                <option value="">-- เลือกคลัง --</option>
                                <?php foreach ($warehouses as $w): ?>
                                    <option value="<?= $w['id']; ?>"><?= htmlspecialchars($w['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-8 mb-2">
                            <label class="form-label fw-semibold">เลือกสินค้า <span class="text-danger">*</span></label>
                            <select name="product_id" class="form-select rounded-3" required>
                                <option value="">-- เลือกสินค้า --</option>
                                <?php foreach ($products as $p): ?>
                                    <option value="<?= $p['id']; ?>"><?= htmlspecialchars($p['name']); ?> (SKU: <?= htmlspecialchars($p['sku']); ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label fw-semibold">จำนวน <span class="text-danger">*</span></label>
                            <input type="number" name="quantity" class="form-control rounded-3" min="1" placeholder="ระบุจำนวน..." required>
                        </div>
                    </div>

                    <!-- ส่วนที่ 2: ฟิลด์ฝั่งรับเข้า (IN) - แยกวันที่สั่งซื้อและวันที่รับจริง -->
                    <div id="sectionIn" class="row bg-light p-3 border rounded-3 mb-3" style="display: none;">
                        <h6 class="text-success fw-bold mb-3"><i class="bi bi-box-arrow-in-down me-1"></i> ข้อมูลฝั่งจัดซื้อ / ซัพพลายเออร์</h6>
                        
                        <div class="col-md-3 mb-3">
                            <label class="form-label fw-semibold small">วันที่ทำการสั่งซื้อ (Order Date)</label>
                            <input type="date" name="order_date" class="form-control rounded-3">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label fw-semibold small">วันที่รับสินค้าเข้าจริง (Received)</label>
                            <input type="date" name="received_date" class="form-control rounded-3">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label fw-semibold small">ผู้จำหน่าย (ซัพพลายเออร์)</label>
                            <input type="text" name="supplier_name" class="form-control rounded-3" placeholder="ระบุชื่อซัพพลายเออร์...">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label fw-semibold small">เลขที่ใบสั่งซื้อ (PO)</label>
                            <input type="text" name="po_number" class="form-control rounded-3" placeholder="ระบุเลขที่ PO...">
                        </div>
                        <div class="col-md-12 mb-2">
                            <label class="form-label fw-semibold small">ใบเสนอราคาจาก Vendor</label>
                            <input type="text" name="vendor_quotation" class="form-control rounded-3" placeholder="ระบุเลขที่ใบเสนอราคา...">
                        </div>
                    </div>

                    <!-- ส่วนที่ 3: ฟิลด์ฝั่งขายออก (OUT) -->
                    <div id="sectionOut" class="row bg-light p-3 border rounded-3 mb-3">
                        <h6 class="text-danger fw-bold mb-3"><i class="bi bi-box-arrow-up me-1"></i> ข้อมูลฝั่งขาย / ลูกค้า</h6>
                        
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold small">เลขที่ใบเสนอราคา / บิล</label>
                            <input type="text" name="bill_number" class="form-control rounded-3" placeholder="ระบุเลขที่บิล / ใบเสนอราคา...">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-semibold small">ชื่อลูกค้า</label>
                            <input type="text" name="customer_name" class="form-control rounded-3" placeholder="ระบุชื่อลูกค้า...">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-semibold small">พนักงานขาย</label>
                            <input type="text" name="salesperson" class="form-control rounded-3" placeholder="ระบุชื่อพนักงานขาย...">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-semibold small">ใบเสนอราคาจาก Vendor (อ้างอิงต้นทาง)</label>
                            <input type="text" name="vendor_quotation" class="form-control rounded-3" placeholder="ระบุเลขที่ Vendor Quotation ที่ตัดสต็อก...">
                        </div>
                    </div>

                    <button type="submit" name="save_transaction" class="btn btn-primary w-100 py-2 rounded-pill fw-bold shadow-sm">
                        <i class="bi bi-save me-1"></i> บันทึกรายการ
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Script สำหรับสลับการแสดงผลฟอร์ม -->
    <script>
        function toggleFields() {
            let type = document.getElementById('transactionType').value;
            let sectionIn = document.getElementById('sectionIn');
            let sectionOut = document.getElementById('sectionOut');
            if (type === 'IN') {
                sectionIn.style.display = 'flex';
                sectionOut.style.display = 'none';
            } else {
                sectionIn.style.display = 'none';
                sectionOut.style.display = 'flex';
            }
        }
        toggleFields();
    </script>

    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>