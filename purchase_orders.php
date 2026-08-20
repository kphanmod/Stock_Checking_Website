<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'db.php';
$pos = $pdo->query("SELECT po.*, p.name, p.sku FROM purchase_orders po JOIN products p ON po.product_id = p.id WHERE po.status = 'Pending' ORDER BY po.order_date DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>รายการสั่งซื้อรอรับสินค้า - TPOWER ENERGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">

    <?php include 'navbar_admin.php'; ?>

    <div class="container-fluid px-4 my-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="fw-bold text-dark mb-1"><i class="bi bi-list-check text-primary me-2"></i>รายการสั่งซื้อ (PO) ที่รอรับสินค้า</h3>
                <p class="text-muted small mb-0">ตรวจสอบและจัดการรับสินค้าเข้าคลังอ้างอิงตามใบเสนอราคา Vendor และเลขที่ PO</p>
            </div>
            <a href="create_po.php" class="btn btn-primary rounded-pill px-3 fw-bold shadow-sm btn-sm">
                <i class="bi bi-file-earmark-plus me-1"></i> สร้างใบสั่งซื้อใหม่
            </a>
        </div>

        <div class="card shadow-sm border-0 rounded-4 p-4 bg-white">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase fs-7">
                        <tr>
                            <th class="py-3 px-3">เลขที่ PO / Vendor Qt</th>
                            <th class="py-3 px-3">ชื่อสินค้า (SKU)</th>
                            <th class="py-3 px-3">ซัพพลายเออร์</th>
                            <th class="py-3 px-3 text-center">จำนวนสั่ง</th>
                            <th class="py-3 px-3 text-center">วันที่สั่งซื้อ</th>
                            <th class="py-3 px-3 text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pos)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    ไม่มีรายการสั่งซื้อที่รอรับสินค้าในขณะนี้
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pos as $po): ?>
                            <tr>
                                <td class="px-3">
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($po['po_number']) ?></div>
                                    <?php if(!empty($po['vendor_quotation'])): ?>
                                        <small class="text-muted"><i class="bi bi-building me-1"></i>Qt: <?= htmlspecialchars($po['vendor_quotation']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="px-3">
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($po['name']) ?></div>
                                    <small class="text-muted font-monospace">SKU: <?= htmlspecialchars($po['sku'] ?? '-') ?></small>
                                </td>
                                <td class="px-3 text-secondary"><?= htmlspecialchars($po['supplier_name'] ?? '-') ?></td>
                                <td class="px-3 text-center fw-bold text-primary"><?= number_format($po['expected_quantity']) ?></td>
                                <td class="px-3 text-center"><?= date('d/m/Y', strtotime($po['order_date'])) ?></td>
                                <td class="px-3 text-center">
                                    <a href="receive_stock.php?id=<?= $po['id'] ?>" class="btn btn-sm btn-success rounded-pill px-3 fw-semibold">
                                        <i class="bi bi-box-arrow-in-down me-1"></i> รับของเข้าคลัง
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

    <?php include 'footer.php'; ?>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"></script>
</body>
</html>