@echo off
REM ============================================================================
REM  IRME Inquiry Centralisation - LOCAL XAMPP verification runner
REM  Run from the project root:  D:\xampp\htdocs\irme.in
REM      cd /d D:\xampp\htdocs\irme.in
REM      deployment\run_local_verification.bat
REM  Produces evidence file: deployment\verification_output.txt
REM  This script is ADDITIVE/READ-MOSTLY: it backs up, inspects, lints, and runs
REM  the additive migration. It does NOT enable the capture flag and does NOT
REM  touch production. Adjust the SET paths below if your XAMPP layout differs.
REM ============================================================================
setlocal enabledelayedexpansion

set "PHP=D:\xampp\php\php.exe"
set "MYSQL=D:\xampp\mysql\bin\mysql.exe"
set "MYSQLDUMP=D:\xampp\mysql\bin\mysqldump.exe"
set "DBHOST=127.0.0.1"
set "DBPORT=3310"
set "DBUSER=root"
set "DB=irmein"
REM  NOTE: LOCAL database is 'irmein' (127.0.0.1:3310). LIVE/cPanel is 'irmein_web' (localhost:3306) - never used here.
set "OUT=deployment\verification_output.txt"

REM timestamp YYYYMMDD (locale-independent via wmic)
for /f %%i in ('wmic os get localdatetime ^| find "."') do set "LDT=%%i"
set "STAMP=%LDT:~0,8%"

echo IRME LOCAL verification  %date% %time%> "%OUT%"
echo Project root: %cd%>> "%OUT%"

echo.>> "%OUT%"
echo ===== STEP 1: RUNTIME =====>> "%OUT%"
"%PHP%" -v >> "%OUT%" 2>&1
"%MYSQL%" -h %DBHOST% -P %DBPORT% -u %DBUSER% %DB% -e "SELECT DATABASE() AS connected_db, @@port AS port, VERSION() AS server_version;" >> "%OUT%" 2>&1

echo.>> "%OUT%"
echo ===== STEP 2: LOCAL HTTP ROUTING (no redirect to production) =====>> "%OUT%"
curl -s -I http://127.0.0.1/irme.in/db_connection_test.php >> "%OUT%" 2>&1
curl -s -I http://127.0.0.1/irme.in/ >> "%OUT%" 2>&1
curl -s -I http://127.0.0.1/irme.in/contact.php >> "%OUT%" 2>&1
curl -s -I http://127.0.0.1/irme.in/enquiry.php >> "%OUT%" 2>&1
echo (If irme.local vhost is configured:)>> "%OUT%"
curl -s -I http://irme.local/db_connection_test.php >> "%OUT%" 2>&1

echo.>> "%OUT%"
echo ===== STEP 3: PHP LINT (expect "No syntax errors detected" for each) =====>> "%OUT%"
for %%F in (
  "include\central_lead_config.php"
  "include\central_lead_capture.php"
  "include\config.php"
  "admin\lead_add.php"
  "admin\seo_leads.php"
  "admin\seo_lead_view.php"
  "process_enquiry_form.php"
  "process_contact.php"
  "process_telemedicine_aform.php"
  "process_telemedicine_certificate.php"
  "database\seo_updates\run_migration_12.php"
) do (
  echo --- %%~F --->> "%OUT%"
  "%PHP%" -l %%F >> "%OUT%" 2>&1
)

echo.>> "%OUT%"
echo ===== STEP 4: FRESH BACKUP =====>> "%OUT%"
set "BK=Database_BK\irmein_web_pre_centralisation_%STAMP%.sql"
"%MYSQLDUMP%" -h %DBHOST% -P %DBPORT% -u %DBUSER% --default-character-set=utf8mb4 --routines --triggers --single-transaction %DB% > "%BK%" 2>> "%OUT%"
for %%A in ("%BK%") do echo backup file: %%A  size: %%~zA bytes>> "%OUT%"
findstr /C:"CREATE TABLE `seo_leads`" "%BK%" >nul && (echo backup contains CREATE TABLE seo_leads: YES>> "%OUT%") || (echo backup contains CREATE TABLE seo_leads: NO  ^(STOP - invalid backup^)>> "%OUT%")

echo.>> "%OUT%"
echo ===== STEP 5: PRE-MIGRATION STRUCTURE =====>> "%OUT%"
"%MYSQL%" -h %DBHOST% -P %DBPORT% -u %DBUSER% %DB% -e "SHOW INDEX FROM seo_leads; SELECT COUNT(*) AS lead_count_before FROM seo_leads; SELECT source,COUNT(*) AS total FROM seo_leads GROUP BY source;" >> "%OUT%" 2>&1
"%MYSQL%" -h %DBHOST% -P %DBPORT% -u %DBUSER% %DB% -e "SHOW COLUMNS FROM seo_leads;" >> "%OUT%" 2>&1

echo.>> "%OUT%"
echo ===== STEP 6/7: MIGRATION 12 ALREADY APPLIED to irmein - DO NOT RE-RUN =====>> "%OUT%"
echo Migration 12 was applied via phpMyAdmin against irmein. Verifying columns/indexes exist only.>> "%OUT%"
"%MYSQL%" -h %DBHOST% -P %DBPORT% -u %DBUSER% %DB% -e "SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='%DB%' AND TABLE_NAME='seo_leads' AND COLUMN_NAME IN ('email','district','pin_code','qualification','inquiry_message','priority','whatsapp_status','utm_source','utm_medium','utm_campaign','referrer_url','consent','reference_no','related_module','related_record_id','is_possible_duplicate','duplicate_of_lead_id','duplicate_reason','first_contacted_at','contact_attempts','lead_temperature','closure_reason','partner_institute_id','admission_status','updated_at');" >> "%OUT%" 2>&1
"%MYSQL%" -h %DBHOST% -P %DBPORT% -u %DBUSER% %DB% -e "SELECT DISTINCT INDEX_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA='%DB%' AND TABLE_NAME='seo_leads' AND INDEX_NAME IN ('idx_email','idx_mobile_created','idx_priority','idx_followup','idx_related','idx_reference_no');" >> "%OUT%" 2>&1

echo.>> "%OUT%"
echo ===== STEP 7b: TABLE STRUCTURE =====>> "%OUT%"
"%MYSQL%" -h %DBHOST% -P %DBPORT% -u %DBUSER% %DB% -e "SHOW INDEX FROM seo_leads; SELECT COUNT(*) AS lead_count_after FROM seo_leads;" >> "%OUT%" 2>&1
"%MYSQL%" -h %DBHOST% -P %DBPORT% -u %DBUSER% %DB% -e "SHOW COLUMNS FROM seo_leads;" >> "%OUT%" 2>&1

echo.>> "%OUT%"
echo ===== NEXT (manual) =====>> "%OUT%"
echo 1) Compare lead_count_before vs lead_count_after - they MUST match.>> "%OUT%"
echo 2) Enable the flag: edit include\central_lead_config.php set CENTRAL_LEAD_CAPTURE_ENABLED true.>> "%OUT%"
echo 3) Submit each form in a browser, then run: deployment\verify_seo_leads.sql>> "%OUT%"
echo 4) After all tests pass, delete db_connection_test.php.>> "%OUT%"

echo.
echo ===== verification written to %OUT% =====
type "%OUT%"
endlocal
