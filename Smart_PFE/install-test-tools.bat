@echo off
REM Script d'installation des outils de test - Sprint WEB (Windows)
REM Entités: Candidature & ProjectOffer

echo ===================================================
echo 📦 Installation des outils de test pour Sprint WEB
echo ===================================================
echo.

echo Installation de PHPStan et extensions...
call composer require --dev phpstan/phpstan
call composer require --dev phpstan/phpstan-symfony
call composer require --dev phpstan/phpstan-doctrine

echo.
echo Installation de Symfony Test Pack (si nécessaire)...
call composer require --dev symfony/test-pack

echo.
echo ✅ Installation terminée !
echo.
echo Outils installés:
echo   - PHPUnit (déjà présent)
echo   - PHPStan
echo   - PHPStan Symfony Extension
echo   - PHPStan Doctrine Extension
echo   - Symfony Test Pack
echo.
echo Prochaine étape: Exécuter les tests
echo   Windows: run-tests.bat
echo.
pause
