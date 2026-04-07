-- SEO lead management (form + future sources)
-- Run on irmein_web / irme_web as needed.

CREATE TABLE IF NOT EXISTS seo_leads (
    id INT NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    mobile VARCHAR(20) NOT NULL,
    source VARCHAR(100) NOT NULL DEFAULT 'seo_page',
    course VARCHAR(255) NOT NULL DEFAULT '',
    state VARCHAR(100) NOT NULL DEFAULT '',
    city VARCHAR(100) NOT NULL DEFAULT '',
    page_url TEXT NULL,
    status ENUM('new','contacted','converted') NOT NULL DEFAULT 'new',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_created (created_at),
    KEY idx_source (source),
    KEY idx_course (course(64)),
    KEY idx_state (state),
    KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
