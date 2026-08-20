<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'db.php';

$id = $_GET['id'] ?? 0;

// ป้องกันไม่ให้ลบบัญชีตัวเอง
if ($id > 0 && $id != $_SESSION['user_id']) {
    try {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $_SESSION['success_message'] = "ลบบัญชีผู้ใช้งานเรียบร้อยแล้ว";
    } catch (PDOException $e) {
        // หากติดปัญหา Foreign Key (มีประวัติทำรายการสต็อกค้างอยู่) ให้เก็บบันทึกข้อความแจ้งเตือน
        $_SESSION['error_message'] = "ไม่สามารถลบบัญชีนี้ได้ เนื่องจากมีประวัติการทำรายการสต็อกที่ผูกกับผู้ใช้นี้อยู่ (เพื่อความปลอดภัยของข้อมูล)";
    }
}

header("Location: user_list.php");
exit;
?>