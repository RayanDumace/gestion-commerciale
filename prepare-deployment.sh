#!/bin/bash

# Script de préparation pour le déploiement sur O2switch
# Usage: bash prepare-deployment.sh

echo "🚀 Préparation du déploiement sur O2switch..."
echo ""

# Couleurs
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m' # No Color

# Vérifier que nous sommes dans le bon répertoire
if [ ! -f "artisan" ]; then
    echo -e "${RED}❌ Erreur: Ce script doit être exécuté à la racine du projet Laravel${NC}"
    exit 1
fi

echo -e "${YELLOW}📦 Étape 1: Compilation des assets pour la production...${NC}"
npm run build
if [ $? -ne 0 ]; then
    echo -e "${RED}❌ Erreur lors de la compilation des assets${NC}"
    exit 1
fi
echo -e "${GREEN}✅ Assets compilés${NC}"
echo ""

echo -e "${YELLOW}📦 Étape 2: Installation des dépendances Composer (production)...${NC}"
composer install --optimize-autoloader --no-dev --no-interaction
if [ $? -ne 0 ]; then
    echo -e "${RED}❌ Erreur lors de l'installation de Composer${NC}"
    exit 1
fi
echo -e "${GREEN}✅ Dépendances Composer installées${NC}"
echo ""

echo -e "${YELLOW}🧹 Étape 3: Nettoyage des caches...${NC}"
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan route:clear
echo -e "${GREEN}✅ Caches vidés${NC}"
echo ""

echo -e "${YELLOW}📝 Étape 4: Création du fichier .env.production.example...${NC}"
cat > .env.production.example << 'EOF'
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
MAIL_FROM_NAME="${APP_NAME}"
EOF
echo -e "${GREEN}✅ Fichier .env.production.example créé${NC}"
echo ""

echo -e "${YELLOW}📋 Étape 5: Vérification des fichiers à exclure...${NC}"
echo "Assurez-vous de NE PAS uploader:"
echo "  - node_modules/"
echo "  - .env (créer sur le serveur)"
echo "  - storage/logs/* (créer les dossiers vides)"
echo "  - storage/framework/cache/* (créer les dossiers vides)"
echo "  - storage/framework/sessions/* (créer les dossiers vides)"
echo "  - storage/framework/views/* (créer les dossiers vides)"
echo "  - .git/"
echo ""

echo -e "${GREEN}✅ Préparation terminée !${NC}"
echo ""
echo -e "${YELLOW}📝 Prochaines étapes:${NC}"
echo "1. Créer le fichier .env sur le serveur avec les bonnes valeurs"
echo "2. Uploader tous les fichiers (sauf ceux listés ci-dessus)"
echo "3. Configurer les permissions: chmod -R 755 storage bootstrap/cache"
echo "4. Exécuter: php artisan key:generate"
echo "5. Exécuter: php artisan config:cache"
echo "6. Exécuter: php artisan route:cache"
echo "7. Exécuter: php artisan view:cache"
echo "8. Créer le lien symbolique: php artisan storage:link"
echo ""
echo -e "${GREEN}🎉 Votre application est prête pour le déploiement !${NC}"

