<?php
/**
 * Shop email – dedicated system for order confirmation etc.
 * Uses PHPMailer from site root PHPMailer/src/ and shop/includes/mail_config.php.
 * Logs to logs/shop_mail.log for debugging.
 */
$mailConfigPath = __DIR__ . '/mail_config.php';
if (file_exists($mailConfigPath)) {
    require_once $mailConfigPath;
}

$phpmailerBase = dirname(dirname(__DIR__)) . '/PHPMailer/src';
if (!file_exists($phpmailerBase . '/PHPMailer.php')) {
    $phpmailerBase = dirname(dirname(__DIR__)) . '/src';
}
require_once $phpmailerBase . '/Exception.php';
require_once $phpmailerBase . '/PHPMailer.php';
require_once $phpmailerBase . '/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$SHOP_MAIL_LOG = dirname(dirname(__DIR__)) . '/logs/shop_mail.log';

function shop_mail_log($msg, $context = []) {
    global $SHOP_MAIL_LOG;
    $line = '[' . date('Y-m-d H:i:s') . '] ' . $msg;
    if (!empty($context)) {
        $line .= ' ' . json_encode($context, JSON_UNESCAPED_UNICODE);
    }
    $line .= "\n";
    $dir = dirname($SHOP_MAIL_LOG);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $written = @file_put_contents($SHOP_MAIL_LOG, $line, FILE_APPEND | LOCK_EX);
    if ($written === false) {
        error_log('[irme_shop_mail] LOG_FILE_WRITE_FAILED path=' . $SHOP_MAIL_LOG . ' — use folder logs (plural) under site root; chmod 755 logs, ensure PHP can write');
    }
    $mirror = ($written === false)
        || (stripos($msg, 'FAIL') !== false)
        || (stripos($msg, 'not loaded') !== false)
        || (stripos($msg, 'returned false') !== false)
        || (defined('IRME_SHOP_MAIL_VERBOSE_ERROR_LOG') && IRME_SHOP_MAIL_VERBOSE_ERROR_LOG);
    if ($mirror) {
        error_log('[irme_shop_mail] ' . trim($line));
    }
}

/** Last SMTP/PHPMailer detail from the most recent shop_send_* call in this request. */
function shop_mail_last_transport_error(): string
{
    return (string) ($GLOBALS['IRME_SHOP_MAIL_TRANSPORT_ERROR'] ?? '');
}

function shop_mail_clear_transport_error(): void
{
    $GLOBALS['IRME_SHOP_MAIL_TRANSPORT_ERROR'] = '';
}

function shop_send_mail($toEmail, $toName, $subject, $htmlBody, $bccEmail = null, $altPlain = null) {
    global $SHOP_MAIL_LOG;
    shop_mail_clear_transport_error();
    if (!defined('SHOP_MAIL_LOADED') || !SHOP_MAIL_LOADED) {
        $GLOBALS['IRME_SHOP_MAIL_TRANSPORT_ERROR'] = 'SHOP_MAIL_LOADED is false — shop/includes/mail_config.php missing or failed';
        shop_mail_log('Mail config not loaded', ['path_expected' => dirname(__DIR__) . '/mail_config.php']);
        return false;
    }
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SHOP_MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SHOP_MAIL_USER;
        $mail->Password   = SHOP_MAIL_PASS;
        $mail->Port       = (int)SHOP_MAIL_PORT;
        if (defined('SHOP_MAIL_SECURE') && SHOP_MAIL_SECURE === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }
        $mail->SMTPDebug  = 0;
        $mail->setFrom(defined('SHOP_MAIL_FROM_EMAIL') ? SHOP_MAIL_FROM_EMAIL : SHOP_MAIL_USER, defined('SHOP_MAIL_FROM_NAME') ? SHOP_MAIL_FROM_NAME : 'IRME Shop');
        $mail->addAddress($toEmail, $toName ?? '');
        if (!empty($bccEmail) && strcasecmp((string) $bccEmail, (string) $toEmail) !== 0) {
            $mail->addBCC($bccEmail);
        }
        $mail->CharSet   = 'UTF-8';
        $mail->isHTML(true);
        $mail->Subject   = $subject;
        $mail->Body      = $htmlBody;
        $mail->AltBody   = ($altPlain !== null && $altPlain !== '')
            ? $altPlain
            : strip_tags(preg_replace('/<br\s*\/?>/i', "\n", $htmlBody));
        $ok = $mail->send();
        if (!$ok) {
            $GLOBALS['IRME_SHOP_MAIL_TRANSPORT_ERROR'] = (string) ($mail->ErrorInfo ?? 'send() returned false');
            shop_mail_log('send() returned false', ['to' => $toEmail, 'subject' => $subject, 'ErrorInfo' => $mail->ErrorInfo ?? '']);
            return false;
        }
        shop_mail_log('Sent OK', ['to' => $toEmail, 'subject' => $subject]);
        return true;
    } catch (Throwable $e) {
        $ei = isset($mail) ? ($mail->ErrorInfo ?? '') : '';
        $GLOBALS['IRME_SHOP_MAIL_TRANSPORT_ERROR'] = trim($e->getMessage() . ($ei !== '' ? ' | ' . $ei : ''));
        shop_mail_log('FAIL: ' . $e->getMessage(), ['to' => $toEmail, 'subject' => $subject, 'ErrorInfo' => $ei]);
        return false;
    }
}

