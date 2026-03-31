<?php
/**
 * Membership mail diagnostics — file + PHP error_log (works when logs/ is not writable).
 */
if (function_exists('membership_mail_debug_log')) {
    return;
}

function membership_mail_debug_log(string $event, array $context = []): void
{
    $root = dirname(__DIR__, 2);
    $dir = $root . '/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $file = $dir . '/membership_mail.log';
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $event;
    if ($context !== []) {
        $line .= ' ' . json_encode($context, JSON_UNESCAPED_UNICODE);
    }
    $line .= "\n";
    $ok = @file_put_contents($file, $line, FILE_APPEND | LOCK_EX);
    if ($ok === false) {
        error_log('[irme_membership_mail] FILE_WRITE_FAIL path=' . $file . ' event=' . $event);
    }
    error_log('[irme_membership_mail] ' . trim($line));
}

function membership_mail_set_last_error(string $message): void
{
    $GLOBALS['IRME_MEMBERSHIP_MAIL_LAST_ERROR'] = $message;
}

function membership_mail_clear_last_error(): void
{
    $GLOBALS['IRME_MEMBERSHIP_MAIL_LAST_ERROR'] = '';
}

function membership_mail_last_error(): string
{
    return (string) ($GLOBALS['IRME_MEMBERSHIP_MAIL_LAST_ERROR'] ?? '');
}
