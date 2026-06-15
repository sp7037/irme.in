<?php
/**
 * SEO leads table: install/upgrade (CRM columns + expanded status ENUM).
 * Safe to call on each request (idempotent).
 */

declare(strict_types=1);

if (!function_exists('seo_leads_allowed_statuses')) {
    /**
     * @return list<string>
     */
    function seo_leads_allowed_statuses(): array
    {
        return [
            'new',
            'attempted',
            'contacted',
            'interested',
            'not_interested',
            'converted',
            'course_not_available',
            'regular_course_needed',
            'campus_study_needed',
            'regular_campus_needed',
            'assigned',
            'contact_pending',
            'follow_up',
            'documents_pending',
            'payment_pending',
            'fake',
            'duplicate',
            'unreachable',
            'closed',
        ];
    }
}

if (!function_exists('seo_leads_build_whatsapp_url')) {
    function seo_leads_build_whatsapp_url(
        string $course,
        string $state,
        string $city = '',
        string $studyMode = ''
    ): string {
        require_once __DIR__ . '/lead_study_mode.php';

        return irme_admission_whatsapp_url($course, $state, $city, $studyMode);
    }
}

if (!function_exists('seo_leads_column_exists')) {
    /**
     * Uses SHOW COLUMNS (no mysqli_stmt_get_result) so it works without mysqlnd.
     */
    function seo_leads_column_exists(mysqli $conn, string $column): bool
    {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
            return false;
        }
        $esc = mysqli_real_escape_string($conn, $column);
        $r = mysqli_query($conn, "SHOW COLUMNS FROM seo_leads WHERE Field = '{$esc}'");

        return $r && mysqli_num_rows($r) > 0;
    }
}

if (!function_exists('seo_leads_table_exists')) {
    function seo_leads_table_exists(mysqli $conn): bool
    {
        $r = mysqli_query($conn, "SHOW TABLES LIKE 'seo_leads'");

        return $r && mysqli_num_rows($r) > 0;
    }
}

if (!function_exists('seo_leads_install_or_upgrade')) {
    function seo_leads_install_or_upgrade(mysqli $conn): void
    {
        static $done = false;
        if ($done) {
            return;
        }

        if (!seo_leads_table_exists($conn)) {
            mysqli_query($conn, "CREATE TABLE IF NOT EXISTS seo_leads (
                id INT NOT NULL AUTO_INCREMENT,
                name VARCHAR(255) NOT NULL,
                mobile VARCHAR(20) NOT NULL,
                source VARCHAR(100) NOT NULL DEFAULT 'seo_page',
                course VARCHAR(255) NOT NULL DEFAULT '',
                state VARCHAR(100) NOT NULL DEFAULT '',
                city VARCHAR(100) NOT NULL DEFAULT '',
                page_url TEXT NULL,
                notes TEXT NULL,
                last_contacted_at DATETIME NULL,
                followup_date DATE NULL,
                converted_value DECIMAL(10,2) NULL,
                conversion_type VARCHAR(100) NULL,
                assigned_to VARCHAR(100) NULL,
                ip_address VARCHAR(45) NULL,
                user_agent TEXT NULL,
                study_mode VARCHAR(100) NOT NULL DEFAULT '',
                lead_bucket VARCHAR(64) NOT NULL DEFAULT 'internal',
                status ENUM('new','attempted','contacted','interested','not_interested','converted','course_not_available','regular_course_needed','campus_study_needed','regular_campus_needed','assigned','contact_pending','follow_up','documents_pending','payment_pending','fake','duplicate','unreachable','closed') NOT NULL DEFAULT 'new',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_created (created_at),
                KEY idx_source (source),
                KEY idx_course (course(64)),
                KEY idx_state (state),
                KEY idx_status (status),
                KEY idx_followup (followup_date),
                KEY idx_lead_mobile_time (mobile, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $done = true;

            return;
        }

        $adds = [
            'notes' => 'ADD COLUMN notes TEXT NULL',
            'last_contacted_at' => 'ADD COLUMN last_contacted_at DATETIME NULL',
            'followup_date' => 'ADD COLUMN followup_date DATE NULL',
            'converted_value' => 'ADD COLUMN converted_value DECIMAL(10,2) NULL',
            'conversion_type' => 'ADD COLUMN conversion_type VARCHAR(100) NULL',
            'assigned_to' => 'ADD COLUMN assigned_to VARCHAR(100) NULL',
            'ip_address' => 'ADD COLUMN ip_address VARCHAR(45) NULL',
            'user_agent' => 'ADD COLUMN user_agent TEXT NULL',
            'study_mode' => "ADD COLUMN study_mode VARCHAR(100) NOT NULL DEFAULT ''",
            'lead_bucket' => "ADD COLUMN lead_bucket VARCHAR(64) NOT NULL DEFAULT 'internal'",
            'form_context' => 'ADD COLUMN form_context VARCHAR(100) NULL',
            'cta_location' => 'ADD COLUMN cta_location VARCHAR(100) NULL',
            'utm_content' => 'ADD COLUMN utm_content VARCHAR(150) NULL',
            'utm_term' => 'ADD COLUMN utm_term VARCHAR(150) NULL',
        ];
        foreach ($adds as $col => $fragment) {
            if (!seo_leads_column_exists($conn, $col)) {
                mysqli_query($conn, 'ALTER TABLE seo_leads ' . $fragment);
            }
        }

        mysqli_query(
            $conn,
            "ALTER TABLE seo_leads MODIFY COLUMN status ENUM(
                'new','attempted','contacted','interested','not_interested','converted',
                'course_not_available','regular_course_needed','campus_study_needed','regular_campus_needed',
                'assigned','contact_pending','follow_up','documents_pending','payment_pending',
                'fake','duplicate','unreachable','closed'
            ) NOT NULL DEFAULT 'new'"
        );

        $done = true;
    }
}
