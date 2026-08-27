# Script PowerShell pour configurer le VirtualHost BOZA sur WAMP
# Exécutez ce script en tant qu'Administrateur

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "  Configuration VirtualHost BOZA" -ForegroundColor Cyan
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""

# Vérifier les droits administrateur
$isAdmin = ([Security.Principal.WindowsPrincipal] [Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole([Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin) {
    Write-Host "ERREUR: Ce script doit être exécuté en tant qu'Administrateur!" -ForegroundColor Red
    Write-Host "Clic droit sur PowerShell -> Exécuter en tant qu'administrateur" -ForegroundColor Yellow
    pause
    exit
}

# 1. Trouver le fichier httpd-vhosts.conf
Write-Host "[1/3] Recherche du fichier httpd-vhosts.conf..." -ForegroundColor Yellow
$vhostPath = Get-ChildItem -Path "C:\wamp64\bin\apache" -Recurse -Filter "httpd-vhosts.conf" -ErrorAction SilentlyContinue | Select-Object -First 1

if (-not $vhostPath) {
    Write-Host "ERREUR: Fichier httpd-vhosts.conf introuvable!" -ForegroundColor Red
    Write-Host "Cherchez manuellement dans: C:\wamp64\bin\apache\apache2.x.x\conf\extra\" -ForegroundColor Yellow
    pause
    exit
}

Write-Host "Fichier trouvé: $($vhostPath.FullName)" -ForegroundColor Green

# 2. Ajouter la configuration VirtualHost
Write-Host ""
Write-Host "[2/3] Ajout de la configuration VirtualHost..." -ForegroundColor Yellow

$vhostConfig = @"

# Configuration BOZA - Ajouté le $(Get-Date -Format "yyyy-MM-dd HH:mm:ss")
<VirtualHost *:80>
    ServerName boza.local
    DocumentRoot "C:/wamp64/www/BOZA/public"
    
    <Directory "C:/wamp64/www/BOZA/public">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
    
    ErrorLog "C:/wamp64/logs/boza_error.log"
    CustomLog "C:/wamp64/logs/boza_access.log" common
    
    DirectoryIndex index.php index.html
</VirtualHost>

"@

# Vérifier si la configuration existe déjà
$content = Get-Content $vhostPath.FullName -Raw
if ($content -match "ServerName boza.local") {
    Write-Host "La configuration VirtualHost existe déjà!" -ForegroundColor Yellow
    $overwrite = Read-Host "Voulez-vous la remplacer? (O/N)"
    if ($overwrite -ne "O" -and $overwrite -ne "o") {
        Write-Host "Configuration annulée." -ForegroundColor Yellow
        pause
        exit
    }
    # Supprimer l'ancienne configuration
    $content = $content -replace "(?s)# Configuration BOZA.*?</VirtualHost>\s*", ""
    Set-Content -Path $vhostPath.FullName -Value $content -NoNewline
}

# Ajouter la nouvelle configuration
Add-Content -Path $vhostPath.FullName -Value $vhostConfig
Write-Host "Configuration VirtualHost ajoutée avec succès!" -ForegroundColor Green

# 3. Modifier le fichier hosts
Write-Host ""
Write-Host "[3/3] Modification du fichier hosts..." -ForegroundColor Yellow
$hostsPath = "$env:SystemRoot\System32\drivers\etc\hosts"

# Vérifier si l'entrée existe déjà
$hostsContent = Get-Content $hostsPath
if ($hostsContent -notmatch "boza.local") {
    Add-Content -Path $hostsPath -Value "`n127.0.0.1    boza.local"
    Write-Host "Entrée ajoutée dans le fichier hosts!" -ForegroundColor Green
} else {
    Write-Host "L'entrée existe déjà dans le fichier hosts." -ForegroundColor Yellow
}

Write-Host ""
Write-Host "========================================" -ForegroundColor Cyan
Write-Host "  Configuration terminée!" -ForegroundColor Green
Write-Host "========================================" -ForegroundColor Cyan
Write-Host ""
Write-Host "Prochaines étapes:" -ForegroundColor Yellow
Write-Host "1. Redémarrez Apache dans WAMP" -ForegroundColor White
Write-Host "2. Accédez à: http://boza.local" -ForegroundColor White
Write-Host "3. Assurez-vous que mod_rewrite est activé dans Apache" -ForegroundColor White
Write-Host ""
pause

