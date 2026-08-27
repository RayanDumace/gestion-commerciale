@echo off
:: Script pour ajouter boza.local au fichier hosts Windows
:: DOIT être exécuté en tant qu'Administrateur

echo ========================================
echo   Ajout de boza.local au fichier hosts
echo ========================================
echo.

:: Vérifier les droits administrateur
net session >nul 2>&1
if %errorLevel% neq 0 (
    echo ERREUR: Ce script doit etre execute en tant qu'Administrateur!
    echo.
    echo Clic droit sur ce fichier -^> "Executer en tant qu'administrateur"
    echo.
    pause
    exit /b 1
)

echo [OK] Droits administrateur confirmes
echo.

:: Chemin du fichier hosts
set "hostsFile=C:\Windows\System32\drivers\etc\hosts"
set "hostsEntry=127.0.0.1    boza.local"

echo Verification du fichier hosts...
echo.

:: Vérifier si l'entrée existe déjà
findstr /C:"boza.local" "%hostsFile%" >nul 2>&1
if %errorLevel% equ 0 (
    echo L'entree existe deja dans le fichier hosts.
    echo.
    type "%hostsFile%" | findstr /C:"boza.local"
    echo.
) else (
    echo Ajout de l'entree dans le fichier hosts...
    echo %hostsEntry%>> "%hostsFile%"
    if %errorLevel% equ 0 (
        echo [OK] Entree ajoutee avec succes!
        echo.
        echo Contenu ajoute:
        echo %hostsEntry%
        echo.
    ) else (
        echo [ERREUR] Impossible d'ajouter l'entree
        echo.
        pause
        exit /b 1
    )
)

echo Vidage du cache DNS...
ipconfig /flushdns >nul 2>&1
echo [OK] Cache DNS vide
echo.

echo ========================================
echo   Configuration terminee!
echo ========================================
echo.
echo Prochaines etapes:
echo   1. Verifier que le VirtualHost est configure dans Apache
echo   2. Redemarrer Apache dans WAMP
echo   3. Acceder a: http://boza.local
echo.
pause

