# Script PowerShell de préparation pour le déploiement sur O2switch
# Usage: .\prepare-deployment.ps1

Write-Host "🚀 Préparation du déploiement sur O2switch..." -ForegroundColor Cyan
Write-Host ""

# Vérifier que nous sommes dans le bon répertoire
if (-not (Test-Path "artisan")) {
    Write-Host "❌ Erreur: Ce script doit être exécuté à la racine du projet Laravel" -ForegroundColor Red
    exit 1
}

Write-Host "📦 Étape 1: Compilation des assets pour la production..." -ForegroundColor Yellow
npm run build
if ($LASTEXITCODE -ne 0) {
    Write-Host "❌ Erreur lors de la compilation des assets" -ForegroundColor Red
    exit 1
}
Write-Host "✅ Assets compilés" -ForegroundColor Green
Write-Host ""

Write-Host "📦 Étape 2: Installation des dépendances Composer (production)..." -ForegroundColor Yellow
composer install --optimize-autoloader --no-dev --no-interaction
if ($LASTEXITCODE -ne 0) {
    Write-Host "❌ Erreur lors de l'installation de Composer" -ForegroundColor Red
    exit 1
}
Write-Host "✅ Dépendances Composer installées" -ForegroundColor Green
Write-Host ""

Write-Host "🧹 Étape 3: Nettoyage des caches..." -ForegroundColor Yellow
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear
Write-Host "✅ Caches vidés" -ForegroundColor Green
Write-Host ""

Write-Host "📝 Étape 4: Création du fichier .env.production.example..." -ForegroundColor Yellow
@"
APP_NAME="ExcelTax Safe"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://votre-domaine.com

LOG_CHANNEL=stack
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=

SESSION_DRIVER=file
QUEUE_CONNECTION=sync
CACHE_DRIVER=file

BROADCAST_DRIVER=log
FILESYSTEM_DISK=local

MAIL_MAILER=smtp
MAIL_HOST=smtp.o2switch.net
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@votre-domaine.com"
MAIL_FROM_NAME="`${APP_NAME}"
"@ | Out-File -FilePath ".env.production.example" -Encoding UTF8
Write-Host "✅ Fichier .env.production.example créé" -ForegroundColor Green
Write-Host ""

Write-Host "📋 Étape 5: Vérification des fichiers à exclure..." -ForegroundColor Yellow
Write-Host "Assurez-vous de NE PAS uploader:"
Write-Host "  - node_modules/"
Write-Host "  - .env (créer sur le serveur)"
Write-Host "  - storage/logs/* (créer les dossiers vides)"
Write-Host "  - storage/framework/cache/* (créer les dossiers vides)"
Write-Host "  - storage/framework/sessions/* (créer les dossiers vides)"
Write-Host "  - storage/framework/views/* (créer les dossiers vides)"
Write-Host "  - .git/"
Write-Host ""

Write-Host "✅ Préparation terminée !" -ForegroundColor Green
Write-Host ""
Write-Host "📝 Prochaines étapes:" -ForegroundColor Yellow
Write-Host "1. Créer le fichier .env sur le serveur avec les bonnes valeurs"
Write-Host "2. Uploader tous les fichiers (sauf ceux listés ci-dessus)"
Write-Host "3. Configurer les permissions: chmod -R 755 storage bootstrap/cache"
Write-Host "4. Exécuter: php artisan key:generate"
Write-Host "5. Exécuter: php artisan config:cache"
Write-Host "6. Exécuter: php artisan route:cache"
Write-Host "7. Exécuter: php artisan view:cache"
Write-Host "8. Créer le lien symbolique: php artisan storage:link"
Write-Host ""
Write-Host "🎉 Votre application est prête pour le déploiement !" -ForegroundColor Green

