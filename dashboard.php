<?php
session_start();
// ตรวจสอบสิทธิ์การล็อกอิน
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'db.php';

// 1. ดึงจำนวนสินค้าทั้งหมดในระบบ
$stmtTotal = $pdo->query("SELECT COUNT(id) AS total FROM products");
$totalProducts = $stmtTotal->fetchColumn();

// 2. ดึงรายการสินค้าที่ใกล้หมด (สต็อกน้อยกว่าหรือเท่ากับ 10)
$sqlLowStock = "
    SELECT p.sku, p.name, 
    (
        COALESCE((SELECT SUM(quantity) FROM inventory_transactions WHERE product_id = p.id AND transaction_type = 'IN'), 0) - 
        COALESCE((SELECT SUM(quantity) FROM inventory_transactions WHERE product_id = p.id AND transaction_type IN ('OUT', 'RESERVE')), 0)
    ) AS stock_balance
    FROM products p
    HAVING stock_balance <= 10
    ORDER BY stock_balance ASC
    LIMIT 5
";
$lowStockItems = $pdo->query($sqlLowStock)->fetchAll(PDO::FETCH_ASSOC);
$totalLowStock = count($lowStockItems);

// 3. ดึงประวัติการทำรายการล่าสุด 5 รายการ
$sqlRecent = "
    SELECT it.transaction_type, it.quantity, it.created_at, it.reference_doc, p.name AS product_name, u.full_name 
    FROM inventory_transactions it
    LEFT JOIN products p ON it.product_id = p.id
    LEFT JOIN users u ON it.user_id = u.id
    ORDER BY it.created_at DESC
    LIMIT 5
";
$recentTransactions = $pdo->query($sqlRecent)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - TPOWER ENERGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- แถบเมนู (Navbar) -->
    <?php include 'navbar_admin.php'; ?>

    <div class="container my-4">
        <h3 class="fw-bold mb-4"><i class="bi bi-speedometer2"></i> ภาพรวมคลังสินค้า (Dashboard)</h3>

        <!-- ส่วนที่ 1: การ์ดสรุปตัวเลข -->
        <div class="row mb-4">
            <div class="col-md-4">
                <div class="card bg-primary text-white shadow-sm border-0 h-100">
                    <div class="card-body d-flex align-items-center">
                        <div class="fs-1 me-3"><i class="bi bi-box-seam"></i></div>
                        <div>
                            <h5 class="card-title mb-0">รายการสินค้าทั้งหมด</h5>
                            <h2 class="fw-bold mb-0"><?= $totalProducts ?> <small class="fs-6 fw-normal">รายการ</small></h2>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-warning text-dark shadow-sm border-0 h-100">
                    <div class="card-body d-flex align-items-center">
                        <div class="fs-1 me-3"><i class="bi bi-exclamation-triangle"></i></div>
                        <div>
                            <h5 class="card-title mb-0">สินค้าใกล้หมด (< 10 หน่วย)</h5>
                            <h2 class="fw-bold mb-0"><?= $totalLowStock ?> <small class="fs-6 fw-normal">รายการ</small></h2>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card bg-success text-white shadow-sm border-0 h-100">
                    <div class="card-body d-flex align-items-center">
                        <div class="fs-1 me-3"><i class="bi bi-check-circle"></i></div>
                        <div>
                            <h5 class="card-title mb-0">สถานะระบบ</h5>
                            <h4 class="fw-bold mb-0 mt-2">ทำงานปกติ</h4>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- ส่วนที่ 2: สินค้าใกล้หมด -->
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white fw-bold text-danger">
                        <i class="bi bi-bell-fill"></i> แจ้งเตือนสินค้าใกล้หมด (Low Stock)
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>รหัส SKU</th>
                                    <th>ชื่อสินค้า</th>
                                    <th class="text-end">คงเหลือ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($lowStockItems) > 0): ?>
                                    <?php foreach ($lowStockItems as $item): ?>
                                        <tr>
                                            <td><small class="text-muted"><?= htmlspecialchars($item['sku']) ?></small></td>
                                            <td><?= htmlspecialchars($item['name']) ?></td>
                                            <td class="text-end fw-bold text-danger"><?= $item['stock_balance'] ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="3" class="text-center text-success py-3">สินค้าทุกรายการมีสต็อกเพียงพอ</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- ส่วนที่ 3: ประวัติความเคลื่อนไหวล่าสุด -->
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white fw-bold">
                        <i class="bi bi-clock-history"></i> ความเคลื่อนไหวล่าสุด 5 รายการ
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>ประเภท</th>
                                    <th>สินค้า</th>
                                    <th>จำนวน</th>
                                    <th>ผู้ทำรายการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($recentTransactions) > 0): ?>
                                    <?php foreach ($recentTransactions as $tx): ?>
                                        <?php 
                                            $badgeClass = ($tx['transaction_type'] == 'IN') ? 'bg-success' : 'bg-danger';
                                            $typeText = ($tx['transaction_type'] == 'IN') ? 'รับเข้า' : 'เบิกออก';
                                        ?>
                                        <tr>
                                            <td><span class="badge <?= $badgeClass ?>"><?= $typeText ?></span></td>
                                            <td>
                                                <?= htmlspecialchars($tx['product_name']) ?><br>
                                                <small class="text-muted"><?= htmlspecialchars($tx['reference_doc']) ?></small>
                                            </td>
                                            <td class="fw-bold"><?= $tx['quantity'] ?></td>
                                            <td><small><?= htmlspecialchars($tx['full_name']) ?></small></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td colspan="4" class="text-center text-muted py-3">ยังไม่มีประวัติการทำรายการ</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
    
    <!-- ฟุตเตอร์และสคริปต์ระบบ -->
    <?php include 'footer.php'; ?>
</body>
</html>