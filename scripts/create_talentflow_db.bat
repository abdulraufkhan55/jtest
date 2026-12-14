@echo off
setlocal

set "SCRIPT_DIR=%~dp0"
set "ROOT_DIR=%SCRIPT_DIR%.."
set "SQL_FILE=%ROOT_DIR%\database\talentflow_db.sql"

if not exist "%SQL_FILE%" (
    echo SQL file not found: %SQL_FILE%
    exit /b 1
)

if "%MYSQL_BIN%"=="" set "MYSQL_BIN=C:\xampp\mysql\bin\mysql.exe"
if "%DB_USER%"=="" set "DB_USER=root"
if "%DB_HOST%"=="" set "DB_HOST=127.0.0.1"
if "%DB_PORT%"=="" set "DB_PORT=3306"

if not exist "%MYSQL_BIN%" (
    echo mysql executable not found: %MYSQL_BIN%
    echo Set MYSQL_BIN to your mysql.exe path and rerun.
    exit /b 1
)

echo Importing %SQL_FILE% into MySQL...

if "%DB_PASSWORD%"=="" (
    "%MYSQL_BIN%" --host=%DB_HOST% --port=%DB_PORT% --user=%DB_USER% < "%SQL_FILE%"
) else (
    "%MYSQL_BIN%" --host=%DB_HOST% --port=%DB_PORT% --user=%DB_USER% --password=%DB_PASSWORD% < "%SQL_FILE%"
)

if errorlevel 1 (
    echo Database import failed.
    exit /b 1
)

echo Database created successfully.
endlocal
