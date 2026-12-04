CREATE TABLE website_projects (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference VARCHAR(32) NOT NULL UNIQUE,
    site_type VARCHAR(30) NOT NULL,
    city VARCHAR(120) NOT NULL,
    municipality VARCHAR(120) NOT NULL,
    progress VARCHAR(40) NOT NULL,
    domains TEXT NOT NULL,
    description TEXT NOT NULL,
    contact_name VARCHAR(150) NOT NULL,
    company VARCHAR(150) NOT NULL DEFAULT '',
    phone VARCHAR(50) NOT NULL DEFAULT '',
    email VARCHAR(150) NOT NULL DEFAULT '',
    preferred_contact VARCHAR(20) NOT NULL,
    source VARCHAR(100) NOT NULL DEFAULT '',
    attachment_name VARCHAR(255) NULL,
    attachment_path VARCHAR(80) NULL,
    attachment_mime VARCHAR(80) NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'nouvelle',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE website_project_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    project_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    status VARCHAR(30) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_website_history_project FOREIGN KEY (project_id) REFERENCES website_projects(id),
    CONSTRAINT fk_website_history_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
