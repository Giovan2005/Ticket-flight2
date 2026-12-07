@echo off
setlocal
cd /d "%~dp0"

where php >nul 2>nul
if errorlevel 1 (
    echo Erreur : PHP n'est pas installe ou n'est pas dans le PATH.
    pause
    exit /b 1
)

echo Serveur demarre sur http://localhost:8000 (Ctrl+C pour arreter)
php -S localhost:8000 -t public
endlocal
