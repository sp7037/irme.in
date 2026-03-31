IRME membership PDF certificate — branding images
===================================================

Filenames are defined in membership/includes/certificate_helpers.php
(function membership_certificate_branding_paths).

Current expected files in this folder:

  IRME_membership_certificate-header.jpg
  IRME_membership_certificate-footer.jpg

Paths on the server (from site root):
  membership/assets/certificate/IRME_membership_certificate-header.jpg
  membership/assets/certificate/IRME_membership_certificate-footer.jpg

Names are case-sensitive on Linux hosting. Use JPG/PNG as configured in the PHP file.

Keep file sizes modest (e.g. under ~500 KB each) for faster PDF generation and email.

If either file is missing, the certificate still generates using a simple text frame (no images).
