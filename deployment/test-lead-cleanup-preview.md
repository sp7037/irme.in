# Test Lead Cleanup Preview

Generated locally on 2026-06-14 before cleanup. Rows were classified only by strict automated-test markers, not by ID range.

| Lead ID | Source | Reference | Masked name | Created at | Reason |
| --- | --- | --- | --- | --- | --- |
| 83 | smoke_test | IRME-20260614-000083 | IRME LOCAL SMOKE TEST... | 2026-06-14 12:10:15 | source=smoke_test; name starts `IRME LOCAL SMOKE TEST`; email domain `example.test` |
| 84 | contact | IRME-20260614-000084 | IRME LOCAL HTTP SMOKE TEST... | 2026-06-14 12:10:21 | name starts `IRME LOCAL HTTP SMOKE TEST`; email domain `example.test` |
| 85 | telemedicine_application | IRME-20260614-000085 | IRME LOCAL HTTP SMOKE TEST... | 2026-06-14 12:10:30 | name starts `IRME LOCAL HTTP SMOKE TEST` |
| 86 | telemedicine_certificate | IRME-20260614-000086 | IRME LOCAL HTTP SMOKE TEST... | 2026-06-14 12:10:33 | name starts `IRME LOCAL HTTP SMOKE TEST`; email domain `example.test` |
| 87 | whatsapp | IRME-20260614-000087 | IRME LOCAL HTTP SMOKE TEST... | 2026-06-14 12:10:41 | name starts `IRME LOCAL HTTP SMOKE TEST` |
| 88 | contact | IRME-20260614-000088 | IRME LOCAL HTTP SMOKE TEST... | 2026-06-14 12:11:24 | name starts `IRME LOCAL HTTP SMOKE TEST`; email domain `example.test` |
| 89 | telemedicine_application | IRME-20260614-000089 | IRME LOCAL HTTP SMOKE TEST... | 2026-06-14 12:11:32 | name starts `IRME LOCAL HTTP SMOKE TEST` |
| 90 | telemedicine_certificate | IRME-20260614-000090 | IRME LOCAL HTTP SMOKE TEST... | 2026-06-14 12:11:34 | name starts `IRME LOCAL HTTP SMOKE TEST`; email domain `example.test` |
| 91 | whatsapp | IRME-20260614-000091 | IRME LOCAL HTTP SMOKE TEST... | 2026-06-14 12:11:42 | name starts `IRME LOCAL HTTP SMOKE TEST` |
| 92 | contact | IRME-20260614-000092 | IRME LOCAL HTTP SMOKE TEST... | 2026-06-14 12:12:12 | name starts `IRME LOCAL HTTP SMOKE TEST`; email domain `example.test` |
| 93 | telemedicine_application | IRME-20260614-000093 | IRME LOCAL HTTP SMOKE TEST... | 2026-06-14 12:12:20 | name starts `IRME LOCAL HTTP SMOKE TEST` |
| 94 | telemedicine_certificate | IRME-20260614-000094 | IRME LOCAL HTTP SMOKE TEST... | 2026-06-14 12:12:23 | name starts `IRME LOCAL HTTP SMOKE TEST`; email domain `example.test` |
| 95 | whatsapp | IRME-20260614-000095 | IRME LOCAL HTTP SMOKE TEST... | 2026-06-14 12:12:31 | name starts `IRME LOCAL HTTP SMOKE TEST` |
| 96 | main_inquiry | IRME-20260614-000096 | IRME LOCAL HTTP SMOKE TEST... | 2026-06-14 12:16:06 | name starts `IRME LOCAL HTTP SMOKE TEST`; email domain `example.test` |
| 97 | main_inquiry | IRME-20260614-000097 | IRME LOCAL HTTP SMOKE TEST... | 2026-06-14 12:16:17 | name starts `IRME LOCAL HTTP SMOKE TEST`; email domain `example.test` |
| 98 | contact | IRME-20260614-000098 | IRME LOCAL HTTP SMOKE TEST... | 2026-06-14 12:16:22 | name starts `IRME LOCAL HTTP SMOKE TEST`; email domain `example.test` |
| 99 | telemedicine_application | IRME-20260614-000099 | IRME LOCAL HTTP SMOKE TEST... | 2026-06-14 12:16:30 | name starts `IRME LOCAL HTTP SMOKE TEST` |
| 100 | telemedicine_certificate | IRME-20260614-000100 | IRME LOCAL HTTP SMOKE TEST... | 2026-06-14 12:16:33 | name starts `IRME LOCAL HTTP SMOKE TEST`; email domain `example.test` |
| 101 | whatsapp | IRME-20260614-000101 | IRME LOCAL HTTP SMOKE TEST... | 2026-06-14 12:16:41 | name starts `IRME LOCAL HTTP SMOKE TEST` |
| 102 | seo_page |  | IRME LOCAL SEO SMOKE TEST... | 2026-06-14 12:17:24 | name starts `IRME LOCAL SEO SMOKE TEST` |
| 103 | main_inquiry | IRME-20260614-000103 | IRME LOCAL DUPLICATE SMOKE TEST... | 2026-06-14 12:18:16 | name starts `IRME LOCAL DUPLICATE SMOKE TEST`; email domain `example.test` |
| 104 | main_inquiry | IRME-20260614-000104 | IRME LOCAL DUPLICATE SMOKE TEST... | 2026-06-14 12:18:16 | name starts `IRME LOCAL DUPLICATE SMOKE TEST`; email domain `example.test` |
| 105 | contact | IRME-20260614-000105 | IRME LOCAL DUPLICATE SMOKE TEST... | 2026-06-14 12:18:16 | name starts `IRME LOCAL DUPLICATE SMOKE TEST`; email domain `example.test` |
| 106 | main_inquiry | IRME-20260614-000106 | IRME LOCAL DUPLICATE SMOKE TEST... | 2026-06-14 12:18:16 | name starts `IRME LOCAL DUPLICATE SMOKE TEST`; email domain `example.test` |
| 107 | manual_whatsapp | IRME-20260614-000107 | IRME LOCAL DUPLICATE SMOKE TEST... | 2026-06-14 12:18:16 | name starts `IRME LOCAL DUPLICATE SMOKE TEST`; email domain `example.test` |

Dry-run and apply commands:

```bat
D:\xampp\php\php.exe tests\cleanup_centralisation_test_leads.php
D:\xampp\php\php.exe tests\cleanup_centralisation_test_leads.php --apply
```
