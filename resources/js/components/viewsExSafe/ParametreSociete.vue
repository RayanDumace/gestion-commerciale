<template>
    <div class="min-h-full bg-slate-50/80 text-gray-900">
        <div class="mx-auto max-w-7xl space-y-5 p-3 sm:p-5">
            <!-- En-tête -->
            <header class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                <div class="relative bg-gradient-to-r from-emerald-700 via-teal-700 to-cyan-800 px-5 py-5 text-white sm:px-6">
                    <div class="pointer-events-none absolute -top-20 right-10 h-48 w-48 rounded-full bg-white/10 blur-3xl"></div>
                    <div class="pointer-events-none absolute -bottom-24 left-1/3 h-48 w-48 rounded-full bg-orange-300/20 blur-3xl"></div>

                    <div class="relative flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex items-center gap-4">
                            <div
                                class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white/15 ring-1 ring-white/30"
                            >
                                <img
                                    v-if="logoPreview || logoUrl"
                                    :src="logoPreview || logoUrl"
                                    alt="Logo de l'entreprise"
                                    class="h-full w-full object-contain p-1.5"
                                    @error="handleImageError"
                                />
                                <Building2 v-else class="h-7 w-7 text-white/90" />
                            </div>
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h1 class="text-xl font-bold tracking-tight sm:text-2xl">Paramètres de la société</h1>
                                    <span
                                        v-if="activeSociete?.id"
                                        class="inline-flex items-center gap-1 rounded-full bg-white/15 px-2.5 py-1 text-[11px] font-bold ring-1 ring-white/30"
                                    >
                                        <Check class="h-3 w-3" />
                                        Configurée
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1 rounded-full bg-amber-300/20 px-2.5 py-1 text-[11px] font-bold text-amber-50 ring-1 ring-amber-200/40"
                                    >
                                        <AlertTriangle class="h-3 w-3" />
                                        À configurer
                                    </span>
                                </div>
                                <p class="mt-1 max-w-2xl text-sm text-emerald-50">
                                    Centralisez l’identité, les coordonnées et les paramètres de facturation de votre entreprise.
                                </p>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                @click="newSociete()"
                                class="inline-flex items-center gap-2 rounded-xl bg-white/15 px-3.5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/25 transition-colors hover:bg-white/25"
                            >
                                <Plus class="h-4 w-4" />
                                Nouvelle fiche
                            </button>
                            <button
                                type="button"
                                @click="resetForm"
                                :disabled="loading"
                                class="inline-flex items-center gap-2 rounded-xl bg-white/10 px-3.5 py-2.5 text-sm font-semibold text-white ring-1 ring-white/25 transition-colors hover:bg-white/20 disabled:opacity-50"
                            >
                                <RotateCcw class="h-4 w-4" />
                                Réinitialiser
                            </button>
                            <button
                                type="submit"
                                form="societe-form"
                                :disabled="loading"
                                class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-bold text-emerald-800 shadow-sm transition-colors hover:bg-emerald-50 disabled:opacity-60"
                            >
                                <Loader2 v-if="loading" class="h-4 w-4 animate-spin" />
                                <Save v-else class="h-4 w-4" />
                                {{ loading ? 'Enregistrement…' : 'Enregistrer' }}
                            </button>
                        </div>
                    </div>

                    <div class="relative mt-5 flex items-center gap-3">
                        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-white/20">
                            <div class="h-full rounded-full bg-lime-300 transition-all duration-500" :style="{ width: completionRate + '%' }"></div>
                        </div>
                        <span class="text-xs font-semibold text-white/90">{{ completionRate }}% complété</span>
                    </div>
                </div>
            </header>

            <div class="grid gap-5 lg:grid-cols-[300px_minmax(0,1fr)]">
                <!-- Liste des sociétés -->
                <aside class="space-y-4">
                    <div class="rounded-2xl border border-gray-200 bg-white shadow-sm">
                        <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3.5">
                            <div>
                                <h2 class="text-sm font-bold text-gray-900">Entreprises</h2>
                                <p class="text-xs text-gray-500">{{ societes.length }} fiche(s) enregistrée(s)</p>
                            </div>
                            <button
                                type="button"
                                @click="newSociete()"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-600 text-white transition-colors hover:bg-emerald-700"
                                title="Ajouter une société"
                            >
                                <Plus class="h-4 w-4" />
                            </button>
                        </div>

                        <div class="p-3">
                            <div class="relative mb-3">
                                <Search class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                <input
                                    v-model="societeSearch"
                                    type="search"
                                    placeholder="Rechercher une société…"
                                    class="w-full rounded-lg border border-gray-200 bg-gray-50 py-2 pr-3 pl-9 text-sm text-gray-900 placeholder:text-gray-400 focus:border-emerald-500 focus:ring-2 focus:ring-emerald-500/20 focus:outline-none"
                                />
                            </div>

                            <div v-if="societesFiltrees.length" class="max-h-[420px] space-y-2 overflow-y-auto pr-1">
                                <button
                                    v-for="item in societesFiltrees"
                                    :key="item.uuid || item.id"
                                    type="button"
                                    @click="selectSociete(item)"
                                    :class="[
                                        'w-full rounded-xl border p-3 text-left transition-all focus:ring-2 focus:ring-emerald-500 focus:outline-none',
                                        selectedSocieteId === item.id
                                            ? 'border-emerald-400 bg-emerald-50/70 shadow-sm'
                                            : 'border-gray-200 bg-white hover:border-emerald-200 hover:bg-gray-50',
                                    ]"
                                >
                                    <div class="flex items-start gap-3">
                                        <div
                                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100"
                                        >
                                            {{ initiales(item.nom) }}
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex items-center gap-2">
                                                <p class="truncate text-sm font-semibold text-gray-900">{{ item.nom }}</p>
                                                <span
                                                    v-if="item.is_active"
                                                    class="shrink-0 rounded-full bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-700"
                                                >
                                                    Active
                                                </span>
                                            </div>
                                            <p class="mt-0.5 truncate text-xs text-gray-500">
                                                {{ item.nom_court || item.num_contribuable || 'Sans identifiant' }}
                                            </p>
                                            <p v-if="item.tel_1 || item.email" class="mt-1 truncate text-[11px] text-gray-400">
                                                {{ item.tel_1 || item.email }}
                                            </p>
                                        </div>
                                    </div>
                                </button>
                            </div>

                            <div v-else class="py-8 text-center">
                                <Building2 class="mx-auto h-8 w-8 text-gray-300" />
                                <p class="mt-2 text-sm font-medium text-gray-700">
                                    {{ societeSearch ? 'Aucun résultat' : 'Aucune société' }}
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    {{ societeSearch ? 'Essayez un autre terme de recherche.' : 'Ajoutez votre première fiche.' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Statut de la fiche -->
                    <div class="rounded-2xl border border-gray-200 bg-white p-4 shadow-sm">
                        <div class="flex items-center gap-2 text-xs font-bold tracking-wide text-gray-500 uppercase">
                            <ShieldCheck class="h-4 w-4 text-emerald-600" />
                            Statut de la fiche
                        </div>
                        <dl class="mt-3 space-y-2 text-sm">
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-gray-500">Identifiant</dt>
                                <dd class="font-semibold text-gray-900">{{ form.id ? `#${form.id}` : 'Nouvelle fiche' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-gray-500">Devise</dt>
                                <dd class="font-semibold text-gray-900">
                                    {{ form.devise === 'CUSTOM' ? form.devise_custom || '—' : form.devise || '—' }}
                                </dd>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-gray-500">TVA</dt>
                                <dd class="font-semibold text-gray-900">{{ form.tva || 0 }}%</dd>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-gray-500">Modèle PDF</dt>
                                <dd class="truncate text-right font-semibold text-gray-900">
                                    {{ form.modele_facture_type === 'complet' ? 'Complet' : 'Modulaire' }}
                                </dd>
                            </div>
                        </dl>

                        <button
                            v-if="form.id && !form.is_active"
                            type="button"
                            @click="activateSociete(form)"
                            :disabled="activating"
                            class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-3 py-2 text-xs font-bold text-white transition-colors hover:bg-emerald-700 disabled:opacity-50"
                        >
                            <Check class="h-4 w-4" />
                            {{ activating ? 'Activation…' : 'Activer cette société' }}
                        </button>
                        <div
                            v-else-if="form.is_active"
                            class="mt-4 flex items-center justify-center gap-2 rounded-lg bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-700 ring-1 ring-emerald-100"
                        >
                            <Check class="h-4 w-4" />
                            Utilisée sur les PDF
                        </div>
                    </div>
                </aside>

                <!-- Formulaire -->
                <div class="min-w-0">
                    <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
                        <!-- Onglets -->
                        <div class="flex gap-1 overflow-x-auto border-b border-gray-100 bg-gray-50/70 px-2 pt-2">
                            <button
                                v-for="tab in tabs"
                                :key="tab.key"
                                type="button"
                                @click="activeTab = tab.key"
                                :class="[
                                    'inline-flex shrink-0 items-center gap-2 rounded-t-lg px-3.5 py-2.5 text-sm font-semibold transition-colors',
                                    activeTab === tab.key
                                        ? 'bg-white text-emerald-700 shadow-[inset_0_-2px_0_0_var(--color-emerald-600)]'
                                        : 'text-gray-500 hover:bg-white/60 hover:text-gray-800',
                                ]"
                            >
                                <component :is="tab.icon" class="h-4 w-4" />
                                {{ tab.label }}
                                <span v-if="tabHasError(tab.key)" class="h-1.5 w-1.5 rounded-full bg-red-500"></span>
                                <span v-else-if="tab.key === 'options' && isSuperAdmin" class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                            </button>
                        </div>

                        <!-- Erreurs -->
                        <div v-if="Object.keys(errors).length > 0" class="m-4 rounded-xl border border-red-200 bg-red-50 p-4">
                            <div class="flex items-start gap-3">
                                <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0 text-red-500" />
                                <div class="min-w-0">
                                    <h3 class="text-sm font-bold text-red-800">Veuillez corriger les erreurs suivantes</h3>
                                    <ul class="mt-2 list-inside list-disc space-y-1 text-sm text-red-700">
                                        <li v-for="(error, field) in errors" :key="field">
                                            <span class="font-semibold">{{ getFieldLabel(field) }} :</span> {{ error }}
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <form id="societe-form" novalidate @submit.prevent="saveSociete" class="p-4 sm:p-6">
                            <!-- Identité -->
                            <section v-show="activeTab === 'identite'" class="space-y-6">
                                <div class="grid gap-6 lg:grid-cols-[220px_minmax(0,1fr)]">
                                    <div class="space-y-2">
                                        <label class="text-xs font-bold tracking-wide text-gray-500 uppercase">Logo</label>
                                        <div
                                            class="flex flex-col items-center rounded-xl border-2 border-dashed border-gray-200 bg-gray-50/60 p-5 text-center"
                                        >
                                            <div
                                                class="flex h-24 w-24 items-center justify-center overflow-hidden rounded-2xl bg-white ring-1 ring-gray-200"
                                            >
                                                <img
                                                    v-if="logoPreview || logoUrl"
                                                    :src="logoPreview || logoUrl"
                                                    alt="Logo de l'entreprise"
                                                    class="h-full w-full object-contain p-2"
                                                    @error="handleImageError"
                                                />
                                                <Building2 v-else class="h-10 w-10 text-gray-300" />
                                            </div>
                                            <label
                                                for="logo-input"
                                                class="mt-3 inline-flex cursor-pointer items-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-bold text-white transition-colors hover:bg-emerald-700"
                                            >
                                                <Upload class="h-4 w-4" />
                                                {{ logoFile ? 'Changer le logo' : 'Téléverser un logo' }}
                                                <input id="logo-input" type="file" accept="image/*" class="hidden" @change="handleLogoChange" />
                                            </label>
                                            <p v-if="logoFile" class="mt-2 max-w-full truncate text-xs text-gray-600">
                                                {{ logoFile.name }}
                                            </p>
                                            <p class="mt-1 text-[11px] text-gray-500">JPG ou PNG · 5 Mo maximum</p>
                                            <p v-if="errors.logo" class="mt-1 text-xs font-medium text-red-600">{{ errors.logo }}</p>
                                        </div>
                                    </div>

                                    <div class="grid gap-4 sm:grid-cols-2">
                                        <div class="space-y-1.5 sm:col-span-2">
                                            <label for="nom" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                                Raison sociale <span class="text-red-500">*</span>
                                            </label>
                                            <input
                                                id="nom"
                                                v-model="form.nom"
                                                type="text"
                                                placeholder="Ex : Société Industrielle du Cameroun"
                                                :class="fieldClass('nom')"
                                                @input="clearFieldError('nom')"
                                                required
                                            />
                                            <p v-if="errors.nom" class="text-xs font-medium text-red-600">{{ errors.nom }}</p>
                                        </div>

                                        <div class="space-y-1.5">
                                            <label for="nom_court" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                                Nom court / Sigle
                                            </label>
                                            <input
                                                id="nom_court"
                                                v-model="form.nom_court"
                                                type="text"
                                                placeholder="Ex : SIC"
                                                :class="fieldClass('nom_court')"
                                                @input="clearFieldError('nom_court')"
                                            />
                                            <p v-if="errors.nom_court" class="text-xs font-medium text-red-600">{{ errors.nom_court }}</p>
                                        </div>

                                        <div class="space-y-1.5">
                                            <label for="num_contribuable" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                                Numéro contribuable <span class="text-red-500">*</span>
                                            </label>
                                            <input
                                                id="num_contribuable"
                                                v-model="form.num_contribuable"
                                                type="text"
                                                placeholder="Ex : M123456789"
                                                :class="fieldClass('num_contribuable')"
                                                @input="clearFieldError('num_contribuable')"
                                                required
                                            />
                                            <p v-if="errors.num_contribuable" class="text-xs font-medium text-red-600">
                                                {{ errors.num_contribuable }}
                                            </p>
                                        </div>

                                        <div class="space-y-1.5 sm:col-span-2">
                                            <label for="activite" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                                Activité <span class="text-red-500">*</span>
                                            </label>
                                            <input
                                                id="activite"
                                                v-model="form.activite"
                                                type="text"
                                                placeholder="Ex : Production et vente de produits alimentaires"
                                                :class="fieldClass('activite')"
                                                @input="clearFieldError('activite')"
                                                required
                                            />
                                            <p v-if="errors.activite" class="text-xs font-medium text-red-600">{{ errors.activite }}</p>
                                        </div>

                                        <div class="space-y-1.5">
                                            <label for="forme_juridique" class="text-xs font-bold tracking-wide text-gray-500 uppercase">Forme juridique</label>
                                            <input
                                                id="forme_juridique"
                                                v-model="form.forme_juridique"
                                                type="text"
                                                placeholder="Ex : SARL, SA, SAS..."
                                                :class="fieldClass('forme_juridique')"
                                                @input="clearFieldError('forme_juridique')"
                                            />
                                            <p v-if="errors.forme_juridique" class="text-xs font-medium text-red-600">{{ errors.forme_juridique }}</p>
                                        </div>

                                        <div class="space-y-1.5">
                                            <label for="capital_social" class="text-xs font-bold tracking-wide text-gray-500 uppercase">Capital social</label>
                                            <input
                                                id="capital_social"
                                                v-model="form.capital_social"
                                                type="text"
                                                placeholder="Ex : 1 000 000 FCFA"
                                                :class="fieldClass('capital_social')"
                                                @input="clearFieldError('capital_social')"
                                            />
                                            <p v-if="errors.capital_social" class="text-xs font-medium text-red-600">{{ errors.capital_social }}</p>
                                        </div>

                                        <div class="space-y-1.5">
                                            <label for="siret" class="text-xs font-bold tracking-wide text-gray-500 uppercase">SIRET</label>
                                            <input
                                                id="siret"
                                                v-model="form.siret"
                                                type="text"
                                                placeholder="Ex : 12345678900001"
                                                :class="fieldClass('siret')"
                                                @input="clearFieldError('siret')"
                                            />
                                            <p v-if="errors.siret" class="text-xs font-medium text-red-600">{{ errors.siret }}</p>
                                        </div>

                                        <div class="space-y-1.5">
                                            <label for="rcc" class="text-xs font-bold tracking-wide text-gray-500 uppercase">RCC / RCCM</label>
                                            <input
                                                id="rcc"
                                                v-model="form.rcc"
                                                type="text"
                                                placeholder="Ex : RC/DLA/2024/B/1234"
                                                :class="fieldClass('rcc')"
                                                @input="clearFieldError('rcc')"
                                            />
                                            <p v-if="errors.rcc" class="text-xs font-medium text-red-600">{{ errors.rcc }}</p>
                                        </div>

                                        <div class="space-y-1.5">
                                            <label for="nui" class="text-xs font-bold tracking-wide text-gray-500 uppercase">NUI / NIU</label>
                                            <input
                                                id="nui"
                                                v-model="form.nui"
                                                type="text"
                                                placeholder="Ex : P123456789012A"
                                                :class="fieldClass('nui')"
                                                @input="clearFieldError('nui')"
                                            />
                                            <p v-if="errors.nui" class="text-xs font-medium text-red-600">{{ errors.nui }}</p>
                                        </div>

                                        <div class="space-y-1.5">
                                            <label for="tva_autre" class="text-xs font-bold tracking-wide text-gray-500 uppercase">TVA / Autre taxe</label>
                                            <input
                                                id="tva_autre"
                                                v-model="form.tva_autre"
                                                type="text"
                                                placeholder="Ex : N° TVA intracom / autre identifiant fiscal"
                                                :class="fieldClass('tva_autre')"
                                                @input="clearFieldError('tva_autre')"
                                            />
                                            <p v-if="errors.tva_autre" class="text-xs font-medium text-red-600">{{ errors.tva_autre }}</p>
                                        </div>

                                        <div class="space-y-1.5">
                                            <label for="centre_rattachement" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                                Centre de rattachement
                                            </label>
                                            <input
                                                id="centre_rattachement"
                                                v-model="form.centre_rattachement"
                                                type="text"
                                                placeholder="Ex : Centre des Impôts de Yaoundé"
                                                :class="fieldClass('centre_rattachement')"
                                                @input="clearFieldError('centre_rattachement')"
                                            />
                                            <p v-if="errors.centre_rattachement" class="text-xs font-medium text-red-600">
                                                {{ errors.centre_rattachement }}
                                            </p>
                                        </div>

                                        <div class="space-y-1.5 sm:col-span-2">
                                            <label for="description" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                                Description de l’entreprise
                                            </label>
                                            <textarea
                                                id="description"
                                                v-model="form.description"
                                                rows="4"
                                                placeholder="Présentez brièvement l’activité et le positionnement de l’entreprise…"
                                                :class="fieldClass('description')"
                                            ></textarea>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <!-- Coordonnées -->
                            <section v-show="activeTab === 'coordonnees'" class="space-y-5">
                                <div class="flex items-center gap-3 rounded-xl bg-emerald-50/70 px-4 py-3 ring-1 ring-emerald-100">
                                    <MapPin class="h-5 w-5 shrink-0 text-emerald-600" />
                                    <p class="text-sm text-emerald-900">
                                        Ces informations apparaissent sur vos documents commerciaux et vos factures.
                                    </p>
                                </div>

                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="space-y-1.5">
                                        <label for="tel_1" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                            Téléphone principal <span class="text-red-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <Phone class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                            <input
                                                id="tel_1"
                                                v-model="form.tel_1"
                                                type="text"
                                                placeholder="+237 222 123 456"
                                                :class="[fieldClass('tel_1'), 'pl-9']"
                                                @input="clearFieldError('tel_1')"
                                                required
                                            />
                                        </div>
                                        <p v-if="errors.tel_1" class="text-xs font-medium text-red-600">{{ errors.tel_1 }}</p>
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="tel_2" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                            Téléphone secondaire
                                        </label>
                                        <div class="relative">
                                            <Phone class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                            <input
                                                id="tel_2"
                                                v-model="form.tel_2"
                                                type="text"
                                                placeholder="+237 222 123 457"
                                                :class="[fieldClass('tel_2'), 'pl-9']"
                                            />
                                        </div>
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="fax" class="text-xs font-bold tracking-wide text-gray-500 uppercase">Fax</label>
                                        <input id="fax" v-model="form.fax" type="text" placeholder="+237 222 123 458" :class="fieldClass('fax')" />
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="bp" class="text-xs font-bold tracking-wide text-gray-500 uppercase"> Boîte postale </label>
                                        <input id="bp" v-model="form.bp" type="text" placeholder="BP 1234 Yaoundé" :class="fieldClass('bp')" />
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="email" class="text-xs font-bold tracking-wide text-gray-500 uppercase">Email</label>
                                        <div class="relative">
                                            <Mail class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                            <input
                                                id="email"
                                                v-model="form.email"
                                                type="email"
                                                placeholder="contact@societe.cm"
                                                :class="[fieldClass('email'), 'pl-9']"
                                            />
                                        </div>
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="site_web" class="text-xs font-bold tracking-wide text-gray-500 uppercase"> Site web </label>
                                        <div class="relative">
                                            <Globe class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400" />
                                            <input
                                                id="site_web"
                                                v-model="form.site_web"
                                                type="url"
                                                placeholder="https://www.societe.cm"
                                                :class="[fieldClass('site_web'), 'pl-9']"
                                            />
                                        </div>
                                    </div>

                                    <div class="space-y-1.5 sm:col-span-2">
                                        <label for="adresse" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                            Adresse
                                        </label>
                                        <textarea
                                            id="adresse"
                                            v-model="form.adresse"
                                            rows="2"
                                            placeholder="Rue, quartier, immeuble…"
                                            :class="fieldClass('adresse')"
                                        ></textarea>
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="code_postal" class="text-xs font-bold tracking-wide text-gray-500 uppercase">Code postal (CP)</label>
                                        <input id="code_postal" v-model="form.code_postal" type="text" placeholder="Ex : 12345" :class="fieldClass('code_postal')" @input="clearFieldError('code_postal')" />
                                        <p v-if="errors.code_postal" class="text-xs font-medium text-red-600">{{ errors.code_postal }}</p>
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="ville" class="text-xs font-bold tracking-wide text-gray-500 uppercase">Ville</label>
                                        <input id="ville" v-model="form.ville" type="text" placeholder="Ex : Douala" :class="fieldClass('ville')" @input="clearFieldError('ville')" />
                                        <p v-if="errors.ville" class="text-xs font-medium text-red-600">{{ errors.ville }}</p>
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="region" class="text-xs font-bold tracking-wide text-gray-500 uppercase">Région / Province</label>
                                        <input id="region" v-model="form.region" type="text" placeholder="Ex : Littoral" :class="fieldClass('region')" @input="clearFieldError('region')" />
                                        <p v-if="errors.region" class="text-xs font-medium text-red-600">{{ errors.region }}</p>
                                    </div>

                                    <div class="space-y-1.5">
                                        <label for="pays" class="text-xs font-bold tracking-wide text-gray-500 uppercase">Pays</label>
                                        <input id="pays" v-model="form.pays" type="text" placeholder="Ex : Cameroun" :class="fieldClass('pays')" @input="clearFieldError('pays')" />
                                        <p v-if="errors.pays" class="text-xs font-medium text-red-600">{{ errors.pays }}</p>
                                    </div>
                                </div>
                            </section>

                            <!-- Contacts -->
                            <section v-show="activeTab === 'contacts'" class="space-y-5">
                                <div class="flex items-center gap-3 rounded-xl bg-sky-50/70 px-4 py-3 ring-1 ring-sky-100">
                                    <Users class="h-5 w-5 shrink-0 text-sky-600" />
                                    <p class="text-sm text-sky-900">Renseignez jusqu’à trois personnes de référence pour vos échanges commerciaux.</p>
                                </div>

                                <div class="grid gap-4 xl:grid-cols-3">
                                    <div v-for="n in 3" :key="n" class="space-y-4 rounded-xl border border-gray-200 bg-gray-50/40 p-4">
                                        <div class="flex items-center gap-2">
                                            <div
                                                class="flex h-7 w-7 items-center justify-center rounded-full bg-white text-xs font-bold text-emerald-700 ring-1 ring-gray-200"
                                            >
                                                {{ n }}
                                            </div>
                                            <h3 class="text-sm font-bold text-gray-800">Personne {{ n }}</h3>
                                        </div>

                                        <div class="space-y-1.5">
                                            <label :for="`contact${n}_nom`" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                                Nom complet
                                            </label>
                                            <input
                                                :id="`contact${n}_nom`"
                                                v-model="form[`contact${n}_nom`]"
                                                type="text"
                                                :placeholder="n === 1 ? 'Ex : Jean Dupont' : n === 2 ? 'Ex : Marie Martin' : 'Ex : Paul Durand'"
                                                :class="fieldClass(`contact${n}_nom`)"
                                            />
                                        </div>

                                        <div class="space-y-1.5">
                                            <label :for="`contact${n}_fonction`" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                                Fonction
                                            </label>
                                            <input
                                                :id="`contact${n}_fonction`"
                                                v-model="form[`contact${n}_fonction`]"
                                                type="text"
                                                :placeholder="
                                                    n === 1 ? 'Directeur Général' : n === 2 ? 'Directeur Financier' : 'Responsable Commercial'
                                                "
                                                :class="fieldClass(`contact${n}_fonction`)"
                                            />
                                        </div>

                                        <div class="space-y-1.5">
                                            <label :for="`contact${n}_telephone`" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                                Téléphone
                                            </label>
                                            <input
                                                :id="`contact${n}_telephone`"
                                                v-model="form[`contact${n}_telephone`]"
                                                type="text"
                                                placeholder="+237 222 123 456"
                                                :class="fieldClass(`contact${n}_telephone`)"
                                            />
                                        </div>

                                        <div class="space-y-1.5">
                                            <label :for="`contact${n}_email`" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                                Email
                                            </label>
                                            <input
                                                :id="`contact${n}_email`"
                                                v-model="form[`contact${n}_email`]"
                                                type="email"
                                                placeholder="contact@societe.cm"
                                                :class="fieldClass(`contact${n}_email`)"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <!-- Finance & documents -->
                            <section v-show="activeTab === 'finance'" class="space-y-5">
                                <div class="grid gap-5 xl:grid-cols-2">
                                    <!-- Paramètres financiers -->
                                    <div class="rounded-xl border border-gray-200 p-4 sm:p-5">
                                        <div class="mb-4 flex items-center gap-3">
                                            <div
                                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-700 ring-1 ring-amber-100"
                                            >
                                                <Wallet class="h-5 w-5" />
                                            </div>
                                            <div>
                                                <h3 class="text-sm font-bold text-gray-900">Paramètres financiers</h3>
                                                <p class="text-xs text-gray-500">Devise et fiscalité par défaut</p>
                                            </div>
                                        </div>

                                        <div class="space-y-4">
                                            <div class="space-y-1.5">
                                                <label for="devise" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                                    Devise principale
                                                </label>
                                                <select
                                                    id="devise"
                                                    v-model="form.devise"
                                                    :class="fieldClass('devise')"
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
                                                <p v-if="errors.devise" class="text-xs font-medium text-red-600">{{ errors.devise }}</p>
                                            </div>

                                            <div v-if="form.devise === 'CUSTOM'" class="space-y-1.5">
                                                <label for="devise_custom" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                                    Précisez votre devise
                                                </label>
                                                <input
                                                    id="devise_custom"
                                                    v-model="form.devise_custom"
                                                    type="text"
                                                    placeholder="Ex : CAD, JPY, CHF…"
                                                    :class="fieldClass('devise_custom')"
                                                    @input="clearFieldError('devise_custom')"
                                                />
                                                <p v-if="errors.devise_custom" class="text-xs font-medium text-red-600">
                                                    {{ errors.devise_custom }}
                                                </p>
                                                <p class="text-[11px] text-gray-500">Saisissez le code ISO de votre devise (3 lettres).</p>
                                            </div>

                                            <div class="space-y-1.5">
                                                <label for="tva" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                                    Taux de TVA (%)
                                                </label>
                                                <input
                                                    id="tva"
                                                    v-model="form.tva"
                                                    type="number"
                                                    step="0.01"
                                                    min="0"
                                                    max="100"
                                                    placeholder="19.25"
                                                    :class="fieldClass('tva')"
                                                    @input="clearFieldError('tva')"
                                                />
                                                <p v-if="errors.tva" class="text-xs font-medium text-red-600">{{ errors.tva }}</p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Modèles PDF -->
                                    <div class="rounded-xl border border-gray-200 p-4 sm:p-5">
                                        <div class="mb-4 flex items-center gap-3">
                                            <div
                                                class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700 ring-1 ring-indigo-100"
                                            >
                                                <FileText class="h-5 w-5" />
                                            </div>
                                            <div>
                                                <h3 class="text-sm font-bold text-gray-900">Modèles de documents PDF</h3>
                                                <p class="text-xs text-gray-500">Apparence de vos factures et documents</p>
                                            </div>
                                        </div>

                                        <div class="space-y-4">
                                            <div class="space-y-1.5">
                                                <label for="modele_facture_type" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                                    Type de modèle
                                                </label>
                                                <select
                                                    id="modele_facture_type"
                                                    v-model="form.modele_facture_type"
                                                    :class="fieldClass('modele_facture_type')"
                                                >
                                                    <option value="modulaire">Modulaire (en-tête + pied de page)</option>
                                                    <option value="complet">Complet (modèle unique)</option>
                                                </select>
                                                <p class="text-[11px] text-gray-500">
                                                    Le système modulaire combine un en-tête et un pied de page. Le système complet utilise un modèle
                                                    unique.
                                                </p>
                                            </div>

                                            <div v-if="form.modele_facture_type === 'complet'" class="space-y-1.5">
                                                <div class="flex items-center justify-between gap-2">
                                                    <label
                                                        for="modele_facture_complet"
                                                        class="text-xs font-bold tracking-wide text-gray-500 uppercase"
                                                    >
                                                        Modèle complet
                                                    </label>
                                                    <button
                                                        type="button"
                                                        @click.stop.prevent="previewModel('complet', $event)"
                                                        class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 transition-colors hover:bg-indigo-100"
                                                    >
                                                        <Eye class="h-3.5 w-3.5" />
                                                        Aperçu
                                                    </button>
                                                </div>
                                                <select
                                                    id="modele_facture_complet"
                                                    v-model="form.modele_facture_complet"
                                                    :class="fieldClass('modele_facture_complet')"
                                                >
                                                    <option value="">-- Aucun modèle sélectionné --</option>
                                                    <option v-for="modele in modelesComplets" :key="modele.value" :value="modele.value">
                                                        {{ modele.label }}
                                                    </option>
                                                </select>
                                            </div>

                                            <div v-if="form.modele_facture_type === 'modulaire'" class="space-y-4">
                                                <div class="space-y-1.5">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <label for="modele_header" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                                            Modèle d’en-tête
                                                        </label>
                                                        <button
                                                            type="button"
                                                            @click.stop.prevent="previewModel('header', $event)"
                                                            class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 transition-colors hover:bg-indigo-100"
                                                        >
                                                            <Eye class="h-3.5 w-3.5" />
                                                            Aperçu
                                                        </button>
                                                    </div>
                                                    <select id="modele_header" v-model="form.modele_header" :class="fieldClass('modele_header')">
                                                        <option value="classique">Classique</option>
                                                        <option value="moderne">Moderne</option>
                                                        <option value="minimal">Minimal</option>
                                                        <option value="elegant-sans-logo">Élégant (sans logo)</option>
                                                        <option value="corporate-ohada">Corporate OHADA</option>
                                                    </select>
                                                </div>

                                                <div class="space-y-1.5">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <label for="modele_footer" class="text-xs font-bold tracking-wide text-gray-500 uppercase">
                                                            Modèle de pied de page
                                                        </label>
                                                        <button
                                                            type="button"
                                                            @click.stop.prevent="previewModel('footer', $event)"
                                                            class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-50 px-2.5 py-1.5 text-xs font-semibold text-indigo-700 transition-colors hover:bg-indigo-100"
                                                        >
                                                            <Eye class="h-3.5 w-3.5" />
                                                            Aperçu
                                                        </button>
                                                    </div>
                                                    <select id="modele_footer" v-model="form.modele_footer" :class="fieldClass('modele_footer')">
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
                                                </div>

                                                <button
                                                    type="button"
                                                    @click.stop.prevent="previewModel('both', $event)"
                                                    class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-indigo-700"
                                                >
                                                    <Eye class="h-4 w-4" />
                                                    Voir l’aperçu complet
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <!-- Aperçu -->
                            <section v-show="activeTab === 'apercu'" class="space-y-5">
                                <div class="overflow-hidden rounded-xl border border-gray-200">
                                    <div
                                        class="flex flex-col items-center gap-4 bg-gradient-to-r from-gray-50 to-emerald-50/50 p-5 sm:flex-row sm:items-start"
                                    >
                                        <div
                                            class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-gray-200"
                                        >
                                            <img
                                                v-if="logoPreview || logoUrl"
                                                :src="logoPreview || logoUrl"
                                                alt="Logo de l'entreprise"
                                                class="h-full w-full object-contain p-2"
                                                @error="handleImageError"
                                            />
                                            <Building2 v-else class="h-9 w-9 text-gray-300" />
                                        </div>
                                        <div class="min-w-0 text-center sm:text-left">
                                            <h3 class="truncate text-lg font-bold text-gray-900">{{ form.nom || 'Nom de la société' }}</h3>
                                            <p v-if="form.nom_court" class="text-sm font-semibold text-emerald-700">{{ form.nom_court }}</p>
                                            <p class="mt-1 text-sm text-gray-600">{{ form.activite || 'Activité non renseignée' }}</p>
                                            <div class="mt-2 flex flex-wrap justify-center gap-2 sm:justify-start">
                                                <span
                                                    class="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-1 text-[11px] font-semibold text-gray-700 ring-1 ring-gray-200"
                                                >
                                                    <Wallet class="h-3 w-3 text-emerald-600" />
                                                    {{
                                                        form.devise === 'CUSTOM'
                                                            ? form.devise_custom || 'Devise libre'
                                                            : form.devise || 'Devise non définie'
                                                    }}
                                                </span>
                                                <span
                                                    class="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-1 text-[11px] font-semibold text-gray-700 ring-1 ring-gray-200"
                                                >
                                                    <Hash class="h-3 w-3 text-emerald-600" />
                                                    TVA {{ form.tva || 0 }}%
                                                </span>
                                                <span
                                                    v-if="form.is_active"
                                                    class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-semibold text-emerald-700"
                                                >
                                                    <Check class="h-3 w-3" />
                                                    Active
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="grid gap-5 p-5 sm:grid-cols-2 xl:grid-cols-3">
                                        <div>
                                            <h4 class="text-xs font-bold tracking-wide text-gray-500 uppercase">Identité</h4>
                                            <dl class="mt-2 space-y-2 text-sm">
                                                <div>
                                                    <dt class="text-xs text-gray-500">Numéro contribuable</dt>
                                                    <dd class="font-semibold text-gray-900">{{ form.num_contribuable || 'Non renseigné' }}</dd>
                                                </div>
                                                <div v-if="form.siret">
                                                    <dt class="text-xs text-gray-500">SIRET</dt>
                                                    <dd class="font-semibold text-gray-900">{{ form.siret }}</dd>
                                                </div>
                                                <div v-if="form.centre_rattachement">
                                                    <dt class="text-xs text-gray-500">Centre de rattachement</dt>
                                                    <dd class="font-semibold text-gray-900">{{ form.centre_rattachement }}</dd>
                                                </div>
                                            </dl>
                                        </div>

                                        <div>
                                            <h4 class="text-xs font-bold tracking-wide text-gray-500 uppercase">Contact</h4>
                                            <dl class="mt-2 space-y-2 text-sm">
                                                <div>
                                                    <dt class="text-xs text-gray-500">Téléphone principal</dt>
                                                    <dd class="font-semibold text-gray-900">{{ form.tel_1 || 'Non renseigné' }}</dd>
                                                </div>
                                                <div v-if="form.email">
                                                    <dt class="text-xs text-gray-500">Email</dt>
                                                    <dd class="truncate font-semibold text-emerald-700">{{ form.email }}</dd>
                                                </div>
                                                <div v-if="form.site_web">
                                                    <dt class="text-xs text-gray-500">Site web</dt>
                                                    <dd class="truncate font-semibold text-emerald-700">{{ form.site_web }}</dd>
                                                </div>
                                                <div v-if="form.adresse">
                                                    <dt class="text-xs text-gray-500">Adresse</dt>
                                                    <dd class="font-semibold text-gray-900">{{ form.adresse }}</dd>
                                                </div>
                                            </dl>
                                        </div>

                                        <div>
                                            <h4 class="text-xs font-bold tracking-wide text-gray-500 uppercase">Documents</h4>
                                            <dl class="mt-2 space-y-2 text-sm">
                                                <div>
                                                    <dt class="text-xs text-gray-500">Type de modèle</dt>
                                                    <dd class="font-semibold text-gray-900">
                                                        {{ form.modele_facture_type === 'complet' ? 'Complet' : 'Modulaire' }}
                                                    </dd>
                                                </div>
                                                <div v-if="form.modele_facture_type === 'modulaire'">
                                                    <dt class="text-xs text-gray-500">En-tête / pied de page</dt>
                                                    <dd class="font-semibold text-gray-900">
                                                        {{ form.modele_header || 'classique' }} · {{ form.modele_footer || 'simple' }}
                                                    </dd>
                                                </div>
                                                <div v-else>
                                                    <dt class="text-xs text-gray-500">Modèle complet</dt>
                                                    <dd class="font-semibold text-gray-900">
                                                        {{ form.modele_facture_complet || 'Non sélectionné' }}
                                                    </dd>
                                                </div>
                                                <div v-if="societe.updated_at">
                                                    <dt class="text-xs text-gray-500">Dernière mise à jour</dt>
                                                    <dd class="font-semibold text-gray-900">{{ formatDate(societe.updated_at) }}</dd>
                                                </div>
                                            </dl>
                                        </div>
                                    </div>
                                </div>
                            </section>

                            <!-- Options -->
                            <section v-show="activeTab === 'options'" class="space-y-5">
                                <template v-if="isSuperAdmin">
                                    <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-4 sm:p-5">
                                        <div class="flex items-start gap-3">
                                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                                                <ShieldCheck class="h-5 w-5" />
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <h3 class="text-sm font-bold text-gray-900">Paramètres administrateur</h3>
                                                <p class="text-xs text-gray-600">Options réservées aux super administrateurs.</p>

                                                <label
                                                    for="afficher_agences_construction"
                                                    class="mt-4 flex cursor-pointer items-start gap-3 rounded-lg border border-amber-200 bg-white p-3 transition-colors hover:bg-amber-50"
                                                >
                                                    <input
                                                        id="afficher_agences_construction"
                                                        v-model="form.afficher_agences_construction"
                                                        type="checkbox"
                                                        class="mt-0.5 h-4 w-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500"
                                                    />
                                                    <span>
                                                        <span class="block text-sm font-semibold text-gray-900"
                                                            >Afficher les agences en construction</span
                                                        >
                                                        <span class="block text-xs text-gray-500">
                                                            Rend visibles les agences au statut « En Construction » dans les listes.
                                                        </span>
                                                    </span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="rounded-xl border border-sky-200 bg-sky-50/60 p-4 sm:p-5">
                                        <div class="flex items-start gap-3">
                                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-100 text-sky-700">
                                                <Users class="h-5 w-5" />
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center justify-between gap-2">
                                                    <div>
                                                        <h3 class="text-sm font-bold text-gray-900">Présence en ligne</h3>
                                                        <p class="text-xs text-gray-600">
                                                            Choisissez les rôles autorisés à voir qui est connecté. Le réglage s’applique à la société
                                                            active.
                                                        </p>
                                                    </div>
                                                    <span
                                                        class="inline-flex items-center gap-1 rounded-full bg-white px-2.5 py-1 text-[11px] font-bold text-sky-700 ring-1 ring-sky-200"
                                                    >
                                                        {{ (form.presence_visible_roles || []).length }} rôle(s) sélectionné(s)
                                                    </span>
                                                </div>

                                                <div class="mt-4 flex items-center gap-3 rounded-lg border border-sky-200 bg-white px-3 py-2.5">
                                                    <ShieldCheck class="h-4 w-4 shrink-0 text-sky-600" />
                                                    <p class="text-xs text-gray-600">
                                                        Le super administrateur voit toujours les personnes connectées, quel que soit le réglage.
                                                    </p>
                                                </div>

                                                <div v-if="rolesLoading" class="mt-4 flex items-center gap-2 text-sm text-gray-500">
                                                    <Loader2 class="h-4 w-4 animate-spin" />
                                                    Chargement des rôles…
                                                </div>

                                                <div
                                                    v-else-if="rolesError"
                                                    class="mt-4 flex flex-wrap items-center gap-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2.5"
                                                >
                                                    <AlertTriangle class="h-4 w-4 text-red-500" />
                                                    <p class="text-xs text-red-700">{{ rolesError }}</p>
                                                    <button
                                                        type="button"
                                                        class="rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-red-700 transition-colors hover:bg-red-50"
                                                        @click="loadRoles"
                                                    >
                                                        Réessayer
                                                    </button>
                                                </div>

                                                <template v-else>
                                                    <div class="mt-4 flex items-center justify-between gap-2">
                                                        <p class="text-xs font-bold tracking-wide text-gray-500 uppercase">Rôles autorisés</p>
                                                        <button
                                                            type="button"
                                                            :disabled="!selectableRoles.length"
                                                            class="rounded-lg border border-sky-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-sky-700 transition-colors hover:bg-sky-50 disabled:cursor-not-allowed disabled:opacity-50"
                                                            @click="toggleAllRoles"
                                                        >
                                                            {{ allRolesSelected ? 'Tout désélectionner' : 'Tout sélectionner' }}
                                                        </button>
                                                    </div>

                                                    <div v-if="selectableRoles.length" class="mt-2 grid gap-2 sm:grid-cols-2">
                                                        <label
                                                            v-for="role in selectableRoles"
                                                            :key="role.id"
                                                            class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-gray-200 bg-white px-3 py-2.5 transition-colors hover:border-sky-300 hover:bg-sky-50/50"
                                                        >
                                                            <input
                                                                v-model="form.presence_visible_roles"
                                                                type="checkbox"
                                                                :value="role.name"
                                                                class="mt-0.5 h-4 w-4 rounded border-gray-300 text-sky-600 focus:ring-sky-500"
                                                            />
                                                            <span class="min-w-0">
                                                                <span class="block truncate text-sm font-semibold text-gray-900">{{
                                                                    role.display_name || role.name
                                                                }}</span>
                                                                <span class="block truncate text-[11px] text-gray-500">
                                                                    {{ role.name }}
                                                                    <template v-if="role.is_system"> · rôle système</template>
                                                                </span>
                                                            </span>
                                                        </label>
                                                    </div>

                                                    <p
                                                        v-else
                                                        class="mt-3 rounded-lg border border-gray-200 bg-white px-3 py-4 text-center text-xs text-gray-500"
                                                    >
                                                        Aucun rôle actif disponible. Créez des rôles dans la gestion des rôles et permissions.
                                                    </p>

                                                    <p v-if="errors.presence_visible_roles" class="mt-2 text-xs font-medium text-red-600">
                                                        {{ errors.presence_visible_roles }}
                                                    </p>
                                                </template>
                                            </div>
                                        </div>
                                    </div>
                                </template>

                                <div v-else class="rounded-xl border border-gray-200 bg-gray-50 p-5 text-center">
                                    <ShieldCheck class="mx-auto h-8 w-8 text-gray-300" />
                                    <p class="mt-2 text-sm font-semibold text-gray-700">Aucune option disponible</p>
                                    <p class="mt-1 text-xs text-gray-500">Les options administrateur sont réservées aux super administrateurs.</p>
                                </div>
                            </section>

                            <!-- Actions -->
                            <div
                                class="mt-6 flex flex-col-reverse gap-3 border-t border-gray-100 pt-5 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <p class="text-xs text-gray-500">
                                    Les champs marqués <span class="font-bold text-red-500">*</span> sont obligatoires pour le bon fonctionnement de
                                    l’ERP.
                                </p>
                                <div class="flex items-center justify-end gap-2">
                                    <button
                                        type="button"
                                        @click="resetForm"
                                        :disabled="loading"
                                        class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 transition-colors hover:bg-gray-50 disabled:opacity-50"
                                    >
                                        <RotateCcw class="h-4 w-4" />
                                        Réinitialiser
                                    </button>
                                    <button
                                        type="submit"
                                        :disabled="loading"
                                        class="inline-flex min-w-[150px] items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition-colors hover:bg-emerald-700 disabled:opacity-60"
                                    >
                                        <Loader2 v-if="loading" class="h-4 w-4 animate-spin" />
                                        <Save v-else class="h-4 w-4" />
                                        {{ loading ? 'Enregistrement…' : 'Enregistrer les modifications' }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal d'aperçu PDF -->
        <Transition name="modal">
            <div v-if="showPreviewModal" class="fixed inset-0 z-[9999] flex items-center justify-center p-4">
                <div class="absolute inset-0 bg-gray-950/60 backdrop-blur-sm" @click="closePreviewModal"></div>

                <div class="relative z-10 flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
                    <div class="flex items-center justify-between gap-4 border-b border-gray-100 px-5 py-4">
                        <div class="flex items-center gap-3">
                            <div class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-700">
                                <FileText class="h-5 w-5" />
                            </div>
                            <div>
                                <h2 class="text-base font-bold text-gray-900">Aperçu du modèle PDF</h2>
                                <p class="text-xs text-gray-500">Prévisualisation avant enregistrement</p>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="closePreviewModal"
                            class="rounded-lg p-2 text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-700"
                            aria-label="Fermer l’aperçu"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="min-h-0 flex-1 bg-gray-100 p-4">
                        <iframe
                            v-if="previewPdfUrl"
                            :src="previewPdfUrl"
                            class="h-[70vh] w-full rounded-xl border-0 bg-white"
                            title="Aperçu PDF"
                        ></iframe>
                        <div v-else class="flex h-[70vh] items-center justify-center">
                            <div class="text-center">
                                <Loader2 class="mx-auto h-10 w-10 animate-spin text-emerald-600" />
                                <p class="mt-3 text-sm font-medium text-gray-600">Chargement de l’aperçu…</p>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 border-t border-gray-100 px-5 py-4">
                        <button
                            type="button"
                            @click="closePreviewModal"
                            class="rounded-xl bg-gray-100 px-4 py-2.5 text-sm font-semibold text-gray-700 transition-colors hover:bg-gray-200"
                        >
                            Fermer
                        </button>
                        <a
                            v-if="previewPdfUrl"
                            :href="previewPdfUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white transition-colors hover:bg-emerald-700"
                        >
                            <Download class="h-4 w-4" />
                            Ouvrir dans un nouvel onglet
                        </a>
                    </div>
                </div>
            </div>
        </Transition>
    </div>
</template>
<script setup>
import { usePermissions } from '@/composables/usePermissions';
import axiosInstance from '@/lib/axios';
import { usePage } from '@inertiajs/vue3';
import {
    AlertTriangle,
    Building2,
    Check,
    Download,
    Eye,
    FileText,
    Globe,
    Hash,
    Loader2,
    Mail,
    MapPin,
    Phone,
    Plus,
    RotateCcw,
    Save,
    Search,
    ShieldCheck,
    Upload,
    Users,
    Wallet,
    X,
} from 'lucide-vue-next';
import { computed, markRaw, onMounted, ref } from 'vue';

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
const societeSearch = ref('');
const activeTab = ref('identite');
const availableRoles = ref([]);
const rolesLoading = ref(false);
const rolesError = ref('');

const routeIdentifier = (item) => item?.uuid || item?.id;

// Formulaire
const form = ref({
    id: null,
    uuid: null,
    societe_uuid: null,
    nom: '',
    nom_court: '',
    activite: '',
    forme_juridique: '',
    capital_social: '',
    description: '',
    num_contribuable: '',
    siret: '',
    rcc: '',
    nui: '',
    tva_autre: '',
    centre_rattachement: '',
    adresse: '',
    code_postal: '',
    ville: '',
    region: '',
    pays: '',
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
    presence_visible_roles: [],
    is_active: false,
});

// Onglets du formulaire
const tabs = [
    { key: 'identite', label: 'Identité', icon: markRaw(Building2) },
    { key: 'coordonnees', label: 'Coordonnées', icon: markRaw(MapPin) },
    { key: 'contacts', label: 'Contacts', icon: markRaw(Users) },
    { key: 'finance', label: 'Finance & documents', icon: markRaw(FileText) },
    { key: 'apercu', label: 'Aperçu', icon: markRaw(Eye) },
    { key: 'options', label: 'Options', icon: markRaw(ShieldCheck) },
];

const tabFields = {
    identite: ['nom', 'nom_court', 'activite', 'forme_juridique', 'capital_social', 'num_contribuable', 'siret', 'rcc', 'nui', 'tva_autre', 'centre_rattachement', 'description', 'logo'],
    coordonnees: ['tel_1', 'tel_2', 'fax', 'bp', 'email', 'site_web', 'adresse', 'code_postal', 'ville', 'region', 'pays'],
    contacts: ['contact1_nom', 'contact1_email', 'contact2_nom', 'contact2_email', 'contact3_nom', 'contact3_email'],
    finance: ['devise', 'devise_custom', 'tva', 'modele_facture_type', 'modele_facture_complet', 'modele_header', 'modele_footer'],
    apercu: [],
    options: ['presence_visible_roles'],
};

function tabHasError(key) {
    const fields = tabFields[key] || [];

    return Object.keys(errors.value).some((field) => fields.includes(field) || fields.some((prefix) => field.startsWith(`${prefix}.`)));
}

function focusFirstErrorTab() {
    const target = tabs.find((tab) => tabHasError(tab.key));
    if (target) {
        activeTab.value = target.key;
    }
}

// Rôles autorisés à voir la présence en ligne
const selectableRoles = computed(() => availableRoles.value.filter((role) => role.name !== 'super_admin'));

const allRolesSelected = computed(
    () => selectableRoles.value.length > 0 && selectableRoles.value.every((role) => (form.value.presence_visible_roles || []).includes(role.name)),
);

function toggleAllRoles() {
    form.value.presence_visible_roles = allRolesSelected.value ? [] : selectableRoles.value.map((role) => role.name);
}

async function loadRoles() {
    if (!isSuperAdmin.value || rolesLoading.value) {
        return;
    }

    rolesLoading.value = true;
    rolesError.value = '';

    try {
        const response = await axiosInstance.get('/api/online-users/roles');
        availableRoles.value = response.data.roles || [];
    } catch (error) {
        console.error('Erreur lors du chargement des rôles:', error);
        rolesError.value = 'Impossible de charger la liste des rôles.';
    } finally {
        rolesLoading.value = false;
    }
}

// Liste filtrée des sociétés
const societesFiltrees = computed(() => {
    const term = societeSearch.value.trim().toLowerCase();
    if (!term) {
        return societes.value;
    }

    return societes.value.filter((item) =>
        [item.nom, item.nom_court, item.num_contribuable, item.email, item.tel_1]
            .filter(Boolean)
            .some((value) => String(value).toLowerCase().includes(term)),
    );
});

// Taux de complétion de la fiche
const completionRate = computed(() => {
    const fields = [
        form.value.nom,
        form.value.activite,
        form.value.num_contribuable,
        form.value.tel_1,
        form.value.adresse,
        form.value.email,
        form.value.devise,
        form.value.modele_facture_type,
    ];
    const filled = fields.filter((value) => value !== null && value !== undefined && String(value).trim() !== '').length;

    return Math.round((filled / fields.length) * 100);
});

function fieldClass(field) {
    const base =
        'w-full rounded-lg border bg-white px-3 py-2 text-sm text-gray-900 transition-colors placeholder:text-gray-400 focus:ring-2 focus:outline-none';

    return errors.value[field]
        ? `${base} border-red-300 focus:border-red-500 focus:ring-red-500/20`
        : `${base} border-gray-200 focus:border-emerald-500 focus:ring-emerald-500/20`;
}

function initiales(nom) {
    return (nom || '?')
        .split(/\s+/)
        .filter(Boolean)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');
}

// Charger les données au montage
onMounted(async () => {
    // Charger les modèles complets disponibles immédiatement
    loadModelesComplets();
    if (isSuperAdmin.value) {
        loadRoles();
    }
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
        uuid: null,
        societe_uuid: null,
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
        presence_visible_roles: [],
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
        id: item.id ?? null,
        uuid: item.uuid ?? null,
        societe_uuid: item.uuid ?? null,
        modele_facture_type: item.modele_facture_type || 'modulaire',
        modele_facture_complet: item.modele_facture_complet || null,
        afficher_agences_construction: item.afficher_agences_construction || false,
        presence_visible_roles: Array.isArray(item.presence_visible_roles) ? [...item.presence_visible_roles] : [],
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
    activeTab.value = 'identite';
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
            focusFirstErrorTab();
            loading.value = false;
            return;
        }

        const payload = { ...form.value };
        delete payload.logo_path;
        delete payload.logo_url;
        delete payload.is_active;

        if (logoFile.value) {
            payload.logo_data = await readFileAsDataUrl(logoFile.value);
        }

        const response = await axiosInstance.put('/entreprise', payload);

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
            focusFirstErrorTab();
        } else if (logoFile.value && error.response?.status === 503) {
            errors.value.logo = "L'hébergeur a bloqué l'envoi du logo. Veuillez réessayer dans quelques instants.";
            focusFirstErrorTab();
            if (window.$toast) {
                window.$toast.error(errors.value.logo);
            }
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

function readFileAsDataUrl(file) {
    return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result);
        reader.onerror = () => reject(new Error('Impossible de lire le logo sélectionné'));
        reader.readAsDataURL(file);
    });
}

async function activateSociete(target) {
    const id = routeIdentifier(target);

    if (!id || activating.value) return;

    activating.value = true;
    try {
        const response = await axiosInstance.post(`/entreprise/${id}/activer`);
        societes.value = response.data.societes || societes.value;
        activeSociete.value = response.data.active || null;

        const selected = societes.value.find((item) => routeIdentifier(item) === id) || response.data.active;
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
