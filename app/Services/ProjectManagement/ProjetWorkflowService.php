<?php

namespace App\Services\ProjectManagement;

use App\Models\EtapeProjet;
use App\Models\EvenementProjet;
use App\Models\Projet;
use App\Models\RapportCloture;
use App\Models\TacheArticle;
use App\Models\TacheProjet;
use App\Models\TacheUtilisateur;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProjetWorkflowService
{
    public function __construct(
        private readonly DocumentCodeService $codes,
        private readonly StockLinkService $stock,
        private readonly TaskSchedulingService $scheduling
    ) {}

    public function demarrer(Projet $projet): Projet
    {
        if (! $projet->peutEtreDemarre()) {
            throw ValidationException::withMessages([
                'projet' => 'Le projet doit être en brouillon et contenir au moins une étape et une tâche.',
            ]);
        }

        return DB::transaction(function () use ($projet): Projet {
            $projet->update([
                'statut' => Projet::STATUT_EN_COURS,
                'date_debut_reelle' => now()->toDateString(),
                'version' => $projet->version + 1,
            ]);

            $this->enregistrerEvenement($projet, 'projet.demarre', 'Projet démarré');

            return $projet->refresh();
        });
    }

    public function annuler(Projet $projet, string $motif): Projet
    {
        if (trim($motif) === '') {
            throw ValidationException::withMessages([
                'motif_annulation' => 'Le motif d’annulation est obligatoire.',
            ]);
        }

        if (! $projet->peutEtreAnnule()) {
            throw ValidationException::withMessages([
                'projet' => 'Seuls les projets en brouillon ou en cours peuvent être interrompus.',
            ]);
        }

        return DB::transaction(function () use ($projet, $motif): Projet {
            $projet->update([
                'statut' => Projet::STATUT_ANNULE,
                'motif_annulation' => trim($motif),
                'annule_par' => Auth::id(),
                'annule_par_uuid' => $this->uuidUtilisateur(Auth::id()),
                'date_annulation' => now(),
                'version' => $projet->version + 1,
            ]);

            $this->enregistrerEvenement($projet, 'projet.annule', 'Projet annulé', [
                'motif' => trim($motif),
            ]);

            return $projet->refresh();
        });
    }

    public function arreter(Projet $projet, ?string $motif = null): Projet
    {
        if (! in_array($projet->statut, [Projet::STATUT_BROUILLON, Projet::STATUT_EN_COURS], true)) {
            throw ValidationException::withMessages([
                'projet' => 'Seuls les projets en brouillon ou en cours peuvent être arrêtés.',
            ]);
        }

        return DB::transaction(function () use ($projet, $motif): Projet {
            $motif = trim((string) $motif) ?: 'Arrêt manuel du projet.';

            $projet->loadMissing('etapes.taches');
            $taches = $projet->etapes->flatMap->taches;

            foreach ($taches as $tache) {
                if ($tache->statut === TacheProjet::STATUT_TERMINEE) {
                    continue;
                }

                if (in_array($tache->statut, [TacheProjet::STATUT_EN_COURS, TacheProjet::STATUT_EN_ATTENTE_CLOTURE], true)) {
                    $this->cloturerTache($tache, [
                        'travaux_realises' => $motif,
                        'observations' => 'Clôture automatique lors de l’arrêt du projet.',
                    ]);

                    continue;
                }

                $tache->update([
                    'statut' => TacheProjet::STATUT_TERMINEE,
                    'date_debut_reelle' => $tache->date_debut_reelle ?? now()->toDateString(),
                    'date_fin_reelle' => now()->toDateString(),
                    'version' => $tache->version + 1,
                ]);
                $this->scheduling->synchroniserDureeReelle($tache);
                $this->mettreAJourEtape($tache->etape);
                $this->enregistrerEvenement($projet, 'tache.cloturee', 'Tâche clôturée lors de l’arrêt du projet', [
                    'tache' => $tache->code,
                ], $tache);
            }

            $projet->refresh();
            foreach ($projet->etapes as $etape) {
                $this->mettreAJourEtape($etape);
            }

            $projet->update([
                'statut' => Projet::STATUT_TERMINE,
                'date_debut_reelle' => $projet->date_debut_reelle ?? now()->toDateString(),
                'date_fin_reelle' => now()->toDateString(),
                'version' => $projet->version + 1,
            ]);

            $this->enregistrerEvenement($projet, 'projet.arrete', 'Projet arrêté', [
                'motif' => $motif,
            ]);

            return $projet->refresh();
        });
    }

    public function archiver(Projet $projet): Projet
    {
        if ($projet->archived_at !== null) {
            throw ValidationException::withMessages([
                'projet' => 'Ce projet est déjà archivé.',
            ]);
        }

        $projet->update(['archived_at' => now(), 'version' => $projet->version + 1]);
        $this->enregistrerEvenement($projet, 'projet.archive', 'Projet archivé');

        return $projet->refresh();
    }

    public function desarchiver(Projet $projet): Projet
    {
        if ($projet->archived_at === null) {
            throw ValidationException::withMessages([
                'projet' => 'Ce projet n’est pas archivé.',
            ]);
        }

        $projet->update(['archived_at' => null, 'version' => $projet->version + 1]);
        $this->enregistrerEvenement($projet, 'projet.desarchive', 'Projet désarchivé');

        return $projet->refresh();
    }

    public function cloner(Projet $projet): Projet
    {
        return DB::transaction(function () use ($projet): Projet {
            $copie = Projet::create([
                'code' => $this->codes->projet(),
                'libelle' => $projet->libelle.' (copie)',
                'description' => $projet->description,
                'client_id' => $projet->client_id,
                'client_uuid' => $projet->client_uuid,
                'ordre_production_id' => $projet->ordre_production_id,
                'ordre_production_uuid' => $projet->ordre_production_uuid,
                'agence_id' => $projet->agence_id,
                'agence_uuid' => $projet->agence_uuid,
                'statut' => Projet::STATUT_BROUILLON,
                'cree_par' => Auth::id(),
                'cree_par_uuid' => $this->uuidUtilisateur(Auth::id()),
            ]);

            foreach ($projet->etapes as $etape) {
                $copieEtape = EtapeProjet::create([
                    'projet_id' => $copie->id,
                    'projet_uuid' => $copie->uuid,
                    'code' => $this->codes->etape($copie),
                    'libelle' => $etape->libelle,
                    'description' => $etape->description,
                    'ordre' => $etape->ordre,
                    'date_debut_prevue' => $etape->date_debut_prevue,
                    'date_fin_prevue' => $etape->date_fin_prevue,
                    'statut' => EtapeProjet::STATUT_A_FAIRE,
                ]);

                foreach ($etape->taches as $tache) {
                    $copieTache = TacheProjet::create([
                        'etape_id' => $copieEtape->id,
                        'etape_uuid' => $copieEtape->uuid,
                        'projet_id' => $copie->id,
                        'projet_uuid' => $copie->uuid,
                        'code' => $this->codes->tache($copieEtape),
                        'libelle' => $tache->libelle,
                        'description' => $tache->description,
                        'ordre' => $tache->ordre,
                        'priorite' => $tache->priorite,
                        'date_debut_prevue' => $tache->date_debut_prevue,
                        'date_fin_prevue' => $tache->date_fin_prevue,
                        'duree_estimee_minutes' => $tache->duree_estimee_minutes,
                        'statut' => TacheProjet::STATUT_A_FAIRE,
                    ]);

                    foreach ($tache->utilisateurs as $utilisateur) {
                        TacheUtilisateur::create([
                            'tache_id' => $copieTache->id,
                            'tache_uuid' => $copieTache->uuid,
                            'user_id' => $utilisateur->id,
                            'user_uuid' => $utilisateur->uuid,
                            'role' => $utilisateur->pivot->role,
                        ]);
                    }

                    foreach ($tache->articles as $article) {
                        TacheArticle::create([
                            'tache_id' => $copieTache->id,
                            'tache_uuid' => $copieTache->uuid,
                            'article_id' => $article->article_id,
                            'article_uuid' => $article->article_uuid,
                            'quantite_prevue' => $article->quantite_prevue,
                            'retourner_en_fin' => $article->retourner_en_fin,
                            'unite' => $article->unite,
                            'notes' => $article->notes,
                        ]);
                    }
                }
            }

            $this->enregistrerEvenement($copie, 'projet.clone', 'Projet cloné', [
                'projet_source' => $projet->code,
            ]);

            return $copie->load('etapes.taches');
        });
    }

    public function demarrerTache(TacheProjet $tache): TacheProjet
    {
        $projet = $tache->projet;

        if ($projet === null || $projet->statut !== Projet::STATUT_EN_COURS) {
            throw ValidationException::withMessages([
                'tache' => 'Démarrez le projet avant de démarrer ses tâches.',
            ]);
        }

        if ($tache->statut !== TacheProjet::STATUT_A_FAIRE) {
            throw ValidationException::withMessages([
                'tache' => 'Seule une tâche à faire peut être démarrée.',
            ]);
        }

        return DB::transaction(function () use ($tache, $projet): TacheProjet {
            $this->stock->genererBonSortie($tache, Auth::id());

            $tache->update([
                'statut' => TacheProjet::STATUT_EN_COURS,
                'date_debut_reelle' => now()->toDateString(),
                'version' => $tache->version + 1,
            ]);

            $this->mettreAJourEtape($tache->etape);
            $this->enregistrerEvenement($projet, 'tache.demarree', 'Tâche démarrée', [
                'tache' => $tache->code,
                'bon_sortie' => $this->stock->documents($tache)['bon_sortie']->first()?->numero,
            ], $tache);

            return $tache->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $donnees
     */
    public function cloturerTache(TacheProjet $tache, array $donnees): RapportCloture
    {
        if (! in_array($tache->statut, [TacheProjet::STATUT_EN_COURS, TacheProjet::STATUT_EN_ATTENTE_CLOTURE], true)) {
            throw ValidationException::withMessages([
                'tache' => 'Seule une tâche en cours peut être clôturée.',
            ]);
        }

        return DB::transaction(function () use ($tache, $donnees): RapportCloture {
            $rapport = RapportCloture::create([
                'tache_id' => $tache->id,
                'tache_uuid' => $tache->uuid,
                'code' => $this->codes->rapport($tache),
                'date_cloture' => now()->toDateString(),
                'travaux_realises' => $donnees['travaux_realises'],
                'observations' => $donnees['observations'] ?? null,
                'quantites_finales' => $donnees['quantites_finales'] ?? null,
                'piece_jointe' => $donnees['piece_jointe'] ?? null,
                'cloture_par' => Auth::id(),
                'cloture_par_uuid' => $this->uuidUtilisateur(Auth::id()),
            ]);

            $bonRetour = $this->stock->genererBonRetour($tache, Auth::id());

            $tache->update([
                'statut' => TacheProjet::STATUT_TERMINEE,
                'date_fin_reelle' => now()->toDateString(),
                'version' => $tache->version + 1,
            ]);
            $this->scheduling->synchroniserDureeReelle($tache);

            $etape = $tache->etape;
            $this->mettreAJourEtape($etape);
            $this->terminerProjetSiTermine($tache->projet);

            $this->enregistrerEvenement($tache->projet, 'tache.cloturee', 'Tâche clôturée', [
                'tache' => $tache->code,
                'rapport' => $rapport->code,
                'bon_entree' => $bonRetour?->numero,
            ], $tache);

            return $rapport->load('tache');
        });
    }

    public function changerStatutTache(TacheProjet $tache, string $statut): TacheProjet
    {
        $statutsAutorises = [
            TacheProjet::STATUT_A_FAIRE,
            TacheProjet::STATUT_EN_COURS,
            TacheProjet::STATUT_EN_ATTENTE_CLOTURE,
        ];

        if (! in_array($statut, $statutsAutorises, true)) {
            throw ValidationException::withMessages([
                'statut' => 'Statut invalide. Utilisez la clôture pour terminer une tâche.',
            ]);
        }

        if ($statut === TacheProjet::STATUT_EN_COURS && $tache->statut === TacheProjet::STATUT_A_FAIRE) {
            return $this->demarrerTache($tache);
        }

        if ($tache->statut === TacheProjet::STATUT_TERMINEE) {
            throw ValidationException::withMessages([
                'statut' => 'Une tâche terminée ne peut pas être replacée sur le tableau.',
            ]);
        }

        $tache->update([
            'statut' => $statut,
            'version' => $tache->version + 1,
        ]);
        $this->mettreAJourEtape($tache->etape);
        $this->enregistrerEvenement($tache->projet, 'tache.statut', 'Statut de tâche modifié', [
            'tache' => $tache->code,
            'statut' => $statut,
        ], $tache);

        return $tache->refresh();
    }

    private function mettreAJourEtape(?EtapeProjet $etape): void
    {
        if ($etape === null) {
            return;
        }

        $taches = $etape->taches()->get();
        $statut = EtapeProjet::STATUT_A_FAIRE;

        if ($taches->isNotEmpty()) {
            $statut = $taches->every(fn (TacheProjet $tache): bool => $tache->statut === TacheProjet::STATUT_TERMINEE)
                ? EtapeProjet::STATUT_TERMINE
                : ($taches->contains(fn (TacheProjet $tache): bool => $tache->statut !== TacheProjet::STATUT_A_FAIRE)
                    ? EtapeProjet::STATUT_EN_COURS
                    : EtapeProjet::STATUT_A_FAIRE);
        }

        $etape->update(['statut' => $statut]);
    }

    private function terminerProjetSiTermine(?Projet $projet): void
    {
        if ($projet === null || $projet->statut !== Projet::STATUT_EN_COURS) {
            return;
        }

        $projet->loadMissing('taches');
        $taches = $projet->taches;

        if ($taches->isEmpty() || ! $taches->every(fn (TacheProjet $tache): bool => $tache->statut === TacheProjet::STATUT_TERMINEE)) {
            return;
        }

        $projet->update([
            'statut' => Projet::STATUT_TERMINE,
            'date_fin_reelle' => now()->toDateString(),
            'version' => $projet->version + 1,
        ]);
        $this->enregistrerEvenement($projet, 'projet.termine', 'Projet terminé');
    }

    /**
     * @param  array<string, mixed>  $donnees
     */
    private function enregistrerEvenement(
        Projet $projet,
        string $type,
        string $libelle,
        array $donnees = [],
        ?TacheProjet $tache = null
    ): EvenementProjet {
        return EvenementProjet::create([
            'projet_id' => $projet->id,
            'projet_uuid' => $projet->uuid,
            'tache_id' => $tache?->id,
            'tache_uuid' => $tache?->uuid,
            'code_evenement' => $this->codes->evenement($projet, $tache),
            'type' => $type,
            'libelle' => $libelle,
            'donnees' => $donnees === [] ? null : $donnees,
            'user_id' => Auth::id(),
            'user_uuid' => $this->uuidUtilisateur(Auth::id()),
        ]);
    }

    private function uuidUtilisateur(?int $userId): ?string
    {
        if ($userId === null) {
            return null;
        }

        return User::query()->whereKey($userId)->value('uuid');
    }
}
