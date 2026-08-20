<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'db.php';

$id = $_GET['id'] ?? 0;

if ($id > 0) {
    try {
        $stmt = $pdo->prepare("DELETE FROM warehouses WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $_SESSION['success_message'] = "ลบคลังสินค้าเรียบร้อยแล้ว";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "ไม่สามารถลบคลังสินค้านี้ได้ เนื่องจากมีประวัติการบันทึกสต็อกผูกอยู่กับคลังนี้";
    }
}

header("Location: warehouse_list.php");
exit;
?>