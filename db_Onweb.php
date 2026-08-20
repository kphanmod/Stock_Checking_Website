<?php
// เปลี่ยนค่าเหล่านี้ให้ตรงกับที่จดไว้จากหน้า MySQL Databases ของ InfinityFree
$host = 'sql212.infinityfree.com';      // ดูจากช่อง MySQL Host Name
$dbname = 'if0_42695255_stock_db';      // ดูจากช่อง MySQL DB Name
$username = 'if0_42695255';             // ดูจากช่อง MySQL User Name
$password = 'Z1vXLZFkzF9FLC'; // ใช้รหัสผ่านเดียวกับที่คุณใช้เข้า Control Panel (ไม่ใช่รหัสเข้า InfinityFree นะครับ)

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $e->getMessage());
}
?>