@echo off
chcp 65001 >nul
echo ========================================
echo   Déploiement BOZA sur WAMP
echo ========================================
echo.

echo [1/6] Vérification de la clé d'application...
php artisan key:generate --force
echo.

echo [2/6] Optimisation de l'autoloader Composer...
composer install --optimize-autoloader --no-dev
echo.

echo [3/6] Création du cache de configuration...
php artisan config:cache
echo.

echo [4/6] Création du cache des routes...
php artisan route:cache
echo.

echo [5/6] Création du cache des vues...
php artisan view:cache
echo.

echo [6/6] Vérification des permissions...
if not exist "storage\logs" mkdir "storage\logs"
if not exist "bootstrap\cache" mkdir "bootstrap\cache"
echo.

echo ========================================
echo   Déploiement terminé !
echo ========================================
echo.
echo IMPORTANT: Assurez-vous d'avoir:
echo   1. Configuré votre base de données dans .env
echo   2. Exécuté: php artisan migrate --force
echo   3. Configuré Apache pour pointer vers le dossier public
echo   4. Activé mod_rewrite dans Apache
echo.
echo Consultez DEPLOIEMENT_WAMP.md pour plus de détails.
echo.
pause

