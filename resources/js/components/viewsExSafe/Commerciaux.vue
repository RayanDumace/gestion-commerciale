<template>
    <div class="p-6 bg-gradient-to-br from-purple-50 to-blue-50 min-h-screen">
        <!-- En-tête avec titre et actions -->
        <div class="mb-8">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-gray-800 mb-2">👨‍💼 Gestion des Commerciaux</h1>
                    <p class="text-gray-600">Gérez votre équipe commerciale et leurs performances</p>
                </div>

                <div class="flex items-center gap-4">
                    <!-- Boutons d'export -->
                    <div class="flex gap-2">
                        <button @click="exporter('pdf')"
                            class="flex items-center gap-2 px-4 py-2 bg-red-500 hover:bg-red-600 text-white rounded-lg shadow-md transition-all duration-200">
                            <span>📄</span> PDF
                        </button>
                        <button @click="exporter('csv')"
                            class="flex items-center gap-2 px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded-lg shadow-md transition-all duration-200">
                            <span>📊</span> CSV
                        </button>
                        <button @click="exporter('txt')"
                            class="flex items-center gap-2 px-4 py-2 bg-gray-700 hover:bg-gray-800 text-white rounded-lg shadow-md transition-all duration-200">
                            <span>📝</span> TXT
                        </button>
                    </div>

                    <!-- Nouveaux boutons pour les fonctionnalités avancées -->
                    <div class="flex gap-2">
                        <button @click="ouvrirRapportCommissions"
                            class="flex items-center gap-2 px-4 py-2 bg-purple-500 hover:bg-purple-600 text-white rounded-lg shadow-md transition-all duration-200">
                            <span>💰</span> Commissions
                        </button>
                        <button @click="ouvrirClassementPerformance"
                            class="flex items-center gap-2 px-4 py-2 bg-orange-500 hover:bg-orange-600 text-white rounded-lg shadow-md transition-all duration-200">
                            <span>🏆</span> Classement
                        </button>
                        <button @click="ouvrirStatistiquesAvancees"
                            class="flex items-center gap-2 px-4 py-2 bg-indigo-500 hover:bg-indigo-600 text-white rounded-lg shadow-md transition-all duration-200">
                            <span>📈</span> Statistiques
                        </button>
                    </div>

                    <!-- Bouton nouveau commercial -->
                    <button @click="ouvrirFormulaire('add')"
                        class="flex items-center gap-2 px-6 py-3 bg-green-500 hover:bg-green-600 text-white rounded-lg shadow-lg transition-all duration-200 font-semibold">
                        <span>➕</span> Nouveau Commercial
                    </button>
                </div>
            </div>

            <!-- Statistiques rapides -->
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-6">
                <div class="bg-white p-4 rounded-xl shadow-md border border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Total Commerciaux</p>
                            <p class="text-2xl font-bold text-purple-600">{{ commerciaux.length }}</p>
                        </div>
                        <span class="text-3xl">👥</span>
                    </div>
                </div>
                <div class="bg-white p-4 rounded-xl shadow-md border border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Actifs</p>
                            <p class="text-2xl font-bold text-green-600">{{commerciaux.filter(c => c.statut ===
                                'actif').length}}</p>
                        </div>
                        <span class="text-3xl">✅</span>
                    </div>
                </div>
                <div class="bg-white p-4 rounded-xl shadow-md border border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">En congé</p>
                            <p class="text-2xl font-bold text-orange-600">{{commerciaux.filter(c => c.statut ===
                                'en_conge').length}}</p>
                        </div>
                        <span class="text-3xl">🏖️</span>
                    </div>
                </div>
                <div class="bg-white p-4 rounded-xl shadow-md border border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">CA Total</p>
                            <p class="text-2xl font-bold text-blue-600">{{ formatMontant(totalCA) }}</p>
                        </div>
                        <span class="text-3xl">💰</span>
                    </div>
                </div>
                <div class="bg-white p-4 rounded-xl shadow-md border border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600">Réalisation</p>
                            <p class="text-2xl font-bold text-indigo-600">{{ realisationGlobale }}%</p>
                        </div>
                        <span class="text-3xl">📈</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tableau des commerciaux -->
        <div class="bg-white rounded-xl shadow-lg border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gradient-to-r from-purple-600 to-blue-600 text-white">
                        <tr>
                            <th class="px-6 py-4 text-left font-semibold">Code</th>
                            <th class="px-6 py-4 text-left font-semibold">Nom Complet</th>
                            <th class="px-6 py-4 text-left font-semibold">Statut</th>
                            <th class="px-6 py-4 text-left font-semibold">Poste</th>
                            <th class="px-6 py-4 text-left font-semibold">Zone</th>
                            <th class="px-6 py-4 text-left font-semibold">Performance</th>
                            <th class="px-6 py-4 text-center font-semibold">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <tr v-for="commercial in commerciaux" :key="commercial.id"
                            class="hover:bg-purple-50 transition-colors duration-200">
                            <td class="px-6 py-4">
                                <span class="font-mono text-purple-600 font-bold text-lg">{{ commercial.code }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <div>
                                    <div class="font-semibold text-gray-800">{{ commercial.nom_complet }}</div>
                                    <div v-if="commercial.email" class="text-sm text-gray-500">{{ commercial.email }}
                                    </div>
                                    <div v-if="commercial.telephone" class="text-sm text-gray-500">📞 {{
                                        commercial.telephone }}</div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span :class="getStatutBadgeClass(commercial.statut)"
                                    class="px-3 py-1 rounded-full text-xs font-medium">
                                    {{ commercial.statut_label }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-600">
                                    <div>{{ commercial.poste || 'Non défini' }}</div>
                                    <div v-if="commercial.departement" class="text-xs text-gray-500">{{
                                        commercial.departement }}</div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="text-sm text-gray-600">
                                    {{ commercial.zone_geographique || 'Non définie' }}
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="space-y-1">
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-medium">CA: {{
                                            formatMontant(commercial.chiffre_affaires_actuel) }}</span>
                                        <span class="text-xs text-gray-500">/ {{
                                            formatMontant(commercial.objectif_mensuel) }}</span>
                                    </div>
                                    <div class="w-full bg-gray-200 rounded-full h-2">
                                        <div class="bg-green-500 h-2 rounded-full"
                                            :style="{ width: Math.min(commercial.realisation_mensuelle || 0, 100) + '%' }">
                                        </div>
                                    </div>
                                    <div class="text-xs text-gray-600">{{ (commercial.realisation_mensuelle ||
                                        0).toFixed(1)
                                    }}%</div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center justify-center gap-2">
                                    <button @click="ouvrirModalMotDePasse(commercial)"
                                        class="flex items-center gap-1 px-3 py-1 bg-yellow-500 hover:bg-yellow-600 text-white rounded-lg text-sm transition-colors duration-200"
                                        title="Réinitialiser le mot de passe">
                                        <span>🔑</span> Mot de passe
                                    </button>
                                    <button @click="ouvrirFormulaire('edition', commercial)"
                                        class="flex items-center gap-1 px-3 py-1 bg-blue-500 hover:bg-blue-600 text-white rounded-lg text-sm transition-colors duration-200">
                                        <span>✏️</span> Modifier
                                    </button>
                                    <button @click="voirRapportPerformance(commercial)"
                                        class="flex items-center gap-1 px-3 py-1 bg-purple-500 hover:bg-purple-600 text-white rounded-lg text-sm transition-colors duration-200">
                                        <span>📊</span> Performance
                                    </button>
                                    <button @click="calculerCommissions(commercial)"
                                        class="flex items-center gap-1 px-3 py-1 bg-green-500 hover:bg-green-600 text-white rounded-lg text-sm transition-colors duration-200">
                                        <span>💰</span> Commissions
                                    </button>
                                    <button @click="toggleStatut(commercial)"
                                        class="flex items-center gap-1 px-3 py-1 bg-orange-500 hover:bg-orange-600 text-white rounded-lg text-sm transition-colors duration-200">
                                        <span>{{ commercial.statut === 'actif' ? '⏸️' : '▶️' }}</span> {{
                                            commercial.statut === 'actif' ? 'Désactiver' : 'Activer' }}
                                    </button>
                                    <button @click="supprimerCommercial(commercial.id)"
                                        class="flex items-center gap-1 px-3 py-1 bg-red-500 hover:bg-red-600 text-white rounded-lg text-sm transition-colors duration-200">
                                        <span>🗑️</span> Supprimer
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal du formulaire -->
        <div v-if="showModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-6xl w-full max-h-[90vh] overflow-y-auto">
                <!-- En-tête du modal -->
                <div class="sticky top-0 bg-gradient-to-r from-purple-600 to-blue-600 text-white p-6 rounded-t-2xl">
                    <div class="flex justify-between items-center">
                        <h2 class="text-2xl font-bold flex items-center gap-3">
                            <span v-if="formMode === 'add'">🆕 Nouveau commercial</span>
                            <span v-else>✏️ Modifier commercial</span>
                        </h2>
                        <button @click="fermerModal" class="text-white hover:text-gray-200 text-2xl">
                            ✕
                        </button>
                    </div>
                </div>

                <!-- Contenu du formulaire -->
                <div class="p-6">
                    <!-- Indicateur des champs obligatoires -->
                    <div class="mb-6 p-4 bg-yellow-50 border border-yellow-200 rounded-xl">
                        <div class="flex items-center gap-2 mb-2">
                            <span class="text-yellow-600 font-bold">⚠️</span>
                            <span class="text-yellow-800 font-medium">Champs obligatoires</span>
                        </div>
                        <p class="text-sm text-yellow-700">
                            Les champs marqués d'un <span class="text-red-500 font-bold">*</span> sont obligatoires.
                        </p>
                    </div>

                    <!-- Affichage du code généré -->
                    <div v-if="formMode === 'add' && form.code"
                        class="mb-6 p-4 bg-purple-50 border border-purple-200 rounded-xl">
                        <div class="flex items-center gap-3">
                            <span class="text-purple-600 font-bold">📊</span>
                            <div>
                                <div class="text-sm text-purple-600 font-medium">Code Commercial Attribué</div>
                                <div class="text-lg font-mono text-purple-800 font-bold">{{ form.code }}</div>
                            </div>
                        </div>
                    </div>

                    <form @submit.prevent="enregistrer" class="space-y-6">
                        <!-- Section Informations Principales -->
                        <div class="bg-white border border-gray-200 rounded-xl p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">👤 Informations Principales</h3>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">
                                        Code <span class="text-red-500 font-bold">*</span>
                                    </label>
                                    <input v-model="form.code" type="text" required readonly
                                        class="w-full px-4 py-2 border border-purple-300 rounded-xl shadow-sm bg-purple-50 text-purple-800 cursor-not-allowed font-mono text-lg"
                                        :placeholder="formMode === 'add' ? 'Généré automatiquement' : 'Code du commercial'" />
                                    <p class="text-xs text-gray-500 mt-1">Code unique généré automatiquement</p>
                                </div>
                                <div v-if="formMode === 'edition' && form.code">
                                    <label class="block mb-2 text-purple-700 font-medium">Statut</label>
                                    <div
                                        class="w-full px-4 py-2 border border-green-300 rounded-xl shadow-sm bg-green-50 text-green-700 font-medium">
                                        ✅ Code commercial actif
                                    </div>
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">
                                        Nom <span class="text-red-500 font-bold">*</span>
                                    </label>
                                    <input v-model="form.nom" type="text" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Nom de famille" />
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Prénom</label>
                                    <input v-model="form.prenom" type="text"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Prénom" />
                                </div>
                            </div>
                        </div>

                        <!-- Section Informations de Contact -->
                        <div class="bg-white border border-gray-200 rounded-xl p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">📞 Informations de Contact</h3>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">
                                        Email <span class="text-red-500 font-bold">*</span>
                                    </label>
                                    <input v-model="form.email" type="email" required
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="email@exemple.com" />
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Téléphone fixe</label>
                                    <input v-model="form.telephone" type="tel"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Numéro de téléphone" />
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Téléphone portable</label>
                                    <input v-model="form.telephone_portable" type="tel"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Numéro portable" />
                                </div>
                            </div>
                        </div>

                        <!-- Section Informations Professionnelles -->
                        <div class="bg-white border border-gray-200 rounded-xl p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">💼 Informations Professionnelles</h3>
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Matricule</label>
                                    <input v-model="form.matricule" type="text"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Numéro matricule" />
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Date d'embauche</label>
                                    <input v-model="form.date_embauche" type="date"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200" />
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Statut</label>
                                    <select v-model="form.statut"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200">
                                        <option value="actif">Actif</option>
                                        <option value="inactif">Inactif</option>
                                        <option value="en_conge">En congé</option>
                                        <option value="licencie">Licencié</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Poste</label>
                                    <input v-model="form.poste" type="text"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Poste occupé" />
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Département</label>
                                    <input v-model="form.departement" type="text"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Département" />
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Superviseur</label>
                                    <input v-model="form.superviseur" type="text"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Nom du superviseur" />
                                </div>
                            </div>
                        </div>

                        <!-- Section Informations Géographiques -->
                        <div class="bg-white border border-gray-200 rounded-xl p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">📍 Informations Géographiques</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Adresse</label>
                                    <textarea v-model="form.adresse" rows="3"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Adresse complète"></textarea>
                                </div>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block mb-2 text-gray-700 font-medium">Ville</label>
                                        <input v-model="form.ville" type="text"
                                            class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                            placeholder="Ville" />
                                    </div>
                                    <div>
                                        <label class="block mb-2 text-gray-700 font-medium">Pays</label>
                                        <input v-model="form.pays" type="text"
                                            class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                            placeholder="Pays" />
                                    </div>
                                    <div>
                                        <label class="block mb-2 text-gray-700 font-medium">Zone géographique</label>
                                        <input v-model="form.zone_geographique" type="text"
                                            class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                            placeholder="Zone de travail" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section Informations Commerciales -->
                        <div class="bg-gradient-to-r from-green-50 to-blue-50 border border-green-200 rounded-xl p-6">
                            <h3 class="text-lg font-semibold text-green-800 mb-4">💰 Informations Commerciales</h3>
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                                <div>
                                    <label class="block mb-2 text-green-700 font-medium">Commission de base (%)</label>
                                    <input v-model="form.commission_base" type="number" step="0.01" min="0" max="100"
                                        class="w-full px-4 py-2 border border-green-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200"
                                        placeholder="0.00" />
                                </div>
                                <div>
                                    <label class="block mb-2 text-green-700 font-medium">Commission supplémentaire
                                        (%)</label>
                                    <input v-model="form.commission_supplementaire" type="number" step="0.01" min="0"
                                        max="100"
                                        class="w-full px-4 py-2 border border-green-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200"
                                        placeholder="0.00" />
                                </div>
                                <div>
                                    <label class="block mb-2 text-green-700 font-medium">Objectif mensuel (FCFA)</label>
                                    <input v-model="form.objectif_mensuel" type="number" step="0.01" min="0"
                                        class="w-full px-4 py-2 border border-green-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200"
                                        placeholder="0.00" />
                                </div>
                                <div>
                                    <label class="block mb-2 text-green-700 font-medium">Objectif annuel (FCFA)</label>
                                    <input v-model="form.objectif_annuel" type="number" step="0.01" min="0"
                                        class="w-full px-4 py-2 border border-green-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200"
                                        placeholder="0.00" />
                                </div>
                                <div v-if="formMode === 'edition'">
                                    <label class="block mb-2 text-green-700 font-medium">Chiffre d'affaires actuel
                                        (FCFA)</label>
                                    <input v-model="form.chiffre_affaires_actuel" type="number" step="0.01" min="0"
                                        class="w-full px-4 py-2 border border-green-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-green-400 focus:border-green-400 transition-all duration-200"
                                        placeholder="0.00" />
                                </div>
                            </div>
                        </div>

                        <!-- Section Informations Bancaires -->
                        <div class="bg-white border border-gray-200 rounded-xl p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">🏦 Informations Bancaires</h3>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Banque</label>
                                    <input v-model="form.banque" type="text"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Nom de la banque" />
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Numéro de compte</label>
                                    <input v-model="form.numero_compte" type="text"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Numéro de compte" />
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Code banque</label>
                                    <input v-model="form.code_banque" type="text"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Code banque" />
                                </div>
                            </div>
                        </div>

                        <!-- Section Informations Administratives -->
                        <div class="bg-white border border-gray-200 rounded-xl p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">📋 Informations Administratives</h3>
                            <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Numéro CNI</label>
                                    <input v-model="form.numero_cni" type="text"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Numéro CNI" />
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Date de naissance</label>
                                    <input v-model="form.date_naissance" type="date"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200" />
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Lieu de naissance</label>
                                    <input v-model="form.lieu_naissance" type="text"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Lieu de naissance" />
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Sexe</label>
                                    <select v-model="form.sexe"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200">
                                        <option value="">Sélectionner</option>
                                        <option value="M">Masculin</option>
                                        <option value="F">Féminin</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Section Informations Supplémentaires -->
                        <div class="bg-white border border-gray-200 rounded-xl p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">📝 Informations Supplémentaires</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Notes</label>
                                    <textarea v-model="form.notes" rows="3"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Notes et observations..."></textarea>
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Compétences</label>
                                    <textarea v-model="form.competences" rows="3"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Compétences et spécialités..."></textarea>
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Langues parlées</label>
                                    <input v-model="form.langues_parlees" type="text"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Ex: Français, Anglais, Allemand" />
                                </div>
                                <div class="space-y-4">
                                    <div class="flex items-center gap-3">
                                        <input v-model="form.vehicule_personnel" type="checkbox" id="vehicule"
                                            class="w-4 h-4 text-purple-600 border-gray-300 rounded focus:ring-purple-500" />
                                        <label for="vehicule" class="text-gray-700 font-medium">Véhicule
                                            personnel</label>
                                    </div>
                                    <div v-if="form.vehicule_personnel">
                                        <label class="block mb-2 text-gray-700 font-medium">Permis de conduire</label>
                                        <input v-model="form.permis_conduire" type="text"
                                            class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                            placeholder="Type de permis" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Section Contact d'urgence -->
                        <div class="bg-white border border-gray-200 rounded-xl p-6">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">🚨 Contact d'urgence</h3>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Nom du contact</label>
                                    <input v-model="form.contact_urgence_nom" type="text"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Nom du contact d'urgence" />
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Téléphone</label>
                                    <input v-model="form.contact_urgence_telephone" type="tel"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Téléphone d'urgence" />
                                </div>
                                <div>
                                    <label class="block mb-2 text-gray-700 font-medium">Relation</label>
                                    <input v-model="form.contact_urgence_relation" type="text"
                                        class="w-full px-4 py-2 border border-gray-300 rounded-xl shadow-sm focus:outline-none focus:ring-2 focus:ring-purple-400 focus:border-purple-400 transition-all duration-200"
                                        placeholder="Ex: Époux, Parent, Ami" />
                                </div>
                            </div>
                        </div>

                        <!-- Boutons d'action -->
                        <div class="flex justify-end gap-4 pt-6 border-t border-gray-200">
                            <button type="button" @click="fermerModal"
                                class="px-6 py-3 rounded-xl bg-gray-200 hover:bg-gray-300 text-gray-700 transition-all duration-200 font-medium">
                                Annuler
                            </button>
                            <button type="submit"
                                class="px-8 py-3 rounded-xl bg-purple-600 hover:bg-purple-700 text-white font-semibold shadow-lg transition-all duration-200">
                                {{ formMode === 'add' ? 'Enregistrer' : 'Mettre à jour' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Modal pour le rapport de performance -->
        <div v-if="showPerformanceModal"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
                <div class="sticky top-0 bg-gradient-to-r from-purple-600 to-blue-600 text-white p-6 rounded-t-2xl">
                    <div class="flex justify-between items-center">
                        <h2 class="text-2xl font-bold">📊 Rapport de Performance</h2>
                        <button @click="fermerPerformanceModal"
                            class="text-white hover:text-gray-200 text-2xl">✕</button>
                    </div>
                </div>
                <div class="p-6" v-if="performanceData">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                        <div class="bg-blue-50 p-4 rounded-xl border border-blue-200">
                            <h3 class="font-semibold text-blue-800 mb-2">Ventes</h3>
                            <p class="text-2xl font-bold text-blue-600">{{ performanceData.statistiques.total_ventes }}
                            </p>
                        </div>
                        <div class="bg-green-50 p-4 rounded-xl border border-green-200">
                            <h3 class="font-semibold text-green-800 mb-2">CA Total</h3>
                            <p class="text-2xl font-bold text-green-600">{{
                                formatMontant(performanceData.statistiques.total_ca) }}</p>
                        </div>
                        <div class="bg-purple-50 p-4 rounded-xl border border-purple-200">
                            <h3 class="font-semibold text-purple-800 mb-2">Réalisation</h3>
                            <p class="text-2xl font-bold text-purple-600">{{
                                performanceData.statistiques.realisation_objectif }}%</p>
                        </div>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-xl">
                        <h3 class="font-semibold text-gray-800 mb-4">Commissions</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <p class="text-sm text-gray-600">Commission Base</p>
                                <p class="text-lg font-bold text-blue-600">{{
                                    formatMontant(performanceData.commissions.base) }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Commission Supplémentaire</p>
                                <p class="text-lg font-bold text-green-600">{{
                                    formatMontant(performanceData.commissions.supplementaire) }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Commission Totale</p>
                                <p class="text-lg font-bold text-purple-600">{{
                                    formatMontant(performanceData.commissions.totale) }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal pour les commissions -->
        <div v-if="showCommissionsModal"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4">
            <div class="bg-white rounded-2xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-y-auto">
                <div class="sticky top-0 bg-gradient-to-r from-green-600 to-blue-600 text-white p-6 rounded-t-2xl">
                    <div class="flex justify-between items-center">
                        <h2 class="text-2xl font-bold">💰 Calcul des Commissions</h2>
                        <button @click="fermerCommissionsModal"
                            class="text-white hover:text-gray-200 text-2xl">✕</button>
                    </div>
                </div>
                <div class="p-6" v-if="commissionsData">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div class="bg-green-50 p-4 rounded-xl border border-green-200">
                            <h3 class="font-semibold text-green-800 mb-2">Période</h3>
                            <p class="text-lg font-bold text-green-600">{{ commissionsData.periode.debut }} - {{
                                commissionsData.periode.fin }}</p>
                        </div>
                        <div class="bg-blue-50 p-4 rounded-xl border border-blue-200">
                            <h3 class="font-semibold text-blue-800 mb-2">CA Total</h3>
                            <p class="text-lg font-bold text-blue-600">{{
                                formatMontant(commissionsData.commissions.ca_total) }}</p>
                        </div>
                    </div>
                    <div class="bg-gray-50 p-4 rounded-xl">
                        <h3 class="font-semibold text-gray-800 mb-4">Détail des Commissions</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <p class="text-sm text-gray-600">Commission Base ({{
                                    commissionsData.commissions.taux_base }}%)</p>
                                <p class="text-lg font-bold text-blue-600">{{
                                    formatMontant(commissionsData.commissions.commission_base) }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Commission Supplémentaire ({{
                                    commissionsData.commissions.taux_supplementaire }}%)</p>
                                <p class="text-lg font-bold text-green-600">{{
                                    formatMontant(commissionsData.commissions.commission_supplementaire) }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Commission Totale</p>
                                <p class="text-lg font-bold text-purple-600">{{
                                    formatMontant(commissionsData.commissions.commission_totale) }}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal de réinitialisation de mot de passe -->
        <PasswordResetModal
            :show="showPasswordModal"
            :user="currentUserForPassword"
            user-type="commercial"
            @close="showPasswordModal = false"
            @success="handlePasswordSuccess"
        />
    </div>
</template>

<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import axiosInstance from '@/lib/axios'
import PasswordResetModal from '../shared/PasswordResetModal.vue'
import { getDownloadUrl } from '@/utils/url';

const commerciaux = ref([])
const showModal = ref(false)
const selectedCommercial = ref(null)
const formMode = ref('add')

// Nouvelles variables pour les modals
const showPerformanceModal = ref(false)
const showCommissionsModal = ref(false)
const performanceData = ref(null)
const commissionsData = ref(null)

// Variables pour la gestion des mots de passe
const showPasswordModal = ref(false)
const currentUserForPassword = ref(null)

// Formulaire
const form = ref({
    code: '',
    nom: '',
    prenom: '',
    email: '',
    telephone: '',
    telephone_portable: '',
    matricule: '',
    date_embauche: '',
    statut: 'actif',
    poste: '',
    departement: '',
    superviseur: '',
    adresse: '',
    ville: '',
    pays: 'Cameroun',
    zone_geographique: '',
    commission_base: 0,
    commission_supplementaire: 0,
    objectif_mensuel: 0,
    objectif_annuel: 0,
    chiffre_affaires_actuel: 0,
    banque: '',
    numero_compte: '',
    code_banque: '',
    numero_cni: '',
    date_naissance: '',
    lieu_naissance: '',
    sexe: '',
    notes: '',
    competences: '',
    langues_parlees: '',
    vehicule_personnel: false,
    permis_conduire: '',
    contact_urgence_nom: '',
    contact_urgence_telephone: '',
    contact_urgence_relation: ''
})

// Computed properties
const totalCA = computed(() => {
    return commerciaux.value.reduce((total, c) => total + (parseFloat(c.chiffre_affaires_actuel) || 0), 0)
})

const realisationGlobale = computed(() => {
    const totalObjectif = commerciaux.value.reduce((total, c) => total + (parseFloat(c.objectif_mensuel) || 0), 0)
    return totalObjectif > 0 ? Math.round((totalCA.value / totalObjectif) * 100) : 0
})

// Fonctions utilitaires
const formatMontant = (montant) => {
    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XAF',
        minimumFractionDigits: 0
    }).format(montant || 0)
}

const getStatutBadgeClass = (statut) => {
    const classes = {
        'actif': 'bg-green-100 text-green-800',
        'inactif': 'bg-gray-100 text-gray-800',
        'en_conge': 'bg-orange-100 text-orange-800',
        'licencie': 'bg-red-100 text-red-800'
    }
    return classes[statut] || 'bg-gray-100 text-gray-800'
}

// Chargement des commerciaux
const chargerCommerciaux = async () => {
    try {
        const response = await axiosInstance.get('/commerciaux')
        // Gérer à la fois les réponses paginées et les tableaux simples
        if (response.data && Array.isArray(response.data)) {
            commerciaux.value = response.data;
        } else if (response.data && response.data.data && Array.isArray(response.data.data)) {
            // Si c'est une réponse paginée
            commerciaux.value = response.data.data;
        } else {
            commerciaux.value = [];
        }
        console.log('Commerciaux chargés:', commerciaux.value.length);
    } catch (error) {
        console.error('Erreur lors du chargement des commerciaux:', error);
        commerciaux.value = []; // S'assurer que commerciaux.value reste un tableau
    }
}

// Ouverture du formulaire
const ouvrirFormulaire = (mode, commercial = null) => {
    formMode.value = mode
    selectedCommercial.value = commercial

    if (mode === 'edition' && commercial) {
        form.value = { ...commercial }
    } else {
        // Réinitialiser le formulaire pour un nouvel ajout
        form.value = {
            code: '',
            nom: '',
            prenom: '',
            email: '',
            telephone: '',
            telephone_portable: '',
            matricule: '',
            date_embauche: '',
            statut: 'actif',
            poste: '',
            departement: '',
            superviseur: '',
            adresse: '',
            ville: '',
            pays: 'Cameroun',
            zone_geographique: '',
            commission_base: 0,
            commission_supplementaire: 0,
            objectif_mensuel: 0,
            objectif_annuel: 0,
            chiffre_affaires_actuel: 0,
            banque: '',
            numero_compte: '',
            code_banque: '',
            numero_cni: '',
            date_naissance: '',
            lieu_naissance: '',
            sexe: '',
            notes: '',
            competences: '',
            langues_parlees: '',
            vehicule_personnel: false,
            permis_conduire: '',
            contact_urgence_nom: '',
            contact_urgence_telephone: '',
            contact_urgence_relation: ''
        }

        // Générer automatiquement le code pour un nouvel ajout
        genererCodeCommercial()
    }

    showModal.value = true
}

// Génération automatique du code commercial
const genererCodeCommercial = async () => {
    try {
        const response = await axiosInstance.post('/comptabilite/generer-code-commercial', {
            nom: form.value.nom || 'Commercial'
        })
        if (response.data.code) {
            form.value.code = response.data.code
        }
    } catch (error) {
        console.error('Erreur lors de la génération du code commercial:', error)
    }
}

// Fermeture du modal
const fermerModal = () => {
    showModal.value = false
    selectedCommercial.value = null
}

// Validation du formulaire
const validerFormulaire = () => {
    const erreurs = []

    // Champs obligatoires
    if (!form.value.nom || form.value.nom.trim() === '') {
        erreurs.push('Le nom du commercial est obligatoire')
    }

    if (!form.value.email || form.value.email.trim() === '') {
        erreurs.push('L\'email du commercial est obligatoire')
    }

    // Validation du format email
    if (form.value.email && form.value.email.trim() !== '') {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
        if (!emailRegex.test(form.value.email)) {
            erreurs.push('L\'email doit être au format valide (ex: email@exemple.com)')
        }
    }

    // Validation des valeurs numériques
    if (form.value.commission_base && (form.value.commission_base < 0 || form.value.commission_base > 100)) {
        erreurs.push('La commission de base doit être comprise entre 0 et 100%')
    }

    if (form.value.commission_supplementaire && (form.value.commission_supplementaire < 0 || form.value.commission_supplementaire > 100)) {
        erreurs.push('La commission supplémentaire doit être comprise entre 0 et 100%')
    }

    if (form.value.objectif_mensuel && form.value.objectif_mensuel < 0) {
        erreurs.push('L\'objectif mensuel ne peut pas être négatif')
    }

    if (form.value.objectif_annuel && form.value.objectif_annuel < 0) {
        erreurs.push('L\'objectif annuel ne peut pas être négatif')
    }

    if (form.value.chiffre_affaires_actuel && form.value.chiffre_affaires_actuel < 0) {
        erreurs.push('Le chiffre d\'affaires ne peut pas être négatif')
    }

    return erreurs
}

// Enregistrement
const enregistrer = async () => {
    try {
        // Validation côté client
        const erreurs = validerFormulaire()
        if (erreurs.length > 0) {
            alert('Erreurs de validation:\n' + erreurs.join('\n'))
            return
        }

        // Préparation des données
        const donnees = {
            ...form.value,
            // Conversion des valeurs numériques
            commission_base: parseFloat(form.value.commission_base) || 0,
            commission_supplementaire: parseFloat(form.value.commission_supplementaire) || 0,
            objectif_mensuel: parseFloat(form.value.objectif_mensuel) || 0,
            objectif_annuel: parseFloat(form.value.objectif_annuel) || 0,
            chiffre_affaires_actuel: parseFloat(form.value.chiffre_affaires_actuel) || 0,
            vehicule_personnel: Boolean(form.value.vehicule_personnel)
        }

        if (formMode.value === 'add') {
            await axiosInstance.post('/commerciaux', donnees)
        } else if (formMode.value === 'edition') {
            await axiosInstance.put(`/commerciaux/${selectedCommercial.value.id}`, donnees)
        }

        fermerModal()
        chargerCommerciaux()
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error)
        if (error.response && error.response.data && error.response.data.message) {
            alert('Erreur: ' + error.response.data.message)
        } else {
            alert('Erreur lors de la sauvegarde du commercial.')
        }
    }
}

// Suppression
const supprimerCommercial = async (id) => {
    if (confirm('Êtes-vous sûr de vouloir supprimer ce commercial ?')) {
        try {
            await axiosInstance.delete(`/commerciaux/${id}`)
            chargerCommerciaux()
        } catch (error) {
            console.error('Erreur lors de la suppression:', error)
            alert('Erreur lors de la suppression du commercial.')
        }
    }
}

// Export
const exporter = (format) => {
    window.open(getDownloadUrl(`/export/commerciaux.${format}`), '_blank')
}

// Nouvelles méthodes pour les fonctionnalités avancées
const ouvrirRapportCommissions = async () => {
    try {
        const response = await axiosInstance.get('/commissions/rapport')
        console.log('Rapport de commissions:', response.data)
        // Ici vous pouvez ouvrir un modal pour afficher le rapport
        alert('Rapport de commissions généré avec succès!')
    } catch (error) {
        console.error('Erreur lors de la génération du rapport:', error)
        alert('Erreur lors de la génération du rapport de commissions.')
    }
}

const ouvrirClassementPerformance = async () => {
    try {
        const response = await axiosInstance.get('/commerciaux/classement-performance')
        console.log('Classement de performance:', response.data)
        // Ici vous pouvez ouvrir un modal pour afficher le classement
        alert('Classement de performance généré avec succès!')
    } catch (error) {
        console.error('Erreur lors de la génération du classement:', error)
        alert('Erreur lors de la génération du classement.')
    }
}

const ouvrirStatistiquesAvancees = async () => {
    try {
        const response = await axiosInstance.get('/commerciaux/statistiques-agence')
        console.log('Statistiques avancées:', response.data)
        // Ici vous pouvez ouvrir un modal pour afficher les statistiques
        alert('Statistiques avancées générées avec succès!')
    } catch (error) {
        console.error('Erreur lors de la génération des statistiques:', error)
        alert('Erreur lors de la génération des statistiques.')
    }
}

const voirRapportPerformance = async (commercial) => {
    try {
        const response = await axiosInstance.get(`/commerciaux/${commercial.id}/rapport-performance`)
        performanceData.value = response.data
        showPerformanceModal.value = true
    } catch (error) {
        console.error('Erreur lors de la récupération du rapport de performance:', error)
        alert('Erreur lors de la récupération du rapport de performance.')
    }
}

const calculerCommissions = async (commercial) => {
    try {
        const response = await axiosInstance.get(`/commissions/commercial/${commercial.id}`)
        commissionsData.value = response.data
        showCommissionsModal.value = true
    } catch (error) {
        console.error('Erreur lors du calcul des commissions:', error)
        alert('Erreur lors du calcul des commissions.')
    }
}

const toggleStatut = async (commercial) => {
    try {
        const response = await axiosInstance.patch(`/commerciaux/${commercial.id}/toggle-statut`)
        console.log('Statut mis à jour:', response.data)
        chargerCommerciaux() // Recharger la liste
    } catch (error) {
        console.error('Erreur lors de la mise à jour du statut:', error)
        alert('Erreur lors de la mise à jour du statut.')
    }
}

const fermerPerformanceModal = () => {
    showPerformanceModal.value = false
    performanceData.value = null
}

const fermerCommissionsModal = () => {
    showCommissionsModal.value = false
    commissionsData.value = null
}

// Watcher pour générer automatiquement le code quand le nom change
watch(
    () => form.value.nom,
    async (newNom) => {
        if (formMode.value === 'add' && newNom) {
            try {
                const response = await axiosInstance.post('/comptabilite/generer-code-commercial', {
                    nom: newNom
                })
                if (response.data.code) {
                    form.value.code = response.data.code
                }
            } catch (error) {
                console.error('Erreur lors de la génération du code commercial:', error)
            }
        }
    }
)

// Méthodes pour la gestion des mots de passe
const ouvrirModalMotDePasse = (commercial) => {
    currentUserForPassword.value = commercial
    showPasswordModal.value = true
}

const handlePasswordSuccess = (data) => {
    alert(`✅ Mot de passe réinitialisé avec succès pour ${data.user.name}\n\nNouveau mot de passe : ${data.password}\n\n(Le mot de passe a été copié dans le presse-papier)`)
    showPasswordModal.value = false
}

// Initialisation
onMounted(chargerCommerciaux)
</script>

<style scoped>
/* Styles personnalisés si nécessaire */
</style>
