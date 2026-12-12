@echo off
rem ============================================================
rem  Masjidly - rebuild the database with the sample data.
rem  Double-click this file. XAMPP's MySQL must be running.
rem  It runs schema.sql, then seed.sql, and can then move the
rem  sample dates up to this month for a demo (demo_dates.sql).
rem ============================================================
setlocal
cd /d "%~dp0"

rem Change these two lines if XAMPP is in another folder or MySQL uses another port.
set "MYSQL=C:\xampp\mysql\bin\mysql.exe"
set "PORT=3306"

if not exist "%MYSQL%" (
    echo Could not find %MYSQL%
    echo Open this file in Notepad and fix the MYSQL line.
    goto end
)

echo Rebuilding the masjidly database...
"%MYSQL%" -u root --port=%PORT% < schema.sql
if errorlevel 1 goto failed
"%MYSQL%" -u root --port=%PORT% masjidly < seed.sql
if errorlevel 1 goto failed
echo Done: 10 tables, 1 view and the sample data.
echo.

choice /C YN /M "Move the sample dates up to this month (for a demo)"
if errorlevel 2 goto end
"%MYSQL%" -u root --port=%PORT% masjidly < demo_dates.sql
if errorlevel 1 goto failed
echo Done: the sample dates now end this month.
goto end

:failed
echo.
echo Something went wrong. Is MySQL started in the XAMPP Control Panel?
echo If root has a password on this laptop, add -p after -u root in this file.

:end
echo.
pause
