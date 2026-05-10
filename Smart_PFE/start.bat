@echo off
echo ========================================
echo   Smart PFE - Demarrage Automatique
echo ========================================
echo.
echo Demarrage des services...
echo.

REM Démarrer Mailhog dans un nouveau terminal
echo [1/3] Demarrage de Mailhog (serveur email)...
start "Mailhog - Email Server" cmd /k "mailhog"
timeout /t 3 /nobreak >nul

REM Démarrer le serveur Symfony dans un nouveau terminal
echo [2/3] Demarrage du serveur Symfony...
start "Symfony - Web Server" cmd /k "php -S localhost:8000 -t public"
timeout /t 3 /nobreak >nul

REM Ouvrir les interfaces web
echo [3/3] Ouverture des interfaces web...
start http://localhost:8000
timeout /t 1 /nobreak >nul
start http://localhost:8025

echo.
echo ========================================
echo   Tout est demarre!
echo ========================================
echo.
echo Application:  http://localhost:8000
echo Mailhog:      http://localhost:8025
echo.
echo Appuyez sur une touche pour fermer cette fenetre...
echo (Les serveurs continueront a tourner)
pause >nul
