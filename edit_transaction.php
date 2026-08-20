<?php
session_start();
require_once 'db.php';

$id = $_GET['id'] ?? 0;
$message = '';

// 1. ดึงข้อมูลรายการเดิม
$stmt = $pdo->prepare("SELECT * FROM inventory_transactions WHERE id = ?");
$stmt->execute([$id]);
$trans = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$trans) { header("Location: product_history.php"); exit; }

// 2. อัปเดตข้อมูล
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    try {
        $pdo->beginTransaction();

        // 2.1 รีเวิร์สสต็อกเก่า (คืนยอดเข้า/ออก) ก่อนอัปเดต
        if ($trans['type'] == 'IN') {
            $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")->execute([$trans['quantity'], $trans['product_id']]);
        } else {
            $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?")->execute([$trans['quantity'], $trans['product_id']]);
        }

        // 2.2 อัปเดตข้อมูลรายการ
        $stmt_update = $pdo->prepare("
            UPDATE inventory_transactions SET 
            quantity = ?, type = ?, transaction_date = ?, supplier_name = ?, po_number = ?, 
            vendor_quotation = ?, bill_number = ?, customer_name = ?, salesperson = ? 
            WHERE id = ?
        ");
        $stmt_update->execute([
            $_POST['quantity'], $_POST['type'], $_POST['transaction_date'], $_POST['supplier_name'], 
            $_POST['po_number'], $_POST['vendor_quotation'], $_POST['bill_number'], 
            $_POST['customer_name'], $_POST['salesperson'], $id
        ]);

        // 2.3 ปรับสต็อกใหม่ตามค่าที่แก้ไข
        if ($_POST['type'] == 'IN') {
            $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?")->execute([$_POST['quantity'], $trans['product_id']]);
        } else {
            $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?")->execute([$_POST['quantity'], $trans['product_id']]);
        }

        $pdo->commit();
        $message = '<div class="alert alert-success">อัปเดตข้อมูลและปรับสต็อกเรียบร้อยแล้ว!</div>';
        header("refresh:1;url=product_history.php?id=".$trans['product_id']);
    } catch (Exception $e) {
        $pdo->rollBack();
        $message = '<div class="alert alert-danger">เกิดข้อผิดพลาด: '.$e->getMessage().'</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>แก้ไขรายการ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container my-5 col-md-6">
        <div class="card shadow p-4 rounded-4">
            <h4 class="fw-bold mb-4">แก้ไขรายการ #<?= $id ?></h4>
            <?= $message ?>
            <form method="POST">
                <div class="mb-3">
                    <label>ประเภท:</label>
                    <select name="type" class="form-select">
                        <option value="IN" <?= $trans['type']=='IN'?'selected':'' ?>>รับเข้า (IN)</option>
                        <option value="OUT" <?= $trans['type']=='OUT'?'selected':'' ?>>เบิกจ่าย/ขาย (OUT)</option>
                    </select>
                </div>
                <div class="mb-3"><label>จำนวน:</label><input type="number" name="quantity" class="form-control" value="<?= $trans['quantity'] ?>"></div>
                <div class="mb-3"><label>วันที่:</label><input type="date" name="transaction_date" class="form-control" value="<?= $trans['transaction_date'] ?>"></div>
                
                <!-- ข้อมูลอ้างอิง -->
                <div class="row">
                    <div class="col-6 mb-3"><label>เลขที่ PO:</label><input type="text" name="po_number" class="form-control" value="<?= htmlspecialchars($trans['po_number'] ?? '') ?>"></div>
                    <div class="col-6 mb-3"><label>ใบเสนอราคา Vendor:</label><input type="text" name="vendor_quotation" class="form-control" value="<?= htmlspecialchars($trans['vendor_quotation'] ?? '') ?>"></div>
                </div>

                <button type="submit" class="btn btn-warning w-100 fw-bold">บันทึกการแก้ไข</button>
            </form>
        </div>
    </div>
</body>
</html>