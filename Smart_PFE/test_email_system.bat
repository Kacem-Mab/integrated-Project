@echo off
echo ========================================
echo Test du Systeme d'Emails Automatiques
echo ========================================
echo.

echo [1/4] Verification de la configuration...
php bin/console debug:config framework mailer
echo.

echo [2/4] Verification du service EmailNotificationService...
php bin/console debug:container EmailNotificationService
echo.

echo [3/4] Liste des templates d'emails...
dir templates\emails\candidature\*.twig /b
dir templates\emails\establishment\*.twig /b
echo.

echo [4/4] Test de la commande de rappels...
php bin/console app:send-pending-reminders --help
echo.

echo ========================================
echo Tests termines!
echo ========================================
echo.
echo Pour tester l'envoi reel d'emails:
echo 1. Connectez-vous en tant qu'etudiant
echo 2. Postulez a une offre
echo 3. Verifiez vos emails
echo.
pause
