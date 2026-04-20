-- Esquema de la base de dades per al sistema de tracking d'hores
-- 0376-RA6PR1-MonteroSolisStephenDaniel

-- Crear la base de dades
CREATE DATABASE IF NOT EXISTS time_tracking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE time_tracking;

-- Taula de departaments
CREATE TABLE departments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Taula d'usuaris (empleats, managers, admin)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    role ENUM('admin', 'manager', 'employee') NOT NULL DEFAULT 'employee',
    department_id INT,
    hire_date DATE,
    daily_hours_target DECIMAL(5,2) DEFAULT 8.00, -- Hores diàries objectiu
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_department (department_id)
) ENGINE=InnoDB;

-- Taula de projectes
CREATE TABLE projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    client_name VARCHAR(100),
    budget_hours DECIMAL(10,2) DEFAULT 0, -- Hores pressupostades
    hourly_rate DECIMAL(10,2) DEFAULT 0, -- Cost per hora
    start_date DATE,
    end_date DATE,
    status ENUM('active', 'completed', 'on_hold', 'cancelled') DEFAULT 'active',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_status (status),
    INDEX idx_dates (start_date, end_date)
) ENGINE=InnoDB;

-- Taula de membres de projecte (relació molts-a-molts)
CREATE TABLE project_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    user_id INT NOT NULL,
    role_in_project VARCHAR(50) DEFAULT 'member', -- Ex: 'lead', 'member', 'viewer'
    assigned_hours DECIMAL(10,2) DEFAULT 0, -- Hores assignades al projecte
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_project_user (project_id, user_id),
    INDEX idx_project (project_id),
    INDEX idx_user (user_id)
) ENGINE=InnoDB;

-- Taula de registres de temps (fitxatges)
CREATE TABLE time_entries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    project_id INT, -- NULL si és temps no assignat a projecte
    entry_date DATE NOT NULL,
    clock_in DATETIME NOT NULL, -- Hora d'entrada
    clock_out DATETIME, -- Hora de sortida (pot ser NULL si encara està treballant)
    break_minutes INT DEFAULT 0, -- Minuts de descans
    description TEXT, -- Descripció de la tasca realitzada
    is_manual BOOLEAN DEFAULT FALSE, -- Si ha estat introduït manualment
    approved_by INT, -- Usuari que ha aprovat (manager/admin)
    approved_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user_date (user_id, entry_date),
    INDEX idx_project (project_id),
    INDEX idx_date (entry_date),
    INDEX idx_clock_in (clock_in),
    INDEX idx_clock_out (clock_out)
) ENGINE=InnoDB;

-- Taula d'alertes d'incompliment
CREATE TABLE alerts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    alert_type ENUM('late_arrival', 'early_departure', 'insufficient_hours', 'missing_clock_out') NOT NULL,
    entry_date DATE NOT NULL,
    description TEXT NOT NULL,
    severity ENUM('low', 'medium', 'high') DEFAULT 'medium',
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_date (entry_date),
    INDEX idx_type (alert_type),
    INDEX idx_severity (severity),
    INDEX idx_read (is_read)
) ENGINE=InnoDB;

-- Taula de vacances i permisos
CREATE TABLE leave_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    leave_type ENUM('vacation', 'sick_leave', 'personal', 'other') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    days_requested INT NOT NULL,
    reason TEXT,
    status ENUM('pending', 'approved', 'rejected', 'cancelled') DEFAULT 'pending',
    reviewed_by INT,
    reviewed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_dates (start_date, end_date),
    INDEX idx_status (status)
) ENGINE=InnoDB;

-- Insertar dades d'exemple (només per a proves)
-- Departaments
INSERT INTO departments (name, description) VALUES
('Desenvolupament', 'Equip de desenvolupament de software'),
('Disseny', 'Equip de disseny UX/UI'),
('Qualitat', 'Control de qualitat i testing'),
('Projectes', 'Gestió de projectes');

-- Usuari admin per defecte (password: admin123)
INSERT INTO users (email, password, first_name, last_name, role, department_id, daily_hours_target) VALUES
('admin@empresa.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrador', 'Sistema', 'admin', NULL, 8.00);

-- Nota: El password 'admin123' està xifrat amb password_hash() de PHP
-- Per a producció, caldria generar passwords segurs per a cada usuari