<nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm py-3 mb-4">
    <div class="container-fluid px-4">
        <!-- โลโก้แบรนด์ -->
        <a class="navbar-brand fw-bold text-dark d-flex align-items-center" href="dashboard.php">
            <span class="text-primary fs-4 me-2">TPOWER</span> ENERGY
        </a>

        <!-- ปุ่ม Toggle สำหรับมือถือ -->
        <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar" aria-controls="adminNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- รายการเมนูหลัก -->
        <div class="collapse navbar-collapse" id="adminNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-1">
                
                <!-- หน้าหลัก Dashboard -->
                <li class="nav-item">
                    <a class="nav-link fw-semibold text-dark px-3 rounded-pill" href="dashboard.php">
                        <i class="bi bi-speedometer2 me-1 text-primary"></i> แดชบอร์ด
                    </a>
                </li>

                <!-- Dropdown ที่ 1: ระบบจัดการสินค้า (Master Data) -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle fw-semibold text-dark px-3 rounded-pill" href="#" id="productDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-box-seam me-1 text-success"></i> ระบบสินค้า
                    </a>
                    <ul class="dropdown-menu border-0 shadow-sm rounded-4 p-2" aria-labelledby="productDropdown">
                        <li><h6 class="dropdown-header text-uppercase fs-8 text-muted fw-bold">จัดการข้อมูลสินค้า</h6></li>
                        <li><a class="dropdown-item rounded-3 py-2" href="product_list.php"><i class="bi bi-list-ul me-2 text-secondary"></i> รายการสินค้าทั้งหมด</a></li>
                        <li><a class="dropdown-item rounded-3 py-2" href="add_product.php"><i class="bi bi-plus-circle me-2 text-secondary"></i> เพิ่มสินค้าใหม่</a></li>
                    </ul>
                </li>

                <!-- Dropdown ที่ 2: ระบบจัดการสต็อกและคลัง (Transactions) -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle fw-semibold text-dark px-3 rounded-pill" href="#" id="stockDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-arrow-left-right me-1 text-warning"></i> จัดการสต็อก
                    </a>
                    <ul class="dropdown-menu border-0 shadow-sm rounded-4 p-2" aria-labelledby="stockDropdown">
                        <li><h6 class="dropdown-header text-uppercase fs-8 text-muted fw-bold">การเคลื่อนไหวสต็อก</h6></li>
                        <li><a class="dropdown-item rounded-3 py-2" href="manage_stock.php"><i class="bi bi-arrow-repeat me-2 text-secondary"></i> บันทึกรับ/เบิกสินค้า</a></li>
                        <li><a class="dropdown-item rounded-3 py-2" href="product_history.php"><i class="bi bi-clock-history me-2 text-secondary"></i> ประวัติการเคลื่อนไหว</a></li>
                        
                        <li><hr class="dropdown-divider my-2"></li>
                        
                        <li><h6 class="dropdown-header text-uppercase fs-8 text-muted fw-bold">ระบบใบสั่งซื้อ (PO)</h6></li>
                        <li><a class="dropdown-item rounded-3 py-2" href="create_po.php"><i class="bi bi-file-earmark-plus me-2 text-secondary"></i> สร้างใบสั่งซื้อใหม่ (PO)</a></li>
                        <li><a class="dropdown-item rounded-3 py-2" href="purchase_orders.php"><i class="bi bi-list-check me-2 text-secondary"></i> รายการสั่งซื้อรอรับ (Pending)</a></li>
                    </ul>
                </li>

                <!-- Dropdown ที่ 3: ตั้งค่าระบบ (System Settings) -->
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle fw-semibold text-dark px-3 rounded-pill" href="#" id="settingsDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-gear me-1 text-secondary"></i> ตั้งค่าระบบ
                    </a>
                    <ul class="dropdown-menu border-0 shadow-sm rounded-4 p-2" aria-labelledby="settingsDropdown">
                        <li><h6 class="dropdown-header text-uppercase fs-8 text-muted fw-bold">การจัดการระบบ</h6></li>
                        <li><a class="dropdown-item rounded-3 py-2" href="user_list.php"><i class="bi bi-people me-2 text-secondary"></i> จัดการผู้ใช้งาน</a></li>
                        <li><a class="dropdown-item rounded-3 py-2" href="warehouse_list.php"><i class="bi bi-building me-2 text-secondary"></i> จัดการคลังสินค้า</a></li>
                        <!-- ลิงก์เชื่อมไปหน้า master_data.php ที่รวมแบรนด์และหมวดหมู่ไว้ด้วยกัน -->
                        <li><a class="dropdown-item rounded-3 py-2" href="master_data.php?tab=brand"><i class="bi bi-tags me-2 text-secondary"></i> จัดการแบรนด์สินค้า</a></li>
                        <li><a class="dropdown-item rounded-3 py-2" href="master_data.php?tab=category"><i class="bi bi-collection me-2 text-secondary"></i> จัดการหมวดหมู่สินค้า</a></li>

                        <!-- โซนอันตราย: ล้างข้อมูล / รีเซ็ตระบบ -->
                        <li><hr class="dropdown-divider my-2"></li>
                        <li><h6 class="dropdown-header text-uppercase fs-8 text-danger fw-bold">โซนอันตราย</h6></li>
                        <li><a class="dropdown-item rounded-3 py-2 text-danger fw-semibold" href="reset_data.php"><i class="bi bi-exclamation-triangle me-2"></i> ล้างข้อมูล / รีเซ็ตระบบ</a></li>
                    </ul>
                </li>
            </ul>

            <!-- เมนูด้านขวา (ปุ่มหน้าเว็บ / โปรไฟล์ / ออกจากระบบ) -->
            <ul class="navbar-nav ms-auto align-items-center gap-2">
                <li class="nav-item">
                    <a href="index.php" target="_blank" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold">
                        <i class="bi bi-globe me-1"></i> หน้าเว็บ
                    </a>
                </li>
                <li class="nav-item">
                    <span class="nav-link text-secondary small px-2">
                        <i class="bi bi-person-circle me-1"></i> ผู้ดูแลระบบ
                    </span>
                </li>
                <li class="nav-item">
                    <a href="logout.php" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold">
                        <i class="bi bi-box-arrow-right me-1"></i> ออกจากระบบ
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>