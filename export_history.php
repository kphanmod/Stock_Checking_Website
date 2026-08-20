<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    exit;
}
require_once 'db.php';

$product_id = $_GET['id'] ?? 0;

// ตั้งค่า Header ให้เป็นไฟล์ Excel (Excel จะอ่าน HTML Table ได้โดยตรง)
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=Stock_History_Report_" . date('Ymd_His') . ".xls");
header("Pragma: no-cache");
header("Expires: 0");

// เปิดแท็ก Table
echo "<table border='1'>";
echo "<tr>
        <th style='background-color:#f2f2f2; font-weight:bold;'>วันที่</th>
        <th style='background-color:#f2f2f2; font-weight:bold;'>รหัส SKU</th>
        <th style='background-color:#f2f2f2; font-weight:bold;'>ชื่อสินค้า</th>
        <th style='background-color:#f2f2f2; font-weight:bold;'>ประเภท</th>
        <th style='background-color:#f2f2f2; font-weight:bold;'>รับเข้า (IN)</th>
        <th style='background-color:#f2f2f2; font-weight:bold;'>ขาย/ส่งมอบ (OUT)</th>
        <th style='background-color:#f2f2f2; font-weight:bold;'>ฝากจอง (RESERVE)</th>
        <th style='background-color:#f2f2f2; font-weight:bold;'>ซัพพลายเออร์</th>
        <th style='background-color:#f2f2f2; font-weight:bold;'>เลขที่ PO</th>
        <th style='background-color:#f2f2f2; font-weight:bold;'>บิล/ใบเสนอราคา</th>
        <th style='background-color:#f2f2f2; font-weight:bold;'>ลูกค้า</th>
        <th style='background-color:#f2f2f2; font-weight:bold;'>Vendor Quotation</th>
        <th style='background-color:#f2f2f2; font-weight:bold;'>พนักงานขาย</th>
        <th style='background-color:#f2f2f2; font-weight:bold;'>ผู้ทำรายการ</th>
      </tr>";

// ดึงข้อมูล
$query = "
    SELECT t.*, p.name AS product_name, p.sku, u.full_name 
    FROM inventory_transactions t
    LEFT JOIN products p ON t.product_id = p.id
    LEFT JOIN users u ON t.user_id = u.id
";
if ($product_id > 0) {
    $query .= " WHERE t.product_id = :id ";
}
$query .= " ORDER BY COALESCE(t.transaction_date, t.created_at) DESC";

$stmt = $pdo->prepare($query);
if ($product_id > 0) {
    $stmt->execute([':id' => $product_id]);
} else {
    $stmt->execute();
}

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $date = !empty($row['transaction_date']) ? date('d/m/Y', strtotime($row['transaction_date'])) : date('d/m/Y', strtotime($row['created_at']));
    
    echo "<tr>
            <td>" . $date . "</td>
            <td>" . htmlspecialchars($row['sku']) . "</td>
            <td>" . htmlspecialchars($row['product_name']) . "</td>
            <td>" . htmlspecialchars($row['type']) . "</td>
            <td>" . ($row['type'] == 'IN' ? $row['quantity'] : 0) . "</td>
            <td>" . ($row['type'] == 'OUT' ? $row['quantity'] : 0) . "</td>
            <td>" . ($row['type'] == 'RESERVE' ? $row['quantity'] : 0) . "</td>
            <td>" . htmlspecialchars($row['supplier_name'] ?? '') . "</td>
            <td>" . htmlspecialchars($row['po_number'] ?? '') . "</td>
            <td>" . htmlspecialchars($row['bill_number'] ?? '') . "</td>
            <td>" . htmlspecialchars($row['customer_name'] ?? '') . "</td>
            <td>" . htmlspecialchars($row['vendor_quotation'] ?? '') . "</td>
            <td>" . htmlspecialchars($row['salesperson'] ?? '') . "</td>
            <td>" . htmlspecialchars($row['full_name'] ?? 'System') . "</td>
          </tr>";
}
echo "</table>";
exit;