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
        $pdo->beginTransaction();

        // 1. ดึงข้อมูลรูปภาพทั้งหมดของสินค้านี้ เพื่อลบไฟล์ออกจากโฟลเดอร์ uploads/ จริงๆ
        $stmt_img = $pdo->prepare("SELECT image_path FROM product_images WHERE product_id = ?");
        $stmt_img->execute([$id]);
        $images = $stmt_img->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($images as $img) {
            if (!empty($img['image_path']) && file_exists($img['image_path'])) {
                unlink($img['image_path']); // ลบไฟล์รูปออกจากเซิร์ฟเวอร์
            }
        }

        // 2. ลบรายการรูปภาพออกจากตาราง product_images
        $stmt_del_img = $pdo->prepare("DELETE FROM product_images WHERE product_id = ?");
        $stmt_del_img->execute([$id]);

        // 3. ลบประวัติการเคลื่อนไหวสต็อกที่ผูกกับสินค้านี้
        $stmt_del_trans = $pdo->prepare("DELETE FROM inventory_transactions WHERE product_id = ?");
        $stmt_del_trans->execute([$id]);

        // 4. ลบตัวสินค้าออกจากตาราง products สำเร็จ
        $stmt_del_prod = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt_del_prod->execute([$id]);

        $pdo->commit();
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // หากต้องการดีบุก Error สามารถเปิดบรรทัดล่างนี้ดูได้
        // die("ลบไม่สำเร็จ: " . $e->getMessage());
    }
}

// กลับไปยังหน้ารายการสินค้า
header("Location: product_list.php");
exit;