<template>
    <div class="mx-auto max-w-6xl space-y-6 p-6">
        <!-- En-tête -->
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Paramètres de la Société</h1>
                <p class="mt-2 text-gray-600">Configurez les informations de votre entreprise pour l'ERP</p>
            </div>
            <div class="flex items-center space-x-2">
                <span v-if="activeSociete?.id" class="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-800">
                    <svg class="mr-1 h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                        <path
                            fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                            clip-rule="evenodd"
                        ></path>
                    </svg>
                    Configurée
                </span>
                <span v-else class="inline-flex items-center rounded-full bg-yellow-100 px-3 py-1 text-sm font-medium text-yellow-800">
                    <svg class="mr-1 h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                        <path
                            fill-rule="evenodd"
                            d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                            clip-rule="evenodd"
                        ></path>
                    </svg>
                    À configurer
                </span>
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-[320px_minmax(0,1fr)]">
            <aside class="rounded-lg border border-gray-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-gray-200 px-4 py-4">
                    <div>
                        <h2 class="text-base font-semibold text-gray-900">Societes</h2>
                        <p class="mt-1 text-xs text-gray-500">{{ societes.length }} fiche(s) configuree(s)</p>
                    </div>
                    <button
                        type="button"
                        @click="newSociete"
                        class="inline-flex items-center rounded-md bg-blue-600 px-3 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-blue-700 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:outline-none"
                    >
                        + Ajouter
                    </button>
                </div>

                <div v-if="societes.length" class="max-h-[520px] space-y-2 overflow-y-auto p-3">
                    <button
                        v-for="item in societes"
                        :key="item.id"
                        type="button"
                        @click="selectSociete(item)"
                        :class="[
                            'w-full rounded-lg border p-3 text-left transition-all focus:ring-2 focus:ring-blue-500 focus:outline-none',
                            selectedSocieteId === item.id ? 'border-blue-500 bg-blue-50 shadow-sm' : 'border-gray-200 bg-white hover:border-gray-300 hover:bg-gray-50',
                        ]"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-gray-900">{{ item.nom }}</p>
                                <p class="mt-1 truncate text-xs text-gray-500">{{ item.nom_court || item.num_contribuable || 'Sans sigle' }}</p>
                            </div>
                            <span v-if="item.is_active" class="shrink-0 rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">
                                Active
                            </span>
                        </div>
                        <p v-if="item.tel_1 || item.email" class="mt-2 truncate text-xs text-gray-500">{{ item.tel_1 || item.email }}</p>
                    </button>
                </div>

                <div v-else class="p-6 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-blue-50 text-blue-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21h18M4 21V7l8-4 8 4v14M9 21v-6h6v6" />
                        </svg>
                    </div>
                    <p class="mt-3 text-sm font-medium text-gray-900">Aucune societe</p>
                    <p class="mt-1 text-xs text-gray-500">Ajoutez une fiche pour commencer.</p>
                </div>
            </aside>

            <div class="space-y-6">

        <!-- Formulaire principal -->
        <div class="rounded-lg bg-white shadow-lg">
            <div class="border-b border-gray-200 px-6 py-4">
                <h2 class="flex items-center text-xl font-semibold text-gray-900">
                    <svg class="mr-2 h-5 w-5 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                        <path
                            fill-rule="evenodd"
                            d="M4 4a2 2 0 012-2h8a2 2 0 012 2v12a1 1 0 110 2h-3a1 1 0 01-1-1v-2a1 1 0 00-1-1H9a1 1 0 00-1 1v2a1 1 0 01-1 1H4a1 1 0 110-2V4zm3 1h2v2H7V5zm2 4H7v2h2V9zm2-4h2v2h-2V5zm2 4h-2v2h2V9z"
                            clip-rule="evenodd"
                        ></path>
                    </svg>
                    Informations générales
                </h2>
                <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-gray-600">
                    <span>Les champs marques d'un * sont obligatoires pour le bon fonctionnement de l'ERP</span>
                    <span v-if="form.id && form.is_active" class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-700">Utilisee sur les PDF</span>
                    <button
                        v-else-if="form.id"
                        type="button"
                        @click="activateSociete(form.id)"
                        :disabled="activating"
                        class="rounded-full border border-blue-200 bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 transition-colors hover:bg-blue-100 disabled:opacity-50"
                    >
                        {{ activating ? 'Activation...' : 'Activer cette societe' }}
                    </button>
                </div>
            </div>
            <div class="p-6">
                <!-- Zone d'erreurs générales -->
                <div v-if="Object.keys(errors).length > 0" class="mb-6 rounded-md border border-red-200 bg-red-50 p-4">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                                <path
                                    fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                                    clip-rule="evenodd"
                                ></path>
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-red-800">Veuillez corriger les erreurs suivantes :</h3>
                            <div class="mt-2 text-sm text-red-700">
                                <ul class="list-disc space-y-1 pl-5">
                                    <template v-for="(error, field) in errors" :key="field">
                                        <li v-if="error">
                                            <strong>{{ getFieldLabel(field) }}:</strong> {{ error }}
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

                <form @submit.prevent="saveSociete" class="space-y-6">
                    <!-- Section Informations de base -->
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div class="space-y-4">
                            <h3 class="border-b pb-2 text-lg font-semibold text-gray-800">Identité</h3>

                            <div class="space-y-4">
                                <div>
                                    <label for="nom" class="mb-1 block text-sm font-medium text-gray-700"> Nom complet de la société * </label>
                                    <input
                                        id="nom"
                                        v-model="form.nom"
                                        type="text"
                                        placeholder="Ex: Société Industrielle du Cameroun"
                                        :class="[
                                            'w-full rounded-md border px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none',
                                            errors.nom ? 'border-red-500' : 'border-gray-300',
                                        ]"
                                        @input="clearFieldError('nom')"
                                        required
                                    />
                                    <p v-if="errors.nom" class="mt-1 text-sm text-red-500">{{ errors.nom }}</p>
                                </div>

                                <div>
                                    <label for="nom_court" class="mb-1 block text-sm font-medium text-gray-700"> Nom court / Sigle </label>
                                    <input
                                        id="nom_court"
                                        v-model="form.nom_court"
                                        type="text"
                                        placeholder="Ex: SIC"
                                        :class="[
                                            'w-full rounded-md border px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none',
                                            errors.nom_court ? 'border-red-500' : 'border-gray-300',
                                        ]"
                                        @input="clearFieldError('nom_court')"
                                    />
                                    <p v-if="errors.nom_court" class="mt-1 text-sm text-red-500">{{ errors.nom_court }}</p>
                                </div>

                                <div>
                                    <label for="logo" class="mb-1 block text-sm font-medium text-gray-700"> Logo de l'entreprise </label>
                                    <div class="flex items-center gap-4">
                                        <div class="flex-shrink-0">
                                            <div
                                                class="flex h-20 w-20 items-center justify-center overflow-hidden rounded-full border-2 border-gray-300 bg-gray-100"
                                            >
                                                <img v-if="logoPreview" :src="logoPreview" alt="Logo" class="h-full w-full object-cover" />
                                                <img v-else-if="logoUrl" :src="logoUrl" alt="Logo" class="h-full w-full object-cover" />
                                                <svg v-else class="h-10 w-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"
                                                    ></path>
                                                </svg>
                                            </div>
                                        </div>
                                        <div class="flex-1">
                                            <label for="logo-input" class="cursor-pointer">
                                                <input id="logo-input" type="file" accept="image/*" @change="handleLogoChange" class="hidden" />
                                                <div
                                                    class="inline-block rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                                >
                                                    {{ logoFile ? 'Changer le logo' : 'Choisir un logo' }}
                                                </div>
                                            </label>
                                            <p v-if="logoFile" class="mt-1 text-sm text-gray-600">{{ logoFile.name }}</p>
                                            <p class="mt-1 text-xs text-gray-500">
                                                Formats acceptés: JPG, PNG. Le logo sera renommé en "logo-entreprise"
                                            </p>
                                        </div>
                                    </div>
                                    <p v-if="errors.logo" class="mt-1 text-sm text-red-500">{{ errors.logo }}</p>
                                </div>

                                <div>
                                    <label for="activite" class="mb-1 block text-sm font-medium text-gray-700"> Activité principale * </label>
                                    <input
                                        id="activite"
                                        v-model="form.activite"
                                        type="text"
                                        placeholder="Ex: Production et vente de produits alimentaires"
                                        :class="[
                                            'w-full rounded-md border px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none',
                                            errors.activite ? 'border-red-500' : 'border-gray-300',
                                        ]"
                                        @input="clearFieldError('activite')"
                                        required
                                    />
                                    <p v-if="errors.activite" class="mt-1 text-sm text-red-500">{{ errors.activite }}</p>
                                </div>

                                <div>
                                    <label for="num_contribuable" class="mb-1 block text-sm font-medium text-gray-700"> Numéro contribuable * </label>
                                    <input
                                        id="num_contribuable"
                                        v-model="form.num_contribuable"
                                        type="text"
                                        placeholder="Ex: M123456789"
                                        :class="[
                                            'w-full rounded-md border px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none',
                                            errors.num_contribuable ? 'border-red-500' : 'border-gray-300',
                                        ]"
                                        @input="clearFieldError('num_contribuable')"
                                        required
                                    />
                                    <p v-if="errors.num_contribuable" class="mt-1 text-sm text-red-500">{{ errors.num_contribuable }}</p>
                                </div>

                                <div>
                                    <label for="siret" class="mb-1 block text-sm font-medium text-gray-700"> SIRET </label>
                                    <input
                                        id="siret"
                                        v-model="form.siret"
                                        type="text"
                                        placeholder="Ex: 12345678900001"
                                        :class="[
                                            'w-full rounded-md border px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none',
                                            errors.siret ? 'border-red-500' : 'border-gray-300',
                                        ]"
                                        @input="clearFieldError('siret')"
                                    />
                                    <p v-if="errors.siret" class="mt-1 text-sm text-red-500">{{ errors.siret }}</p>
                                </div>

                                <div>
                                    <label for="centre_rattachement" class="mb-1 block text-sm font-medium text-gray-700">
                                        Centre de rattachement
                                    </label>
                                    <input
                                        id="centre_rattachement"
                                        v-model="form.centre_rattachement"
                                        type="text"
                                        placeholder="Ex: Centre des Impôts de Yaoundé"
                                        :class="[
                                            'w-full rounded-md border px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none',
                                            errors.centre_rattachement ? 'border-red-500' : 'border-gray-300',
                                        ]"
                                        @input="clearFieldError('centre_rattachement')"
                                    />
                                    <p v-if="errors.centre_rattachement" class="mt-1 text-sm text-red-500">{{ errors.centre_rattachement }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <h3 class="border-b pb-2 text-lg font-semibold text-gray-800">Contact</h3>

                            <div class="space-y-4">
                                <div>
                                    <label for="tel_1" class="mb-1 block text-sm font-medium text-gray-700"> Téléphone principal * </label>
                                    <input
                                        id="tel_1"
                                        v-model="form.tel_1"
                                        type="text"
                                        placeholder="Ex: +237 222 123 456"
                                        :class="[
                                            'w-full rounded-md border px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none',
                                            errors.tel_1 ? 'border-red-500' : 'border-gray-300',
                                        ]"
                                        @input="clearFieldError('tel_1')"
                                        required
                                    />
                                    <p v-if="errors.tel_1" class="mt-1 text-sm text-red-500">{{ errors.tel_1 }}</p>
                                </div>

                                <div>
                                    <label for="tel_2" class="mb-1 block text-sm font-medium text-gray-700"> Téléphone secondaire </label>
                                    <input
                                        id="tel_2"
                                        v-model="form.tel_2"
                                        type="text"
                                        placeholder="Ex: +237 222 123 457"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                </div>

                                <div>
                                    <label for="fax" class="mb-1 block text-sm font-medium text-gray-700"> Fax </label>
                                    <input
                                        id="fax"
                                        v-model="form.fax"
                                        type="text"
                                        placeholder="Ex: +237 222 123 458"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                </div>

                                <div>
                                    <label for="bp" class="mb-1 block text-sm font-medium text-gray-700"> Boîte postale </label>
                                    <input
                                        id="bp"
                                        v-model="form.bp"
                                        type="text"
                                        placeholder="Ex: BP 1234 Yaoundé"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                </div>

                                <div>
                                    <label for="email" class="mb-1 block text-sm font-medium text-gray-700"> Email </label>
                                    <input
                                        id="email"
                                        v-model="form.email"
                                        type="email"
                                        placeholder="Ex: contact@societe.cm"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                </div>

                                <div>
                                    <label for="site_web" class="mb-1 block text-sm font-medium text-gray-700"> Site web </label>
                                    <input
                                        id="site_web"
                                        v-model="form.site_web"
                                        type="url"
                                        placeholder="Ex: https://www.societe.cm"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section Adresse -->
                    <div class="space-y-4">
                        <h3 class="border-b pb-2 text-lg font-semibold text-gray-800">Adresse</h3>
                        <div>
                            <label for="adresse" class="mb-1 block text-sm font-medium text-gray-700"> Adresse complète </label>
                            <textarea
                                id="adresse"
                                v-model="form.adresse"
                                placeholder="Adresse complète de la société..."
                                rows="3"
                                class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                            ></textarea>
                        </div>
                    </div>

                    <!-- Section Personnes à contacter -->
                    <div class="space-y-4">
                        <h3 class="border-b pb-2 text-lg font-semibold text-gray-800">Personnes à contacter</h3>
                        <p class="text-sm text-gray-600">Informations des personnes de référence dans l'entreprise</p>

                        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                            <!-- Personne 1 -->
                            <div class="space-y-4 rounded-lg border border-gray-200 p-4">
                                <h4 class="font-medium text-gray-700">Personne 1</h4>
                                <div>
                                    <label for="contact1_nom" class="mb-1 block text-sm font-medium text-gray-700"> Nom complet </label>
                                    <input
                                        id="contact1_nom"
                                        v-model="form.contact1_nom"
                                        type="text"
                                        placeholder="Ex: Jean Dupont"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label for="contact1_fonction" class="mb-1 block text-sm font-medium text-gray-700"> Fonction </label>
                                    <input
                                        id="contact1_fonction"
                                        v-model="form.contact1_fonction"
                                        type="text"
                                        placeholder="Ex: Directeur Général"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label for="contact1_telephone" class="mb-1 block text-sm font-medium text-gray-700"> Téléphone </label>
                                    <input
                                        id="contact1_telephone"
                                        v-model="form.contact1_telephone"
                                        type="text"
                                        placeholder="Ex: +237 222 123 456"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label for="contact1_email" class="mb-1 block text-sm font-medium text-gray-700"> Email </label>
                                    <input
                                        id="contact1_email"
                                        v-model="form.contact1_email"
                                        type="email"
                                        placeholder="Ex: jean.dupont@societe.cm"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                </div>
                            </div>

                            <!-- Personne 2 -->
                            <div class="space-y-4 rounded-lg border border-gray-200 p-4">
                                <h4 class="font-medium text-gray-700">Personne 2</h4>
                                <div>
                                    <label for="contact2_nom" class="mb-1 block text-sm font-medium text-gray-700"> Nom complet </label>
                                    <input
                                        id="contact2_nom"
                                        v-model="form.contact2_nom"
                                        type="text"
                                        placeholder="Ex: Marie Martin"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label for="contact2_fonction" class="mb-1 block text-sm font-medium text-gray-700"> Fonction </label>
                                    <input
                                        id="contact2_fonction"
                                        v-model="form.contact2_fonction"
                                        type="text"
                                        placeholder="Ex: Directeur Financier"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label for="contact2_telephone" class="mb-1 block text-sm font-medium text-gray-700"> Téléphone </label>
                                    <input
                                        id="contact2_telephone"
                                        v-model="form.contact2_telephone"
                                        type="text"
                                        placeholder="Ex: +237 222 123 457"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label for="contact2_email" class="mb-1 block text-sm font-medium text-gray-700"> Email </label>
                                    <input
                                        id="contact2_email"
                                        v-model="form.contact2_email"
                                        type="email"
                                        placeholder="Ex: marie.martin@societe.cm"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                </div>
                            </div>

                            <!-- Personne 3 -->
                            <div class="space-y-4 rounded-lg border border-gray-200 p-4">
                                <h4 class="font-medium text-gray-700">Personne 3</h4>
                                <div>
                                    <label for="contact3_nom" class="mb-1 block text-sm font-medium text-gray-700"> Nom complet </label>
                                    <input
                                        id="contact3_nom"
                                        v-model="form.contact3_nom"
                                        type="text"
                                        placeholder="Ex: Paul Durand"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label for="contact3_fonction" class="mb-1 block text-sm font-medium text-gray-700"> Fonction </label>
                                    <input
                                        id="contact3_fonction"
                                        v-model="form.contact3_fonction"
                                        type="text"
                                        placeholder="Ex: Responsable Commercial"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label for="contact3_telephone" class="mb-1 block text-sm font-medium text-gray-700"> Téléphone </label>
                                    <input
                                        id="contact3_telephone"
                                        v-model="form.contact3_telephone"
                                        type="text"
                                        placeholder="Ex: +237 222 123 458"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                </div>
                                <div>
                                    <label for="contact3_email" class="mb-1 block text-sm font-medium text-gray-700"> Email </label>
                                    <input
                                        id="contact3_email"
                                        v-model="form.contact3_email"
                                        type="email"
                                        placeholder="Ex: paul.durand@societe.cm"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    />
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section Paramètres financiers -->
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <div class="space-y-4">
                            <h3 class="border-b pb-2 text-lg font-semibold text-gray-800">Paramètres financiers</h3>

                            <div class="space-y-4">
                                <div>
                                    <label for="devise" class="mb-1 block text-sm font-medium text-gray-700"> Devise principale </label>
                                    <select
                                        id="devise"
                                        v-model="form.devise"
                                        :class="[
                                            'w-full rounded-md border px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none',
                                            errors.devise ? 'border-red-500' : 'border-gray-300',
                                        ]"
                                        @change="
                                            clearFieldError('devise');
                                            handleDeviseChange();
                                        "
                                    >
                                        <option value="">Sélectionnez la devise</option>
                                        <option value="XAF">Franc CFA (XAF)</option>
                                        <option value="EUR">Euro (EUR)</option>
                                        <option value="USD">Dollar US (USD)</option>
                                        <option value="GBP">Livre Sterling (GBP)</option>
                                        <option value="CUSTOM">Autre devise (saisie libre)</option>
                                    </select>
                                    <p v-if="errors.devise" class="mt-1 text-sm text-red-500">{{ errors.devise }}</p>

                                    <!-- Champ de saisie libre pour devise personnalisée -->
                                    <div v-if="form.devise === 'CUSTOM'" class="mt-2">
                                        <label for="devise_custom" class="mb-1 block text-sm font-medium text-gray-700">
                                            Précisez votre devise
                                        </label>
                                        <input
                                            id="devise_custom"
                                            v-model="form.devise_custom"
                                            type="text"
                                            placeholder="Ex: CAD, JPY, CHF..."
                                            :class="[
                                                'w-full rounded-md border px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none',
                                                errors.devise_custom ? 'border-red-500' : 'border-gray-300',
                                            ]"
                                            @input="clearFieldError('devise_custom')"
                                        />
                                        <p v-if="errors.devise_custom" class="mt-1 text-sm text-red-500">{{ errors.devise_custom }}</p>
                                        <p class="mt-1 text-xs text-gray-500">Saisissez le code ISO de votre devise (3 lettres)</p>
                                    </div>
                                </div>

                                <div>
                                    <label for="tva" class="mb-1 block text-sm font-medium text-gray-700"> Taux de TVA (%) </label>
                                    <input
                                        id="tva"
                                        v-model="form.tva"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        max="100"
                                        placeholder="Ex: 19.25"
                                        :class="[
                                            'w-full rounded-md border px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none',
                                            errors.tva ? 'border-red-500' : 'border-gray-300',
                                        ]"
                                        @input="clearFieldError('tva')"
                                    />
                                    <p v-if="errors.tva" class="mt-1 text-sm text-red-500">{{ errors.tva }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <h3 class="border-b pb-2 text-lg font-semibold text-gray-800">Modèles de documents PDF</h3>
                            <p class="text-sm text-gray-600">Choisissez le type de modèle et le style pour vos documents PDF</p>

                            <div class="space-y-4">
                                <div>
                                    <label for="modele_facture_type" class="mb-1 block text-sm font-medium text-gray-700"> Type de modèle </label>
                                    <select
                                        id="modele_facture_type"
                                        v-model="form.modele_facture_type"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    >
                                        <option value="modulaire">Modulaire (Header + Corps + Footer)</option>
                                        <option value="complet">Complet (Modèle unique)</option>
                                    </select>
                                    <p class="mt-1 text-xs text-gray-500">
                                        Système modulaire : combine header et footer. Système complet : utilise un modèle unique personnalisé.
                                    </p>
                                </div>

                                <div v-if="form.modele_facture_type === 'complet'">
                                    <div class="mb-1 flex items-center justify-between">
                                        <label for="modele_facture_complet" class="block text-sm font-medium text-gray-700">
                                            Modèle de facture complet
                                        </label>
                                        <button
                                            type="button"
                                            @click.stop.prevent="previewModel('complet', $event)"
                                            class="inline-flex items-center gap-1 rounded-md bg-blue-50 px-3 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-100 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                        >
                                            <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                ></path>
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                                ></path>
                                            </svg>
                                            Aperçu
                                        </button>
                                    </div>
                                    <select
                                        id="modele_facture_complet"
                                        v-model="form.modele_facture_complet"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                    >
                                        <option value="">-- Aucun modèle sélectionné --</option>
                                        <option v-for="modele in modelesComplets" :key="modele.value" :value="modele.value">
                                            {{ modele.label }}
                                        </option>
                                    </select>
                                    <p class="mt-1 text-xs text-gray-500">Sélectionnez un modèle de facture complet personnalisé</p>
                                </div>

                                <div v-if="form.modele_facture_type === 'modulaire'">
                                    <div class="mb-4 rounded-md bg-gray-50 p-3">
                                        <p class="mb-2 text-sm font-medium text-gray-700">Configuration modulaire</p>
                                        <p class="text-xs text-gray-600">
                                            Le système modulaire combine un header, le corps de la facture, et un footer.
                                        </p>
                                    </div>
                                    <div>
                                        <div class="mb-1 flex items-center justify-between">
                                            <label for="modele_header" class="block text-sm font-medium text-gray-700"> Modèle d'en-tête </label>
                                            <button
                                                type="button"
                                                @click.stop.prevent="previewModel('header', $event)"
                                                class="inline-flex items-center gap-1 rounded-md bg-blue-50 px-3 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-100 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                            >
                                                <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                    ></path>
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                                    ></path>
                                                </svg>
                                                Aperçu
                                            </button>
                                        </div>
                                        <select
                                            id="modele_header"
                                            v-model="form.modele_header"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                        >
                                            <option value="classique">Classique</option>
                                            <option value="moderne">Moderne</option>
                                            <option value="minimal">Minimal</option>
                                            <option value="elegant-sans-logo">Élégant (sans logo)</option>
                                            <option value="corporate-ohada">Corporate OHADA</option>
                                        </select>
                                        <p class="mt-1 text-xs text-gray-500">
                                            Style de l'en-tête des documents PDF (factures, bons de commande, etc.)
                                        </p>
                                    </div>

                                    <div>
                                        <div class="mb-1 flex items-center justify-between">
                                            <label for="modele_footer" class="block text-sm font-medium text-gray-700">
                                                Modèle de pied de page
                                            </label>
                                            <button
                                                type="button"
                                                @click.stop.prevent="previewModel('footer', $event)"
                                                class="inline-flex items-center gap-1 rounded-md bg-blue-50 px-3 py-1.5 text-xs font-medium text-blue-700 hover:bg-blue-100 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                            >
                                                <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                    ></path>
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                                    ></path>
                                                </svg>
                                                Aperçu
                                            </button>
                                        </div>
                                        <select
                                            id="modele_footer"
                                            v-model="form.modele_footer"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                        >
                                            <option value="simple">Simple</option>
                                            <option value="minimal">Minimal</option>
                                            <option value="complet">Complet</option>
                                            <option value="avec-logo">Avec logo</option>
                                            <option value="elegant-ohada">Élégant OHADA</option>
                                            <option value="corporate-ohada">Corporate OHADA</option>
                                            <option value="minimal-pro">Minimal Professionnel</option>
                                            <option value="elegant-avec-logo">Élégant avec logo</option>
                                            <option value="footer-1">Footer 1 - Bleu</option>
                                            <option value="footer-2">Footer 2 - Vert</option>
                                            <option value="footer-3">Footer 3 - Gris foncé</option>
                                            <option value="footer-4">Footer 4 - Violet</option>
                                            <option value="footer-5">Footer 5 - Orange</option>
                                            <option value="footer-6">Footer 6 - Cyan</option>
                                            <option value="footer-7">Footer 7 - Minimal</option>
                                            <option value="footer-8">Footer 8 - Rose</option>
                                            <option value="footer-9">Footer 9 - Gris clair</option>
                                            <option value="footer-10">Footer 10 - Indigo</option>
                                        </select>
                                        <p class="mt-1 text-xs text-gray-500">Style du pied de page des documents PDF</p>
                                    </div>
                                </div>

                                <div v-if="form.modele_facture_type === 'modulaire'" class="mt-4 rounded-md bg-blue-50 p-3">
                                    <div class="flex items-center justify-between">
                                        <div>
                                            <p class="text-sm font-medium text-blue-900">Aperçu complet</p>
                                            <p class="text-xs text-blue-700">Visualisez les deux modèles ensemble</p>
                                        </div>
                                        <button
                                            type="button"
                                            @click.stop.prevent="previewModel('both', $event)"
                                            class="inline-flex items-center gap-2 rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                        >
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                ></path>
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                                ></path>
                                            </svg>
                                            Voir l'aperçu
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-4">
                            <h3 class="border-b pb-2 text-lg font-semibold text-gray-800">Description</h3>
                            <div>
                                <label for="description" class="mb-1 block text-sm font-medium text-gray-700"> Description de l'entreprise </label>
                                <textarea
                                    id="description"
                                    v-model="form.description"
                                    placeholder="Description détaillée de l'activité de l'entreprise..."
                                    rows="6"
                                    class="w-full rounded-md border border-gray-300 px-3 py-2 focus:ring-2 focus:ring-blue-500 focus:outline-none"
                                ></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Section Paramètres Administrateur (visible uniquement pour super admin) -->
                    <div v-if="isSuperAdmin" class="space-y-4 border-t border-gray-200 pt-6">
                        <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                            <h3 class="mb-3 flex items-center text-lg font-semibold text-gray-800">
                                <svg class="mr-2 h-5 w-5 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                                    ></path>
                                </svg>
                                Paramètres Administrateur
                            </h3>
                            <!-- <p class="mb-4 text-sm text-gray-600">Ces paramètres sont réservés aux super administrateurs</p> -->

                            <div class="flex items-start space-x-3">
                                <div class="flex h-5 items-center">
                                    <input
                                        id="afficher_agences_construction"
                                        v-model="form.afficher_agences_construction"
                                        type="checkbox"
                                        class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                                    />
                                </div>
                                <div class="flex-1">
                                    <label for="afficher_agences_construction" class="text-sm font-medium text-gray-700"> Option build </label>
                                    <!-- <p class="mt-1 text-xs text-gray-500">
                                        Lorsque cette option est activée, les agences avec le statut "En Construction" seront visibles dans les listes
                                        (uniquement pour les super administrateurs).
                                    </p> -->
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="flex justify-end space-x-4 border-t pt-6">
                        <button
                            type="button"
                            @click="resetForm"
                            :disabled="loading"
                            class="rounded-md border border-gray-300 px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:ring-2 focus:ring-blue-500 focus:outline-none disabled:opacity-50"
                        >
                            <svg class="mr-2 inline h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                ></path>
                            </svg>
                            Réinitialiser
                        </button>
                        <button
                            type="submit"
                            :disabled="loading"
                            class="min-w-[150px] rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700 focus:ring-2 focus:ring-blue-500 focus:outline-none disabled:opacity-50"
                        >
                            <svg v-if="loading" class="mr-2 inline h-4 w-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                                ></path>
                            </svg>
                            <svg v-else class="mr-2 inline h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4"
                                ></path>
                            </svg>
                            {{ loading ? 'Enregistrement...' : 'Enregistrer' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Aperçu des informations -->
        <div v-if="societe.id" class="overflow-hidden rounded-lg bg-white shadow-lg">
            <div class="border-b border-gray-200 bg-gradient-to-r from-blue-50 to-indigo-50 px-6 py-4">
                <h2 class="flex items-center text-xl font-semibold text-gray-900">
                    <svg class="mr-2 h-5 w-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                        ></path>
                    </svg>
                    Aperçu des informations
                </h2>
            </div>
            <div class="p-6">
                <!-- En-tête avec logo et nom -->
                <div class="mb-8 flex flex-col items-center gap-6 border-b border-gray-200 pb-8 md:flex-row md:items-start">
                    <!-- Logo -->
                    <div class="flex-shrink-0">
                        <div
                            class="flex h-40 w-40 items-center justify-center overflow-hidden rounded-2xl border-4 border-blue-100 bg-gradient-to-br from-blue-50 to-indigo-50 shadow-xl ring-4 ring-blue-50"
                        >
                            <img
                                v-if="logoPreview || logoUrl"
                                :src="logoPreview || logoUrl"
                                alt="Logo entreprise"
                                class="h-full w-full object-contain p-4"
                                @error="handleImageError"
                            />
                            <svg v-else class="h-20 w-20 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"
                                ></path>
                            </svg>
                        </div>
                    </div>
                    <!-- Informations principales -->
                    <div class="flex-1 text-center md:text-left">
                        <h3 class="mb-2 text-2xl font-bold text-gray-900">{{ societe.nom }}</h3>
                        <p v-if="societe.nom_court" class="mb-3 text-lg font-semibold text-blue-600">{{ societe.nom_court }}</p>
                        <p v-if="societe.activite" class="text-sm leading-relaxed text-gray-600">{{ societe.activite }}</p>
                    </div>
                </div>

                <!-- Grille d'informations -->
                <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <!-- Section Identité -->
                    <div class="space-y-4">
                        <h4 class="mb-3 flex items-center text-sm font-semibold tracking-wide text-gray-500 uppercase">
                            <svg class="mr-2 h-4 w-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"
                                ></path>
                            </svg>
                            Identité
                        </h4>
                        <div class="space-y-3">
                            <div class="flex flex-col">
                                <span class="mb-1 text-xs font-medium text-gray-500">Numéro contribuable</span>
                                <span class="text-sm font-semibold text-gray-900">{{ societe.num_contribuable || 'Non renseigné' }}</span>
                            </div>
                            <div v-if="societe.siret" class="flex flex-col">
                                <span class="mb-1 text-xs font-medium text-gray-500">SIRET</span>
                                <span class="text-sm font-semibold text-gray-900">{{ societe.siret }}</span>
                            </div>
                            <div v-if="societe.centre_rattachement" class="flex flex-col">
                                <span class="mb-1 text-xs font-medium text-gray-500">Centre de rattachement</span>
                                <span class="text-sm font-semibold text-gray-900">{{ societe.centre_rattachement }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Section Contact -->
                    <div class="space-y-4">
                        <h4 class="mb-3 flex items-center text-sm font-semibold tracking-wide text-gray-500 uppercase">
                            <svg class="mr-2 h-4 w-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"
                                ></path>
                            </svg>
                            Contact
                        </h4>
                        <div class="space-y-3">
                            <div class="flex flex-col">
                                <span class="mb-1 text-xs font-medium text-gray-500">Téléphone principal</span>
                                <span class="text-sm font-semibold text-gray-900">{{ societe.tel_1 }}</span>
                            </div>
                            <div v-if="societe.tel_2" class="flex flex-col">
                                <span class="mb-1 text-xs font-medium text-gray-500">Téléphone secondaire</span>
                                <span class="text-sm font-semibold text-gray-900">{{ societe.tel_2 }}</span>
                            </div>
                            <div v-if="societe.fax" class="flex flex-col">
                                <span class="mb-1 text-xs font-medium text-gray-500">Fax</span>
                                <span class="text-sm font-semibold text-gray-900">{{ societe.fax }}</span>
                            </div>
                            <div v-if="societe.email" class="flex flex-col">
                                <span class="mb-1 text-xs font-medium text-gray-500">Email</span>
                                <a
                                    :href="`mailto:${societe.email}`"
                                    class="text-sm font-semibold text-blue-600 hover:text-blue-800 hover:underline"
                                    >{{ societe.email }}</a
                                >
                            </div>
                            <div v-if="societe.site_web" class="flex flex-col">
                                <span class="mb-1 text-xs font-medium text-gray-500">Site web</span>
                                <a
                                    :href="societe.site_web"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="text-sm font-semibold text-blue-600 hover:text-blue-800 hover:underline"
                                    >{{ societe.site_web }}</a
                                >
                            </div>
                            <div v-if="societe.bp" class="flex flex-col">
                                <span class="mb-1 text-xs font-medium text-gray-500">Boîte postale</span>
                                <span class="text-sm font-semibold text-gray-900">{{ societe.bp }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Section Paramètres -->
                    <div class="space-y-4">
                        <h4 class="mb-3 flex items-center text-sm font-semibold tracking-wide text-gray-500 uppercase">
                            <svg class="mr-2 h-4 w-4 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                ></path>
                            </svg>
                            Paramètres financiers
                        </h4>
                        <div class="space-y-3">
                            <div class="flex flex-col">
                                <span class="mb-1 text-xs font-medium text-gray-500">Devise principale</span>
                                <span class="text-sm font-semibold text-gray-900">{{
                                    societe.devise === 'CUSTOM' ? societe.devise_custom : societe.devise
                                }}</span>
                            </div>
                            <div class="flex flex-col">
                                <span class="mb-1 text-xs font-medium text-gray-500">Taux de TVA</span>
                                <span class="text-sm font-semibold text-gray-900">{{ societe.tva || 0 }}%</span>
                            </div>
                            <div v-if="societe.adresse" class="flex flex-col">
                                <span class="mb-1 text-xs font-medium text-gray-500">Adresse</span>
                                <span class="text-sm font-semibold text-gray-900">{{ societe.adresse }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer avec date de mise à jour -->
                <div class="mt-8 border-t border-gray-200 pt-6">
                    <div class="flex items-center justify-between text-sm text-gray-500">
                        <div class="flex items-center">
                            <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"
                                ></path>
                            </svg>
                            Dernière mise à jour: <span class="ml-1 font-semibold text-gray-700">{{ formatDate(societe.updated_at) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
            </div>
        </div>
    </div>

    <!-- Modal d'aperçu PDF -->
    <Transition name="modal">
        <div v-if="showPreviewModal" class="fixed inset-0 z-[9999] flex items-center justify-center">
            <!-- Overlay -->
            <div class="bg-opacity-50 absolute inset-0 bg-black" @click="closePreviewModal"></div>

            <!-- Modal -->
            <div class="relative z-10 w-full max-w-5xl rounded-xl bg-white shadow-2xl" @click.stop>
                <!-- Header -->
                <div class="flex items-center justify-between border-b border-gray-200 p-6">
                    <h2 class="text-2xl font-bold text-gray-800">Aperçu du modèle PDF</h2>
                    <button @click="closePreviewModal" class="rounded-lg p-2 text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-700">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Content -->
                <div class="p-6" style="height: 80vh; overflow: hidden">
                    <iframe v-if="previewPdfUrl" :src="previewPdfUrl" class="h-full w-full rounded-lg border-0" style="min-height: 600px"></iframe>
                    <div v-else class="flex h-full items-center justify-center">
                        <div class="text-center">
                            <svg class="mx-auto h-12 w-12 animate-spin text-gray-400" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path
                                    class="opacity-75"
                                    fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                ></path>
                            </svg>
                            <p class="mt-4 text-gray-600">Chargement de l'aperçu...</p>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="flex justify-end gap-3 border-t border-gray-200 p-6">
                    <button
                        @click="closePreviewModal"
                        class="rounded-lg bg-gray-200 px-6 py-2 font-semibold text-gray-700 transition-colors hover:bg-gray-300"
                    >
                        Fermer
                    </button>
                    <a
                        v-if="previewPdfUrl"
                        :href="previewPdfUrl"
                        target="_blank"
                        class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-6 py-2 font-semibold text-white transition-colors hover:bg-blue-700"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"
                            ></path>
                        </svg>
                        Ouvrir dans un nouvel onglet
                    </a>
                </div>
            </div>
        </div>
    </Transition>
</template>

<script setup>
import { usePermissions } from '@/composables/usePermissions';
import axiosInstance from '@/lib/axios';
import { usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

defineProps({
    title: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['fermer', 'updated']);

// Permissions
const page = usePage();
const currentUser = computed(() => page.props.auth?.user);
const { isSuperAdmin, initializeFromProps } = usePermissions();

// Initialiser les permissions depuis les props
if (currentUser.value) {
    initializeFromProps(currentUser.value);
}

// État réactif
const loading = ref(false);
const activating = ref(false);
const errors = ref({});
const societe = ref({});
const societes = ref([]);
const activeSociete = ref(null);
const selectedSocieteId = ref(null);
const logoFile = ref(null);
const logoPreview = ref(null);
const logoUrl = ref(null);
const showPreviewModal = ref(false);
const previewPdfUrl = ref('');

// Formulaire
const form = ref({
    id: null,
    nom: '',
    nom_court: '',
    activite: '',
    description: '',
    num_contribuable: '',
    siret: '',
    centre_rattachement: '',
    adresse: '',
    tel_1: '',
    tel_2: '',
    fax: '',
    bp: '',
    email: '',
    site_web: '',
    contact1_nom: '',
    contact1_fonction: '',
    contact1_telephone: '',
    contact1_email: '',
    contact2_nom: '',
    contact2_fonction: '',
    contact2_telephone: '',
    contact2_email: '',
    contact3_nom: '',
    contact3_fonction: '',
    contact3_telephone: '',
    contact3_email: '',
    devise: 'XAF',
    devise_custom: '',
    tva: 19.25,
    modele_header: 'classique',
    modele_footer: 'simple',
    modele_facture_type: 'modulaire',
    modele_facture_complet: null,
    afficher_agences_construction: false,
    is_active: false,
});

// Charger les données au montage
onMounted(async () => {
    // Charger les modèles complets disponibles immédiatement
    loadModelesComplets();
    await loadSociete();
});

// Charger les informations de la société
async function loadSociete() {
    try {
        const response = await axiosInstance.get('/entreprise');
        if (response.data) {
            societes.value = response.data.societes || [];
            activeSociete.value = response.data.active || null;
            hydrateSociete(response.data.selected || response.data.active || societes.value[0] || null);
        }
    } catch (error) {
        console.error('Erreur lors du chargement:', error);
        // Afficher un toast d'erreur
        if (window.$toast) {
            window.$toast.error('Erreur lors du chargement des informations');
        }
    }
}

function defaultForm() {
    return {
        id: null,
        nom: '',
        nom_court: '',
        activite: '',
        description: '',
        num_contribuable: '',
        siret: '',
        centre_rattachement: '',
        adresse: '',
        tel_1: '',
        tel_2: '',
        fax: '',
        bp: '',
        email: '',
        site_web: '',
        contact1_nom: '',
        contact1_fonction: '',
        contact1_telephone: '',
        contact1_email: '',
        contact2_nom: '',
        contact2_fonction: '',
        contact2_telephone: '',
        contact2_email: '',
        contact3_nom: '',
        contact3_fonction: '',
        contact3_telephone: '',
        contact3_email: '',
        devise: 'XAF',
        devise_custom: '',
        tva: 19.25,
        modele_header: 'classique',
        modele_footer: 'simple',
        modele_facture_type: 'modulaire',
        modele_facture_complet: null,
        afficher_agences_construction: false,
        is_active: false,
        logo_path: null,
        logo_url: null,
    };
}

function hydrateSociete(item) {
    if (!item) {
        newSociete(false);
        return;
    }

    societe.value = item;
    selectedSocieteId.value = item.id;
    form.value = {
        ...defaultForm(),
        ...item,
        modele_facture_type: item.modele_facture_type || 'modulaire',
        modele_facture_complet: item.modele_facture_complet || null,
        afficher_agences_construction: item.afficher_agences_construction || false,
        is_active: !!item.is_active,
    };
    logoFile.value = null;
    logoPreview.value = null;
    updateLogoUrl();
}

function selectSociete(item) {
    errors.value = {};
    hydrateSociete(item);
}

function newSociete(showToast = true) {
    societe.value = {};
    selectedSocieteId.value = null;
    form.value = defaultForm();
    errors.value = {};
    logoFile.value = null;
    logoPreview.value = null;
    logoUrl.value = null;

    if (showToast && window.$toast) {
        window.$toast.success('Nouvelle fiche societe prete');
    }
}

// Charger la liste des modèles complets disponibles
const modelesComplets = ref([
    { value: 'facture-modele-1', label: 'Modèle Facture 1 (Orange)' },
    { value: 'facture-modele-2', label: 'Modèle Facture 2 (Bleu)' },
    { value: 'facture-modele-3', label: 'Modèle Facture 3 (Moderne - Violet)' },
    { value: 'facture-modele-4', label: 'Modèle Facture 4 (Vert)' },
    { value: 'facture-modele-5', label: 'Modèle Facture 5 (Minimaliste)' },
    { value: 'facture-modele-6', label: 'Modèle Facture 6 (Vert clair)' },
]);

function loadModelesComplets() {
    // Liste des modèles complets disponibles (déjà initialisée)
    // Cette fonction peut être utilisée pour recharger dynamiquement si nécessaire
}

// Obtenir le chemin de base de l'application
function getBasePath() {
    const pathname = window.location.pathname;
    // Si on est dans /EM360-EXCELTAX/public/, retourner ce chemin
    if (pathname.includes('/public/')) {
        const publicIndex = pathname.indexOf('/public/');
        return pathname.substring(0, publicIndex + '/public'.length);
    }
    // Sinon, retourner le chemin de base
    const pathParts = pathname.split('/').filter((p) => p);
    if (pathParts.length > 0 && pathParts[0] === 'EM360-EXCELTAX') {
        return '/EM360-EXCELTAX/public';
    }
    return '';
}

// Mettre à jour l'URL du logo
function updateLogoUrl() {
    const timestamp = new Date().getTime();
    const basePath = getBasePath();

    if (societe.value?.logo_url) {
        logoUrl.value = `${societe.value.logo_url}${societe.value.logo_url.includes('?') ? '&' : '?'}t=${timestamp}`;
        return;
    }

    if (societe.value?.logo_path) {
        logoUrl.value = `${basePath}/${societe.value.logo_path}?t=${timestamp}`;
        return;
    }

    if (societe.value?.id && !societe.value?.is_active) {
        logoUrl.value = null;
        return;
    }

    // Essayer différents formats
    const formats = ['jpg', 'png', 'jpeg'];
    let formatIndex = 0;

    // Fonction pour essayer le format suivant
    const tryNextFormat = () => {
        if (formatIndex < formats.length) {
            const format = formats[formatIndex];
            logoUrl.value = `${basePath}/images/logo/logo-entreprise.${format}?t=${timestamp}`;

            const img = new Image();
            img.onload = () => {
                // Le logo existe, on garde cette URL
            };
            img.onerror = () => {
                // Essayer le format suivant
                formatIndex++;
                tryNextFormat();
            };
            img.src = logoUrl.value;
        } else {
            // Aucun format trouvé, mettre à null pour afficher l'icône par défaut
            logoUrl.value = null;
        }
    };

    // Commencer par le premier format
    tryNextFormat();
}

// Gérer le changement de logo
function handleLogoChange(event) {
    // Réinitialiser l'erreur du logo
    if (errors.value.logo) {
        delete errors.value.logo;
    }

    const file = event.target.files[0];
    if (!file) {
        return;
    }

    // Vérifier le type de fichier
    if (!file.type.startsWith('image/')) {
        errors.value.logo = 'Veuillez sélectionner un fichier image';
        logoFile.value = null;
        logoPreview.value = null;
        return;
    }

    // Vérifier que c'est bien JPG ou PNG
    const validTypes = ['image/jpeg', 'image/jpg', 'image/png'];
    if (!validTypes.includes(file.type)) {
        errors.value.logo = 'Le format du logo doit être JPG ou PNG';
        logoFile.value = null;
        logoPreview.value = null;
        return;
    }

    // Vérifier la taille (max 5MB)
    if (file.size > 5 * 1024 * 1024) {
        errors.value.logo = 'Le fichier est trop volumineux (max 5MB)';
        logoFile.value = null;
        logoPreview.value = null;
        return;
    }

    // Tout est OK, accepter le fichier
    logoFile.value = file;

    // Créer une preview
    const reader = new FileReader();
    reader.onload = (e) => {
        logoPreview.value = e.target.result;
    };
    reader.onerror = () => {
        errors.value.logo = 'Erreur lors de la lecture du fichier';
        logoFile.value = null;
        logoPreview.value = null;
    };
    reader.readAsDataURL(file);
}

// Gérer les erreurs de chargement d'image
function handleImageError(event) {
    // Si l'image ne charge pas, masquer l'erreur et afficher l'icône par défaut
    event.target.style.display = 'none';
    // Réinitialiser logoUrl pour afficher l'icône par défaut
    if (!logoPreview.value) {
        logoUrl.value = null;
    }
}

// Sauvegarder les informations
async function saveSociete() {
    loading.value = true;
    errors.value = {};

    try {
        const validationErrors = {};

        if (!form.value.nom?.trim()) {
            validationErrors.nom = 'Le nom de la société est obligatoire';
        }
        if (!form.value.tel_1?.trim()) {
            validationErrors.tel_1 = 'Le téléphone principal est obligatoire';
        }
        if (!form.value.activite?.trim()) {
            validationErrors.activite = "L'activité est obligatoire";
        }
        if (!form.value.num_contribuable?.trim()) {
            validationErrors.num_contribuable = 'Le numéro contribuable est obligatoire';
        }

        if (form.value.devise === 'CUSTOM' && !form.value.devise_custom?.trim()) {
            validationErrors.devise_custom = 'Veuillez préciser votre devise';
        }

        if (Object.keys(validationErrors).length > 0) {
            errors.value = validationErrors;
            loading.value = false;
            return;
        }

        let response;

        if (logoFile.value) {
            const formData = new FormData();

            Object.keys(form.value).forEach((key) => {
                const value = form.value[key];
                if (value === null || value === undefined) {
                    formData.append(key, '');
                } else if (typeof value === 'number') {
                    formData.append(key, value.toString());
                } else if (typeof value === 'boolean') {
                    formData.append(key, value ? '1' : '0');
                } else {
                    formData.append(key, String(value));
                }
            });

            if (logoFile.value instanceof File) {
                formData.append('logo', logoFile.value, logoFile.value.name);
            } else {
                console.error("logoFile.value n'est pas un objet File:", logoFile.value);
                errors.value.logo = "Le fichier logo n'est pas valide";
                loading.value = false;
                return;
            }

            formData.append('_method', 'PUT');
            response = await axiosInstance.post('/entreprise', formData);
        } else {
            response = await axiosInstance.put('/entreprise', form.value);
        }

        if (response.data.societes) {
            societes.value = response.data.societes;
        }
        if (response.data.active) {
            activeSociete.value = response.data.active;
        }
        if (response.data.data) {
            hydrateSociete(response.data.data);
        }

        logoFile.value = null;
        logoPreview.value = null;
        updateLogoUrl();

        if (window.$toast) {
            window.$toast.success(response.data.message || 'Informations de la societe mises a jour avec succes');
        }

        emit('updated');
    } catch (error) {
        console.error('Erreur lors de la sauvegarde:', error);

        if (error.response?.data?.errors) {
            // Erreurs de validation du serveur
            const serverErrors = {};
            Object.keys(error.response.data.errors).forEach((key) => {
                serverErrors[key] = error.response.data.errors[key][0];
            });
            errors.value = serverErrors;
        } else {
            // Afficher un toast d'erreur
            if (window.$toast) {
                window.$toast.error('Erreur lors de la sauvegarde des informations');
            }
        }
    } finally {
        loading.value = false;
    }
}

async function activateSociete(id) {
    if (!id || activating.value) return;

    activating.value = true;
    try {
        const response = await axiosInstance.post(`/entreprise/${id}/activer`);
        societes.value = response.data.societes || societes.value;
        activeSociete.value = response.data.active || null;

        const selected = societes.value.find((item) => item.id === id) || response.data.active;
        if (selected) {
            hydrateSociete(selected);
        }

        if (window.$toast) {
            window.$toast.success(response.data.message || 'Societe activee avec succes');
        }

        emit('updated');
    } catch (error) {
        console.error("Erreur lors de l'activation:", error);
        if (window.$toast) {
            window.$toast.error("Erreur lors de l'activation de la societe");
        }
    } finally {
        activating.value = false;
    }
}

// Réinitialiser le formulaire
function resetForm() {
    if (societe.value.id) {
        hydrateSociete(societe.value);
    } else {
        newSociete(false);
    }
    errors.value = {};
    logoFile.value = null;
    logoPreview.value = null;
    updateLogoUrl();
    // Afficher un toast de succès
    if (window.$toast) {
        window.$toast.success('Formulaire réinitialisé');
    }
}

// Formater la date
function formatDate(dateString) {
    if (!dateString) return 'Non disponible';
    return new Date(dateString).toLocaleDateString('fr-FR', {
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}

// Obtenir le label d'un champ pour l'affichage des erreurs
function getFieldLabel(field) {
    const labels = {
        nom: 'Nom complet de la société',
        nom_court: 'Nom court / Sigle',
        activite: 'Activité principale',
        num_contribuable: 'Numéro contribuable',
        siret: 'SIRET',
        centre_rattachement: 'Centre de rattachement',
        tel_1: 'Téléphone principal',
        devise: 'Devise principale',
        devise_custom: 'Devise personnalisée',
        tva: 'Taux de TVA',
        adresse: 'Adresse',
        description: 'Description',
        email: 'Email',
        site_web: 'Site web',
        logo: "Logo de l'entreprise",
    };
    return labels[field] || field;
}

// Effacer l'erreur d'un champ spécifique
function clearFieldError(field) {
    if (errors.value[field]) {
        delete errors.value[field];
        errors.value = { ...errors.value };
    }
}

// Gérer le changement de devise
function handleDeviseChange() {
    if (form.value.devise !== 'CUSTOM') {
        form.value.devise_custom = '';
        clearFieldError('devise_custom');
    }
}

// Aperçu du modèle PDF
async function previewModel(type, event) {
    // Empêcher le comportement par défaut et la propagation
    if (event) {
        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();
    }

    const params = new URLSearchParams();

    // Ajouter le type d'aperçu
    params.append('type', type);

    if (type === 'header') {
        params.append('modele_header', form.value.modele_header || 'classique');
        // Pas besoin du footer pour l'aperçu header seul
    } else if (type === 'footer') {
        params.append('modele_footer', form.value.modele_footer || 'simple');
        // Pas besoin du header pour l'aperçu footer seul
    } else if (type === 'complet') {
        // Aperçu du modèle complet
        if (!form.value.modele_facture_complet) {
            if (window.$toast) {
                window.$toast.error('Veuillez sélectionner un modèle complet');
            }
            return;
        }
        params.append('modele_facture_complet', form.value.modele_facture_complet);
    } else {
        // Aperçu complet (both) - modulaire
        params.append('modele_header', form.value.modele_header || 'classique');
        params.append('modele_footer', form.value.modele_footer || 'simple');
    }

    // Construire l'URL avec le chemin de base
    const basePath = getBasePath();
    const url = `${basePath}/entreprise/preview-pdf?${params.toString()}`;

    try {
        // Ouvrir la modal d'abord
        showPreviewModal.value = true;
        previewPdfUrl.value = ''; // Réinitialiser l'URL

        // Charger le PDF via fetch pour éviter le rechargement de la page
        const response = await fetch(url, {
            method: 'GET',
            headers: {
                Accept: 'application/pdf',
            },
        });

        if (!response.ok) {
            throw new Error('Erreur lors du chargement du PDF');
        }

        // Convertir la réponse en blob
        const blob = await response.blob();

        // Créer une URL blob pour l'iframe
        const blobUrl = URL.createObjectURL(blob);
        previewPdfUrl.value = blobUrl;
    } catch (error) {
        console.error('Erreur lors du chargement du PDF:', error);
        // En cas d'erreur, ouvrir dans un nouvel onglet
        window.open(url, '_blank', 'noopener,noreferrer');
        showPreviewModal.value = false;
    }

    // Retourner false pour être sûr
    return false;
}

// Fermer la modal d'aperçu
function closePreviewModal() {
    // Nettoyer l'URL blob si elle existe
    if (previewPdfUrl.value && previewPdfUrl.value.startsWith('blob:')) {
        URL.revokeObjectURL(previewPdfUrl.value);
    }
    showPreviewModal.value = false;
    previewPdfUrl.value = '';
}
</script>

<style scoped>
/* Styles personnalisés si nécessaire */
.modal-enter-active,
.modal-leave-active {
    transition: opacity 0.3s ease;
}

.modal-enter-from,
.modal-leave-to {
    opacity: 0;
}

.modal-enter-active .relative,
.modal-leave-active .relative {
    transition: transform 0.3s ease;
}

.modal-enter-from .relative,
.modal-leave-to .relative {
    transform: scale(0.9);
}
</style>
