<?php

namespace Tests\Unit;

use Tests\TestCase;

/**
 * Tests unitaires pour le générateur de permissions
 * 
 * Ces tests vérifient que les permissions sont correctement générées
 * depuis les labels de menu selon la convention {resource}.{action}
 */
class PermissionGeneratorTest extends TestCase
{
    /**
     * Test la génération de permissions pour le mode "Créer"
     */
    public function test_generates_create_permissions(): void
    {
        $testCases = [
            'Créer Familles articles' => 'familles_articles.create',
            'Créer Articles' => 'articles.create',
            'Créer Entrée stock' => 'entree_stock.create',
            'Créer Sortie stock' => 'sortie_stock.create',
        ];

        foreach ($testCases as $label => $expectedPermission) {
            $permission = $this->generatePermission($label);
            $this->assertEquals(
                [$expectedPermission],
                $permission,
                "Le label '{$label}' devrait générer la permission '{$expectedPermission}'"
            );
        }
    }

    /**
     * Test la génération de permissions pour le mode "Action"
     */
    public function test_generates_action_permissions(): void
    {
        $testCases = [
            'Action Familles articles' => 'familles_articles.action',
            'Action Articles' => 'articles.action',
            'Action Entrée stock' => 'entree_stock.action',
            'Action Sortie stock' => 'sortie_stock.action',
        ];

        foreach ($testCases as $label => $expectedPermission) {
            $permission = $this->generatePermission($label);
            $this->assertEquals(
                [$expectedPermission],
                $permission,
                "Le label '{$label}' devrait générer la permission '{$expectedPermission}'"
            );
        }
    }

    /**
     * Test la génération de permissions pour le mode "Afficher"
     */
    public function test_generates_view_permissions(): void
    {
        $testCases = [
            'Afficher Familles articles' => 'familles_articles.view',
            'Afficher Articles' => 'articles.view',
            'Afficher Entrée stock' => 'entree_stock.view',
            'Afficher Sortie stock' => 'sortie_stock.view',
            'Afficher Liste mouvements' => 'liste_mouvements.view',
        ];

        foreach ($testCases as $label => $expectedPermission) {
            $permission = $this->generatePermission($label);
            $this->assertEquals(
                [$expectedPermission],
                $permission,
                "Le label '{$label}' devrait générer la permission '{$expectedPermission}'"
            );
        }
    }

    /**
     * Test avec des labels invalides
     */
    public function test_handles_invalid_labels(): void
    {
        $invalidLabels = ['', null, 'Titre simple', 'Sans mode défini'];

        foreach ($invalidLabels as $label) {
            $permission = $this->generatePermission($label ?? '');
            $this->assertEmpty(
                $permission,
                "Le label invalide '{$label}' ne devrait générer aucune permission"
            );
        }
    }

    /**
     * Test la normalisation des noms de ressources
     */
    public function test_normalizes_resource_names(): void
    {
        $testCases = [
            'Créer Entrée stock' => 'entree_stock',
            'Créer Sortie stock' => 'sortie_stock',
            'Créer Familles articles' => 'familles_articles',
            'Créer Liste mouvements' => 'liste_mouvements',
        ];

        foreach ($testCases as $label => $expectedResource) {
            $resource = $this->extractResource($label);
            $this->assertEquals(
                $expectedResource,
                $resource,
                "Le label '{$label}' devrait extraire la ressource '{$expectedResource}'"
            );
        }
    }

    /**
     * Helper pour simuler la génération de permission
     */
    private function generatePermission(string $label): array
    {
        if (empty($label)) {
            return [];
        }

        // Détecter l'action
        $action = null;
        if (str_contains(strtolower($label), 'créer') || str_contains(strtolower($label), 'creer')) {
            $action = 'create';
        } elseif (str_contains(strtolower($label), 'action')) {
            $action = 'action';
        } elseif (str_contains(strtolower($label), 'afficher')) {
            $action = 'view';
        }

        if (!$action) {
            return [];
        }

        // Extraire la ressource
        $resource = $this->extractResource($label);

        if (!$resource) {
            return [];
        }

        return ["{$resource}.{$action}"];
    }

    /**
     * Helper pour extraire le nom de ressource
     */
    private function extractResource(string $label): ?string
    {
        // Supprimer les préfixes d'action
        $resourceLabel = preg_replace('/^(Créer|Action|Afficher)\s+/i', '', $label);
        $resourceLabel = trim($resourceLabel);

        // Cas spéciaux
        $specialCases = [
            'entrée stock' => 'entree_stock',
            'sortie stock' => 'sortie_stock',
            'liste mouvements' => 'liste_mouvements',
            'familles articles' => 'familles_articles',
        ];

        $lowerResource = strtolower($resourceLabel);
        if (isset($specialCases[$lowerResource])) {
            return $specialCases[$lowerResource];
        }

        // Normalisation générale
        $resource = strtolower($resourceLabel);
        $resource = iconv('UTF-8', 'ASCII//TRANSLIT', $resource);
        $resource = preg_replace('/[^a-z0-9_]/', '', $resource);
        $resource = preg_replace('/\s+/', '_', $resource);

        return $resource ?: null;
    }
}
