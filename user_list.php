<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
require_once 'db.php';

// ดึงข้อมูลผู้ใช้งานทั้งหมดจากฐานข้อมูล
$stmt = $pdo->query("SELECT id, full_name, username, role, created_at FROM users ORDER BY id DESC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- แสดงแจ้งเตือนข้อผิดพลาด (ถ้ามี) -->
<?php if (isset($_SESSION['error_message'])): ?>
    <div class="alert alert-danger shadow-sm rounded-3 alert-dismissible fade show" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> <?= $_SESSION['error_message']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['error_message']); ?>
<?php endif; ?>

<!-- แสดงแจ้งเตือนสำเร็จ (ถ้ามี) -->
<?php if (isset($_SESSION['success_message'])): ?>
    <div class="alert alert-success shadow-sm rounded-3 alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i> <?= $_SESSION['success_message']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    <?php unset($_SESSION['success_message']); ?>
<?php endif; ?>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการผู้ใช้งาน - TPOWER ENERGY</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-light">

    <?php include 'navbar_admin.php'; ?>

    <div class="container my-5">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h4 class="fw-bold text-dark mb-1"><i class="bi bi-people-fill text-primary me-2"></i> รายการผู้ใช้งานระบบ</h4>
                <p class="text-muted small mb-0">จัดการบัญชีและสิทธิ์การใช้งานของพนักงานในระบบ</p>
            </div>
            <!-- ปุ่มเชื่อมไปหน้าเพิ่มผู้ใช้งาน -->
            <a href="add_user.php" class="btn btn-dark rounded-pill px-4 fw-bold shadow-sm">
                <i class="bi bi-person-plus-fill me-1"></i> เพิ่มผู้ใช้งานใหม่
            </a>
        </div>

        <div class="card shadow-sm border-0 rounded-4 overflow-hidden">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="py-3 ps-4">ID</th>
                            <th>ชื่อ - นามสกุล</th>
                            <th>ชื่อผู้ใช้งาน (Username)</th>
                            <th>สิทธิ์การใช้งาน (Role)</th>
                            <th>วันที่สร้างบัญชี</th>
                            <th class="text-end pe-4">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($users) > 0): ?>
                            <?php foreach ($users as $u): ?>
                            <tr>
                                <td class="ps-4 text-muted">#<?= $u['id'] ?></td>
                                <td>
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($u['full_name']) ?></div>
                                </td>
                                <td class="text-secondary"><?= htmlspecialchars($u['username']) ?></td>
                                <td>
                                    <?php if ($u['role'] == 'Admin'): ?>
                                        <span class="badge bg-danger-subtle text-danger px-3 py-1.5 fw-semibold">Admin</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary-subtle text-primary px-3 py-1.5 fw-semibold"><?= htmlspecialchars($u['role']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted small"><?= $u['created_at'] ?? '-' ?></td>
                                <td class="text-end pe-4">
                                    <!-- ปุ่มลบผู้ใช้งาน (ป้องกันไม่ให้ลบไอดีตัวเอง) -->
                                    <?php if ($u['id'] != $_SESSION['user_id']): ?>
                                        <a href="delete_user.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="return confirm('ยืนยันการลบบัญชีผู้ใช้นี้?');">
                                            <i class="bi bi-trash me-1"></i> ลบ
                                        </a>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border px-3 py-2">บัญชีของคุณ</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">ยังไม่มีข้อมูลผู้ใช้งานในระบบ</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <?php include 'footer.php'; ?>
</body>
</html>