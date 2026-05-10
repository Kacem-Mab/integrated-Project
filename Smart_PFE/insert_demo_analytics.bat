@echo off
echo ========================================
echo   Insertion de donnees de demo
echo   pour les Analytics
echo ========================================
echo.

REM Configuration - MODIFIEZ CES VALEURS
set DB_NAME=smart_pfe
set DB_USER=root
set DB_PASS=

echo ATTENTION: Ce script va inserer des donnees de demonstration
echo dans votre base de donnees %DB_NAME%
echo.
echo Assurez-vous d'avoir au moins:
echo - 1 etablissement (ID = 1)
echo - 3 etudiants (IDs = 1, 2, 3)
echo.
echo Si vous n'avez pas ces donnees, le script echouera.
echo.
pause

echo.
echo Insertion des donnees en cours...
echo.

mysql -u %DB_USER% -p%DB_PASS% %DB_NAME% < insert_demo_data_analytics.sql

if %ERRORLEVEL% EQU 0 (
    echo.
    echo ========================================
    echo   Donnees inserees avec succes!
    echo ========================================
    echo.
    echo Vous pouvez maintenant:
    echo 1. Aller sur http://127.0.0.1:8000/admin/dashboard
    echo 2. Cliquer sur le bouton rouge "Analytics Avancees"
    echo 3. Voir les charts avec les donnees de demo
    echo.
) else (
    echo.
    echo ========================================
    echo   ERREUR lors de l'insertion
    echo ========================================
    echo.
    echo Verifiez:
    echo 1. Que MySQL est lance
    echo 2. Que le nom de la base est correct: %DB_NAME%
    echo 3. Que l'utilisateur %DB_USER% a les droits
    echo 4. Que vous avez au moins 1 etablissement et 3 etudiants
    echo.
)

pause
