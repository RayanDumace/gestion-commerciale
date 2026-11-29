<template>
    <div class="space-y-6">
        <!-- En-tête -->
        <div>
            <h2 class="text-lg font-semibold">Paramètres Comptables</h2>
            <p class="text-gray-600">Personnalisez les numéros de compte pour votre entreprise</p>
        </div>

        <!-- Plan comptable actif -->
        <Card>
            <CardHeader>
                <CardTitle>Plan Comptable Actif</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-lg font-medium">{{ planComptable.nom }}</div>
                        <div class="text-sm text-gray-500">{{ planComptable.code }} - {{ planComptable.pays }}</div>
                    </div>
                    <div class="text-right">
                        <div class="text-sm text-gray-500">{{ planComptable.comptes_count }} comptes</div>
                        <div class="text-xs text-gray-400">Version {{ planComptable.version }}</div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Règles de comptabilisation -->
        <Card>
            <CardHeader>
                <CardTitle>Règles de Comptabilisation</CardTitle>
                <CardDescription> Configurez les comptes utilisés pour les écritures automatiques </CardDescription>
            </CardHeader>
            <CardContent>
                <div class="space-y-4">
                    <!-- Compte de vente -->

                    <!-- Structures de base pour tous les types de comptes -->
                    <div class="mt-4 border-t pt-4">
                        <h4 class="mb-3 text-sm font-medium">Structures de Base des Comptes</h4>
                        <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                            <!-- Comptes Clients -->
                            <div>
                                <Label for="compte_client_base">Comptes Clients</Label>
                                <div class="flex gap-2">
                                    <Input
                                        id="compte_client_base"
                                        v-model="regles.compte_client_base"
                                        placeholder="411"
                                        class="flex-1"
                                        @input="onCompteBaseChange"
                                    />
                                    <Button @click="rechercherCompte('compte_client_base')" variant="outline" size="sm">
                                        <Search class="h-4 w-4" />
                                    </Button>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">Base pour les comptes clients</p>
                            </div>

                            <!-- Comptes Fournisseurs -->
                            <div>
                                <Label for="compte_fournisseur_base">Comptes Fournisseurs</Label>
                                <div class="flex gap-2">
                                    <Input
                                        id="compte_fournisseur_base"
                                        v-model="regles.compte_fournisseur_base"
                                        placeholder="401"
                                        class="flex-1"
                                        @input="onCompteBaseChange"
                                    />
                                    <Button @click="rechercherCompte('compte_fournisseur_base')" variant="outline" size="sm">
                                        <Search class="h-4 w-4" />
                                    </Button>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">Base pour les comptes fournisseurs</p>
                            </div>

                            <!-- Comptes Articles Ventes -->
                            <div>
                                <Label for="compte_article_vente_base">Comptes Articles Ventes</Label>
                                <div class="flex gap-2">
                                    <Input
                                        id="compte_article_vente_base"
                                        v-model="regles.compte_article_vente_base"
                                        placeholder="707"
                                        class="flex-1"
                                        @input="onCompteBaseChange"
                                    />
                                    <Button @click="rechercherCompte('compte_article_vente_base')" variant="outline" size="sm">
                                        <Search class="h-4 w-4" />
                                    </Button>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">Base pour les ventes d'articles</p>
                            </div>

                            <!-- Comptes Articles Achats -->
                            <div>
                                <Label for="compte_article_achat_base">Comptes Articles Achats</Label>
                                <div class="flex gap-2">
                                    <Input
                                        id="compte_article_achat_base"
                                        v-model="regles.compte_article_achat_base"
                                        placeholder="607"
                                        class="flex-1"
                                        @input="onCompteBaseChange"
                                    />
                                    <Button @click="rechercherCompte('compte_article_achat_base')" variant="outline" size="sm">
                                        <Search class="h-4 w-4" />
                                    </Button>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">Base pour les achats d'articles</p>
                            </div>

                            <!-- Comptes Banques -->
                            <div>
                                <Label for="compte_banque_base">Comptes Banques</Label>
                                <div class="flex gap-2">
                                    <Input
                                        id="compte_banque_base"
                                        v-model="regles.compte_banque_base"
                                        placeholder="521"
                                        class="flex-1"
                                        @input="onCompteBaseChange"
                                    />
                                    <Button @click="rechercherCompte('compte_banque_base')" variant="outline" size="sm">
                                        <Search class="h-4 w-4" />
                                    </Button>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">Base pour les comptes bancaires</p>
                            </div>

                            <!-- Comptes TVA -->
                            <div>
                                <Label for="compte_tva_base">Comptes TVA</Label>
                                <div class="flex gap-2">
                                    <Input
                                        id="compte_tva_base"
                                        v-model="regles.compte_tva_base"
                                        placeholder="4457"
                                        class="flex-1"
                                        @input="onCompteBaseChange"
                                    />
                                    <Button @click="rechercherCompte('compte_tva_base')" variant="outline" size="sm">
                                        <Search class="h-4 w-4" />
                                    </Button>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">Base pour les comptes TVA</p>
                            </div>
                        </div>

                        <!-- Bouton de mise à jour globale -->
                        <div class="mt-4">
                            <Button @click="mettreAJourTousComptes" variant="outline" size="sm" class="text-xs">
                                <RefreshCw class="mr-1 h-3 w-3" />
                                Mettre à jour tous les comptes (Clients, Fournisseurs, Articles, Banques, TVA)
                            </Button>
                        </div>
                    </div>

                    <!-- Boutons d'action -->
                    <div class="flex gap-2 pt-4">
                        <Button @click="sauvegarderRegles" :disabled="sauvegarde">
                            <Save class="mr-2 h-4 w-4" />
                            {{ sauvegarde ? 'Sauvegarde...' : 'Sauvegarder' }}
                        </Button>
                        <Button @click="chargerRegles" variant="outline">
                            <RefreshCw class="mr-2 h-4 w-4" />
                            Charger
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Gestion des comptes du plan comptable -->
        <Card>
            <CardHeader>
                <CardTitle>Gestion des Comptes du Plan Comptable</CardTitle>
                <CardDescription> Ajoutez, modifiez ou supprimez des comptes dans le plan comptable actif </CardDescription>
            </CardHeader>
            <CardContent>
                <div class="space-y-4">
                    <!-- Recherche et bouton d'ajout -->
                    <div class="flex items-center justify-between">
                        <h4 class="text-sm font-medium">Comptes du Plan Comptable</h4>
                        <Button @click="ouvrirModalCompte" variant="outline" size="sm">
                            <Plus class="mr-2 h-4 w-4" />
                            Ajouter un compte
                        </Button>
                    </div>

                    <!-- Barre de recherche -->
                    <div class="flex gap-2">
                        <Input
                            v-model="rechercheComptesStandards"
                            placeholder="Rechercher par numéro ou libellé..."
                            class="flex-1"
                            @input="filtrerComptesStandards"
                        />
                        <Button
                            @click="
                                rechercheComptesStandards = '';
                                filtrerComptesStandards();
                            "
                            variant="outline"
                            size="sm"
                        >
                            Effacer
                        </Button>
                    </div>

                    <!-- Liste des comptes -->
                    <div class="max-h-96 space-y-2 overflow-y-auto">
                        <div v-if="comptesStandardsFiltres.length === 0" class="py-8 text-center text-gray-500">
                            <div v-if="rechercheComptesStandards.trim()">Aucun compte trouvé pour "{{ rechercheComptesStandards }}"</div>
                            <div v-else>Aucun compte disponible</div>
                        </div>
                        <div
                            v-else
                            v-for="compte in comptesStandardsFiltres"
                            :key="compte.id"
                            class="flex items-center justify-between rounded-lg border p-3"
                        >
                            <div class="flex-1">
                                <div class="flex items-center gap-2">
                                    <div class="font-mono text-sm font-medium text-blue-600">{{ compte.numero }}</div>
                                    <div class="rounded bg-gray-100 px-2 py-1 text-xs text-gray-600 capitalize">
                                        {{ compte.type }}
                                    </div>
                                    <div v-if="compte.collectif" class="rounded bg-green-100 px-2 py-1 text-xs text-green-600">Collectif</div>
                                    <div v-if="compte.obligatoire" class="rounded bg-red-100 px-2 py-1 text-xs text-red-600">Obligatoire</div>
                                </div>
                                <div class="mt-1 text-sm text-gray-600">{{ compte.libelle }}</div>
                                <div class="mt-1 text-xs text-gray-500">
                                    Niveau: {{ compte.niveau }}
                                    <span v-if="compte.parent_numero"> | Parent: {{ compte.parent_numero }}</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <Button @click="editerCompte(compte)" size="sm" variant="outline">
                                    <Edit class="h-4 w-4" />
                                </Button>
                                <Button
                                    @click="supprimerCompte(compte)"
                                    size="sm"
                                    variant="outline"
                                    :disabled="compte.obligatoire || compte.collectif"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Comptes clients personnalisés -->
        <Card>
            <CardHeader>
                <CardTitle>Comptes Clients Personnalisés</CardTitle>
                <CardDescription> Gérez les comptes comptables spécifiques aux clients </CardDescription>
            </CardHeader>
            <CardContent>
                <div class="space-y-4">
                    <!-- Liste des clients avec comptes -->
                    <div class="space-y-2">
                        <div v-for="client in clients" :key="client.id" class="flex items-center justify-between rounded-lg border p-3">
                            <div>
                                <div class="font-medium">{{ client.nom }}</div>
                                <div class="text-sm text-gray-500">{{ client.telephone || 'Pas de téléphone' }}</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="flex items-center gap-2">
                                    <div class="text-sm text-gray-600">
                                        <span class="font-medium">Compte:</span>
                                    </div>
                                    <Input v-model="client.code" class="w-24 font-mono text-sm" placeholder="411000" />
                                </div>
                                <Button @click="sauvegarderCompteClient(client)" size="sm" variant="outline">
                                    <Save class="h-4 w-4" />
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            </CardContent>
        </Card>

        <!-- Modal de recherche de compte -->
        <div v-if="modalOpen" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="mx-4 max-h-[90vh] w-full max-w-2xl overflow-hidden rounded-lg bg-white shadow-xl">
                <!-- Header -->
                <div class="flex items-center justify-between border-b p-4">
                    <div>
                        <h3 class="text-lg font-semibold">Rechercher un compte</h3>
                        <p class="text-sm text-gray-600">Sélectionnez un compte dans le plan comptable</p>
                    </div>
                    <button @click="modalOpen = false" class="text-gray-400 hover:text-gray-600">
                        <span class="text-2xl">×</span>
                    </button>
                </div>

                <!-- Content -->
                <div class="space-y-4 p-4">
                    <div class="flex gap-2">
                        <Input v-model="rechercheCompte" placeholder="Rechercher par numéro ou libellé..." @input="filtrerComptes" />
                        <Input v-model="filtreType" placeholder="Type (actif, passif, charge, produit, tresorerie)" class="w-48" />
                    </div>

                    <div class="max-h-96 overflow-y-auto">
                        <div class="space-y-1">
                            <div
                                v-for="compte in comptesFiltres"
                                :key="compte.id"
                                @click="selectionnerCompte(compte)"
                                class="cursor-pointer rounded-lg border p-3 hover:bg-gray-50"
                            >
                                <div class="flex items-center justify-between">
                                    <div>
                                        <div class="font-medium text-blue-600">{{ compte.numero }}</div>
                                        <div class="text-sm text-gray-600">{{ compte.libelle }}</div>
                                    </div>
                                    <div class="text-xs text-gray-500 capitalize">{{ compte.type }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="flex justify-end gap-2 border-t p-4">
                    <Button @click="modalOpen = false" variant="outline"> Annuler </Button>
                </div>
            </div>
        </div>

        <!-- Modal d'ajout/édition de compte -->
        <div v-if="modalCompteOpen" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="mx-4 max-h-[90vh] w-full max-w-2xl overflow-hidden rounded-lg bg-white shadow-xl">
                <!-- Header -->
                <div class="flex items-center justify-between border-b p-4">
                    <div>
                        <h3 class="text-lg font-semibold">{{ compteEnEdition ? 'Modifier' : 'Ajouter' }} un compte</h3>
                        <p class="text-sm text-gray-600">Gérez les informations du compte comptable</p>
                    </div>
                    <button @click="fermerModalCompte" class="text-gray-400 hover:text-gray-600">
                        <span class="text-2xl">×</span>
                    </button>
                </div>

                <!-- Content -->
                <div class="space-y-4 p-4">
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <!-- Numéro de compte -->
                        <div>
                            <Label for="numero">Numéro de compte *</Label>
                            <Input id="numero" v-model="nouveauCompte.numero" placeholder="411000" required />
                        </div>

                        <!-- Libellé -->
                        <div>
                            <Label for="libelle">Libellé *</Label>
                            <Input id="libelle" v-model="nouveauCompte.libelle" placeholder="Clients" required />
                        </div>

                        <!-- Type -->
                        <div>
                            <Label for="type">Type *</Label>
                            <select id="type" v-model="nouveauCompte.type" class="w-full rounded-md border border-gray-300 px-3 py-2">
                                <option value="">Sélectionner un type</option>
                                <option v-for="(label, value) in typesComptes" :key="value" :value="value">
                                    {{ label }}
                                </option>
                            </select>
                        </div>

                        <!-- Niveau -->
                        <div>
                            <Label for="niveau">Niveau *</Label>
                            <Input id="niveau" v-model="nouveauCompte.niveau" type="number" min="1" max="10" required />
                        </div>

                        <!-- Compte parent -->
                        <div>
                            <Label for="parent_numero">Compte parent</Label>
                            <select
                                id="parent_numero"
                                v-model="nouveauCompte.parent_numero"
                                class="w-full rounded-md border border-gray-300 px-3 py-2"
                            >
                                <option value="">Aucun parent</option>
                                <option v-for="parent in comptesParents" :key="parent.numero" :value="parent.numero">
                                    {{ parent.numero }} - {{ parent.libelle }}
                                </option>
                            </select>
                        </div>

                        <!-- Options -->
                        <div class="md:col-span-2">
                            <div class="flex gap-4">
                                <div class="flex items-center gap-2">
                                    <input type="checkbox" id="collectif" v-model="nouveauCompte.collectif" />
                                    <Label for="collectif">Compte collectif</Label>
                                </div>
                                <div class="flex items-center gap-2">
                                    <input type="checkbox" id="obligatoire" v-model="nouveauCompte.obligatoire" />
                                    <Label for="obligatoire">Compte obligatoire</Label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="flex justify-end gap-2 border-t p-4">
                    <Button @click="fermerModalCompte" variant="outline"> Annuler </Button>
                    <Button @click="sauvegarderCompte" :disabled="sauvegardeCompteEnCours">
                        <Save class="mr-2 h-4 w-4" />
                        {{ sauvegardeCompteEnCours ? 'Sauvegarde...' : compteEnEdition ? 'Modifier' : 'Ajouter' }}
                    </Button>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import axiosInstance from '@/lib/axios';
import { onMounted, ref } from 'vue';

// import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Edit, Plus, RefreshCw, Save, Search, Trash2 } from 'lucide-vue-next';

// État réactif
const planComptable = ref({});
const regles = ref({
    compte_vente: '707',
    compte_tva: '4457',
    compte_banque: '521',
    compte_remise: '709',
    compte_remise_base: '709',
    compte_client_base: '411',
    compte_fournisseur_base: '401',
    compte_article_vente_base: '707',
    compte_article_achat_base: '607',
    compte_banque_base: '521',
    compte_tva_base: '4457',
});
const clients = ref([]);
const clientsOriginaux = ref([]); // Pour stocker les valeurs originales
const nouveauClient = ref({ nom: '', telephone: '', code: '' });
const sauvegarde = ref(false);
const sauvegardeCompteEnCours = ref(false);
const ancienCompteBase = ref('411'); // Pour stocker l'ancienne valeur
const anciennesValeurs = ref({
    compte_client_base: '411',
    compte_fournisseur_base: '401',
    compte_article_vente_base: '707',
    compte_article_achat_base: '607',
    compte_banque_base: '521',
    compte_tva_base: '4457',
});

// Modal de recherche
const modalOpen = ref(false);
const modalChamp = ref('');
const rechercheCompte = ref('');
const filtreType = ref('');
const comptesFiltres = ref([]);
const tousComptes = ref([]);

// Variables pour la gestion des comptes standards
const comptesStandards = ref([]);
const comptesStandardsFiltres = ref([]);
const rechercheComptesStandards = ref('');
const modalCompteOpen = ref(false);
const compteEnEdition = ref(null);
const nouveauCompte = ref({
    numero: '',
    libelle: '',
    type: '',
    niveau: 1,
    parent_numero: '',
    collectif: false,
    obligatoire: false,
});
const typesComptes = ref({});
const comptesParents = ref([]);

// Méthodes
const chargerPlanComptable = async () => {
    try {
        const response = await axiosInstance.get('/plan-comptable/actif');
        planComptable.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement du plan comptable:', error);
    }
};

const chargerRegles = async () => {
    try {
        const response = await axiosInstance.get('/comptabilite/regles');
        regles.value = { ...regles.value, ...response.data };

        // Sauvegarder les anciennes valeurs pour tous les types de comptes
        ancienCompteBase.value = regles.value.compte_client_base || '411';
        anciennesValeurs.value = {
            compte_client_base: regles.value.compte_client_base || '411',
            compte_fournisseur_base: regles.value.compte_fournisseur_base || '401',
            compte_article_vente_base: regles.value.compte_article_vente_base || '707',
            compte_article_achat_base: regles.value.compte_article_achat_base || '607',
            compte_banque_base: regles.value.compte_banque_base || '521',
            compte_tva_base: regles.value.compte_tva_base || '4457',
        };
    } catch (error) {
        console.error('Erreur lors du chargement des règles:', error);
    }
};

const sauvegarderRegles = async () => {
    try {
        sauvegarde.value = true;
        await axiosInstance.post('/comptabilite/regles', regles.value);
        // Succès
    } catch (error) {
        console.error('Erreur lors de la sauvegarde des règles:', error);
    } finally {
        sauvegarde.value = false;
    }
};

const chargerClients = async () => {
    try {
        const response = await axiosInstance.get('/clients');
        clients.value = response.data;
        // Sauvegarder une copie des données originales
        clientsOriginaux.value = response.data.map((client) => ({
            id: client.id,
            code: client.code,
        }));
    } catch (error) {
        console.error('Erreur lors du chargement des clients:', error);
    }
};

const sauvegarderCompteClient = async (client) => {
    try {
        // Éviter les appels multiples
        if (sauvegardeCompteEnCours.value) {
            return;
        }

        sauvegardeCompteEnCours.value = true;

        // Validation du format du compte
        if (!client.code || client.code.length < 3) {
            alert('Le numéro de compte doit contenir au moins 3 caractères');
            return;
        }

        // Vérifier si le compte n'est pas déjà utilisé par un autre client
        const clientExistant = clients.value.find((c) => c.id !== client.id && c.code === client.code);
        if (clientExistant) {
            alert(`Le compte ${client.code} est déjà utilisé par ${clientExistant.nom}`);
            return;
        }

        // Vérifier si le compte a réellement changé
        const clientOriginal = clientsOriginaux.value.find((c) => c.id === client.id);
        if (clientOriginal && clientOriginal.code === client.code) {
            return;
        }

        await axiosInstance.put(`/clients/${client.id}`, { code: client.code });

        // Mettre à jour les données originales
        const index = clientsOriginaux.value.findIndex((c) => c.id === client.id);
        if (index !== -1) {
            clientsOriginaux.value[index].code = client.code;
        }

        // Message de succès

        // Optionnel : afficher une notification de succès
        // Vous pouvez ajouter un système de notification ici
    } catch (error) {
        console.error('Erreur lors de la sauvegarde du compte client:', error);
        alert('Erreur lors de la sauvegarde du compte client');
    } finally {
        sauvegardeCompteEnCours.value = false;
    }
};

const ajouterClient = async () => {
    try {
        // Validation
        if (!nouveauClient.value.nom || !nouveauClient.value.telephone) {
            alert('Le nom et le téléphone sont obligatoires');
            return;
        }

        // Vérifier si le compte n'est pas déjà utilisé
        if (nouveauClient.value.code) {
            const clientExistant = clients.value.find((c) => c.code === nouveauClient.value.code);
            if (clientExistant) {
                alert(`Le compte ${nouveauClient.value.code} est déjà utilisé par ${clientExistant.nom}`);
                return;
            }
        }

        // Préparer les données du client
        const dataClient = {
            nom: nouveauClient.value.nom,
            telephone: nouveauClient.value.telephone,
            type: 'societe', // Valeur par défaut
            adresse: '', // Champ obligatoire
            code: nouveauClient.value.code || undefined, // Si vide, sera généré automatiquement
        };

        await axiosInstance.post('/clients', dataClient);

        // Réinitialiser le formulaire
        reinitialiserNouveauClient();

        // Recharger la liste des clients
        await chargerClients();
    } catch (error) {
        console.error("Erreur lors de l'ajout du client:", error);
        alert("Erreur lors de l'ajout du client");
    }
};

const reinitialiserNouveauClient = () => {
    nouveauClient.value = { nom: '', telephone: '', code: '' };
};

const rechercherCompte = (champ) => {
    modalOpen.value = true;
    modalChamp.value = champ;
    chargerComptes();
};

const chargerComptes = async () => {
    try {
        const response = await axiosInstance.get('/plan-comptable/comptes');
        tousComptes.value = response.data;
        comptesFiltres.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des comptes:', error);
    }
};

const filtrerComptes = () => {
    let filtres = tousComptes.value;

    if (rechercheCompte.value) {
        filtres = filtres.filter(
            (compte) => compte.numero.includes(rechercheCompte.value) || compte.libelle.toLowerCase().includes(rechercheCompte.value.toLowerCase()),
        );
    }

    if (filtreType.value) {
        filtres = filtres.filter((compte) => compte.type === filtreType.value);
    }

    comptesFiltres.value = filtres;
};

const selectionnerCompte = (compte) => {
    regles.value[modalChamp.value] = compte.numero;
    modalOpen.value = false;
};

const genererCompteClient = async () => {
    try {
        // Éviter les appels multiples si déjà en cours
        if (genererCompteClient.enCours) {
            return;
        }

        genererCompteClient.enCours = true;

        const response = await axiosInstance.post('/comptabilite/generer-compte-client', {
            nom: nouveauClient.value.nom || 'Client',
        });

        if (response.data.code) {
            nouveauClient.value.code = response.data.code;
        }
    } catch (error) {
        console.error('Erreur lors de la génération du compte client:', error);
        alert('Erreur lors de la génération du compte client');
    } finally {
        genererCompteClient.enCours = false;
    }
};

// Initialisation
onMounted(() => {
    chargerPlanComptable();
    chargerRegles();
    chargerClients();
    chargerComptesStandards();
    chargerTypesComptes();
    chargerComptesParents();
    // Supprimé l'appel automatique de genererCompteClient()
});

// Générer automatiquement le numéro de compte quand le nom change
const onNomChange = () => {
    // Supprimé l'appel automatique pour éviter les appels multiples
    // L'utilisateur peut cliquer sur le bouton de génération manuellement
};

// Détecter le changement du compte de base
const onCompteBaseChange = () => {};

// Mettre à jour tous les comptes clients avec la nouvelle structure
const mettreAJourComptesClients = async () => {
    try {
        const nouveauCompteBase = regles.value.compte_client_base;
        const ancienCompteBaseStr = ancienCompteBase.value;

        if (!nouveauCompteBase || nouveauCompteBase === ancienCompteBaseStr) {
            alert('Aucun changement détecté dans le compte de base');
            return;
        }

        // Confirmer l'action
        const confirmation = confirm(
            `Voulez-vous mettre à jour tous les comptes clients de "${ancienCompteBaseStr}" vers "${nouveauCompteBase}" ?\n\n` +
                `Cette action modifiera ${clients.value.filter((c) => c.code && c.code.startsWith(ancienCompteBaseStr)).length} comptes clients.`,
        );

        if (!confirmation) return;

        // Mettre à jour chaque client
        let compteur = 0;
        for (const client of clients.value) {
            if (client.code && client.code.startsWith(ancienCompteBaseStr)) {
                // Remplacer le préfixe
                const suffixe = client.code.substring(ancienCompteBaseStr.length);
                const nouveauCode = nouveauCompteBase + suffixe;

                // Mettre à jour le client
                await axiosInstance.put(`/clients/${client.id}`, { code: nouveauCode });
                client.code = nouveauCode;
                compteur++;
            }
        }

        // Mettre à jour les données originales
        await chargerClients();

        // Mettre à jour l'ancienne valeur
        ancienCompteBase.value = nouveauCompteBase;

        alert(`✅ ${compteur} comptes clients mis à jour avec succès !`);
    } catch (error) {
        console.error('Erreur lors de la mise à jour des comptes clients:', error);
        alert('Erreur lors de la mise à jour des comptes clients');
    }
};

// Mettre à jour tous les types de comptes avec les nouvelles structures
const mettreAJourTousComptes = async () => {
    try {
        // Vérifier s'il y a des changements en comparant avec les valeurs actuelles
        const changements = [];

        // Vérifier les changements pour chaque type de compte
        const typesComptes = [
            { nom: 'Clients', base: 'compte_client_base', ancien: anciennesValeurs.value.compte_client_base },
            { nom: 'Fournisseurs', base: 'compte_fournisseur_base', ancien: anciennesValeurs.value.compte_fournisseur_base },
            { nom: 'Articles Ventes', base: 'compte_article_vente_base', ancien: anciennesValeurs.value.compte_article_vente_base },
            { nom: 'Articles Achats', base: 'compte_article_achat_base', ancien: anciennesValeurs.value.compte_article_achat_base },
            { nom: 'Banques', base: 'compte_banque_base', ancien: anciennesValeurs.value.compte_banque_base },
            { nom: 'TVA', base: 'compte_tva_base', ancien: anciennesValeurs.value.compte_tva_base },
        ];

        for (const type of typesComptes) {
            const nouveau = regles.value[type.base];
            if (nouveau && nouveau !== type.ancien) {
                changements.push({
                    nom: type.nom,
                    ancien: type.ancien,
                    nouveau: nouveau,
                });
            }
        }

        if (changements.length === 0) {
            alert('Aucun changement détecté dans les structures de base');
            return;
        }

        // Afficher le résumé des changements
        const message = changements.map((c) => `${c.nom}: ${c.ancien} → ${c.nouveau}`).join('\n');

        const confirmation = confirm(
            `Voulez-vous mettre à jour les structures de base suivantes ?\n\n${message}\n\n` +
                `Cette action modifiera tous les comptes correspondants.`,
        );

        if (!confirmation) return;

        // Appeler l'API pour mettre à jour tous les comptes
        const response = await axiosInstance.post('/comptabilite/mettre-a-jour-tous-comptes', {
            regles: regles.value,
        });

        if (response.data.success) {
            alert(`✅ ${response.data.message}`);

            // Mettre à jour les valeurs de référence
            ancienCompteBase.value = regles.value.compte_client_base;
            anciennesValeurs.value = {
                compte_client_base: regles.value.compte_client_base,
                compte_fournisseur_base: regles.value.compte_fournisseur_base,
                compte_article_vente_base: regles.value.compte_article_vente_base,
                compte_article_achat_base: regles.value.compte_article_achat_base,
                compte_banque_base: regles.value.compte_banque_base,
                compte_tva_base: regles.value.compte_tva_base,
            };

            // Recharger les données
            await chargerClients();
        } else {
            alert('Erreur lors de la mise à jour des comptes');
        }
    } catch (error) {
        console.error('Erreur lors de la mise à jour de tous les comptes:', error);
        alert('Erreur lors de la mise à jour des comptes');
    }
};

// Méthodes pour la gestion des comptes standards
const filtrerComptesStandards = () => {
    if (!rechercheComptesStandards.value.trim()) {
        comptesStandardsFiltres.value = comptesStandards.value;
        return;
    }

    const terme = rechercheComptesStandards.value.toLowerCase().trim();
    comptesStandardsFiltres.value = comptesStandards.value.filter(
        (compte) => compte.numero.toLowerCase().includes(terme) || compte.libelle.toLowerCase().includes(terme),
    );
};

const chargerComptesStandards = async () => {
    try {
        const response = await axiosInstance.get('/comptes-standards');
        comptesStandards.value = response.data;
        comptesStandardsFiltres.value = response.data; // Initialiser la liste filtrée
    } catch (error) {
        console.error('Erreur lors du chargement des comptes standards:', error);
    }
};

const chargerTypesComptes = async () => {
    try {
        const response = await axiosInstance.get('/comptes-standards/types');
        typesComptes.value = response.data.types;
    } catch (error) {
        console.error('Erreur lors du chargement des types de comptes:', error);
    }
};

const chargerComptesParents = async () => {
    try {
        const response = await axiosInstance.get('/comptes-standards/parents');
        comptesParents.value = response.data;
    } catch (error) {
        console.error('Erreur lors du chargement des comptes parents:', error);
    }
};

const ouvrirModalCompte = () => {
    compteEnEdition.value = null;
    nouveauCompte.value = {
        numero: '',
        libelle: '',
        type: '',
        niveau: 1,
        parent_numero: '',
        collectif: false,
        obligatoire: false,
    };
    modalCompteOpen.value = true;
};

const editerCompte = (compte) => {
    compteEnEdition.value = compte;
    nouveauCompte.value = {
        numero: compte.numero,
        libelle: compte.libelle,
        type: compte.type,
        niveau: compte.niveau,
        parent_numero: compte.parent_numero || '',
        collectif: compte.collectif,
        obligatoire: compte.obligatoire,
    };
    modalCompteOpen.value = true;
};

const fermerModalCompte = () => {
    modalCompteOpen.value = false;
    compteEnEdition.value = null;
    nouveauCompte.value = {
        numero: '',
        libelle: '',
        type: '',
        niveau: 1,
        parent_numero: '',
        collectif: false,
        obligatoire: false,
    };
};

const sauvegarderCompte = async () => {
    try {
        // Validation
        if (!nouveauCompte.value.numero || !nouveauCompte.value.libelle || !nouveauCompte.value.type) {
            alert('Veuillez remplir tous les champs obligatoires');
            return;
        }

        sauvegardeCompteEnCours.value = true;

        if (compteEnEdition.value) {
            // Modification
            await axiosInstance.put(`/comptes-standards/${compteEnEdition.value.id}`, nouveauCompte.value);
            alert('Compte modifié avec succès');
        } else {
            // Ajout
            await axiosInstance.post('/comptes-standards', nouveauCompte.value);
            alert('Compte ajouté avec succès');
        }

        // Recharger les données
        await chargerComptesStandards();
        await chargerComptesParents();

        // Réappliquer le filtre si nécessaire
        filtrerComptesStandards();

        fermerModalCompte();
    } catch (error) {
        console.error('Erreur lors de la sauvegarde du compte:', error);
        if (error.response?.data?.error) {
            alert('Erreur: ' + error.response.data.error);
        } else {
            alert('Erreur lors de la sauvegarde du compte');
        }
    } finally {
        sauvegardeCompteEnCours.value = false;
    }
};

const supprimerCompte = async (compte) => {
    try {
        // Confirmation
        const confirmation = confirm(
            `Voulez-vous vraiment supprimer le compte "${compte.numero} - ${compte.libelle}" ?\n\n` + 'Cette action est irréversible.',
        );

        if (!confirmation) return;

        await axiosInstance.delete(`/comptes-standards/${compte.id}`);

        alert('Compte supprimé avec succès');

        // Recharger les données
        await chargerComptesStandards();
        await chargerComptesParents();
    } catch (error) {
        console.error('Erreur lors de la suppression du compte:', error);
        if (error.response?.data?.error) {
            alert('Erreur: ' + error.response.data.error);
        } else {
            alert('Erreur lors de la suppression du compte');
        }
    }
};
</script>
