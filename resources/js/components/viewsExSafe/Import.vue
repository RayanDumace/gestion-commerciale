<template>
    <div class="min-h-screen bg-gradient-to-br from-purple-50 via-blue-50 to-indigo-100 p-6">
        <div class="mx-auto max-w-7xl">
            <!-- En-tête -->
            <div class="mb-8">
                <div class="mb-4 flex items-center space-x-4">
                    <div class="rounded-xl bg-purple-100 p-3">
                        <svg class="h-8 w-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M9 19l3 3m0 0l3-3m-3 3V10"
                            />
                        </svg>
                    </div>
                    <div>
                        <h1 class="text-3xl font-bold text-gray-900">Import de Données</h1>
                        <p class="mt-1 text-gray-600">Importez vos données depuis des fichiers CSV, Excel, JSON, XML ou SQL</p>
                    </div>
                </div>
            </div>

            <!-- Carte principale -->
            <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xl">
                <!-- Étape 1: Sélection du type -->
                <div class="border-b border-gray-200 p-8">
                    <h2 class="mb-6 flex items-center text-xl font-semibold text-gray-900">
                        <span class="mr-3 flex h-8 w-8 items-center justify-center rounded-full bg-purple-100 text-sm font-bold text-purple-600">
                            1
                        </span>
                        Sélectionner le type d'élément à importer
                    </h2>
                    <div v-if="catalogLoading" class="mb-4 text-sm text-gray-500">Chargement du catalogue d'importation...</div>
                    <div v-else-if="catalogError" class="mb-4 text-sm text-red-600">
                        {{ catalogError }}
                    </div>

                    <div class="mb-6">
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M21 21l-4.35-4.35M9.5 17A7.5 7.5 0 109.5 2a7.5 7.5 0 000 15z"
                                    />
                                </svg>
                            </span>
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Rechercher une table ou un module..."
                                class="w-full rounded-lg border border-gray-300 py-2 pr-4 pl-10 focus:border-transparent focus:ring-2 focus:ring-purple-500"
                            />
                        </div>
                    </div>

                    <div v-if="filteredTables.length === 0" class="text-sm text-gray-500">Aucun résultat pour "{{ searchQuery }}".</div>

                    <div v-else class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                        <div
                            v-for="table in filteredTables"
                            :key="table.table"
                            @click="selectTable(table)"
                            :class="[
                                'cursor-pointer rounded-xl border-2 p-6 transition-all duration-200 hover:shadow-lg',
                                selectedTable?.table === table.table
                                    ? 'border-purple-500 bg-purple-50 shadow-md'
                                    : 'border-gray-200 hover:border-purple-300',
                            ]"
                        >
                            <div class="flex items-center space-x-4">
                                <div :class="['rounded-lg p-3', selectedTable?.table === table.table ? 'bg-purple-100' : 'bg-gray-100']">
                                    <svg
                                        class="h-6 w-6"
                                        :class="selectedTable?.table === table.table ? 'text-purple-600' : 'text-gray-600'"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="getTableIcon(table.table)" />
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-gray-900">{{ table.label }}</h3>
                                    <p class="text-sm text-gray-600">{{ tableDescription(table) }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Étape 2: Sélection du fichier -->
                <div v-if="selectedTable" class="border-b border-gray-200 p-8">
                    <h2 class="mb-6 flex items-center text-xl font-semibold text-gray-900">
                        <span class="mr-3 flex h-8 w-8 items-center justify-center rounded-full bg-purple-100 text-sm font-bold text-purple-600">
                            2
                        </span>
                        Sélectionner le fichier à importer
                    </h2>

                    <div class="space-y-4">
                        <!-- Zone de dépôt de fichier -->
                        <div
                            @drop="handleFileDrop"
                            @dragover.prevent="handleDragOver"
                            @dragenter.prevent="handleDragEnter"
                            @dragleave.prevent="handleDragLeave"
                            class="cursor-pointer rounded-xl border-2 border-dashed border-gray-300 p-8 text-center transition-colors hover:border-purple-400"
                            :class="{ 'border-purple-500 bg-purple-50': isDragOver }"
                        >
                            <div class="space-y-4">
                                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-gray-100">
                                    <svg class="h-8 w-8 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"
                                        />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-lg font-medium text-gray-900">Glissez-déposez votre fichier ici</p>
                                    <p class="text-gray-600">ou</p>
                                    <button
                                        @click="triggerFileInput"
                                        class="mt-2 rounded-lg bg-purple-600 px-6 py-2 text-white transition-colors hover:bg-purple-700"
                                    >
                                        Parcourir les fichiers
                                    </button>
                                </div>
                                <p class="text-sm text-gray-500">Formats supportés: {{ supportedFormatsText }}</p>
                            </div>
                        </div>

                        <!-- Input fichier caché -->
                        <input ref="fileInput" type="file" accept=".csv,.xlsx,.xls,.json,.xml,.sql" @change="handleFileSelect" class="hidden" />

                        <!-- Fichier sélectionné -->
                        <div v-if="selectedFile" class="rounded-lg border border-green-200 bg-green-50 p-4">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-3">
                                    <div class="rounded-lg bg-green-100 p-2">
                                        <svg class="h-5 w-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"
                                            />
                                        </svg>
                                    </div>
                                    <div>
                                        <p class="font-medium text-green-800">{{ selectedFile.name }}</p>
                                        <p class="text-sm text-green-600">{{ formatFileSize(selectedFile.size) }}</p>
                                    </div>
                                </div>
                                <button @click="removeFile" class="p-1 text-red-500 hover:text-red-700">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Étape 3: Prévisualisation et mapping -->
                <div v-if="selectedFile && fileData" class="border-b border-gray-200 p-8">
                    <h2 class="mb-6 flex items-center text-xl font-semibold text-gray-900">
                        <span class="mr-3 flex h-8 w-8 items-center justify-center rounded-full bg-purple-100 text-sm font-bold text-purple-600">
                            3
                        </span>
                        Prévisualisation et mapping des colonnes
                    </h2>

                    <!-- Aperçu du fichier -->
                    <div class="mb-6">
                        <h3 class="mb-3 text-lg font-medium text-gray-900">Aperçu du fichier (5 premières lignes)</h3>
                        <div class="overflow-x-auto rounded-lg border border-gray-200">
                            <table class="min-w-full divide-y divide-gray-200">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th
                                            v-for="(header, index) in fileHeaders"
                                            :key="index"
                                            class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase"
                                        >
                                            {{ header }}
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 bg-white">
                                    <tr v-for="(row, rowIndex) in previewData" :key="rowIndex">
                                        <td v-for="header in fileHeaders" :key="header" class="px-6 py-4 text-sm whitespace-nowrap text-gray-900">
                                            {{ row[header] ?? '' }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Mapping des colonnes -->
                    <div>
                        <h3 class="mb-4 text-lg font-medium text-gray-900">Mapping des colonnes</h3>
                        <p class="mb-4 text-sm text-gray-500">
                            Choisissez une colonne du fichier, ou <span class="font-medium text-purple-700">Saisie manuelle</span> pour appliquer une valeur fixe à toutes les lignes importées.
                        </p>
                        <div class="space-y-4">
                            <div
                                v-for="column in selectedTable.columns"
                                :key="column.name"
                                class="flex items-start space-x-4 rounded-lg bg-gray-50 p-4"
                            >
                                <div class="flex-1">
                                    <label class="mb-1 block text-sm font-medium text-gray-700">
                                        {{ formatColumnLabel(column) }}
                                        <span v-if="isColumnRequired(column)" class="text-red-500">*</span>
                                    </label>
                                    <p class="text-xs text-gray-500">{{ columnDescription(column) }}</p>
                                </div>
                                <div class="flex-1 space-y-2">
                                    <select
                                        v-model="fieldMapping[column.name]"
                                        class="w-full rounded-md border border-gray-300 px-3 py-2 focus:border-transparent focus:ring-2 focus:ring-purple-500 focus:outline-none"
                                        @change="onMappingChange(column.name)"
                                    >
                                        <option value="">-- Sélectionner une colonne --</option>
                                        <option value="__manual__">Saisie manuelle (valeur fixe)</option>
                                        <option v-for="header in fileHeaders" :key="header" :value="header">
                                            {{ header }}
                                        </option>
                                    </select>

                                    <div v-if="fieldMapping[column.name] === '__manual__'" class="rounded-md border border-purple-200 bg-purple-50 p-3">
                                        <label class="mb-1 block text-xs font-medium text-purple-800">
                                            Valeur à appliquer à toutes les lignes
                                        </label>

                                        <select
                                            v-if="isBooleanColumn(column)"
                                            v-model="manualValues[column.name]"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-transparent focus:ring-2 focus:ring-purple-500 focus:outline-none"
                                        >
                                            <option :value="''">-- Sélectionner --</option>
                                            <option :value="1">Oui / Vrai (1)</option>
                                            <option :value="0">Non / Faux (0)</option>
                                        </select>

                                        <input
                                            v-else
                                            v-model="manualValues[column.name]"
                                            :type="manualInputType(column)"
                                            :step="manualInputStep(column)"
                                            :placeholder="manualInputPlaceholder(column)"
                                            class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-transparent focus:ring-2 focus:ring-purple-500 focus:outline-none"
                                        />
                                        <p class="mt-1 text-xs text-purple-700">
                                            Cette valeur sera enregistrée pour chaque ligne importée.
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Étape 4: Options d'importation -->
                <div v-if="selectedFile && fileData && isMappingComplete" class="border-b border-gray-200 p-8">
                    <h2 class="mb-6 flex items-center text-xl font-semibold text-gray-900">
                        <span class="mr-3 flex h-8 w-8 items-center justify-center rounded-full bg-purple-100 text-sm font-bold text-purple-600">
                            4
                        </span>
                        Options d'importation
                    </h2>

                    <div class="space-y-4">
                        <div class="flex items-center space-x-4">
                            <label class="flex items-center">
                                <input
                                    v-model="importMode"
                                    type="radio"
                                    value="add"
                                    class="form-radio h-4 w-4 text-purple-600 focus:ring-purple-500"
                                />
                                <span class="ml-2 text-sm text-gray-700">Ajouter aux données existantes</span>
                            </label>
                        </div>
                        <div class="flex items-center space-x-4">
                            <label class="flex items-center">
                                <input
                                    v-model="importMode"
                                    type="radio"
                                    value="replace"
                                    class="form-radio h-4 w-4 text-purple-600 focus:ring-purple-500"
                                />
                                <span class="ml-2 text-sm text-gray-700">Remplacer toutes les données</span>
                            </label>
                        </div>
                    </div>

                    <div v-if="importMode === 'replace'" class="mt-4 rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                        <div class="flex items-center">
                            <svg class="mr-2 h-5 w-5 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"
                                />
                            </svg>
                            <p class="text-sm text-yellow-800">
                                <strong>Attention:</strong> Cette action supprimera toutes les données existantes de ce type et les remplacera par les
                                nouvelles données.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div v-if="selectedFile && fileData && isMappingComplete" class="p-8">
                    <div class="flex items-center justify-between">
                        <button
                            @click="resetImport"
                            class="rounded-lg border border-gray-300 px-6 py-2 text-gray-700 transition-colors hover:bg-gray-50"
                        >
                            Recommencer
                        </button>
                        <button
                            @click="startImport"
                            :disabled="isImporting"
                            class="flex items-center space-x-2 rounded-lg bg-purple-600 px-8 py-3 text-white transition-colors hover:bg-purple-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <svg v-if="isImporting" class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path
                                    class="opacity-75"
                                    fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                                ></path>
                            </svg>
                            <span>{{ isImporting ? 'Import en cours...' : "Commencer l'import" }}</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Résultats d'importation -->
            <div v-if="importResults" class="mt-8">
                <div class="rounded-2xl border border-gray-200 bg-white p-8 shadow-xl">
                    <h2 class="mb-6 flex items-center text-xl font-semibold text-gray-900">
                        <svg class="mr-3 h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Résultats de l'importation
                    </h2>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                        <div class="rounded-lg border border-green-200 bg-green-50 p-6">
                            <div class="flex items-center">
                                <div class="mr-4 rounded-lg bg-green-100 p-2">
                                    <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-2xl font-bold text-green-800">{{ importResults.imported }}</p>
                                    <p class="text-sm text-green-600">Importés avec succès</p>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-lg border border-red-200 bg-red-50 p-6">
                            <div class="flex items-center">
                                <div class="mr-4 rounded-lg bg-red-100 p-2">
                                    <svg class="h-6 w-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-2xl font-bold text-red-800">{{ importResults.errors }}</p>
                                    <p class="text-sm text-red-600">Erreurs</p>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-lg border border-blue-200 bg-blue-50 p-6">
                            <div class="flex items-center">
                                <div class="mr-4 rounded-lg bg-blue-100 p-2">
                                    <svg class="h-6 w-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M9 5H7a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                        />
                                    </svg>
                                </div>
                                <div>
                                    <p class="text-2xl font-bold text-blue-800">{{ importResults.total }}</p>
                                    <p class="text-sm text-blue-600">Total traité</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Avertissements sur les dépendances circulaires -->
                    <div v-if="importResults.warnings && importResults.warnings.length > 0 && !warningsCorrected" class="mt-6">
                        <h3 class="mb-3 text-lg font-medium text-yellow-900">⚠️ Avertissements - Dépendances circulaires</h3>
                        <div class="rounded-lg border border-yellow-300 bg-yellow-50 p-4">
                            <div class="mb-3 text-sm font-medium text-yellow-800">
                                Certaines références entre tables ont été temporairement mises à null car les données référencées n'existaient pas
                                encore lors de l'import.
                            </div>
                            <div class="space-y-2">
                                <div v-for="(warning, index) in filteredWarnings.slice(0, 10)" :key="index" class="text-sm text-yellow-800">
                                    <strong>Ligne {{ warning.row }}:</strong> {{ warning.message }}
                                </div>
                                <div v-if="filteredWarnings.length > 10" class="text-sm font-medium text-yellow-700">
                                    ... et {{ filteredWarnings.length - 10 }} autres avertissements
                                </div>
                            </div>
                            <div class="mt-4 rounded-lg border border-yellow-400 bg-yellow-100 p-3">
                                <div class="text-sm font-semibold text-yellow-900">💡 Action recommandée :</div>
                                <div class="mt-2 text-sm text-yellow-800">
                                    Après avoir importé toutes les tables concernées, vous pouvez mettre à jour ces références manuellement via
                                    l'interface de gestion ou en réimportant les données concernées.
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Détails des avertissements -->
                    <div v-if="filteredWarnings && filteredWarnings.length > 0 && !warningsCorrected" class="mt-6">
                        <h3 class="mb-3 text-lg font-medium text-gray-900">Avertissements</h3>
                        <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                            <div class="space-y-2">
                                <div v-for="(warning, index) in filteredWarnings.slice(0, 10)" :key="index" class="text-sm text-yellow-700">
                                    <strong>Ligne {{ warning.row }}:</strong> {{ warning.message }}
                                </div>
                                <div v-if="filteredWarnings.length > 10" class="text-sm font-medium text-yellow-600">
                                    ... et {{ filteredWarnings.length - 10 }} autres avertissements
                                </div>
                            </div>
                        </div>

                        <!-- Bouton pour corriger les catégories manquantes -->
                        <div v-if="hasCategoryWarnings" class="mt-4">
                            <button
                                @click="openIdMappingModal"
                                class="rounded-lg bg-yellow-600 px-6 py-2 text-white transition-colors hover:bg-yellow-700"
                            >
                                🔧 Corriger les catégories manquantes
                            </button>
                        </div>
                    </div>

                    <!-- Message de succès après correction -->
                    <div v-if="warningsCorrected" class="mt-6">
                        <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                            <div class="flex items-start space-x-3">
                                <svg class="mt-0.5 h-6 w-6 flex-shrink-0 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                                <div>
                                    <p class="mb-1 text-sm font-semibold text-green-800">
                                        ✅ Les catégories manquantes ont été corrigées avec succès !
                                    </p>
                                    <p class="text-xs text-green-700">
                                        Les références de catégories ont été mappées correctement lors du réimport.
                                        {{ importResults.imported }} enregistrement(s) importé(s).
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Détails des erreurs -->
                    <div v-if="importResults.errorDetails && importResults.errorDetails.length > 0" class="mt-6">
                        <h3 class="mb-3 text-lg font-medium text-gray-900">Détails des erreurs</h3>
                        <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                            <div class="space-y-2">
                                <div v-for="(error, index) in importResults.errorDetails.slice(0, 10)" :key="index" class="text-sm text-red-700">
                                    <strong>Ligne {{ error.row }}:</strong> {{ error.message }}
                                </div>
                                <div v-if="importResults.errorDetails.length > 10" class="text-sm font-medium text-red-600">
                                    ... et {{ importResults.errorDetails.length - 10 }} autres erreurs
                                </div>
                            </div>
                        </div>

                        <!-- Bouton pour corriger les IDs manquants -->
                        <div v-if="hasForeignKeyErrors || hasCategoryWarnings" class="mt-4">
                            <button
                                @click="openIdMappingModal"
                                class="rounded-lg bg-blue-600 px-6 py-2 text-white transition-colors hover:bg-blue-700"
                            >
                                🔧 Corriger les IDs manquants
                            </button>
                        </div>
                    </div>

                    <div class="mt-6 flex justify-end">
                        <button @click="resetImport" class="rounded-lg bg-purple-600 px-6 py-2 text-white transition-colors hover:bg-purple-700">
                            Nouvel import
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modale de mapping des IDs -->
        <div v-if="showIdMappingModal" class="bg-opacity-50 fixed inset-0 z-50 flex items-center justify-center bg-black">
            <div class="mx-4 max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-2xl bg-white shadow-2xl">
                <div class="sticky top-0 border-b border-gray-200 bg-white p-6" :class="mappingModalType === 'warnings' ? 'bg-yellow-50' : ''">
                    <div class="flex items-center justify-between">
                        <h2 class="text-2xl font-bold" :class="mappingModalType === 'warnings' ? 'text-yellow-900' : 'text-gray-900'">
                            {{ mappingModalType === 'warnings' ? 'Correction des catégories manquantes' : 'Mapping des IDs manquants' }}
                        </h2>
                        <button @click="closeIdMappingModal" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                    <p class="mt-2 text-sm" :class="mappingModalType === 'warnings' ? 'text-yellow-700' : 'text-gray-600'">
                        {{
                            mappingModalType === 'warnings'
                                ? 'Mappez les catégories manquantes vers les catégories disponibles dans votre base de données'
                                : 'Mappez les anciens IDs vers les nouveaux IDs disponibles dans votre base de données'
                        }}
                    </p>
                </div>

                <div class="p-6">
                    <div v-if="idMappingLoading" class="py-8 text-center">
                        <div class="inline-block h-8 w-8 animate-spin rounded-full border-b-2 border-purple-600"></div>
                        <p class="mt-2 text-gray-600">Chargement des IDs disponibles...</p>
                    </div>

                    <div v-else class="space-y-6">
                        <div v-for="(mappingGroup, tableName) in idMappingGroups" :key="tableName" class="rounded-lg border border-gray-200 p-4">
                            <h3 class="mb-4 text-lg font-semibold text-gray-900">Table: {{ tableName }}</h3>

                            <div class="space-y-3">
                                <div
                                    v-for="mapping in mappingGroup"
                                    :key="mapping.oldId"
                                    class="flex items-center space-x-4 rounded-lg border border-gray-200 bg-gray-50 p-4"
                                >
                                    <div class="flex-1">
                                        <label class="mb-1 block text-sm font-medium text-gray-700">
                                            <span v-if="typeof mapping.oldId === 'number'"
                                                >Ancien ID: <span class="font-bold text-red-600">{{ mapping.oldId }}</span></span
                                            >
                                            <span v-else
                                                >Ancien Code: <span class="font-bold text-red-600">{{ mapping.oldId }}</span></span
                                            >
                                        </label>
                                        <select
                                            v-model="mapping.newId"
                                            class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-purple-500 focus:ring-2 focus:ring-purple-500"
                                        >
                                            <option :value="null">Sélectionner une catégorie...</option>
                                            <option v-for="availableId in mapping.availableIds" :key="availableId.id" :value="availableId.id">
                                                ID {{ availableId.id }} -
                                                {{
                                                    availableId.identifiers ||
                                                    availableId.name ||
                                                    availableId.display_name ||
                                                    availableId.libelle ||
                                                    'Sans nom'
                                                }}
                                            </option>
                                        </select>
                                    </div>
                                    <div v-if="mapping.newId" class="flex items-center text-green-600">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        </svg>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end space-x-4 border-t border-gray-200 pt-4">
                            <button @click="closeIdMappingModal" class="rounded-lg border border-gray-300 px-6 py-2 text-gray-700 hover:bg-gray-50">
                                Annuler
                            </button>
                            <button
                                @click="applyIdMappingAndReimport"
                                :disabled="!isIdMappingComplete || isReimporting"
                                :class="[
                                    'rounded-lg px-6 py-2 text-white transition-colors',
                                    isIdMappingComplete && !isReimporting ? 'bg-purple-600 hover:bg-purple-700' : 'cursor-not-allowed bg-gray-400',
                                ]"
                            >
                                <span v-if="isReimporting">Réimport en cours...</span>
                                <span v-else>Appliquer et réimporter</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<!-- eslint-disable vue/block-lang -->
<script>
import * as XLSX from 'xlsx';
import axiosInstance from '../../lib/axios';

export default {
    name: 'Import',
    data() {
        return {
            tables: [],
            formats: [],
            catalogLoading: false,
            catalogError: null,
            selectedTable: null,
            selectedFile: null,
            fileExtension: null,
            showIdMappingModal: false,
            idMappingGroups: {},
            idMappingLoading: false,
            isReimporting: false,
            mappingModalType: 'errors', // 'errors' ou 'warnings'
            warningsCorrected: false, // Indique si les avertissements ont été corrigés
            fileData: null,
            fileHeaders: [],
            previewData: [],
            fieldMapping: {},
            manualValues: {},
            importMode: 'add',
            isDragOver: false,
            isImporting: false,
            importResults: null,
            searchQuery: '',
        };
    },
    computed: {
        filteredTables() {
            if (!this.searchQuery) {
                return this.tables;
            }

            const query = this.searchQuery.toLowerCase().trim();

            return this.tables.filter((table) => {
                const label = table.label?.toLowerCase() ?? '';
                const name = table.table?.toLowerCase() ?? '';
                return label.includes(query) || name.includes(query);
            });
        },
        supportedFormatsText() {
            if (!this.formats.length) {
                return 'CSV (.csv), Excel (.xlsx, .xls), JSON (.json), XML (.xml), SQL (.sql)';
            }

            return this.formats.map((ext) => ext.toUpperCase()).join(', ');
        },
        hasForeignKeyErrors() {
            if (!this.importResults?.errorDetails) return false;
            return this.importResults.errorDetails.some(
                (error) => error.message?.includes('Clé étrangère invalide') || error.message?.includes('FOREIGN KEY constraint'),
            );
        },
        hasCategoryWarnings() {
            if (!this.importResults?.warnings) return false;
            return this.importResults.warnings.some(
                (warning) => warning.type === 'missing_category' || warning.message?.includes('Catégorie introuvable'),
            );
        },
        filteredWarnings() {
            // Si les warnings ont été corrigés, ne retourner que les warnings non liés aux catégories
            if (this.warningsCorrected && this.importResults?.warnings) {
                return this.importResults.warnings.filter(
                    (warning) => warning.type !== 'missing_category' && !warning.message?.includes('Catégorie introuvable'),
                );
            }
            // Sinon, retourner tous les warnings
            return this.importResults?.warnings || [];
        },
        isIdMappingComplete() {
            for (const group of Object.values(this.idMappingGroups)) {
                for (const mapping of group) {
                    if (!mapping.newId) {
                        return false;
                    }
                }
            }
            return Object.keys(this.idMappingGroups).length > 0;
        },
        isMappingComplete() {
            if (!this.selectedTable) {
                return false;
            }

            return this.selectedTable.columns
                .filter((column) => this.isColumnRequired(column))
                .every((column) => {
                    const mapping = this.fieldMapping[column.name];

                    if (mapping === '__manual__') {
                        return this.hasManualValue(column.name);
                    }

                    return mapping && String(mapping).trim() !== '';
                });
        },
    },
    mounted() {
        this.fetchCatalog();
    },
    methods: {
        async fetchCatalog() {
            this.catalogLoading = true;
            this.catalogError = null;
            try {
                const response = await axiosInstance.get('/api/import/catalog');
                if (response?.data?.success) {
                    this.tables = response.data.tables ?? [];
                    this.formats = response.data.formats ?? [];
                    this.catalogError = null;
                } else {
                    const errorMsg = response?.data?.message || response?.data?.error || 'Réponse inattendue du serveur';
                    console.error('Erreur dans la réponse:', response?.data);
                    throw new Error(errorMsg);
                }
            } catch (error) {
                console.error("Erreur lors du chargement du catalogue d'import", error);
                const errorMessage =
                    error?.response?.data?.message ||
                    error?.response?.data?.error ||
                    error?.message ||
                    "Impossible de charger le catalogue d'importation.";
                this.catalogError = errorMessage;
                if (window.$toast) {
                    window.$toast.error(errorMessage);
                }
            } finally {
                this.catalogLoading = false;
            }
        },
        tableDescription(table) {
            const count = table.columns?.length ?? 0;
            return `Table ${table.table} - ${count} colonne${count > 1 ? 's' : ''}`;
        },
        getTableIcon(tableName) {
            const icons = {
                categorie_articles:
                    'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10',
                articles: 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4',
                clients:
                    'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z',
                commerciaux: 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
                vendeurs: 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197m13.5-9a2.5 2.5 0 11-5 0 2.5 2.5 0 015 0z',
                users: 'M5.121 17.804A13.937 13.937 0 0112 15c2.5 0 4.847.655 6.879 1.804M15 11a3 3 0 11-6 0 3 3 0 016 0zm6-3a2 2 0 11-4 0 2 2 0 014 0zM7 8a2 2 0 11-4 0 2 2 0 014 0z',
                default: 'M3 7v10a2 2 0 002 2h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2zm5 3h8m-8 4h5',
            };

            return icons[tableName] ?? icons.default;
        },
        selectTable(table) {
            this.selectedTable = table;
            this.fieldMapping = {};
            this.manualValues = {};
            this.selectedFile = null;
            this.fileExtension = null;
            this.fileData = null;
            this.fileHeaders = [];
            this.previewData = [];
            this.importMode = 'add';
            this.importResults = null;
        },
        triggerFileInput() {
            this.$refs.fileInput.click();
        },
        handleDragEnter() {
            this.isDragOver = true;
        },
        handleDragOver() {
            this.isDragOver = true;
        },
        handleDragLeave() {
            this.isDragOver = false;
        },
        handleFileSelect(event) {
            const file = event.target.files[0];
            if (file) {
                this.processFile(file);
            }
        },
        handleFileDrop(event) {
            event.preventDefault();
            this.isDragOver = false;
            const files = event.dataTransfer.files;
            if (files.length > 0) {
                this.processFile(files[0]);
            }
        },
        getFileExtension(fileName) {
            const parts = fileName.split('.');
            return parts.length > 1 ? parts.pop().toLowerCase() : '';
        },
        async processFile(file) {
            this.selectedFile = file;
            this.fileExtension = this.getFileExtension(file.name);

            try {
                let data = [];

                if (this.fileExtension === 'csv') {
                    data = await this.parseCSV(file);
                } else if (['xlsx', 'xls'].includes(this.fileExtension)) {
                    data = await this.parseExcel(file);
                } else if (this.fileExtension === 'json') {
                    data = await this.parseJson(file);
                } else if (this.fileExtension === 'xml') {
                    data = await this.parseXml(file);
                } else if (this.fileExtension === 'sql') {
                    data = await this.parseSql(file);
                } else {
                    throw new Error(
                        `Format de fichier non supporté (${this.fileExtension}). Formats acceptés: CSV, Excel (XLSX/XLS), JSON, XML, SQL`,
                    );
                }

                if (!Array.isArray(data)) {
                    throw new Error(`Le fichier n'a pas pu être parsé correctement. Type de données reçu: ${typeof data}`);
                }

                if (data.length === 0) {
                    let errorMessage = 'Le fichier ne contient aucune donnée exploitable.';

                    if (this.fileExtension === 'csv') {
                        errorMessage +=
                            " Vérifiez que le fichier contient des lignes de données (en plus de l'en-tête) et que le séparateur est une virgule.";
                    } else if (['xlsx', 'xls'].includes(this.fileExtension)) {
                        errorMessage += ' Vérifiez que la première feuille contient des données.';
                    } else if (this.fileExtension === 'json') {
                        errorMessage +=
                            ' Vérifiez que le fichier contient un tableau JSON ou un objet avec une propriété "data" contenant un tableau.';
                    } else if (this.fileExtension === 'xml') {
                        errorMessage += ' Vérifiez que le fichier XML contient des éléments de données.';
                    } else if (this.fileExtension === 'sql') {
                        errorMessage += ' Vérifiez que le fichier contient des instructions INSERT INTO pour la table sélectionnée.';
                    }

                    throw new Error(errorMessage);
                }

                this.fileData = data;
                this.fileHeaders = this.extractHeaders(data);
                this.previewData = data.slice(0, 5);
                this.autoMapFields();
            } catch (error) {
                console.error('Erreur lors du traitement du fichier:', error);
                console.error('Détails:', {
                    fileName: file.name,
                    fileSize: file.size,
                    extension: this.fileExtension,
                    errorMessage: error?.message,
                    errorStack: error?.stack,
                });

                this.fileData = null;
                this.fileHeaders = [];
                this.previewData = [];
                this.fieldMapping = {};

                const message = error?.message ?? 'Erreur inconnue';
                if (window.$toast) {
                    window.$toast.error(`Erreur lors du traitement du fichier: ${message}`);
                } else {
                    alert(`Erreur lors du traitement du fichier: ${message}`);
                }
            }
        },
        extractHeaders(data) {
            const headers = new Set();
            data.forEach((row) => {
                Object.keys(row || {}).forEach((key) => headers.add(key));
            });
            return Array.from(headers);
        },
        parseCSV(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = (e) => {
                    try {
                        const text = e.target.result;

                        if (!text || text.trim().length === 0) {
                            reject(new Error('Le fichier CSV est vide'));
                            return;
                        }

                        const lines = text.split(/\r?\n/).filter((line) => line.trim() !== '');

                        if (!lines.length) {
                            reject(new Error('Le fichier CSV ne contient aucune ligne'));
                            return;
                        }

                        if (lines.length === 1) {
                            reject(new Error("Le fichier CSV ne contient que l'en-tête, aucune donnée à importer"));
                            return;
                        }

                        const headers = lines[0].split(',').map((h) => h.trim().replace(/^"|"$/g, ''));

                        if (!headers.length || headers.every((h) => !h)) {
                            reject(new Error("Le fichier CSV ne contient pas d'en-têtes valides"));
                            return;
                        }

                        const data = [];

                        for (let i = 1; i < lines.length; i++) {
                            const values = lines[i].split(',').map((v) => v.trim().replace(/^"|"$/g, ''));
                            // Ignorer les lignes complètement vides
                            if (values.every((v) => !v)) {
                                continue;
                            }
                            const row = {};
                            headers.forEach((header, index) => {
                                row[header] = values[index] ?? '';
                            });
                            data.push(row);
                        }

                        if (data.length === 0) {
                            reject(new Error("Le fichier CSV ne contient que des lignes vides après l'en-tête"));
                            return;
                        }

                        resolve(data);
                    } catch (error) {
                        reject(new Error(`Erreur lors du parsing CSV: ${error.message}`));
                    }
                };
                reader.onerror = () => reject(new Error('Erreur lors de la lecture du fichier CSV'));
                reader.readAsText(file);
            });
        },
        parseExcel(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = (e) => {
                    try {
                        const data = new Uint8Array(e.target.result);
                        const workbook = XLSX.read(data, {
                            type: 'array',
                            cellDates: true,
                            cellNF: false,
                            cellText: false,
                        });

                        if (!workbook.SheetNames || workbook.SheetNames.length === 0) {
                            reject(new Error('Le fichier Excel ne contient aucune feuille'));
                            return;
                        }

                        const sheetName = workbook.SheetNames[0];
                        const worksheet = workbook.Sheets[sheetName];

                        if (!worksheet) {
                            reject(new Error(`La feuille "${sheetName}" est vide ou invalide`));
                            return;
                        }

                        const jsonData = XLSX.utils.sheet_to_json(worksheet, {
                            header: 1,
                            defval: '',
                        });

                        if (!jsonData.length) {
                            reject(new Error('La première feuille du fichier Excel est vide'));
                            return;
                        }

                        if (jsonData.length === 1) {
                            reject(new Error("Le fichier Excel ne contient que l'en-tête, aucune donnée à importer"));
                            return;
                        }

                        const headers = jsonData[0].map((header) => String(header).trim());

                        if (!headers.length || headers.every((h) => !h)) {
                            reject(new Error("Le fichier Excel ne contient pas d'en-têtes valides"));
                            return;
                        }

                        const rows = jsonData
                            .slice(1)
                            .filter((row) => row && row.some((cell) => cell !== '' && cell !== null && cell !== undefined))
                            .map((row) => {
                                const obj = {};
                                headers.forEach((header, index) => {
                                    obj[header] = row[index] ?? '';
                                });
                                return obj;
                            });

                        if (rows.length === 0) {
                            reject(new Error("Le fichier Excel ne contient que des lignes vides après l'en-tête"));
                            return;
                        }

                        resolve(rows);
                    } catch (error) {
                        reject(new Error(`Erreur lors du parsing Excel: ${error.message}`));
                    }
                };
                reader.onerror = () => reject(new Error('Erreur lors de la lecture du fichier Excel'));
                reader.readAsArrayBuffer(file);
            });
        },
        parseJson(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = (e) => {
                    try {
                        const content = e.target.result;

                        if (!content || content.trim().length === 0) {
                            reject(new Error('Le fichier JSON est vide'));
                            return;
                        }

                        const parsed = JSON.parse(content);
                        let rows = [];

                        if (Array.isArray(parsed)) {
                            rows = parsed;
                        } else if (parsed && Array.isArray(parsed.data)) {
                            rows = parsed.data;
                        } else {
                            reject(new Error('Le fichier JSON doit contenir un tableau ou un objet avec une propriété "data" contenant un tableau'));
                            return;
                        }

                        if (rows.length === 0) {
                            reject(new Error('Le fichier JSON ne contient aucune donnée (tableau vide)'));
                            return;
                        }

                        rows = rows
                            .filter((row) => row && typeof row === 'object')
                            .map((row) => {
                                const obj = {};
                                Object.entries(row).forEach(([key, value]) => {
                                    obj[String(key)] = value;
                                });
                                return obj;
                            });

                        if (rows.length === 0) {
                            reject(new Error('Le fichier JSON ne contient que des objets invalides ou vides'));
                            return;
                        }

                        resolve(rows);
                    } catch (error) {
                        if (error instanceof SyntaxError) {
                            reject(new Error(`Le fichier JSON est invalide: ${error.message}`));
                        } else {
                            reject(new Error(`Erreur lors du parsing JSON: ${error.message}`));
                        }
                    }
                };
                reader.onerror = () => reject(new Error('Erreur lors de la lecture du fichier JSON'));
                reader.readAsText(file);
            });
        },
        parseXml(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = (e) => {
                    try {
                        const content = e.target.result;

                        if (!content || content.trim().length === 0) {
                            reject(new Error('Le fichier XML est vide'));
                            return;
                        }

                        const parser = new DOMParser();
                        const doc = parser.parseFromString(content, 'application/xml');

                        if (doc.getElementsByTagName('parsererror').length) {
                            const errorText = doc.getElementsByTagName('parsererror')[0]?.textContent || 'Erreur de parsing';
                            reject(new Error(`Le fichier XML est invalide: ${errorText}`));
                            return;
                        }

                        if (!doc.documentElement || !doc.documentElement.children || doc.documentElement.children.length === 0) {
                            reject(new Error('Le fichier XML ne contient aucun élément de données'));
                            return;
                        }

                        const rows = Array.from(doc.documentElement.children)
                            .map((node) => this.xmlNodeToObject(node))
                            .filter((row) => row && Object.keys(row).length > 0);

                        if (rows.length === 0) {
                            reject(new Error('Le fichier XML ne contient que des éléments vides'));
                            return;
                        }

                        resolve(rows);
                    } catch (error) {
                        reject(new Error(`Erreur lors du parsing XML: ${error.message}`));
                    }
                };
                reader.onerror = () => reject(new Error('Erreur lors de la lecture du fichier XML'));
                reader.readAsText(file);
            });
        },
        xmlNodeToObject(node) {
            const result = {};

            if (node.attributes) {
                Array.from(node.attributes).forEach((attr) => {
                    result[attr.name] = attr.value;
                });
            }

            if (node.children && node.children.length > 0) {
                Array.from(node.children).forEach((child) => {
                    result[child.nodeName] = this.xmlNodeToObject(child);
                });
            } else {
                const value = node.textContent?.trim();
                if (value !== undefined && value !== null) {
                    return value;
                }
            }

            return result;
        },
        parseSql(file) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.onload = (e) => {
                    try {
                        const content = e.target.result;

                        if (!content || content.trim().length === 0) {
                            reject(new Error('Le fichier SQL est vide'));
                            return;
                        }

                        const targetTable = this.selectedTable?.table?.toLowerCase();

                        // Patterns plus flexibles pour différents formats SQL
                        const patterns = [
                            // Pattern standard avec point-virgule
                            /INSERT\s+INTO\s+[`"]?([a-zA-Z0-9_\-]+)[`"]?\s*\(([^)]+)\)\s*VALUES\s*(.+?);/gims,
                            // Pattern sans point-virgule (fin de fichier)
                            /INSERT\s+INTO\s+[`"]?([a-zA-Z0-9_\-]+)[`"]?\s*\(([^)]+)\)\s*VALUES\s*(.+?)(?=\n\s*INSERT|\n\s*$|$)/gims,
                            // Pattern avec backticks ou guillemets doubles autour du nom de table
                            /INSERT\s+INTO\s+[`"]([a-zA-Z0-9_\-]+)[`"]\s*\(([^)]+)\)\s*VALUES\s*(.+?);/gims,
                            // Pattern SQLite avec format différent
                            /INSERT\s+INTO\s+`?([a-zA-Z0-9_\-]+)`?\s*\(([^)]+)\)\s*VALUES\s*(.+?);/gims,
                        ];

                        const rows = [];
                        let foundAnyInsert = false;
                        let foundTableInserts = false;

                        for (const regex of patterns) {
                            regex.lastIndex = 0; // Reset regex
                            let match;

                            while ((match = regex.exec(content)) !== null) {
                                foundAnyInsert = true;
                                const tableName = match[1].toLowerCase().trim();

                                if (targetTable && tableName !== targetTable) {
                                    continue;
                                }

                                foundTableInserts = true;

                                // Nettoyer les colonnes
                                const columns = match[2]
                                    .split(',')
                                    .map((column) => column.trim().replace(/[`"\s]/g, ''))
                                    .filter((col) => col.length > 0);

                                // Extraire les valeurs - gérer le cas où le point-virgule peut être absent
                                let valuesPart = match[3].trim();
                                // Si ça se termine par un point-virgule, l'enlever
                                if (valuesPart.endsWith(';')) {
                                    valuesPart = valuesPart.slice(0, -1).trim();
                                }

                                const valueSets = this.splitSqlValueSets(valuesPart);

                                valueSets.forEach((valueSet, idx) => {
                                    const values = this.parseSqlValues(valueSet);

                                    if (values.length === columns.length) {
                                        const row = {};
                                        columns.forEach((column, index) => {
                                            row[column] = values[index];
                                        });
                                        rows.push(row);
                                    } else {
                                        console.warn(
                                            `Nombre de valeurs (${values.length}) ne correspond pas au nombre de colonnes (${columns.length})`,
                                        );
                                        console.warn('Ensemble de valeurs complet:', valueSet);
                                        console.warn('Valeurs individuelles:', values);
                                    }
                                });
                            }
                        }

                        if (!foundAnyInsert) {
                            // Vérifier si le fichier contient au moins "INSERT" quelque part
                            if (!content.toUpperCase().includes('INSERT')) {
                                reject(
                                    new Error(
                                        "Le fichier SQL ne contient aucune instruction INSERT. Vérifiez que le fichier est un fichier SQL d'import valide.",
                                    ),
                                );
                            } else {
                                reject(
                                    new Error(
                                        'Aucune instruction INSERT INTO valide trouvée dans le fichier SQL. Le format pourrait ne pas être supporté.',
                                    ),
                                );
                            }
                            return;
                        }

                        if (targetTable && !foundTableInserts) {
                            // Trouver toutes les tables mentionnées dans les INSERT
                            const allTables = [];
                            const tableRegex = /INSERT\s+INTO\s+[`"]?([a-zA-Z0-9_\-]+)[`"]?/gim;
                            let tableMatch;
                            while ((tableMatch = tableRegex.exec(content)) !== null) {
                                const table = tableMatch[1].toLowerCase();
                                if (!allTables.includes(table)) {
                                    allTables.push(table);
                                }
                            }

                            const tablesInfo = allTables.length > 0 ? ` Tables trouvées dans le fichier: ${allTables.join(', ')}.` : '';

                            reject(
                                new Error(
                                    `Aucune instruction INSERT INTO trouvée pour la table "${targetTable}" dans le fichier SQL.${tablesInfo} Vérifiez que vous avez sélectionné la bonne table.`,
                                ),
                            );
                            return;
                        }

                        if (rows.length === 0) {
                            reject(
                                new Error(
                                    'Aucune donnée valide extraite des instructions INSERT INTO. Vérifiez le format des valeurs dans le fichier SQL.',
                                ),
                            );
                            return;
                        }

                        resolve(rows);
                    } catch (error) {
                        console.error('Erreur détaillée lors du parsing SQL:', error);
                        reject(new Error(`Erreur lors du parsing SQL: ${error.message}`));
                    }
                };
                reader.onerror = () => reject(new Error('Erreur lors de la lecture du fichier SQL'));
                reader.readAsText(file);
            });
        },
        splitSqlValueSets(values) {
            const rows = [];
            let buffer = '';
            let depth = 0;
            let inSingleQuote = false;
            let inDoubleQuote = false;
            let escapeNext = false;

            for (let i = 0; i < values.length; i++) {
                const char = values[i];
                const next = values[i + 1];

                // Gérer l'échappement
                if (escapeNext) {
                    buffer += char;
                    escapeNext = false;
                    continue;
                }

                if (char === '\\' && (inSingleQuote || inDoubleQuote)) {
                    escapeNext = true;
                    buffer += char;
                    continue;
                }

                // Gérer les guillemets simples échappés ('')
                if (char === "'" && next === "'" && inSingleQuote) {
                    buffer += "''";
                    i++;
                    continue;
                }

                // Gérer les guillemets doubles échappés ("")
                if (char === '"' && next === '"' && inDoubleQuote) {
                    buffer += '""';
                    i++;
                    continue;
                }

                // Toggle guillemet simple
                if (char === "'" && !inDoubleQuote) {
                    inSingleQuote = !inSingleQuote;
                    buffer += char;
                    continue;
                }

                // Toggle guillemet double
                if (char === '"' && !inSingleQuote) {
                    inDoubleQuote = !inDoubleQuote;
                    buffer += char;
                    continue;
                }

                // Si on est dans une chaîne, ajouter le caractère
                if (inSingleQuote || inDoubleQuote) {
                    buffer += char;
                    continue;
                }

                // Gérer les parenthèses pour la profondeur
                if (char === '(') {
                    depth++;
                    buffer += char;
                    continue;
                }

                if (char === ')') {
                    depth--;
                    buffer += char;
                    if (depth === 0) {
                        rows.push(buffer.trim());
                        buffer = '';
                    }
                    continue;
                }

                // Ignorer les virgules au niveau 0 (séparateurs entre les ensembles de valeurs)
                if (char === ',' && depth === 0) {
                    continue;
                }

                buffer += char;
            }

            // Ajouter le dernier buffer s'il n'est pas vide
            if (buffer.trim() !== '') {
                rows.push(buffer.trim());
            }

            return rows;
        },
        parseSqlValues(valueSet) {
            let cleaned = valueSet.trim();
            // Enlever les parenthèses extérieures si présentes
            if (cleaned.startsWith('(') && cleaned.endsWith(')')) {
                cleaned = cleaned.slice(1, -1).trim();
            }

            const values = [];
            let current = '';
            let inSingleQuote = false;
            let inDoubleQuote = false;
            let escapeNext = false;

            for (let i = 0; i < cleaned.length; i++) {
                const char = cleaned[i];
                const next = cleaned[i + 1];
                const prev = cleaned[i - 1];

                // Gérer l'échappement
                if (escapeNext) {
                    current += char;
                    escapeNext = false;
                    continue;
                }

                if (char === '\\' && (inSingleQuote || inDoubleQuote)) {
                    escapeNext = true;
                    current += char;
                    continue;
                }

                // Gérer les guillemets simples échappés ('')
                if (char === "'" && next === "'" && inSingleQuote) {
                    current += "'";
                    i++; // Skip le prochain guillemet
                    continue;
                }

                // Gérer les guillemets doubles échappés ("")
                if (char === '"' && next === '"' && inDoubleQuote) {
                    current += '"';
                    i++; // Skip le prochain guillemet
                    continue;
                }

                // Toggle guillemet simple
                if (char === "'" && !inDoubleQuote) {
                    inSingleQuote = !inSingleQuote;
                    current += char;
                    continue;
                }

                // Toggle guillemet double
                if (char === '"' && !inSingleQuote) {
                    inDoubleQuote = !inDoubleQuote;
                    current += char;
                    continue;
                }

                // Séparateur de valeurs (virgule) seulement si on n'est pas dans une chaîne
                if (char === ',' && !inSingleQuote && !inDoubleQuote) {
                    values.push(this.normalizeSqlValue(current));
                    current = '';
                    continue;
                }

                current += char;
            }

            // Ajouter la dernière valeur
            if (current.trim() !== '' || values.length > 0) {
                values.push(this.normalizeSqlValue(current));
            }

            return values;
        },
        normalizeSqlValue(value) {
            if (value === null || value === undefined) {
                return null;
            }

            let trimmed = String(value).trim();

            // Gérer NULL (insensible à la casse)
            if (trimmed.toLowerCase() === 'null') {
                return null;
            }

            // Gérer les chaînes vides
            if (trimmed === '') {
                return '';
            }

            // Enlever les guillemets simples ou doubles autour des chaînes
            if ((trimmed.startsWith("'") && trimmed.endsWith("'")) || (trimmed.startsWith('"') && trimmed.endsWith('"'))) {
                trimmed = trimmed.slice(1, -1);
                // Remplacer les guillemets échappés
                trimmed = trimmed.replace(/''/g, "'").replace(/""/g, '"');
            }

            // Essayer de convertir en nombre si c'est un nombre valide
            if (trimmed !== '' && !isNaN(trimmed) && trimmed !== '') {
                // Vérifier si c'est un entier ou un décimal
                const numValue = Number(trimmed);
                if (Number.isInteger(numValue)) {
                    return numValue;
                } else {
                    return numValue;
                }
            }

            return trimmed;
        },
        autoMapFields() {
            if (!this.selectedTable) {
                return;
            }

            const headerLookup = {};
            this.fileHeaders.forEach((header) => {
                headerLookup[header.toLowerCase()] = header;
            });

            this.fieldMapping = {};

            this.selectedTable.columns.forEach((column) => {
                const columnName = column.name;
                const variations = [
                    columnName.toLowerCase(),
                    columnName.replace(/_/g, ' ').toLowerCase(),
                    this.formatColumnLabel(column).toLowerCase(),
                ];

                const match = variations.find((variant) => headerLookup[variant]);
                if (match) {
                    this.fieldMapping[columnName] = headerLookup[match];
                } else if (headerLookup[columnName.toLowerCase()]) {
                    this.fieldMapping[columnName] = headerLookup[columnName.toLowerCase()];
                }
            });
        },
        formatColumnLabel(column) {
            // Afficher le nom exact de la colonne de la base de données (snake_case)
            return column.name;
        },
        columnDescription(column) {
            const parts = [];
            if (column.type) {
                parts.push(column.type);
            }
            if (column.primary) {
                parts.push('clé primaire');
            }
            if (column.auto_increment) {
                parts.push('auto incr');
            }
            if (column.default !== null && column.default !== undefined) {
                parts.push(`défaut: ${column.default}`);
            }
            if (column.nullable) {
                parts.push('nullable');
            }
            return parts.join(' - ');
        },
        isColumnRequired(column) {
            // Pour les tables clients et commerciaux, seul le champ nom est obligatoire
            if (this.selectedTable && (this.selectedTable.table === 'clients' || this.selectedTable.table === 'commerciaux')) {
                return column.name === 'nom';
            }

            if (column.auto_increment) {
                return false;
            }
            if (column.primary && column.nullable) {
                return false;
            }
            if (column.default !== null && column.default !== undefined && column.default !== '') {
                return false;
            }
            return column.nullable === false;
        },
        onMappingChange(columnName) {
            if (this.fieldMapping[columnName] !== '__manual__') {
                delete this.manualValues[columnName];
            } else if (this.manualValues[columnName] === undefined) {
                this.manualValues[columnName] = '';
            }
        },
        hasManualValue(columnName) {
            const value = this.manualValues[columnName];
            return value !== undefined && value !== null && String(value).trim() !== '';
        },
        getManualValuesPayload() {
            const payload = {};

            if (!this.selectedTable?.columns) {
                return payload;
            }

            this.selectedTable.columns.forEach((column) => {
                if (this.fieldMapping[column.name] === '__manual__') {
                    const value = this.manualValues[column.name];
                    payload[column.name] = value === undefined ? null : value;
                }
            });

            return payload;
        },
        isBooleanColumn(column) {
            const type = String(column?.type ?? '').toLowerCase();
            return type.includes('bool') || type.includes('tinyint(1)');
        },
        manualInputType(column) {
            const type = String(column?.type ?? '').toLowerCase();

            if (type.includes('date') && type.includes('time')) {
                return 'datetime-local';
            }
            if (type.includes('timestamp')) {
                return 'datetime-local';
            }
            if (type === 'date' || type.includes('date')) {
                return 'date';
            }
            if (type.includes('time')) {
                return 'time';
            }
            if (
                type.includes('int') ||
                type.includes('decimal') ||
                type.includes('float') ||
                type.includes('double') ||
                type.includes('numeric') ||
                type.includes('real')
            ) {
                return 'number';
            }
            if (type.includes('email')) {
                return 'email';
            }

            return 'text';
        },
        manualInputStep(column) {
            const type = String(column?.type ?? '').toLowerCase();

            if (type.includes('int')) {
                return '1';
            }
            if (type.includes('decimal') || type.includes('float') || type.includes('double') || type.includes('numeric') || type.includes('real')) {
                return 'any';
            }

            return undefined;
        },
        manualInputPlaceholder(column) {
            const type = String(column?.type ?? '').toLowerCase();

            if (type.includes('date') && type.includes('time')) {
                return 'AAAA-MM-JJ HH:MM';
            }
            if (type === 'date' || (type.includes('date') && !type.includes('time'))) {
                return 'AAAA-MM-JJ';
            }
            if (type.includes('int')) {
                return 'Ex: 10';
            }
            if (type.includes('decimal') || type.includes('float') || type.includes('double') || type.includes('numeric')) {
                return 'Ex: 10.50';
            }

            return 'Saisir une valeur';
        },
        removeFile() {
            this.selectedFile = null;
            this.fileExtension = null;
            this.fileData = null;
            this.fileHeaders = [];
            this.previewData = [];
            this.fieldMapping = {};
            this.manualValues = {};
            this.importResults = null;
        },
        formatFileSize(bytes) {
            if (!bytes) {
                return '0 Bytes';
            }
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return `${parseFloat((bytes / Math.pow(k, i)).toFixed(2))} ${sizes[i]}`;
        },
        async startImport() {
            if (!this.selectedTable) {
                return;
            }

            if (!this.isMappingComplete) {
                if (window.$toast) {
                    window.$toast.error('Veuillez mapper toutes les colonnes obligatoires');
                } else {
                    alert('Veuillez mapper toutes les colonnes obligatoires');
                }
                return;
            }

            this.isImporting = true;

            try {
                const manualValues = this.getManualValuesPayload();

                const formData = new FormData();
                formData.append('file', this.selectedFile);
                formData.append('type', this.selectedTable.table);
                formData.append('mode', this.importMode);
                formData.append('mapping', JSON.stringify(this.fieldMapping));
                formData.append('manual_values', JSON.stringify(manualValues));

                const response = await axiosInstance.post('/api/import', formData, {
                    headers: {
                        'Content-Type': 'multipart/form-data',
                    },
                });

                if (response?.status === 200 && response.data?.success) {
                    const data = response.data;
                    this.importResults = {
                        total: data.total ?? 0,
                        imported: data.imported ?? 0,
                        errors: data.errors ?? 0,
                        errorDetails: data.errorDetails ?? [],
                        warnings: data.warnings ?? [],
                    };

                    // Réinitialiser le flag de correction pour un nouvel import
                    this.warningsCorrected = false;

                    if (window.$toast) {
                        const warningMsg =
                            this.importResults.warnings?.length > 0
                                ? ` (${this.importResults.warnings.length} avertissement${this.importResults.warnings.length > 1 ? 's' : ''})`
                                : '';
                        if (this.importResults.errors === 0) {
                            window.$toast.success(`Import terminé: ${this.importResults.imported} enregistrements importés${warningMsg}`);
                        } else {
                            window.$toast.warning(
                                `Import terminé: ${this.importResults.imported} importés, ${this.importResults.errors} erreur${this.importResults.errors > 1 ? 's' : ''}${warningMsg}`,
                            );
                        }
                    }
                } else {
                    throw new Error(response?.data?.message ?? "Échec de l'importation");
                }
            } catch (error) {
                console.error("Erreur lors de l'import:", error);
                const message = error?.response?.data?.message ?? error?.message ?? 'Erreur inconnue';

                if (window.$toast) {
                    window.$toast.error(`Erreur lors de l'import: ${message}`);
                } else {
                    alert(`Erreur lors de l'import: ${message}`);
                }
            } finally {
                this.isImporting = false;
            }
        },
        resetImport() {
            this.selectedTable = null;
            this.selectedFile = null;
            this.fileExtension = null;
            this.fileData = null;
            this.fileHeaders = [];
            this.previewData = [];
            this.fieldMapping = {};
            this.manualValues = {};
            this.importMode = 'add';
            this.importResults = null;
            this.isImporting = false;
            this.showIdMappingModal = false;
            this.idMappingGroups = {};
            this.mappingModalType = 'errors';
            this.warningsCorrected = false;
        },
        async openIdMappingModal() {
            // Déterminer le type de modal (erreurs ou avertissements)
            this.mappingModalType = this.hasCategoryWarnings && !this.hasForeignKeyErrors ? 'warnings' : 'errors';

            this.showIdMappingModal = true;
            this.idMappingLoading = true;

            try {
                // Extraire les IDs manquants des erreurs et des warnings
                const missingIds = this.extractMissingIds();

                // Charger les IDs disponibles pour chaque table
                this.idMappingGroups = {};

                for (const [tableName, oldIds] of Object.entries(missingIds)) {
                    if (!oldIds || oldIds.length === 0) {
                        console.warn(`Aucun ID manquant pour la table ${tableName}`);
                        continue;
                    }

                    try {
                        const response = await axiosInstance.get(`/api/import/mapping/${tableName}`);

                        if (response.data?.success && response.data?.data) {
                            this.idMappingGroups[tableName] = oldIds.map((oldId) => ({
                                oldId,
                                newId: null,
                                availableIds: response.data.data,
                            }));
                        } else {
                            console.error(`Réponse invalide pour ${tableName}:`, response.data);
                            if (window.$toast) {
                                window.$toast.warning(`Impossible de charger les données pour ${tableName}`);
                            }
                        }
                    } catch (error) {
                        console.error(`Erreur lors du chargement des IDs pour ${tableName}:`, error);
                        if (window.$toast) {
                            window.$toast.error(`Erreur lors du chargement des données pour ${tableName}: ${error.message}`);
                        }
                    }
                }
            } catch (error) {
                console.error("Erreur lors de l'ouverture de la modale de mapping:", error);
                if (window.$toast) {
                    window.$toast.error('Erreur lors du chargement des IDs disponibles');
                }
            } finally {
                this.idMappingLoading = false;
            }
        },
        extractMissingIds() {
            const missingIds = {};

            // Extraire les IDs manquants des erreurs
            if (this.importResults?.errorDetails) {
                for (const error of this.importResults.errorDetails) {
                    const message = error.message || '';
                    // Format: "Clé étrangère invalide : role_id = 11 n'existe pas dans roles"
                    let match = message.match(/Clé étrangère invalide : (\w+) = (\d+) n'existe pas dans (\w+)/);
                    if (match) {
                        const column = match[1];
                        const oldId = parseInt(match[2]);
                        const table = match[3];

                        if (!missingIds[table]) {
                            missingIds[table] = [];
                        }
                        if (!missingIds[table].includes(oldId)) {
                            missingIds[table].push(oldId);
                        }
                        continue;
                    }

                    // Format générique pour FOREIGN KEY constraint failed
                    // Exemple: "FOREIGN KEY constraint failed (Connection: sqlite, SQL: INSERT INTO "caisses" ("id", "agence_id", "caissier_id", ...) VALUES (7, 7, 8, ...))"
                    if (message.includes('FOREIGN KEY constraint failed')) {
                        // Essayer d'extraire la table et les colonnes de la requête SQL
                        const sqlMatch = message.match(/INSERT INTO "(\w+)"\s*\(([^)]+)\)/i);
                        if (sqlMatch) {
                            const tableName = sqlMatch[1];
                            const columnsStr = sqlMatch[2];
                            const columns = columnsStr.split(',').map((c) => c.trim().replace(/"/g, ''));

                            // Extraire les valeurs de la requête
                            const valuesMatch = message.match(/VALUES\s*\(([^)]+)\)/i);
                            if (valuesMatch) {
                                const valuesStr = valuesMatch[1];
                                // Parser les valeurs (attention aux valeurs avec virgules dans les chaînes)
                                // Pour simplifier, on divise par virgules mais on doit gérer les chaînes
                                const values = this.parseSqlValues(valuesStr);

                                // Identifier les colonnes de clés étrangères communes
                                const fkColumns = [
                                    'agence_id',
                                    'caissier_id',
                                    'user_id',
                                    'utilisateur_id',
                                    'role_id',
                                    'permission_id',
                                    'client_id',
                                    'commercial_id',
                                    'vendeur_id',
                                    'ville_id',
                                    'taux_tva_id',
                                    'taux_precompte_id',
                                    'mode_paiement_id',
                                    'transporteur_id',
                                    'fournisseur_id',
                                    'caisse_id',
                                    'caisse_destination_id',
                                    'facture_id',
                                    'facture_vente_direct_id',
                                    'facture_normale_id',
                                    'bordereau_id',
                                    'proforma_id',
                                    'bon_commande_id',
                                    'confirme_par',
                                    'valide_par',
                                    'annule_par',
                                    'assigned_by',
                                    'parent_id',
                                    'source_bordereau_id',
                                    'source_proforma_id',
                                    'source_bon_commande_id',
                                ];

                                // Créer un mapping colonne -> valeur
                                const columnValueMap = {};
                                columns.forEach((col, index) => {
                                    if (values[index] !== undefined) {
                                        const value = values[index].trim();
                                        // Enlever les guillemets si présents
                                        const cleanValue = value.replace(/^['"]|['"]$/g, '');
                                        // Si c'est un nombre, le convertir
                                        if (/^\d+$/.test(cleanValue)) {
                                            columnValueMap[col] = parseInt(cleanValue);
                                        } else {
                                            columnValueMap[col] = cleanValue;
                                        }
                                    }
                                });

                                // Pour chaque colonne de clé étrangère, déterminer la table référencée
                                for (const fkCol of fkColumns) {
                                    if (columnValueMap[fkCol] !== undefined && typeof columnValueMap[fkCol] === 'number') {
                                        let referencedTable = null;

                                        // Déterminer la table référencée selon la colonne
                                        if (fkCol === 'agence_id') referencedTable = 'agences';
                                        else if (fkCol === 'caissier_id') referencedTable = 'caissiers';
                                        else if (
                                            fkCol === 'user_id' ||
                                            fkCol === 'utilisateur_id' ||
                                            fkCol === 'confirme_par' ||
                                            fkCol === 'valide_par' ||
                                            fkCol === 'annule_par' ||
                                            fkCol === 'assigned_by'
                                        )
                                            referencedTable = 'users';
                                        else if (fkCol === 'role_id') referencedTable = 'roles';
                                        else if (fkCol === 'permission_id') referencedTable = 'permissions';
                                        else if (fkCol === 'client_id') referencedTable = 'clients';
                                        else if (fkCol === 'commercial_id') referencedTable = 'commerciaux';
                                        else if (fkCol === 'vendeur_id') referencedTable = 'vendeurs';
                                        else if (fkCol === 'ville_id') referencedTable = 'villes';
                                        else if (fkCol === 'taux_tva_id') referencedTable = 'taux_tvas';
                                        else if (fkCol === 'taux_precompte_id') referencedTable = 'taux_precomptes';
                                        else if (fkCol === 'mode_paiement_id') referencedTable = 'mode_paiements';
                                        else if (fkCol === 'transporteur_id') referencedTable = 'transporteurs';
                                        else if (fkCol === 'fournisseur_id') referencedTable = 'fournisseurs';
                                        else if (fkCol === 'caisse_id' || fkCol === 'caisse_destination_id') referencedTable = 'caisses';
                                        else if (fkCol === 'facture_id' || fkCol === 'facture_normale_id') referencedTable = 'factures';
                                        else if (fkCol === 'facture_vente_direct_id') referencedTable = 'facture_vente_directs';
                                        else if (fkCol === 'bordereau_id' || fkCol === 'source_bordereau_id')
                                            referencedTable = 'bordereaux_livraison';
                                        else if (fkCol === 'proforma_id' || fkCol === 'source_proforma_id') referencedTable = 'proformas';
                                        else if (fkCol === 'bon_commande_id' || fkCol === 'source_bon_commande_id') referencedTable = 'bons_commande';
                                        else if (fkCol === 'parent_id') referencedTable = 'roles';

                                        if (referencedTable && columnValueMap[fkCol]) {
                                            if (!missingIds[referencedTable]) {
                                                missingIds[referencedTable] = [];
                                            }
                                            if (!missingIds[referencedTable].includes(columnValueMap[fkCol])) {
                                                missingIds[referencedTable].push(columnValueMap[fkCol]);
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }

            // Extraire les IDs manquants des warnings (catégories manquantes)
            if (this.importResults?.warnings) {
                for (const warning of this.importResults.warnings) {
                    if (warning.type === 'missing_category' && warning.table === 'categorie_articles') {
                        // Gérer à la fois category_id (numérique) et category_code (texte)
                        let oldId = null;
                        if (warning.category_id) {
                            oldId = parseInt(warning.category_id);
                        } else if (warning.category_code) {
                            // Pour les codes, on va chercher l'ID correspondant dans le message
                            // Format du message: "Catégorie introuvable avec le code: XXX"
                            const codeMatch = warning.message?.match(/code:\s*([^\s]+)/i);
                            if (codeMatch) {
                                // On stocke le code comme clé, mais on devra le mapper différemment
                                // Pour l'instant, on utilise le code comme identifiant
                                oldId = codeMatch[1];
                            }
                        }

                        if (oldId) {
                            if (!missingIds['categorie_articles']) {
                                missingIds['categorie_articles'] = [];
                            }
                            // Utiliser une clé unique pour éviter les doublons
                            const key = typeof oldId === 'string' ? `code:${oldId}` : oldId;
                            if (!missingIds['categorie_articles'].includes(key) && !missingIds['categorie_articles'].includes(oldId)) {
                                missingIds['categorie_articles'].push(oldId);
                            }
                        }
                    }
                }
            }

            return missingIds;
        },
        parseSqlValues(valuesStr) {
            // Parser les valeurs SQL en gérant les chaînes avec virgules et guillemets
            const values = [];
            let current = '';
            let inQuotes = false;
            let quoteChar = null;

            for (let i = 0; i < valuesStr.length; i++) {
                const char = valuesStr[i];

                if ((char === '"' || char === "'") && (i === 0 || valuesStr[i - 1] !== '\\')) {
                    if (!inQuotes) {
                        inQuotes = true;
                        quoteChar = char;
                    } else if (char === quoteChar) {
                        inQuotes = false;
                        quoteChar = null;
                    }
                    current += char;
                } else if (char === ',' && !inQuotes) {
                    values.push(current.trim());
                    current = '';
                } else {
                    current += char;
                }
            }

            if (current.trim()) {
                values.push(current.trim());
            }

            return values;
        },
        closeIdMappingModal() {
            this.showIdMappingModal = false;
            this.idMappingGroups = {};
            this.mappingModalType = 'errors';
        },
        async applyIdMappingAndReimport() {
            if (!this.isIdMappingComplete) {
                if (window.$toast) {
                    window.$toast.error('Veuillez mapper tous les IDs');
                }
                return;
            }

            this.isReimporting = true;

            try {
                // Mémoriser si c'était une correction d'avertissements avant le réimport
                const wasCorrectingWarnings = this.mappingModalType === 'warnings' || this.hasCategoryWarnings;
                const previousWarningsCount = this.importResults?.warnings?.length ?? 0;

                // Créer le mapping au format attendu
                const idMapping = {};
                for (const group of Object.values(this.idMappingGroups)) {
                    for (const mapping of group) {
                        idMapping[mapping.oldId] = mapping.newId;
                    }
                }

                // Créer un fichier JSON avec le mapping
                const mappingBlob = new Blob([JSON.stringify(idMapping)], { type: 'application/json' });
                const mappingFile = new File([mappingBlob], 'id_mapping.json', { type: 'application/json' });

                // Réimporter avec le mapping
                const manualValues = this.getManualValuesPayload();
                const formData = new FormData();
                formData.append('file', this.selectedFile);
                formData.append('type', this.selectedTable.table);
                formData.append('mode', this.importMode);
                formData.append('mapping', JSON.stringify(this.fieldMapping));
                formData.append('manual_values', JSON.stringify(manualValues));
                formData.append('id_mapping', mappingFile);

                const response = await axiosInstance.post('/api/import', formData, {
                    headers: {
                        'Content-Type': 'multipart/form-data',
                    },
                });

                if (response?.status === 200 && response.data?.success) {
                    const data = response.data;

                    // Si c'était une correction d'avertissements, marquer comme corrigé
                    // car l'utilisateur a effectué le mapping et réimporté
                    if (wasCorrectingWarnings) {
                        this.warningsCorrected = true;
                    }

                    this.importResults = {
                        total: data.total ?? 0,
                        imported: data.imported ?? 0,
                        errors: data.errors ?? 0,
                        errorDetails: data.errorDetails ?? [],
                        warnings: data.warnings ?? [],
                    };

                    this.closeIdMappingModal();

                    if (window.$toast) {
                        if (wasCorrectingWarnings && this.warningsCorrected) {
                            window.$toast.success(
                                `✅ Correction réussie ! ${this.importResults.imported} enregistrement(s) importé(s). Les catégories manquantes ont été mappées.`,
                            );
                        } else if (this.importResults.errors === 0) {
                            window.$toast.success(`Import réussi: ${this.importResults.imported} enregistrements importés`);
                        } else {
                            window.$toast.warning(`Import terminé: ${this.importResults.imported} importés, ${this.importResults.errors} erreurs`);
                        }
                    }
                } else {
                    throw new Error(response?.data?.message ?? "Échec de l'importation");
                }
            } catch (error) {
                console.error('Erreur lors du réimport:', error);
                const message = error?.response?.data?.message ?? error?.message ?? 'Erreur inconnue';

                if (window.$toast) {
                    window.$toast.error(`Erreur lors du réimport: ${message}`);
                } else {
                    alert(`Erreur lors du réimport: ${message}`);
                }
            } finally {
                this.isReimporting = false;
            }
        },
    },
};
</script>

<style scoped>
/* Styles personnalisés si nécessaire */
</style>
