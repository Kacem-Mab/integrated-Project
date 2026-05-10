@echo off
REM Script d'exécution des tests et analyses - Sprint WEB (Windows)
REM Entités: Candidature & ProjectOffer

echo ========================================
echo 🧪 SPRINT WEB - TESTS ET ANALYSE
echo ========================================
echo.

REM Vérifier que Composer est installé
where composer >nul 2>nul
if %ERRORLEVEL% NEQ 0 (
    echo ❌ Composer n'est pas installé
    exit /b 1
)

echo 📦 Étape 1: Installation des dépendances
echo -----------------------------------------
call composer install --no-interaction --prefer-dist --optimize-autoloader
if %ERRORLEVEL% NEQ 0 (
    echo ❌ Installation des dépendances - ÉCHEC
    exit /b 1
)
echo ✅ Installation des dépendances - SUCCÈS
echo.

echo 🧪 Étape 2: Exécution des tests PHPUnit
echo ----------------------------------------
call vendor\bin\phpunit --testdox
set PHPUNIT_EXIT=%ERRORLEVEL%
if %PHPUNIT_EXIT% NEQ 0 (
    echo ❌ Tests PHPUnit - ÉCHEC
) else (
    echo ✅ Tests PHPUnit - SUCCÈS
)
echo.

echo 📊 Étape 3: Génération de la couverture de code
echo ------------------------------------------------
call vendor\bin\phpunit --coverage-text --coverage-html var\coverage\html
if %ERRORLEVEL% NEQ 0 (
    echo ❌ Couverture de code - ÉCHEC
) else (
    echo ✅ Couverture de code - SUCCÈS
)
echo.

echo 🔍 Étape 4: Analyse statique PHPStan
echo -------------------------------------
call vendor\bin\phpstan analyse --level=6 --error-format=table
set PHPSTAN_EXIT=%ERRORLEVEL%
if %PHPSTAN_EXIT% NEQ 0 (
    echo ❌ Analyse PHPStan - ÉCHEC
) else (
    echo ✅ Analyse PHPStan - SUCCÈS
)
echo.

echo 🏥 Étape 5: Validation Doctrine
echo --------------------------------
call php bin\console doctrine:schema:validate
set DOCTRINE_EXIT=%ERRORLEVEL%
if %DOCTRINE_EXIT% NEQ 0 (
    echo ❌ Validation Doctrine - ÉCHEC
) else (
    echo ✅ Validation Doctrine - SUCCÈS
)
echo.

echo 📋 Étape 6: Informations sur les entités
echo -----------------------------------------
call php bin\console doctrine:mapping:info --filter=Candidature
call php bin\console doctrine:mapping:info --filter=ProjectOffer
call php bin\console doctrine:mapping:info --filter=MatchingScore
echo.

REM Résumé final
echo ========================================
echo 📊 RÉSUMÉ DES RÉSULTATS
echo ========================================
echo.

if %PHPUNIT_EXIT% EQU 0 if %PHPSTAN_EXIT% EQU 0 if %DOCTRINE_EXIT% EQU 0 (
    echo ✅ TOUS LES TESTS PASSENT !
    echo.
    echo Métriques:
    echo   - Tests PHPUnit: ✅ SUCCÈS
    echo   - Analyse PHPStan: ✅ SUCCÈS
    echo   - Validation Doctrine: ✅ SUCCÈS
    echo.
    echo 📁 Rapport de couverture: var\coverage\html\index.html
    echo.
    echo 🎉 SPRINT WEB VALIDÉ !
    exit /b 0
) else (
    echo ❌ CERTAINS TESTS ONT ÉCHOUÉ
    echo.
    echo Vérifiez les erreurs ci-dessus et corrigez-les.
    exit /b 1
)
