<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Article;
use App\Models\CategorieArticle;
use App\Models\EntreeStock;
use App\Models\SortieStock;
use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Tests d'intégration pour les modales de détails
 * 
 * Ces tests vérifient que les endpoints PDF fonctionnent correctement
 * et retournent les bonnes réponses pour les différents types de modales.
 */
class ModalIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Créer un utilisateur de test
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    /**
     * Test que l'endpoint PDF pour un article retourne un PDF valide
     */
    public function test_article_pdf_endpoint_returns_pdf(): void
    {
        $categorie = CategorieArticle::factory()->create();
        $article = Article::factory()->create([
            'categorie_id' => $categorie->id,
        ]);

        $response = $this->getJson("/api/articles/{$article->id}/pdf");

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    /**
     * Test que l'endpoint PDF pour un article retourne 404 si l'article n'existe pas
     */
    public function test_article_pdf_endpoint_returns_404_for_nonexistent_article(): void
    {
        $response = $this->getJson('/api/articles/99999/pdf');

        $response->assertStatus(404);
        $response->assertJson([
            'error' => 'Article introuvable',
        ]);
    }

    /**
     * Test que l'endpoint PDF pour une entrée de stock retourne un PDF valide
     */
    public function test_entree_stock_pdf_endpoint_returns_pdf(): void
    {
        $entree = EntreeStock::factory()->create();

        $response = $this->getJson("/api/entrees-stock/{$entree->id}/pdf");

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    /**
     * Test que l'endpoint PDF pour une entrée de stock retourne 404 si l'entrée n'existe pas
     */
    public function test_entree_stock_pdf_endpoint_returns_404_for_nonexistent_entree(): void
    {
        $response = $this->getJson('/api/entrees-stock/99999/pdf');

        $response->assertStatus(404);
        $response->assertJson([
            'error' => 'Entrée de stock introuvable',
        ]);
    }

    /**
     * Test que l'endpoint PDF pour une sortie de stock retourne un PDF valide
     */
    public function test_sortie_stock_pdf_endpoint_returns_pdf(): void
    {
        $sortie = SortieStock::factory()->create();

        $response = $this->getJson("/api/sorties-stock/{$sortie->id}/pdf");

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    /**
     * Test que l'endpoint PDF pour une sortie de stock retourne 404 si la sortie n'existe pas
     */
    public function test_sortie_stock_pdf_endpoint_returns_404_for_nonexistent_sortie(): void
    {
        $response = $this->getJson('/api/sorties-stock/99999/pdf');

        $response->assertStatus(404);
        $response->assertJson([
            'error' => 'Sortie de stock introuvable',
        ]);
    }

    /**
     * Test que les endpoints PDF nécessitent une authentification
     */
    public function test_pdf_endpoints_require_authentication(): void
    {
        $this->post('/logout');

        $categorie = CategorieArticle::factory()->create();
        $article = Article::factory()->create([
            'categorie_id' => $categorie->id,
        ]);

        $response = $this->getJson("/api/articles/{$article->id}/pdf");
        $response->assertStatus(401);
    }
}
