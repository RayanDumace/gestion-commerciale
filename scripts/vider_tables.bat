@echo off
chcp 65001 >nul
color 0A
title Vidage des Tables Transactionnelles - BOZA

echo.
echo ═══════════════════════════════════════════════════════════════
echo   VIDAGE DES TABLES TRANSACTIONNELLES
echo ═══════════════════════════════════════════════════════════════
echo.
echo   ⚠️  ATTENTION : Cette opération est IRRÉVERSIBLE !
echo   ⚠️  Toutes les factures, bons, paiements seront supprimés
echo.
echo ═══════════════════════════════════════════════════════════════
echo.

:MENU
echo.
echo Choisissez une option :
echo.
echo   [1] Vider les tables AVEC création de sauvegarde
echo   [2] Vider les tables SANS sauvegarde (rapide)
echo   [3] Créer une sauvegarde uniquement
echo   [4] Vérifier l'état actuel de la base
echo   [5] Quitter
echo.
set /p choix="Votre choix (1-5) : "

if "%choix%"=="1" goto AVEC_BACKUP
if "%choix%"=="2" goto SANS_BACKUP
if "%choix%"=="3" goto BACKUP_ONLY
if "%choix%"=="4" goto VERIFIER
if "%choix%"=="5" goto FIN
goto MENU

:AVEC_BACKUP
echo.
echo ═══════════════════════════════════════════════════════════════
echo   Option 1 : Vidage avec sauvegarde
echo ═══════════════════════════════════════════════════════════════
echo.
echo ⚠️  Dernière confirmation requise !
set /p confirm="Tapez OUI en majuscules pour confirmer : "
if not "%confirm%"=="OUI" (
    echo ❌ Opération annulée
    pause
    goto MENU
)

echo.
echo 💾 Création de la sauvegarde...
php artisan backup:run --only-db
if errorlevel 1 (
    echo ❌ Erreur lors de la sauvegarde
    pause
    goto MENU
)

echo.
echo 🗑️  Vidage des tables en cours...
php artisan db:reset-transactions --force
if errorlevel 1 (
    echo ❌ Erreur lors du vidage
    pause
    goto MENU
)

echo.
echo ✅ Opération terminée avec succès !
pause
goto MENU

:SANS_BACKUP
echo.
echo ═══════════════════════════════════════════════════════════════
echo   Option 2 : Vidage SANS sauvegarde
echo ═══════════════════════════════════════════════════════════════
echo.
echo ⚠️⚠️⚠️  ATTENTION : Aucune sauvegarde ne sera créée !
echo.
set /p confirm1="Tapez OUI pour la première confirmation : "
if not "%confirm1%"=="OUI" (
    echo ❌ Opération annulée
    pause
    goto MENU
)

echo.
set /p confirm2="Tapez encore OUI pour la seconde confirmation : "
if not "%confirm2%"=="OUI" (
    echo ❌ Opération annulée
    pause
    goto MENU
)

echo.
echo 🗑️  Vidage des tables en cours...
php artisan db:reset-transactions --force
if errorlevel 1 (
    echo ❌ Erreur lors du vidage
    pause
    goto MENU
)

echo.
echo ✅ Opération terminée avec succès !
pause
goto MENU

:BACKUP_ONLY
echo.
echo ═══════════════════════════════════════════════════════════════
echo   Option 3 : Sauvegarde uniquement
echo ═══════════════════════════════════════════════════════════════
echo.
echo 💾 Création de la sauvegarde en cours...

REM Créer un backup manuel avec timestamp
set TIMESTAMP=%date:~-4,4%%date:~-7,2%%date:~-10,2%-%time:~0,2%%time:~3,2%%time:~6,2%
set TIMESTAMP=%TIMESTAMP: =0%
copy database\database.sqlite database\database.sqlite.backup-%TIMESTAMP% >nul

if errorlevel 1 (
    echo ❌ Erreur lors de la sauvegarde
) else (
    echo ✅ Sauvegarde créée : database.sqlite.backup-%TIMESTAMP%
)

pause
goto MENU

:VERIFIER
echo.
echo ═══════════════════════════════════════════════════════════════
echo   Option 4 : Vérification de l'état actuel
echo ═══════════════════════════════════════════════════════════════
echo.
echo 🔍 Vérification en cours...
echo.

php artisan tinker --execute="
echo '📊 État de la base de données :' . PHP_EOL;
echo '━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━' . PHP_EOL;
echo 'Factures vente directe : ' . DB::table('facture_vente_directs')->count() . PHP_EOL;
echo 'Factures normales      : ' . DB::table('factures')->count() . PHP_EOL;
echo 'Bons de commande       : ' . DB::table('bons_commande')->count() . PHP_EOL;
echo 'Proformas              : ' . DB::table('proformas')->count() . PHP_EOL;
echo 'Bordereaux livraison   : ' . DB::table('bordereaux_livraison')->count() . PHP_EOL;
echo 'Paiements              : ' . DB::table('paiements')->count() . PHP_EOL;
echo 'Avoirs                 : ' . DB::table('avoirs')->count() . PHP_EOL;
echo '━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━' . PHP_EOL;
echo 'Clients                : ' . DB::table('clients')->count() . PHP_EOL;
echo 'Articles               : ' . DB::table('articles')->count() . PHP_EOL;
echo 'Utilisateurs           : ' . DB::table('users')->count() . PHP_EOL;
echo '━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━' . PHP_EOL;
"

pause
goto MENU

:FIN
echo.
echo 👋 Au revoir !
echo.
timeout /t 2 >nul
exit

:ERROR
echo.
echo ❌ Une erreur s'est produite !
echo Vérifiez que vous êtes dans le répertoire racine du projet.
pause
exit /b 1

