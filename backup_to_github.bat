@echo off
REM =====================================================================
REM  IRME.IN - one-click full CODE backup to GitHub
REM  Repo: https://github.com/sp7037/irme.in
REM  Safe to re-run any time. Excludes secrets, logs, zips, DB dumps,
REM  vendor folders (all handled by .gitignore).
REM  If you ever lose your local files: clone/pull this repo, then
REM  recreate include/config.php and admin/include/config.php.
REM =====================================================================

cd /d D:\xampp\htdocs\irme.in
echo(
echo === IRME.IN backup to GitHub ===
echo(

REM 1) Clear any stale git lock left by a crashed process
if exist ".git\index.lock" (
  echo Removing stale .git\index.lock ...
  del /f /q ".git\index.lock"
)

REM 2) Remove the throwaway probe file if present
if exist "_sync_probe.txt" del /f /q "_sync_probe.txt"

REM 3) Stop tracking secrets / logs if they were committed before
echo Untracking secrets and logs (kept on disk, removed from repo)...
git rm --cached --ignore-unmatch include/config.php >nul 2>&1
git rm --cached --ignore-unmatch admin/include/config.php >nul 2>&1
git rm --cached --ignore-unmatch debug_log.txt >nul 2>&1
git rm --cached --ignore-unmatch error_log >nul 2>&1

REM 4) Stage all code (respecting .gitignore: no config, logs, zips, DB dumps, vendors)
echo Staging all code...
git add -A

echo(
echo === Files that will be committed (verify NO config/*.zip/*.sql below) ===
git status --short
echo(

REM 5) Commit (skips cleanly if nothing changed)
git commit -m "Full site code backup - counsellor activity tracking, modern dashboard, admin monitoring (Stage 2-3.1)"

REM 6) Push current branch to GitHub
echo(
echo Pushing to GitHub (origin, current branch)...
git push origin HEAD

echo(
echo === DONE. If push failed with auth, sign in to GitHub when prompted and re-run. ===
pause
