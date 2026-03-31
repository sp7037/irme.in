<?php
/**
 * Optional PDF from certificate HTML — requires Composer dompdf at site root (vendor/autoload.php).
 * On the server: from public_html run: php composer.phar install   (or upload the vendor/ folder).
 */
function membership_certificate_html_to_pdf_bytes(string $html): ?string
{
    $root = dirname(__DIR__, 2);
    $auto = $root . '/vendor/autoload.php';
    if (!is_file($auto)) {
        error_log('[irme_membership_pdf] vendor/autoload.php missing at ' . $auto . ' — run composer install in site root');
        return null;
    }
    try {
        require_once $auto;
    } catch (Throwable $e) {
        error_log('[irme_membership_pdf] autoload failed: ' . $e->getMessage());
        return null;
    }
    if (!class_exists(\Dompdf\Dompdf::class)) {
        error_log('[irme_membership_pdf] Dompdf class not found after autoload');
        return null;
    }

    $tmpBase = $root . '/membership/uploads/dompdf_work';
    if (!is_dir($tmpBase)) {
        @mkdir($tmpBase, 0755, true);
    }
    if (!is_writable($tmpBase)) {
        $tmpBase = sys_get_temp_dir();
    }

    try {
        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Serif');
        $options->set('tempDir', $tmpBase);
        $options->set('fontDir', $tmpBase);
        $options->set('fontCache', $tmpBase);
        $options->set('chroot', $root);

        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $out = $dompdf->output();
        if (!is_string($out) || $out === '') {
            error_log('[irme_membership_pdf] Dompdf output empty');
            return null;
        }
        return $out;
    } catch (Throwable $e) {
        error_log('[irme_membership_pdf] render failed: ' . $e->getMessage());
        return null;
    }
}