/**
 * Send HTML mail with optional file attachments (membership certificate PDF, etc.).
 *
 * @param list<array{name:string,string?:string,path?:string,mime?:string}> $attachments
 *        Use either 'string' (raw bytes) or 'path' (readable file); 'mime' optional (default application/octet-stream).
 */
function shop_send_mail_with_attachments($toEmail, $toName, $subject, $htmlBody, $bccEmail, array $attachments, $altPlain = null) {
    global $SHOP_MAIL_LOG;
    shop_mail_clear_transport_error();
    if (!defined('SHOP_MAIL_LOADED') || !SHOP_MAIL_LOADED) {
        $GLOBALS['IRME_SHOP_MAIL_TRANSPORT_ERROR'] = 'SHOP_MAIL_LOADED is false — shop/includes/mail_config.php missing or failed';
        shop_mail_log('Mail config not loaded (attachments)', ['path_expected' => dirname(__DIR__) . '/mail_config.php']);
        return false;
    }
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SHOP_MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SHOP_MAIL_USER;
        $mail->Password   = SHOP_MAIL_PASS;
        $mail->Port       = (int)SHOP_MAIL_PORT;
        if (defined('SHOP_MAIL_SECURE') && SHOP_MAIL_SECURE === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } else {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        }
        $mail->SMTPDebug  = 0;
        $mail->setFrom(defined('SHOP_MAIL_FROM_EMAIL') ? SHOP_MAIL_FROM_EMAIL : SHOP_MAIL_USER, defined('SHOP_MAIL_FROM_NAME') ? SHOP_MAIL_FROM_NAME : 'IRME Shop');
        $mail->addAddress($toEmail, $toName ?? '');
        if (!empty($bccEmail) && strcasecmp((string) $bccEmail, (string) $toEmail) !== 0) {
            $mail->addBCC($bccEmail);
        }
        foreach ($attachments as $att) {
            $name = (string) ($att['name'] ?? 'attachment.bin');
            $mime = (string) ($att['mime'] ?? 'application/octet-stream');
            if (!empty($att['string'])) {
                $mail->addStringAttachment((string) $att['string'], $name, PHPMailer::ENCODING_BASE64, $mime);
            } elseif (!empty($att['path']) && is_readable((string) $att['path'])) {
                $mail->addAttachment((string) $att['path'], $name, PHPMailer::ENCODING_BASE64, $mime);
            }
        }
        $mail->CharSet   = 'UTF-8';
        $mail->isHTML(true);
        $mail->Subject   = $subject;
        $mail->Body      = $htmlBody;
        $mail->AltBody   = ($altPlain !== null && $altPlain !== '')
            ? $altPlain
            : strip_tags(preg_replace('/<br\s*\/?>/i', "\n", $htmlBody));
        $ok = $mail->send();
        if (!$ok) {
            $GLOBALS['IRME_SHOP_MAIL_TRANSPORT_ERROR'] = (string) ($mail->ErrorInfo ?? 'send() returned false (attachments)');
            shop_mail_log('send() returned false (attachments)', ['to' => $toEmail, 'subject' => $subject, 'n_att' => count($attachments), 'ErrorInfo' => $mail->ErrorInfo ?? '']);
            return false;
        }
        shop_mail_log('Sent OK (attachments)', ['to' => $toEmail, 'subject' => $subject, 'n_att' => count($attachments)]);
        return true;
    } catch (Throwable $e) {
        $ei = isset($mail) ? ($mail->ErrorInfo ?? '') : '';
        $GLOBALS['IRME_SHOP_MAIL_TRANSPORT_ERROR'] = trim($e->getMessage() . ($ei !== '' ? ' | ' . $ei : ''));
        shop_mail_log('FAIL attachments: ' . $e->getMessage(), ['to' => $toEmail, 'subject' => $subject, 'ErrorInfo' => $ei]);
        return false;
    }
}
