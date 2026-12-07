-- À appliquer après sauvegarde, sur une base ERP ayant la migration
-- 20260411_expense_credit.sql. Les retenues restent manuelles.
ALTER TABLE expenses ADD COLUMN is_payroll TINYINT(1) NOT NULL DEFAULT 0;

INSERT INTO expense_categories (name, description)
SELECT 'Salaires', 'Paiements de paie'
WHERE NOT EXISTS (SELECT 1 FROM expense_categories WHERE name = 'Salaires');

CREATE TABLE hr_employees (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_number VARCHAR(50) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    phone VARCHAR(50) NOT NULL DEFAULT '',
    email VARCHAR(150) NOT NULL DEFAULT '',
    job_title VARCHAR(150) NOT NULL,
    contract_type VARCHAR(100) NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NULL,
    base_salary DECIMAL(18,2) NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE hr_payrolls (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id BIGINT UNSIGNED NOT NULL,
    period DATE NOT NULL,
    employee_number VARCHAR(50) NOT NULL,
    employee_name VARCHAR(150) NOT NULL,
    job_title VARCHAR(150) NOT NULL,
    base_salary DECIMAL(18,2) NOT NULL,
    bonus_total DECIMAL(18,2) NOT NULL,
    deduction_total DECIMAL(18,2) NOT NULL,
    net_salary DECIMAL(18,2) NOT NULL,
    status ENUM('draft', 'validated', 'paid') NOT NULL DEFAULT 'draft',
    expense_id BIGINT UNSIGNED NULL UNIQUE,
    paid_at DATE NULL,
    payment_method VARCHAR(30) NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_hr_payroll_employee_period (employee_id, period),
    CONSTRAINT fk_hr_payroll_employee FOREIGN KEY (employee_id) REFERENCES hr_employees(id),
    CONSTRAINT fk_hr_payroll_expense FOREIGN KEY (expense_id) REFERENCES expenses(id),
    CONSTRAINT fk_hr_payroll_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE hr_payroll_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    payroll_id BIGINT UNSIGNED NOT NULL,
    kind ENUM('bonus', 'deduction') NOT NULL,
    label VARCHAR(150) NOT NULL,
    amount DECIMAL(18,2) NOT NULL,
    CONSTRAINT fk_hr_item_payroll FOREIGN KEY (payroll_id) REFERENCES hr_payrolls(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE hr_absences (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id BIGINT UNSIGNED NOT NULL,
    kind ENUM('leave', 'absence') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    reason VARCHAR(255) NOT NULL DEFAULT '',
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_hr_absence_employee FOREIGN KEY (employee_id) REFERENCES hr_employees(id),
    CONSTRAINT fk_hr_absence_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE hr_advances (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employee_id BIGINT UNSIGNED NOT NULL,
    kind ENUM('advance', 'loan') NOT NULL,
    issued_date DATE NOT NULL,
    amount DECIMAL(18,2) NOT NULL,
    note VARCHAR(255) NOT NULL DEFAULT '',
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_hr_advance_employee FOREIGN KEY (employee_id) REFERENCES hr_employees(id),
    CONSTRAINT fk_hr_advance_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE hr_advance_repayments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    advance_id BIGINT UNSIGNED NOT NULL,
    repayment_date DATE NOT NULL,
    amount DECIMAL(18,2) NOT NULL,
    note VARCHAR(255) NOT NULL DEFAULT '',
    created_by BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_hr_repayment_advance FOREIGN KEY (advance_id) REFERENCES hr_advances(id),
    CONSTRAINT fk_hr_repayment_user FOREIGN KEY (created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
