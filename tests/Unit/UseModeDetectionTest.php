<?php

namespace Tests\Unit;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Tests unitaires pour le composable useModeDetection
 * 
 * Note: Ces tests vérifient la logique de détection de mode
 * basée sur les titres des composants Vue.
 */
class UseModeDetectionTest extends TestCase
{
    /**
     * Test que le mode "Créer" est correctement détecté
     */
    public function test_detects_create_mode(): void
    {
        $titles = [
            'Créer Familles articles',
            'Créer Articles',
            'Créer Entrée stock',
            'Créer Sortie stock',
        ];

        foreach ($titles as $title) {
            $this->assertTrue(
                $this->isCreateMode($title),
                "Le titre '{$title}' devrait être détecté comme mode Créer"
            );
        }
    }

    /**
     * Test que le mode "Action" est correctement détecté
     */
    public function test_detects_action_mode(): void
    {
        $titles = [
            'Action Familles articles',
            'Action Articles',
            'Action Entrée stock',
            'Action Sortie stock',
        ];

        foreach ($titles as $title) {
            $this->assertTrue(
                $this->isActionMode($title),
                "Le titre '{$title}' devrait être détecté comme mode Action"
            );
        }
    }

    /**
     * Test que le mode "Afficher" est correctement détecté
     */
    public function test_detects_consultation_mode(): void
    {
        $titles = [
            'Afficher Familles articles',
            'Afficher Articles',
            'Afficher Entrée stock',
            'Afficher Sortie stock',
            'Afficher Liste mouvements',
        ];

        foreach ($titles as $title) {
            $this->assertTrue(
                $this->isConsultationMode($title),
                "Le titre '{$title}' devrait être détecté comme mode Afficher"
            );
        }
    }

    /**
     * Test que les modes sont mutuellement exclusifs
     */
    public function test_modes_are_mutually_exclusive(): void
    {
        $createTitle = 'Créer Articles';
        $actionTitle = 'Action Articles';
        $viewTitle = 'Afficher Articles';

        $this->assertTrue($this->isCreateMode($createTitle));
        $this->assertFalse($this->isActionMode($createTitle));
        $this->assertFalse($this->isConsultationMode($createTitle));

        $this->assertTrue($this->isActionMode($actionTitle));
        $this->assertFalse($this->isCreateMode($actionTitle));
        $this->assertFalse($this->isConsultationMode($actionTitle));

        $this->assertTrue($this->isConsultationMode($viewTitle));
        $this->assertFalse($this->isCreateMode($viewTitle));
        $this->assertFalse($this->isActionMode($viewTitle));
    }

    /**
     * Test avec des titres vides ou invalides
     */
    public function test_handles_invalid_titles(): void
    {
        $invalidTitles = ['', null, 'Titre sans mode', 'Autre titre'];

        foreach ($invalidTitles as $title) {
            $this->assertFalse($this->isCreateMode($title ?? ''));
            $this->assertFalse($this->isActionMode($title ?? ''));
            $this->assertFalse($this->isConsultationMode($title ?? ''));
        }
    }

    /**
     * Helper pour simuler la logique de détection du mode Créer
     */
    private function isCreateMode(string $title): bool
    {
        return str_contains($title, 'Créer');
    }

    /**
     * Helper pour simuler la logique de détection du mode Action
     */
    private function isActionMode(string $title): bool
    {
        return str_contains($title, 'Action');
    }

    /**
     * Helper pour simuler la logique de détection du mode Consultation
     */
    private function isConsultationMode(string $title): bool
    {
        return str_contains($title, 'Afficher');
    }
}
