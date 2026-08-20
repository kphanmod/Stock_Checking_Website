<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'db.php';

$product_id = $_GET['id'] ?? 0;
$sort = (isset($_GET['sort']) && $_GET['sort'] === 'DESC') ? 'DESC' : 'ASC';
$product_name = "สินค้าทั้งหมด";

if ($product_id > 0) {
    $stmt_p = $pdo->prepare("SELECT name FROM products WHERE id = ?");
    $stmt_p->execute([$product_id]);
    $p = $stmt_p->fetch(PDO::FETCH_ASSOC);
    if ($p) $product_name = $p['name'];
}

try {
    $query = "
        SELECT t.*, p.name AS product_name, p.sku, u.full_name 
        FROM inventory_transactions t
        LEFT JOIN products p ON t.product_id = p.id
        LEFT JOIN users u ON t.user_id = u.id
    ";
    
    if ($product_id > 0) {
        $query .= " WHERE t.product_id = :id ";
    }
    
    $query .= " ORDER BY COALESCE(t.transaction_date, t.created_at) $sort, t.id $sort";
    
    $stmt = $pdo->prepare($query);
    if ($product_id > 0) {
        $stmt->execute([':id' => $product_id]);
    } else {
        $stmt->execute();
    }
    
    $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $transactions = [];
    $error_message = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>ประวัติเคลื่อนไหว: <?= htmlspecialchars($product_name) ?> - TPOWER ENERGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">

    <?php include 'navbar_admin.php'; ?>

    <div class="container-fluid px-3 px-md-4 my-4">
        <!-- ส่วนหัวข้อหน้า -->
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <a href="product_list.php" class="text-decoration-none text-muted small fw-semibold mb-1 d-inline-block">
                    <i class="bi bi-arrow-left me-1"></i> ย้อนกลับรายการสินค้า
                </a>
                <h4 class="fw-bold text-dark mb-0">
                    <i class="bi bi-clock-history text-primary me-2"></i>ประวัติการเคลื่อนไหว: <span class="text-primary"><?= htmlspecialchars($product_name) ?></span>
                </h4>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="export_history.php?id=<?= $product_id ?>" class="btn btn-success rounded-pill px-3 fw-bold shadow-sm btn-sm">
                    <i class="bi bi-file-earmark-excel me-1"></i> Export Excel
                </a>
                <a href="manage_stock.php" class="btn btn-primary rounded-pill px-3 fw-bold shadow-sm btn-sm">
                    <i class="bi bi-plus-lg me-1"></i> บันทึกรายการใหม่
                </a>
            </div>
        </div>

        <div class="card shadow-sm border-0 rounded-4 p-3 p-md-4 bg-white">
            <!-- ส่วนตัวเลือกเรียงลำดับ -->
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 pb-3 border-bottom">
                <div class="d-flex align-items-center gap-2">
                    <span class="text-muted small fw-semibold">เรียงลำดับ:</span>
                    <div class="btn-group shadow-sm rounded-pill p-1 bg-light" role="group">
                        <a href="?id=<?= $product_id ?>&sort=ASC" class="btn btn-sm <?= ($sort === 'ASC') ? 'btn-dark shadow-sm' : 'btn-light text-muted' ?> rounded-pill px-3 fw-semibold">
                            เก่า -> ใหม่
                        </a>
                        <a href="?id=<?= $product_id ?>&sort=DESC" class="btn btn-sm <?= ($sort === 'DESC') ? 'btn-dark shadow-sm' : 'btn-light text-muted' ?> rounded-pill px-3 fw-semibold">
                            ใหม่ -> เก่า
                        </a>
                    </div>
                </div>
                <span class="badge bg-light text-dark border px-3 py-2 rounded-pill small">
                    ทั้งหมด <strong><?= count($transactions) ?></strong> รายการ
                </span>
            </div>

            <!-- ตารางแสดงข้อมูล (ปรับแต่ง Responsive ให้ซ่อนคอลัมน์ไม่จำเป็นบนมือถือ) -->
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase fs-7">
                        <tr>
                            <th class="py-3 px-2">วันที่</th>
                            <th class="py-3 px-2">ชื่อสินค้า</th>
                            <th class="py-3 px-2 text-center">ประเภท</th>
                            <th class="py-3 px-2 text-center text-success">รับเข้า</th>
                            <th class="py-3 px-2 text-center text-primary">ขาย/ส่งมอบ</th>
                            <th class="py-3 px-2 text-center text-warning d-none d-lg-table-cell">ฝากจอง</th>
                            <th class="py-3 px-2">ข้อมูลอ้างอิง</th>
                            <th class="py-3 px-2 d-none d-md-table-cell">ผู้ทำรายการ</th>
                            <th class="py-3 px-2 text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transactions)): ?>
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                    ยังไม่มีประวัติการเคลื่อนไหวสำหรับสินค้านี้
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($transactions as $row): ?>
                            <?php 
                                $display_date = !empty($row['transaction_date']) ? date('d/m/Y', strtotime($row['transaction_date'])) : date('d/m/Y', strtotime($row['created_at']));
                            ?>
                            <tr>
                                <td class="px-2 fw-bold text-dark text-nowrap small"><?= $display_date ?></td>
                                <td class="px-2">
                                    <div class="fw-bold text-dark text-truncate" style="max-width: 200px;" title="<?= htmlspecialchars($row['product_name'] ?? '-') ?>">
                                        <?= htmlspecialchars($row['product_name'] ?? '-') ?>
                                    </div>
                                    <small class="text-muted font-monospace d-none d-sm-block">SKU: <?= htmlspecialchars($row['sku'] ?? '-') ?></small>
                                </td>
                                <td class="px-2 text-center text-nowrap">
                                    <?php if ($row['type'] == 'IN'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1 rounded-pill fw-semibold small">รับเข้า</span>
                                    <?php elseif ($row['type'] == 'OUT'): ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-2 py-1 rounded-pill fw-semibold small">เบิกจ่าย</span>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1 rounded-pill fw-semibold small">จอง</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-2 text-center text-success fw-bold">
                                    <?= $row['type'] == 'IN' ? '+ ' . number_format($row['quantity']) : '<span class="text-black-50">-</span>' ?>
                                </td>
                                <td class="px-2 text-center text-primary fw-bold">
                                    <?= $row['type'] == 'OUT' ? '- ' . number_format($row['quantity']) : '<span class="text-black-50">-</span>' ?>
                                </td>
                                <td class="px-2 text-center text-warning fw-bold d-none d-lg-table-cell">
                                    <?= $row['type'] == 'RESERVE' ? number_format($row['quantity']) : '<span class="text-black-50">-</span>' ?>
                                </td>
                                <td class="px-2">
                                    <div class="text-secondary small lh-sm" style="min-width: 180px;">
                                        <?php if(!empty($row['supplier_name'])): ?>
                                            <div><i class="bi bi-truck text-muted me-1"></i>ซัพฯ: <span class="text-dark fw-semibold"><?= htmlspecialchars($row['supplier_name']) ?></span></div>
                                        <?php endif; ?>
                                        <?php if(!empty($row['po_number'])): ?>
                                            <div><i class="bi bi-file-earmark-text text-muted me-1"></i>PO: <span class="text-dark fw-semibold"><?= htmlspecialchars($row['po_number']) ?></span></div>
                                        <?php endif; ?>
                                        <?php if(!empty($row['bill_number'])): ?>
                                            <div><i class="bi bi-receipt text-muted me-1"></i>บิล: <span class="text-dark fw-semibold"><?= htmlspecialchars($row['bill_number']) ?></span></div>
                                        <?php endif; ?>
                                        <?php if(!empty($row['customer_name'])): ?>
                                            <div><i class="bi bi-person text-muted me-1"></i>ลูกค้า: <span class="text-dark fw-semibold"><?= htmlspecialchars($row['customer_name']) ?></span></div>
                                        <?php endif; ?>
                                        <?php if(!empty($row['vendor_quotation'])): ?>
                                            <div><i class="bi bi-building text-muted me-1"></i>Vendor: <span class="text-dark fw-semibold"><?= htmlspecialchars($row['vendor_quotation']) ?></span></div>
                                        <?php endif; ?>
                                        <?php if(!empty($row['salesperson'])): ?>
                                            <div><i class="bi bi-person-badge text-muted me-1"></i>เซลล์: <span class="text-dark fw-semibold"><?= htmlspecialchars($row['salesperson']) ?></span></div>
                                        <?php endif; ?>
                                        
                                        <?php if(empty($row['supplier_name']) && empty($row['po_number']) && empty($row['bill_number']) && empty($row['customer_name']) && empty($row['vendor_quotation']) && empty($row['salesperson'])): ?>
                                            <span class="text-muted fst-italic">ไม่มีข้อมูล</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-2 d-none d-md-table-cell text-nowrap">
                                    <span class="badge bg-light text-secondary border px-2 py-1 small">
                                        <i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($row['full_name'] ?? 'System'); ?>
                                    </span>
                                </td>
                                <td class="px-2 text-center text-nowrap">
                                    <a href="edit_transaction.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-outline-warning rounded-pill px-2.5 py-1" title="แก้ไข">
                                        <i class="bi bi-pencil-square"></i> <span class="d-none d-xl-inline">แก้ไข</span>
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
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>