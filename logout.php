<?php
session_start();
session_destroy(); // ทำลายบัตรผ่านทั้งหมดทิ้ง
header("Location: login.php"); // เด้งกลับไปหน้าล็อกอิน
exit;
?>