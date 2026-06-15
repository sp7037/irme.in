<?php
/**
 * Enquiry form repopulation and field-level validation UI (POST-redirect-GET safe).
 */

declare(strict_types=1);

if (!function_exists('enquiry_form_collect_from_post')) {
    /**
     * @return array<string, string>
     */
    function enquiry_form_collect_from_post(): array
    {
        $keys = ['name', 'mobile', 'email', 'course', 'study_mode', 'message', 'pin', 'village', 'state', 'district'];
        $out = [];
        foreach ($keys as $key) {
            $out[$key] = trim((string) ($_POST[$key] ?? ''));
        }

        return $out;
    }
}

if (!function_exists('enquiry_form_stash')) {
    /**
     * @param array<string, string> $data
     * @param list<string> $invalidFields
     */
    function enquiry_form_stash(array $data, array $invalidFields = []): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['enquiry_form_input'] = $data;
        $_SESSION['enquiry_form_invalid'] = array_values(array_unique($invalidFields));
    }
}

if (!function_exists('enquiry_form_clear_stash')) {
    function enquiry_form_clear_stash(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        unset($_SESSION['enquiry_form_input'], $_SESSION['enquiry_form_invalid']);
    }
}

if (!function_exists('enquiry_form_redirect_url')) {
    function enquiry_form_redirect_url(): string
    {
        return 'enquiry.php';
    }
}

if (!function_exists('enquiry_form_fail')) {
    /**
     * @param array<string, string> $data
     * @param list<string> $invalidFields
     */
    function enquiry_form_fail(string $message, array $data, array $invalidFields = []): void
    {
        enquiry_form_stash($data, $invalidFields);
        $_SESSION['flash_error'] = $message;
        header('Location: ' . enquiry_form_redirect_url(), true, 303);
        exit;
    }
}

if (!function_exists('enquiry_form_values')) {
    /**
     * Values to repopulate the form (current POST or stashed session after redirect).
     *
     * @return array<string, string>
     */
    function enquiry_form_values(): array
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && !empty($_POST['submit_enquiry'])) {
            return enquiry_form_collect_from_post();
        }
        if (!empty($_SESSION['enquiry_form_input']) && is_array($_SESSION['enquiry_form_input'])) {
            return array_map(static function ($v) {
                return is_string($v) ? $v : '';
            }, $_SESSION['enquiry_form_input']);
        }

        return [];
    }
}

if (!function_exists('enquiry_form_has_stashed_input')) {
    function enquiry_form_has_stashed_input(): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        return !empty($_SESSION['enquiry_form_input']) && is_array($_SESSION['enquiry_form_input']);
    }
}

if (!function_exists('enquiry_form_field_invalid')) {
    function enquiry_form_field_invalid(string $field): bool
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $invalid = $_SESSION['enquiry_form_invalid'] ?? [];

        return is_array($invalid) && in_array($field, $invalid, true);
    }
}

if (!function_exists('enquiry_form_field_class')) {
    function enquiry_form_field_class(string $field, string $baseClass = 'form-control'): string
    {
        $class = trim($baseClass);
        if (enquiry_form_field_invalid($field)) {
            $class .= ' is-invalid';
        }

        return $class;
    }
}

if (!function_exists('enquiry_form_field_feedback')) {
    function enquiry_form_field_feedback(string $field, string $message = 'Please check this field.'): void
    {
        if (!enquiry_form_field_invalid($field)) {
            return;
        }
        echo '<div class="invalid-feedback d-block">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</div>';
    }
}

if (!function_exists('enquiry_form_invalid_fields_for_data')) {
    /**
     * @param array<string, string> $data
     * @return list<string>
     */
    function enquiry_form_invalid_fields_for_data(array $data): array
    {
        require_once __DIR__ . '/lead_study_mode.php';

        $invalid = [];
        if (($data['name'] ?? '') === '') {
            $invalid[] = 'name';
        }
        if (($data['mobile'] ?? '') === '') {
            $invalid[] = 'mobile';
        }
        if (($data['email'] ?? '') === '') {
            $invalid[] = 'email';
        }
        if (($data['course'] ?? '') === '') {
            $invalid[] = 'course';
        }
        if (($data['study_mode'] ?? '') === '') {
            $invalid[] = 'study_mode';
        }
        if (($data['pin'] ?? '') === '') {
            $invalid[] = 'pin';
        }
        if (($data['village'] ?? '') === '') {
            $invalid[] = 'village';
        }
        if (($data['state'] ?? '') === '') {
            $invalid[] = 'state';
        }
        if (($data['district'] ?? '') === '') {
            $invalid[] = 'district';
        }

        return $invalid;
    }
}
