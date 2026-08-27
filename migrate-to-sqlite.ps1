# Script de migration vers SQLite pour NativePHP
# Ce script configure l'application pour utiliser SQLite et initialise les données essentielles

Write-Host "=== Migration vers SQLite pour NativePHP ===" -ForegroundColor Cyan
Write-Host ""

# 1. Vérifier que le fichier .env existe
if (-not (Test-Path ".env")) {
    Write-Host "Création du fichier .env..." -ForegroundColor Yellow
    if (Test-Path ".env.example") {
        Copy-Item ".env.example" ".env"
        Write-Host "Fichier .env créé à partir de .env.example" -ForegroundColor Green
    } else {
        Write-Host "ERREUR: Fichier .env.example introuvable!" -ForegroundColor Red
        exit 1
    }
}

# 2. Configurer SQLite dans .env
Write-Host "Configuration de SQLite dans .env..." -ForegroundColor Yellow
$envContent = Get-Content ".env" -Raw

# Remplacer la configuration de base de données
$envContent = $envContent -replace "DB_CONNECTION=.*", "DB_CONNECTION=sqlite"
$envContent = $envContent -replace "DB_DATABASE=.*", "DB_DATABASE=database/database.sqlite"
$envContent = $envContent -replace "# DB_DATABASE=.*", "# DB_DATABASE=database/database.sqlite"

# Si les lignes n'existent pas, les ajouter
if ($envContent -notmatch "DB_CONNECTION=") {
    $envContent += "`nDB_CONNECTION=sqlite`n"
}
if ($envContent -notmatch "DB_DATABASE=") {
    $envContent += "`nDB_DATABASE=database/database.sqlite`n"
}

Set-Content ".env" -Value $envContent -NoNewline
Write-Host "Configuration SQLite appliquée" -ForegroundColor Green

# 3. Créer le fichier database.sqlite s'il n'existe pas
if (-not (Test-Path "database/database.sqlite")) {
    Write-Host "Création du fichier database.sqlite..." -ForegroundColor Yellow
    New-Item -Path "database/database.sqlite" -ItemType File -Force | Out-Null
    Write-Host "Fichier database.sqlite créé" -ForegroundColor Green
} else {
    Write-Host "Le fichier database.sqlite existe déjà" -ForegroundColor Green
}

# 4. Exécuter les migrations
Write-Host "`nExécution des migrations..." -ForegroundColor Yellow
php artisan migrate:fresh --force
if ($LASTEXITCODE -ne 0) {
    Write-Host "ERREUR lors de l'exécution des migrations!" -ForegroundColor Red
    exit 1
}
Write-Host "Migrations exécutées avec succès" -ForegroundColor Green

# 5. Exécuter les seeders pour initialiser les données essentielles
Write-Host "`nInitialisation des données essentielles..." -ForegroundColor Yellow
php artisan db:seed --force
if ($LASTEXITCODE -ne 0) {
    Write-Host "ERREUR lors de l'exécution des seeders!" -ForegroundColor Red
    exit 1
}
Write-Host "Données initialisées avec succès" -ForegroundColor Green

# 6. Afficher les informations de connexion
Write-Host "`n=== Migration terminée avec succès! ===" -ForegroundColor Green
Write-Host ""
Write-Host "Informations de connexion:" -ForegroundColor Cyan
Write-Host "  Email: admin@example.com" -ForegroundColor White
Write-Host "  Mot de passe: admin123" -ForegroundColor White
Write-Host ""
Write-Host "IMPORTANT: Changez le mot de passe après la première connexion!" -ForegroundColor Yellow
Write-Host ""

