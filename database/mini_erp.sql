SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS modules (
    code VARCHAR(50) NOT NULL,
    name VARCHAR(100) NOT NULL,
    is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (code),
    CONSTRAINT chk_modules_is_enabled CHECK (is_enabled IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    level TINYINT UNSIGNED NOT NULL,
    data_scope ENUM('own', 'department', 'all') NOT NULL DEFAULT 'own',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_name (name),
    KEY idx_roles_level (level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
    code VARCHAR(100) NOT NULL,
    module_code VARCHAR(50) NOT NULL,
    name VARCHAR(120) NOT NULL,
    PRIMARY KEY (code),
    KEY idx_permissions_module (module_code),
    CONSTRAINT fk_permissions_module
        FOREIGN KEY (module_code) REFERENCES modules (code)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
    role_id BIGINT UNSIGNED NOT NULL,
    permission_code VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (role_id, permission_code),
    KEY idx_role_permissions_permission (permission_code),
    CONSTRAINT fk_role_permissions_role
        FOREIGN KEY (role_id) REFERENCES roles (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_role_permissions_permission
        FOREIGN KEY (permission_code) REFERENCES permissions (code)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS departments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(30) NOT NULL,
    name VARCHAR(120) NOT NULL,
    description TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_departments_code (code),
    UNIQUE KEY uq_departments_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS employees (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(30) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    dob DATE NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(190) NULL,
    department_id BIGINT UNSIGNED NULL,
    position VARCHAR(100) NULL,
    base_salary DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    hire_date DATE NULL,
    status ENUM('active', 'inactive', 'on_leave') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_employees_code (code),
    UNIQUE KEY uq_employees_email (email),
    KEY idx_employees_department_status (department_id, status),
    KEY idx_employees_full_name (full_name),
    CONSTRAINT fk_employees_department
        FOREIGN KEY (department_id) REFERENCES departments (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_employees_base_salary CHECK (base_salary >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(80) NOT NULL,
    full_name VARCHAR(150) NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(150) NULL,
    password_hash VARCHAR(255) NOT NULL,
    role_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NULL,
    status ENUM('active', 'inactive', 'locked') NOT NULL DEFAULT 'active',
    last_login DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_employee (employee_id),
    KEY idx_users_role_status (role_id, status),
    CONSTRAINT fk_users_role
        FOREIGN KEY (role_id) REFERENCES roles (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_users_employee
        FOREIGN KEY (employee_id) REFERENCES employees (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    table_name VARCHAR(100) NOT NULL,
    record_id VARCHAR(100) NULL,
    old_data JSON NULL,
    new_data JSON NULL,
    ip VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_audit_logs_user_created (user_id, created_at),
    KEY idx_audit_logs_table_record (table_name, record_id),
    KEY idx_audit_logs_created (created_at),
    CONSTRAINT fk_audit_logs_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS activity_logs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NULL,
    action VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_activity_logs_user_created (user_id, created_at),
    KEY idx_activity_logs_created (created_at, id),
    CONSTRAINT fk_activity_logs_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NULL,
    role_id BIGINT UNSIGNED NULL,
    type VARCHAR(50) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_notifications_user_read_created (user_id, is_read, created_at),
    KEY idx_notifications_role_read_created (role_id, is_read, created_at),
    CONSTRAINT fk_notifications_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_notifications_role
        FOREIGN KEY (role_id) REFERENCES roles (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_notifications_is_read CHECK (is_read IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS attendance (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    employee_id BIGINT UNSIGNED NOT NULL,
    work_date DATE NOT NULL,
    check_in DATETIME NULL,
    check_out DATETIME NULL,
    status ENUM('present', 'absent', 'late', 'half_day', 'leave') NOT NULL DEFAULT 'present',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_attendance_employee_date (employee_id, work_date),
    KEY idx_attendance_work_date_status (work_date, status),
    CONSTRAINT fk_attendance_employee
        FOREIGN KEY (employee_id) REFERENCES employees (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_attendance_time_order CHECK (
        check_in IS NULL OR check_out IS NULL OR check_out >= check_in
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS leaves (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    employee_id BIGINT UNSIGNED NOT NULL,
    from_date DATE NOT NULL,
    to_date DATE NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('pending', 'approved', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    approved_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_leaves_employee_dates (employee_id, from_date, to_date),
    KEY idx_leaves_status_dates (status, from_date, to_date),
    KEY idx_leaves_approved_by (approved_by),
    CONSTRAINT fk_leaves_employee
        FOREIGN KEY (employee_id) REFERENCES employees (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_leaves_approved_by
        FOREIGN KEY (approved_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_leaves_date_order CHECK (to_date >= from_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payrolls (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    employee_id BIGINT UNSIGNED NOT NULL,
    `month` DATE NOT NULL,
    base DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    allowance DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    deduction DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    net DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    status ENUM('draft', 'approved', 'paid', 'cancelled') NOT NULL DEFAULT 'draft',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payrolls_employee_month (employee_id, `month`),
    KEY idx_payrolls_month_status (`month`, status),
    CONSTRAINT fk_payrolls_employee
        FOREIGN KEY (employee_id) REFERENCES employees (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_payrolls_amounts CHECK (
        base >= 0 AND allowance >= 0 AND deduction >= 0 AND net >= 0
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    description TEXT NULL,
    parent_id BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name_parent (name, parent_id),
    KEY idx_categories_parent (parent_id),
    CONSTRAINT fk_categories_parent
        FOREIGN KEY (parent_id) REFERENCES categories (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    sku VARCHAR(60) NOT NULL,
    name VARCHAR(180) NOT NULL,
    category_id BIGINT UNSIGNED NULL,
    unit VARCHAR(30) NOT NULL,
    cost_price DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    sale_price DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    min_stock DECIMAL(15,3) NOT NULL DEFAULT 0.000,
    stock_qty DECIMAL(15,3) NOT NULL DEFAULT 0.000,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    image_1 VARCHAR(255) NULL,
    image_2 VARCHAR(255) NULL,
    image_3 VARCHAR(255) NULL,
    image_4 VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_products_sku (sku),
    KEY idx_products_category_status (category_id, status),
    KEY idx_products_name (name),
    KEY idx_products_stock_qty (stock_qty),
    CONSTRAINT fk_products_category
        FOREIGN KEY (category_id) REFERENCES categories (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_products_prices CHECK (cost_price >= 0 AND sale_price >= 0),
    CONSTRAINT chk_products_stock CHECK (min_stock >= 0 AND stock_qty >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_images (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id BIGINT UNSIGNED NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    is_main TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_product_images_product_main (product_id, is_main, id),
    CONSTRAINT fk_product_images_product
        FOREIGN KEY (product_id) REFERENCES products (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_product_images_is_main CHECK (is_main IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS suppliers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(30) NOT NULL,
    name VARCHAR(180) NOT NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(190) NULL,
    bank_name VARCHAR(120) NULL,
    bank_account VARCHAR(50) NULL,
    account_holder VARCHAR(180) NULL,
    address VARCHAR(255) NULL,
    tax_code VARCHAR(40) NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_suppliers_code (code),
    KEY idx_suppliers_name (name),
    KEY idx_suppliers_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS purchase_receipts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(40) NOT NULL,
    supplier_id BIGINT UNSIGNED NOT NULL,
    total DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    paid_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    status ENUM('draft', 'received', 'cancelled') NOT NULL DEFAULT 'draft',
    received_at DATETIME NULL,
    created_by BIGINT UNSIGNED NULL,
    note TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_purchase_receipts_code (code),
    KEY idx_purchase_receipts_supplier_date (supplier_id, created_at),
    KEY idx_purchase_receipts_status_date (status, created_at),
    KEY idx_purchase_receipts_created_by (created_by),
    CONSTRAINT fk_purchase_receipts_supplier
        FOREIGN KEY (supplier_id) REFERENCES suppliers (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_purchase_receipts_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_purchase_receipts_amounts CHECK (
        total >= 0 AND paid_amount >= 0 AND paid_amount <= total
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS purchase_receipt_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    purchase_receipt_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    qty DECIMAL(15,3) NOT NULL,
    unit_cost DECIMAL(15,2) NOT NULL,
    line_total DECIMAL(15,2) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_purchase_receipt_items_product (purchase_receipt_id, product_id),
    KEY idx_purchase_receipt_items_product (product_id),
    CONSTRAINT fk_purchase_receipt_items_receipt
        FOREIGN KEY (purchase_receipt_id) REFERENCES purchase_receipts (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_purchase_receipt_items_product
        FOREIGN KEY (product_id) REFERENCES products (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_purchase_receipt_items_amounts CHECK (
        qty > 0 AND unit_cost >= 0 AND line_total >= 0
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_movements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id BIGINT UNSIGNED NOT NULL,
    type ENUM('IN', 'OUT') NOT NULL,
    qty DECIMAL(15,3) NOT NULL,
    ref_type VARCHAR(50) NULL,
    ref_id BIGINT UNSIGNED NULL,
    note TEXT NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_stock_movements_product_created (product_id, created_at),
    KEY idx_stock_movements_type_created (type, created_at),
    KEY idx_stock_movements_reference (ref_type, ref_id),
    KEY idx_stock_movements_created_by (created_by),
    CONSTRAINT fk_stock_movements_product
        FOREIGN KEY (product_id) REFERENCES products (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_stock_movements_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_stock_movements_qty CHECK (qty > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customers (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(30) NOT NULL,
    name VARCHAR(180) NOT NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(190) NULL,
    bank_name VARCHAR(120) NULL,
    bank_account VARCHAR(50) NULL,
    account_holder VARCHAR(180) NULL,
    address VARCHAR(255) NULL,
    type ENUM('individual', 'business') NOT NULL DEFAULT 'business',
    assigned_to BIGINT UNSIGNED NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_customers_code (code),
    KEY idx_customers_assigned_status (assigned_to, status),
    KEY idx_customers_name (name),
    KEY idx_customers_phone (phone),
    KEY idx_customers_email (email),
    CONSTRAINT fk_customers_assigned_to
        FOREIGN KEY (assigned_to) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_receipts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL,
    type ENUM('IN', 'OUT') NOT NULL,
    partner_id BIGINT UNSIGNED NULL,
    employee_id BIGINT UNSIGNED NULL,
    created_by BIGINT UNSIGNED NULL,
    total_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    note TEXT NULL,
    payment_status ENUM('pending', 'paid', 'cancelled') NOT NULL DEFAULT 'pending',
    paid_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_inventory_receipts_code (code),
    KEY idx_inventory_receipts_type_date (type, created_at),
    KEY idx_inventory_receipts_payment_status (payment_status, created_at),
    KEY idx_inventory_receipts_partner (type, partner_id),
    KEY idx_inventory_receipts_employee (employee_id),
    KEY idx_inventory_receipts_created_by (created_by),
    CONSTRAINT fk_inventory_receipts_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_inventory_receipts_employee
        FOREIGN KEY (employee_id) REFERENCES employees (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_inventory_receipts_total_amount CHECK (total_amount >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS inventory_receipt_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    receipt_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    qty INT UNSIGNED NOT NULL,
    price DECIMAL(15,2) NOT NULL,
    total DECIMAL(15,2) NOT NULL,
    PRIMARY KEY (id),
    KEY idx_inventory_receipt_items_receipt (receipt_id),
    KEY idx_inventory_receipt_items_product (product_id),
    CONSTRAINT fk_inventory_receipt_items_receipt
        FOREIGN KEY (receipt_id) REFERENCES inventory_receipts (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_inventory_receipt_items_product
        FOREIGN KEY (product_id) REFERENCES products (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_inventory_receipt_items_values CHECK (
        qty > 0 AND price >= 0 AND total >= 0
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_serials (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    product_id BIGINT UNSIGNED NOT NULL,
    serial_number VARCHAR(100) NOT NULL,
    receipt_in_id BIGINT UNSIGNED NULL,
    receipt_out_id BIGINT UNSIGNED NULL,
    status ENUM('in_stock', 'sold', 'warranty') NOT NULL DEFAULT 'in_stock',
    warranty_months INT UNSIGNED NOT NULL DEFAULT 12,
    sold_date DATE NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_product_serials_serial_number (serial_number),
    KEY idx_product_serials_product_status (product_id, status),
    KEY idx_product_serials_receipt_in (receipt_in_id),
    KEY idx_product_serials_receipt_out (receipt_out_id),
    CONSTRAINT fk_product_serials_product
        FOREIGN KEY (product_id) REFERENCES products (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_product_serials_receipt_in
        FOREIGN KEY (receipt_in_id) REFERENCES inventory_receipts (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_product_serials_receipt_out
        FOREIGN KEY (receipt_out_id) REFERENCES inventory_receipts (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_interactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    type ENUM('call', 'email', 'meeting', 'note', 'other') NOT NULL DEFAULT 'note',
    subject VARCHAR(180) NULL,
    content TEXT NOT NULL,
    interacted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_customer_interactions_customer_date (customer_id, interacted_at),
    KEY idx_customer_interactions_user_date (user_id, interacted_at),
    CONSTRAINT fk_customer_interactions_customer
        FOREIGN KEY (customer_id) REFERENCES customers (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_customer_interactions_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS opportunities (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    customer_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    value DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    stage ENUM('lead', 'qualified', 'proposal', 'negotiation', 'won', 'lost') NOT NULL DEFAULT 'lead',
    owner_id BIGINT UNSIGNED NULL,
    expected_close_date DATE NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_opportunities_customer (customer_id),
    KEY idx_opportunities_owner_stage (owner_id, stage),
    KEY idx_opportunities_stage_close (stage, expected_close_date),
    CONSTRAINT fk_opportunities_customer
        FOREIGN KEY (customer_id) REFERENCES customers (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_opportunities_owner
        FOREIGN KEY (owner_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_opportunities_value CHECK (value >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(40) NOT NULL,
    customer_id BIGINT UNSIGNED NOT NULL,
    total DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    paid_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    status ENUM('draft', 'confirmed', 'cancelled') NOT NULL DEFAULT 'draft',
    created_by BIGINT UNSIGNED NULL,
    order_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    note TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_orders_code (code),
    KEY idx_orders_customer_date (customer_id, order_date),
    KEY idx_orders_status_date (status, order_date),
    KEY idx_orders_created_by (created_by),
    CONSTRAINT fk_orders_customer
        FOREIGN KEY (customer_id) REFERENCES customers (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_orders_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_orders_amounts CHECK (
        total >= 0 AND paid_amount >= 0 AND paid_amount <= total
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    product_id BIGINT UNSIGNED NOT NULL,
    qty DECIMAL(15,3) NOT NULL,
    unit_price DECIMAL(15,2) NOT NULL,
    line_total DECIMAL(15,2) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_order_items_product (order_id, product_id),
    KEY idx_order_items_product (product_id),
    CONSTRAINT fk_order_items_order
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product
        FOREIGN KEY (product_id) REFERENCES products (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_order_items_amounts CHECK (
        qty > 0 AND unit_price >= 0 AND line_total >= 0
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transactions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    code VARCHAR(20) NOT NULL,
    type ENUM('income', 'expense') NOT NULL,
    category VARCHAR(100) NOT NULL,
    description VARCHAR(255) NULL,
    amount DECIMAL(15,2) NOT NULL,
    ref_type VARCHAR(50) NULL,
    ref_id BIGINT UNSIGNED NULL,
    payment_method VARCHAR(50) NOT NULL DEFAULT 'Chuyển khoản',
    note TEXT NULL,
    created_by BIGINT UNSIGNED NULL,
    trans_date DATE NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_transactions_code (code),
    KEY idx_transactions_type_date (type, trans_date),
    KEY idx_transactions_category_date (category, trans_date),
    KEY idx_transactions_reference (ref_type, ref_id),
    KEY idx_transactions_created_by (created_by),
    CONSTRAINT fk_transactions_created_by
        FOREIGN KEY (created_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT chk_transactions_amount CHECK (amount > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO modules (code, name, is_enabled) VALUES
    ('auth', 'Tài khoản và phân quyền', 1),
    ('hr', 'Nhân sự', 1),
    ('inventory', 'Kho hàng và chuỗi cung ứng', 1),
    ('finance', 'Kế toán nội bộ', 1),
    ('crm', 'Quản lý khách hàng', 1),
    ('dashboard', 'Bảng điều khiển', 1);

INSERT IGNORE INTO roles (name, level, data_scope) VALUES
    ('admin', 5, 'all'),
    ('manager', 4, 'department'),
    ('accountant', 3, 'all'),
    ('warehouse', 3, 'all'),
    ('hr', 3, 'department'),
    ('sales', 2, 'own');

INSERT IGNORE INTO permissions (code, module_code, name) VALUES
    ('auth.manage_users', 'auth', 'Quản lý tài khoản'),
    ('auth.manage_roles', 'auth', 'Quản lý vai trò và quyền'),
    ('hr.view', 'hr', 'Xem dữ liệu nhân sự'),
    ('hr.manage', 'hr', 'Quản lý nhân sự và chấm công'),
    ('hr.manage_payroll', 'hr', 'Quản lý bảng lương'),
    ('inventory.view', 'inventory', 'Xem kho hàng'),
    ('inventory.manage_products', 'inventory', 'Quản lý sản phẩm'),
    ('inventory.manage_receipts', 'inventory', 'Quản lý phiếu nhập'),
    ('inventory.manage_stock', 'inventory', 'Quản lý biến động kho'),
    ('finance.view', 'finance', 'Xem kế toán nội bộ'),
    ('finance.manage', 'finance', 'Quản lý giao dịch kế toán'),
    ('crm.view', 'crm', 'Xem dữ liệu khách hàng'),
    ('crm.manage_customers', 'crm', 'Quản lý khách hàng'),
    ('crm.manage_opportunities', 'crm', 'Quản lý cơ hội bán hàng'),
    ('crm.manage_orders', 'crm', 'Quản lý đơn hàng'),
    ('dashboard.view', 'dashboard', 'Xem bảng điều khiển');

INSERT IGNORE INTO role_permissions (role_id, permission_code)
SELECT r.id, p.code
FROM roles AS r
CROSS JOIN permissions AS p
WHERE r.name = 'admin';

INSERT IGNORE INTO role_permissions (role_id, permission_code)
SELECT r.id, p.code
FROM roles AS r
CROSS JOIN permissions AS p
WHERE r.name = 'manager'
  AND p.code IN (
      'hr.view', 'inventory.view', 'finance.view', 'crm.view', 'dashboard.view'
  );

INSERT IGNORE INTO role_permissions (role_id, permission_code)
SELECT r.id, p.code
FROM roles AS r
CROSS JOIN permissions AS p
WHERE r.name = 'accountant'
  AND p.code IN ('finance.view', 'finance.manage', 'dashboard.view');

INSERT IGNORE INTO role_permissions (role_id, permission_code)
SELECT r.id, p.code
FROM roles AS r
CROSS JOIN permissions AS p
WHERE r.name = 'warehouse'
  AND p.code IN (
      'inventory.view', 'inventory.manage_products',
      'inventory.manage_receipts', 'inventory.manage_stock', 'dashboard.view'
  );

INSERT IGNORE INTO role_permissions (role_id, permission_code)
SELECT r.id, p.code
FROM roles AS r
CROSS JOIN permissions AS p
WHERE r.name = 'hr'
  AND p.code IN ('hr.view', 'hr.manage', 'hr.manage_payroll', 'dashboard.view');

INSERT IGNORE INTO role_permissions (role_id, permission_code)
SELECT r.id, p.code
FROM roles AS r
CROSS JOIN permissions AS p
WHERE r.name = 'sales'
  AND p.code IN (
      'crm.view', 'crm.manage_customers', 'crm.manage_opportunities',
      'crm.manage_orders', 'dashboard.view'
  );
-- BEGIN FULL PRODUCT CATALOG SEED
INSERT INTO categories (name)
SELECT category_seed.name
FROM (
    SELECT 'Điện thoại thông minh' AS name
    UNION ALL SELECT 'Laptop cao cấp'
    UNION ALL SELECT 'Máy tính bảng'
    UNION ALL SELECT 'Đồng hồ thông minh'
    UNION ALL SELECT 'Tai nghe & Âm thanh'
    UNION ALL SELECT 'Phụ kiện sạc cáp'
    UNION ALL SELECT 'Thiết bị nhà thông minh'
    UNION ALL SELECT 'Màn hình & Linh kiện'
) AS category_seed
WHERE NOT EXISTS (
    SELECT 1
    FROM categories AS existing_category
    WHERE existing_category.name = category_seed.name
);

INSERT IGNORE INTO products (
    sku,
    name,
    category_id,
    unit,
    cost_price,
    sale_price,
    stock_qty,
    min_stock,
    image_1,
    image_2,
    image_3,
    image_4
)
SELECT
    product_seed.sku,
    product_seed.name,
    category_lookup.id,
    product_seed.unit,
    product_seed.cost_price,
    product_seed.sale_price,
    product_seed.stock_qty,
    product_seed.min_stock,
    product_seed.image_1,
    product_seed.image_2,
    product_seed.image_3,
    product_seed.image_4
FROM (
    SELECT 'Điện thoại thông minh' AS category_name, 'DT-IP15PRM' AS sku, 'iPhone 15 Pro Max 256GB' AS name, 'Chiếc' AS unit, 28000000.00 AS cost_price, 32000000.00 AS sale_price, 23 AS stock_qty, 5 AS min_stock, 'uploads/products/DT-IP15PRM_commons_1.jpg' AS image_1, 'uploads/products/DT-IP15PRM_commons_2.jpg' AS image_2, 'uploads/products/DT-IP15PRM_3.svg' AS image_3, 'uploads/products/DT-IP15PRM_4.svg' AS image_4
    UNION ALL SELECT 'Điện thoại thông minh', 'DT-SS24ULT', 'Samsung Galaxy S24 Ultra 512GB', 'Chiếc', 26000000.00, 30500000.00, 7, 3, 'uploads/products/DT-SS24ULT_1.svg', 'uploads/products/DT-SS24ULT_2.svg', 'uploads/products/DT-SS24ULT_3.svg', 'uploads/products/DT-SS24ULT_4.svg'
    UNION ALL SELECT 'Điện thoại thông minh', 'DT-IP14REG', 'iPhone 14 128GB Chính Hãng VN/A', 'Chiếc', 17000000.00, 19990000.00, 14, 5, 'uploads/products/DT-IP14REG_1.svg', 'uploads/products/DT-IP14REG_2.svg', 'uploads/products/DT-IP14REG_3.svg', 'uploads/products/DT-IP14REG_4.svg'
    UNION ALL SELECT 'Điện thoại thông minh', 'DT-SSZFOLD6', 'Samsung Galaxy Z Fold6 5G', 'Chiếc', 34000000.00, 39990000.00, 4, 2, 'uploads/products/DT-SSZFOLD6_1.svg', 'uploads/products/DT-SSZFOLD6_2.svg', 'uploads/products/DT-SSZFOLD6_3.svg', 'uploads/products/DT-SSZFOLD6_4.svg'
    UNION ALL SELECT 'Điện thoại thông minh', 'PH-APL-IP16PRO-128', 'Apple iPhone 16 Pro 128GB', 'cái', 22500000.00, 25990000.00, 6, 2, 'uploads/products/PH-APL-IP16PRO-128_1.svg', 'uploads/products/PH-APL-IP16PRO-128_2.svg', 'uploads/products/PH-APL-IP16PRO-128_3.svg', 'uploads/products/PH-APL-IP16PRO-128_4.svg'
    UNION ALL SELECT 'Điện thoại thông minh', 'PH-SAM-S25U-512', 'Samsung Galaxy S25 Ultra 512GB', 'cái', 27000000.00, 30990000.00, 6, 2, 'uploads/products/PH-SAM-S25U-512_commons_1.jpg', 'uploads/products/PH-SAM-S25U-512_commons_2.jpg', 'uploads/products/PH-SAM-S25U-512_commons_3.jpg', 'uploads/products/PH-SAM-S25U-512_commons_4.jpg'
    UNION ALL SELECT 'Điện thoại thông minh', 'PH-XIA-14U-512', 'Xiaomi 14 Ultra 512GB', 'cái', 21500000.00, 24990000.00, 5, 2, 'uploads/products/PH-XIA-14U-512_commons_1.jpg', 'uploads/products/PH-XIA-14U-512_commons_2.jpg', 'uploads/products/PH-XIA-14U-512_3.svg', 'uploads/products/PH-XIA-14U-512_4.svg'
    UNION ALL SELECT 'Laptop cao cấp', 'LT-MACM3', 'MacBook Air M3 2024 13-inch', 'Chiếc', 24000000.00, 27990000.00, 55, 5, 'uploads/products/LT-MACM3_1.svg', 'uploads/products/LT-MACM3_2.svg', 'uploads/products/LT-MACM3_3.svg', 'uploads/products/LT-MACM3_4.svg'
    UNION ALL SELECT 'Laptop cao cấp', 'LT-DELLXPS', 'Dell XPS 15 9530 Core i7', 'Chiếc', 35000000.00, 42000000.00, 11, 2, 'uploads/products/LT-DELLXPS_1.svg', 'uploads/products/LT-DELLXPS_2.svg', 'uploads/products/LT-DELLXPS_3.svg', 'uploads/products/LT-DELLXPS_4.svg'
    UNION ALL SELECT 'Laptop cao cấp', 'LT-ASUSROG', 'Laptop Gaming ASUS ROG Strix G16', 'Chiếc', 32000000.00, 37500000.00, 22, 3, 'uploads/products/LT-ASUSROG_commons_1.jpg', 'uploads/products/LT-ASUSROG_commons_2.jpg', 'uploads/products/LT-ASUSROG_commons_3.jpg', 'uploads/products/LT-ASUSROG_4.svg'
    UNION ALL SELECT 'Laptop cao cấp', 'LP-APL-AIRM4-13-256', 'MacBook Air 13 inch M4 256GB', 'cái', 26900000.00, 30990000.00, 6, 2, 'uploads/products/LP-APL-AIRM4-13-256_commons_1.jpg', 'uploads/products/LP-APL-AIRM4-13-256_commons_2.jpg', 'uploads/products/LP-APL-AIRM4-13-256_3.svg', 'uploads/products/LP-APL-AIRM4-13-256_4.svg'
    UNION ALL SELECT 'Laptop cao cấp', 'LP-APL-PRO14-M4P', 'MacBook Pro 14 inch M4 Pro 24GB 512GB', 'cái', 52900000.00, 60990000.00, 3, 2, 'uploads/products/LP-APL-PRO14-M4P_commons_1.jpg', 'uploads/products/LP-APL-PRO14-M4P_2.svg', 'uploads/products/LP-APL-PRO14-M4P_3.svg', 'uploads/products/LP-APL-PRO14-M4P_4.svg'
    UNION ALL SELECT 'Laptop cao cấp', 'LP-LEN-X1C-G12', 'Lenovo ThinkPad X1 Carbon Gen 12 32GB 1TB', 'cái', 47900000.00, 54990000.00, 2, 2, 'uploads/products/LP-LEN-X1C-G12_1.svg', 'uploads/products/LP-LEN-X1C-G12_2.svg', 'uploads/products/LP-LEN-X1C-G12_3.svg', 'uploads/products/LP-LEN-X1C-G12_4.svg'
    UNION ALL SELECT 'Máy tính bảng', 'TB-IPADPRO', 'iPad Pro M4 11-inch WiFi 256GB', 'Chiếc', 25000000.00, 29490000.00, 10, 4, 'uploads/products/TB-IPADPRO_1.svg', 'uploads/products/TB-IPADPRO_2.svg', 'uploads/products/TB-IPADPRO_3.svg', 'uploads/products/TB-IPADPRO_4.svg'
    UNION ALL SELECT 'Máy tính bảng', 'TB-APL-AIR6M2-11', 'Apple iPad Air 6 M2 11 inch 128GB', 'cái', 15900000.00, 18490000.00, 6, 2, 'uploads/products/TB-APL-AIR6M2-11_1.svg', 'uploads/products/TB-APL-AIR6M2-11_2.svg', 'uploads/products/TB-APL-AIR6M2-11_3.svg', 'uploads/products/TB-APL-AIR6M2-11_4.svg'
    UNION ALL SELECT 'Máy tính bảng', 'TB-APL-PROM4-11', 'Apple iPad Pro M4 11 inch 256GB', 'cái', 26900000.00, 30990000.00, 4, 2, 'uploads/products/TB-APL-PROM4-11_1.svg', 'uploads/products/TB-APL-PROM4-11_2.svg', 'uploads/products/TB-APL-PROM4-11_3.svg', 'uploads/products/TB-APL-PROM4-11_4.svg'
    UNION ALL SELECT 'Máy tính bảng', 'TB-SAM-TABS10U-512', 'Samsung Galaxy Tab S10 Ultra 512GB', 'cái', 26900000.00, 30990000.00, 3, 2, 'uploads/products/TB-SAM-TABS10U-512_1.svg', 'uploads/products/TB-SAM-TABS10U-512_2.svg', 'uploads/products/TB-SAM-TABS10U-512_3.svg', 'uploads/products/TB-SAM-TABS10U-512_4.svg'
    UNION ALL SELECT 'Máy tính bảng', 'TB-XIA-PAD6SP-512', 'Xiaomi Pad 6S Pro 12.4 inch 512GB', 'cái', 12900000.00, 14990000.00, 5, 2, 'uploads/products/TB-XIA-PAD6SP-512_1.svg', 'uploads/products/TB-XIA-PAD6SP-512_2.svg', 'uploads/products/TB-XIA-PAD6SP-512_3.svg', 'uploads/products/TB-XIA-PAD6SP-512_4.svg'
    UNION ALL SELECT 'Máy tính bảng', 'TB-HUA-MATEPADP132', 'Huawei MatePad Pro 13.2 inch 512GB', 'cái', 22900000.00, 26490000.00, 3, 2, 'uploads/products/TB-HUA-MATEPADP132_1.svg', 'uploads/products/TB-HUA-MATEPADP132_2.svg', 'uploads/products/TB-HUA-MATEPADP132_3.svg', 'uploads/products/TB-HUA-MATEPADP132_4.svg'
    UNION ALL SELECT 'Đồng hồ thông minh', 'SW-GALAXYW6', 'Samsung Galaxy Watch6 Classic 47mm', 'Chiếc', 6500000.00, 8490000.00, 12, 5, 'uploads/products/SW-GALAXYW6_commons_1.jpg', 'uploads/products/SW-GALAXYW6_2.svg', 'uploads/products/SW-GALAXYW6_3.svg', 'uploads/products/SW-GALAXYW6_4.svg'
    UNION ALL SELECT 'Đồng hồ thông minh', 'SW-APL-S10-42', 'Apple Watch Series 10 GPS 42mm', 'cái', 9990000.00, 11490000.00, 6, 2, 'uploads/products/SW-APL-S10-42_commons_1.png', 'uploads/products/SW-APL-S10-42_commons_2.jpg', 'uploads/products/SW-APL-S10-42_commons_3.jpg', 'uploads/products/SW-APL-S10-42_commons_4.jpg'
    UNION ALL SELECT 'Đồng hồ thông minh', 'SW-APL-U3-49', 'Apple Watch Ultra 3 GPS Cellular 49mm', 'cái', 22900000.00, 26490000.00, 3, 2, 'uploads/products/SW-APL-U3-49_commons_1.png', 'uploads/products/SW-APL-U3-49_2.svg', 'uploads/products/SW-APL-U3-49_3.svg', 'uploads/products/SW-APL-U3-49_4.svg'
    UNION ALL SELECT 'Đồng hồ thông minh', 'SW-SAM-W7-44', 'Samsung Galaxy Watch 7 44mm', 'cái', 5590000.00, 6490000.00, 6, 2, 'uploads/products/SW-SAM-W7-44_1.svg', 'uploads/products/SW-SAM-W7-44_2.svg', 'uploads/products/SW-SAM-W7-44_3.svg', 'uploads/products/SW-SAM-W7-44_4.svg'
    UNION ALL SELECT 'Đồng hồ thông minh', 'SW-SAM-WULTRA', 'Samsung Galaxy Watch Ultra 47mm', 'cái', 11900000.00, 13990000.00, 4, 2, 'uploads/products/SW-SAM-WULTRA_commons_1.jpg', 'uploads/products/SW-SAM-WULTRA_commons_2.jpg', 'uploads/products/SW-SAM-WULTRA_commons_3.jpg', 'uploads/products/SW-SAM-WULTRA_commons_4.jpg'
    UNION ALL SELECT 'Đồng hồ thông minh', 'SW-GAR-FENIX8-47', 'Garmin Fenix 8 AMOLED 47mm', 'cái', 23900000.00, 27490000.00, 3, 2, 'uploads/products/SW-GAR-FENIX8-47_1.svg', 'uploads/products/SW-GAR-FENIX8-47_2.svg', 'uploads/products/SW-GAR-FENIX8-47_3.svg', 'uploads/products/SW-GAR-FENIX8-47_4.svg'
    UNION ALL SELECT 'Tai nghe & Âm thanh', 'PK-APRO2', 'Tai nghe AirPods Pro 2 MagSafe', 'Chiếc', 4500000.00, 5800000.00, 20, 10, 'uploads/products/PK-APRO2_1.svg', 'uploads/products/PK-APRO2_2.svg', 'uploads/products/PK-APRO2_3.svg', 'uploads/products/PK-APRO2_4.svg'
    UNION ALL SELECT 'Tai nghe & Âm thanh', 'AU-APL-AIRP4ANC', 'Apple AirPods 4 chống ồn chủ động ANC', 'cái', 4590000.00, 5290000.00, 10, 2, 'uploads/products/AU-APL-AIRP4ANC_1.svg', 'uploads/products/AU-APL-AIRP4ANC_2.svg', 'uploads/products/AU-APL-AIRP4ANC_3.svg', 'uploads/products/AU-APL-AIRP4ANC_4.svg'
    UNION ALL SELECT 'Tai nghe & Âm thanh', 'AU-APL-AIRMAX-USBC', 'Apple AirPods Max USB-C', 'cái', 11900000.00, 13990000.00, 4, 2, 'uploads/products/AU-APL-AIRMAX-USBC_commons_1.jpg', 'uploads/products/AU-APL-AIRMAX-USBC_commons_2.jpg', 'uploads/products/AU-APL-AIRMAX-USBC_3.svg', 'uploads/products/AU-APL-AIRMAX-USBC_4.svg'
    UNION ALL SELECT 'Tai nghe & Âm thanh', 'AU-SONY-WHXM5', 'Sony WH-1000XM5', 'cái', 6990000.00, 8190000.00, 5, 2, 'uploads/products/AU-SONY-WHXM5_1.svg', 'uploads/products/AU-SONY-WHXM5_2.svg', 'uploads/products/AU-SONY-WHXM5_3.svg', 'uploads/products/AU-SONY-WHXM5_4.svg'
    UNION ALL SELECT 'Tai nghe & Âm thanh', 'AU-JBL-BOOMBOX3', 'Loa Bluetooth JBL Boombox 3', 'cái', 8990000.00, 10490000.00, 3, 2, 'uploads/products/AU-JBL-BOOMBOX3_commons_1.jpg', 'uploads/products/AU-JBL-BOOMBOX3_2.svg', 'uploads/products/AU-JBL-BOOMBOX3_3.svg', 'uploads/products/AU-JBL-BOOMBOX3_4.svg'
    UNION ALL SELECT 'Tai nghe & Âm thanh', 'AU-SAM-BUDS3PRO', 'Samsung Galaxy Buds3 Pro', 'cái', 3990000.00, 4690000.00, 6, 2, 'uploads/products/AU-SAM-BUDS3PRO_1.svg', 'uploads/products/AU-SAM-BUDS3PRO_2.svg', 'uploads/products/AU-SAM-BUDS3PRO_3.svg', 'uploads/products/AU-SAM-BUDS3PRO_4.svg'
    UNION ALL SELECT 'Phụ kiện sạc cáp', 'PK-UGREEN100W', 'Củ sạc nhanh Ugreen GaN 100W', 'Chiếc', 850000.00, 1290000.00, 35, 15, 'uploads/products/PK-UGREEN100W_1.svg', 'uploads/products/PK-UGREEN100W_2.svg', 'uploads/products/PK-UGREEN100W_3.svg', 'uploads/products/PK-UGREEN100W_4.svg'
    UNION ALL SELECT 'Phụ kiện sạc cáp', 'PK-ANKERMAG', 'Sạc dự phòng Anker MagGo 10000mAh', 'Chiếc', 1100000.00, 1690000.00, 80, 12, 'uploads/products/PK-ANKERMAG_1.svg', 'uploads/products/PK-ANKERMAG_2.svg', 'uploads/products/PK-ANKERMAG_3.svg', 'uploads/products/PK-ANKERMAG_4.svg'
    UNION ALL SELECT 'Phụ kiện sạc cáp', 'AC-APL-20W', 'Củ sạc Apple USB-C 20W', 'cái', 390000.00, 490000.00, 30, 2, 'uploads/products/AC-APL-20W_commons_1.jpg', 'uploads/products/AC-APL-20W_commons_2.jpg', 'uploads/products/AC-APL-20W_commons_3.jpg', 'uploads/products/AC-APL-20W_commons_4.jpg'
    UNION ALL SELECT 'Phụ kiện sạc cáp', 'AC-ANK-NANO2-65', 'Củ sạc Anker Nano II 65W GaN', 'cái', 990000.00, 1190000.00, 12, 2, 'uploads/products/AC-ANK-NANO2-65_1.svg', 'uploads/products/AC-ANK-NANO2-65_2.svg', 'uploads/products/AC-ANK-NANO2-65_3.svg', 'uploads/products/AC-ANK-NANO2-65_4.svg'
    UNION ALL SELECT 'Phụ kiện sạc cáp', 'AC-ANK-737-24K', 'Pin dự phòng Anker 737 24000mAh 140W', 'cái', 2990000.00, 3590000.00, 8, 2, 'uploads/products/AC-ANK-737-24K_1.svg', 'uploads/products/AC-ANK-737-24K_2.svg', 'uploads/products/AC-ANK-737-24K_3.svg', 'uploads/products/AC-ANK-737-24K_4.svg'
    UNION ALL SELECT 'Thiết bị nhà thông minh', 'SM-XAOMIBS', 'Robot hút bụi Xiaomi Robot Vacuum X10', 'Chiếc', 7500000.00, 9990000.00, 5, 3, 'uploads/products/SM-XAOMIBS_1.svg', 'uploads/products/SM-XAOMIBS_2.svg', 'uploads/products/SM-XAOMIBS_3.svg', 'uploads/products/SM-XAOMIBS_4.svg'
    UNION ALL SELECT 'Thiết bị nhà thông minh', 'HM-RBK-S8MAXV', 'Robot hút bụi Roborock S8 MaxV Ultra', 'cái', 24900000.00, 28990000.00, 3, 2, 'uploads/products/HM-RBK-S8MAXV_1.svg', 'uploads/products/HM-RBK-S8MAXV_2.svg', 'uploads/products/HM-RBK-S8MAXV_3.svg', 'uploads/products/HM-RBK-S8MAXV_4.svg'
    UNION ALL SELECT 'Thiết bị nhà thông minh', 'HM-XIA-X20PLUS', 'Robot hút bụi Xiaomi Vacuum X20+', 'cái', 9990000.00, 11990000.00, 5, 2, 'uploads/products/HM-XIA-X20PLUS_1.svg', 'uploads/products/HM-XIA-X20PLUS_2.svg', 'uploads/products/HM-XIA-X20PLUS_3.svg', 'uploads/products/HM-XIA-X20PLUS_4.svg'
    UNION ALL SELECT 'Thiết bị nhà thông minh', 'HM-EZV-H8C', 'Camera ngoài trời Ezviz H8c', 'cái', 990000.00, 1190000.00, 10, 2, 'uploads/products/HM-EZV-H8C_1.svg', 'uploads/products/HM-EZV-H8C_2.svg', 'uploads/products/HM-EZV-H8C_3.svg', 'uploads/products/HM-EZV-H8C_4.svg'
    UNION ALL SELECT 'Thiết bị nhà thông minh', 'HM-AQA-U100', 'Khóa thông minh Aqara U100', 'cái', 3990000.00, 4790000.00, 4, 2, 'uploads/products/HM-AQA-U100_1.svg', 'uploads/products/HM-AQA-U100_2.svg', 'uploads/products/HM-AQA-U100_3.svg', 'uploads/products/HM-AQA-U100_4.svg'
    UNION ALL SELECT 'Màn hình & Linh kiện', 'MN-LGULTRAGEAR', 'Màn hình Gaming LG UltraGear 27 inch', 'Chiếc', 6000000.00, 7890000.00, 8, 4, 'uploads/products/MN-LGULTRAGEAR_1.svg', 'uploads/products/MN-LGULTRAGEAR_2.svg', 'uploads/products/MN-LGULTRAGEAR_3.svg', 'uploads/products/MN-LGULTRAGEAR_4.svg'
    UNION ALL SELECT 'Màn hình & Linh kiện', 'MN-DELLULTRA', 'Màn hình Dell UltraSharp 27 4K USB-C', 'Chiếc', 11000000.00, 13990000.00, 7, 3, 'uploads/products/MN-DELLULTRA_1.svg', 'uploads/products/MN-DELLULTRA_2.svg', 'uploads/products/MN-DELLULTRA_3.svg', 'uploads/products/MN-DELLULTRA_4.svg'
    UNION ALL SELECT 'Màn hình & Linh kiện', 'PC-DEL-U2723QE', 'Màn hình Dell UltraSharp U2723QE 27 inch 4K', 'cái', 10900000.00, 12990000.00, 4, 2, 'uploads/products/PC-DEL-U2723QE_1.svg', 'uploads/products/PC-DEL-U2723QE_2.svg', 'uploads/products/PC-DEL-U2723QE_3.svg', 'uploads/products/PC-DEL-U2723QE_4.svg'
    UNION ALL SELECT 'Màn hình & Linh kiện', 'PC-ASU-PA279CRV', 'Màn hình ASUS ProArt PA279CRV 27 inch 4K', 'cái', 13900000.00, 15990000.00, 3, 2, 'uploads/products/PC-ASU-PA279CRV_1.svg', 'uploads/products/PC-ASU-PA279CRV_2.svg', 'uploads/products/PC-ASU-PA279CRV_3.svg', 'uploads/products/PC-ASU-PA279CRV_4.svg'
    UNION ALL SELECT 'Màn hình & Linh kiện', 'PC-SAM-990PRO-1TB', 'SSD Samsung 990 PRO NVMe 1TB', 'cái', 2290000.00, 2790000.00, 8, 2, 'uploads/products/PC-SAM-990PRO-1TB_commons_1.png', 'uploads/products/PC-SAM-990PRO-1TB_commons_2.png', 'uploads/products/PC-SAM-990PRO-1TB_3.svg', 'uploads/products/PC-SAM-990PRO-1TB_4.svg'
) AS product_seed
INNER JOIN (
    SELECT name, MIN(id) AS id
    FROM categories
    GROUP BY name
) AS category_lookup
    ON category_lookup.name = product_seed.category_name;

-- END FULL PRODUCT CATALOG SEED
