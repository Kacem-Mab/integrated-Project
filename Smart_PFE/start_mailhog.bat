@echo off
echo ========================================
echo   Mailhog - Email Testing Server
echo ========================================
echo.
echo Mailhog permet de capturer tous les emails
echo envoyes par l'application pour les tester.
echo.
echo Interface web: http://localhost:8025
echo SMTP Server: localhost:1025
echo.
echo ========================================
echo.

REM Check if Mailhog is installed
where mailhog >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo [ERREUR] Mailhog n'est pas installe ou n'est pas dans le PATH
    echo.
    echo Pour installer Mailhog:
    echo 1. Telechargez depuis: https://github.com/mailhog/MailHog/releases
    echo 2. Renommez le fichier en "mailhog.exe"
    echo 3. Placez-le dans un dossier du PATH ou dans ce projet
    echo.
    echo OU utilisez Docker:
    echo docker run -d -p 1025:1025 -p 8025:8025 mailhog/mailhog
    echo.
    pause
    exit /b 1
)

echo [OK] Demarrage de Mailhog...
echo.
start http://localhost:8025
mailhog
