<template>
  <div class="min-h-screen bg-gray-50">
    <!-- Header -->
    <div class="bg-white shadow-sm border-b">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="py-6">
          <div class="flex items-center justify-between">
            <div>
              <h1 class="text-3xl font-bold text-gray-900">📋 Logs d'Activité</h1>
              <p class="mt-2 text-gray-600">
                Traçabilité complète de toutes les opérations dans le système
              </p>
            </div>
            <div class="flex space-x-3">
              <button
                @click="exportLogs"
                :disabled="loading"
                class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50"
              >
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Exporter
              </button>
              <button
                @click="showStatistics = !showStatistics"
                class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
              >
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
                Statistiques
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
      <!-- Filtres -->
      <div class="bg-white rounded-lg shadow-sm border mb-6">
        <div class="p-6">
          <h3 class="text-lg font-medium text-gray-900 mb-4">🔍 Filtres de Recherche</h3>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Recherche générale -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Recherche</label>
              <input
                v-model="filters.search"
                type="text"
                placeholder="Description, utilisateur, ressource..."
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                @input="debounceSearch"
              />
            </div>

            <!-- Utilisateur -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Utilisateur</label>
              <select
                v-model="filters.user_id"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                @change="loadLogsFromFirstPage"
              >
                <option value="">Tous les utilisateurs</option>
                <option v-for="user in availableFilters.available_users" :key="user.id" :value="user.id">
                  {{ user.name }}
                </option>
              </select>
            </div>

            <!-- Action -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Action</label>
              <select
                v-model="filters.action"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                @change="loadLogsFromFirstPage"
              >
                <option value="">Toutes les actions</option>
                <option v-for="action in availableFilters.available_actions" :key="action.value" :value="action.value">
                  {{ action.label }}
                </option>
              </select>
            </div>

            <!-- Ressource -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Ressource</label>
              <select
                v-model="filters.resource"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                @change="loadLogsFromFirstPage"
              >
                <option value="">Toutes les ressources</option>
                <option v-for="resource in availableFilters.available_resources" :key="resource.value" :value="resource.value">
                  {{ resource.label }}
                </option>
              </select>
            </div>

            <!-- Date de début -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Date de début</label>
              <input
                v-model="filters.date_from"
                type="date"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                @change="loadLogsFromFirstPage"
              />
            </div>

            <!-- Date de fin -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">Date de fin</label>
              <input
                v-model="filters.date_to"
                type="date"
                class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                @change="loadLogsFromFirstPage"
              />
            </div>

            <!-- Boutons d'action -->
            <div class="flex items-end space-x-2">
              <button
                @click="resetFilters"
                class="px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
              >
                Réinitialiser
              </button>
              <button
                @click="loadLogsFromFirstPage"
                :disabled="loading"
                class="px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 disabled:opacity-50"
              >
                <svg v-if="loading" class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                Rechercher
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Statistiques -->
      <div v-if="showStatistics" class="bg-white rounded-lg shadow-sm border mb-6">
        <div class="p-6">
          <h3 class="text-lg font-medium text-gray-900 mb-4">📊 Statistiques</h3>
          <div v-if="statistics" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-blue-50 p-4 rounded-lg">
              <div class="text-2xl font-bold text-blue-600">{{ statistics.total_logs }}</div>
              <div class="text-sm text-gray-600">Total des logs</div>
            </div>
            <div class="bg-green-50 p-4 rounded-lg">
              <div class="text-2xl font-bold text-green-600">{{ statistics.logs_by_action.length }}</div>
              <div class="text-sm text-gray-600">Types d'actions</div>
            </div>
            <div class="bg-yellow-50 p-4 rounded-lg">
              <div class="text-2xl font-bold text-yellow-600">{{ statistics.logs_by_resource.length }}</div>
              <div class="text-sm text-gray-600">Ressources</div>
            </div>
            <div class="bg-purple-50 p-4 rounded-lg">
              <div class="text-2xl font-bold text-purple-600">{{ statistics.logs_by_user.length }}</div>
              <div class="text-sm text-gray-600">Utilisateurs actifs</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Liste des logs -->
      <div class="bg-white rounded-lg shadow-sm border">
        <div class="px-6 py-4 border-b border-gray-200">
          <div class="flex items-center justify-between">
            <h3 class="text-lg font-medium text-gray-900">
              Logs d'Activité
              <span v-if="logsData" class="text-sm font-normal text-gray-500">
                ({{ logsData.total }} résultats)
              </span>
            </h3>
            <div class="flex items-center space-x-2">
              <span class="text-sm text-gray-500">Par page:</span>
              <select
                v-model="perPage"
                @change="loadLogsFromFirstPage"
                class="px-2 py-1 border border-gray-300 rounded text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
              >
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="p-8 text-center">
          <div class="inline-flex items-center">
            <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-blue-600" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            Chargement des logs...
          </div>
        </div>

        <!-- Logs -->
        <div v-else-if="logsData && logsData.data.length > 0" class="divide-y divide-gray-200">
          <div
            v-for="log in logsData.data"
            :key="log.id"
            class="p-6 hover:bg-gray-50 transition-colors"
          >
            <div class="flex items-start justify-between">
              <div class="flex-1">
                <!-- En-tête du log -->
                <div class="flex items-center space-x-3 mb-2">
                  <!-- Icône d'action -->
                  <div class="flex-shrink-0">
                    <span
                      :class="getActionIconClass(log.action)"
                      class="inline-flex items-center justify-center w-8 h-8 rounded-full text-xs font-medium"
                    >
                      {{ getActionIcon(log.action) }}
                    </span>
                  </div>

                  <!-- Description -->
                  <div class="flex-1">
                    <p class="text-sm font-medium text-gray-900">
                      {{ log.formatted_description }}
                    </p>
                    <div class="flex items-center space-x-4 mt-1 text-xs text-gray-500">
                      <span class="flex items-center">
                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        {{ log.performed_at_formatted }}
                      </span>
                      <span class="flex items-center">
                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9v-9m0-9v9" />
                        </svg>
                        {{ log.performed_at_human }}
                      </span>
                      <span v-if="log.ip_address" class="flex items-center">
                        <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9v-9m0-9v9" />
                        </svg>
                        {{ log.ip_address }}
                      </span>
                    </div>
                  </div>
                </div>

                <!-- Détails -->
                <div class="mt-3 grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                  <div>
                    <span class="font-medium text-gray-700">Action:</span>
                    <span class="ml-1 text-gray-600">{{ log.action_label }}</span>
                  </div>
                  <div>
                    <span class="font-medium text-gray-700">Ressource:</span>
                    <span class="ml-1 text-gray-600">{{ log.resource_label }}</span>
                  </div>
                  <div>
                    <span class="font-medium text-gray-700">Méthode:</span>
                    <span class="ml-1 text-gray-600">{{ log.method }}</span>
                  </div>
                </div>

                <!-- Propriétés détaillées -->
                <div v-if="log.formatted_properties && Object.keys(log.formatted_properties).length > 0" class="mt-4">
                  <button
                    @click="toggleLogDetails(log.id)"
                    class="text-sm text-blue-600 hover:text-blue-800 flex items-center"
                  >
                    <svg
                      :class="{ 'rotate-180': expandedLogs.includes(log.id) }"
                      class="w-4 h-4 mr-1 transition-transform"
                      fill="none"
                      stroke="currentColor"
                      viewBox="0 0 24 24"
                    >
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                    {{ expandedLogs.includes(log.id) ? 'Masquer' : 'Afficher' }} les détails
                  </button>

                  <div v-if="expandedLogs.includes(log.id)" class="mt-2 bg-gray-50 rounded-lg p-4">
                    <div v-for="(value, key) in log.formatted_properties" :key="key" class="mb-3">
                      <h4 class="font-medium text-gray-700 text-sm mb-1">{{ key }}:</h4>
                      <pre class="text-xs text-gray-600 bg-white p-2 rounded border overflow-x-auto">{{ JSON.stringify(value, null, 2) }}</pre>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Utilisateur -->
              <div class="flex-shrink-0 ml-4">
                <div v-if="log.user" class="text-right">
                  <div class="text-sm font-medium text-gray-900">{{ log.user.name }}</div>
                  <div class="text-xs text-gray-500">{{ log.user.email }}</div>
                </div>
                <div v-else class="text-right">
                  <div class="text-sm font-medium text-gray-500">Utilisateur anonyme</div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Aucun résultat -->
        <div v-else-if="logsData && logsData.data.length === 0" class="p-8 text-center">
          <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
          </svg>
          <h3 class="mt-2 text-sm font-medium text-gray-900">Aucun log trouvé</h3>
          <p class="mt-1 text-sm text-gray-500">Aucun log d'activité ne correspond à vos critères de recherche.</p>
        </div>

        <!-- Pagination -->
        <div v-if="logsData && logsData.data.length > 0" class="px-6 py-4 border-t border-gray-200">
          <div class="flex items-center justify-between">
            <div class="text-sm text-gray-700">
              Affichage de {{ logsData.from }} à {{ logsData.to }} sur {{ logsData.total }} résultats
            </div>
            <div class="flex space-x-2">
              <button
                @click="changePage(logsData.current_page - 1)"
                :disabled="logsData.current_page <= 1"
                class="px-3 py-1 border border-gray-300 rounded text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
              >
                Précédent
              </button>
              <button
                v-for="page in getPageNumbers()"
                :key="page"
                @click="changePage(page)"
                :class="[
                  'px-3 py-1 border text-sm font-medium rounded',
                  page === logsData.current_page
                    ? 'bg-blue-600 text-white border-blue-600'
                    : 'border-gray-300 text-gray-700 bg-white hover:bg-gray-50'
                ]"
              >
                {{ page }}
              </button>
              <button
                @click="changePage(logsData.current_page + 1)"
                :disabled="logsData.current_page >= logsData.last_page"
                class="px-3 py-1 border border-gray-300 rounded text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 disabled:opacity-50 disabled:cursor-not-allowed"
              >
                Suivant
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import axiosInstance from '@/lib/axios'

export default {
  name: 'LogsActivite',
  data() {
    return {
      loading: false,
      showStatistics: false,
      logsData: null,
      statistics: null,
      availableFilters: {
        available_actions: [],
        available_resources: [],
        available_users: []
      },
      filters: {
        search: '',
        user_id: '',
        action: '',
        resource: '',
        date_from: '',
        date_to: ''
      },
      perPage: 50,
      currentPage: 1,
      expandedLogs: [],
      searchTimeout: null
    }
  },
  mounted() {
    this.loadLogs()
    this.loadStatistics()
  },
  methods: {
    loadLogsFromFirstPage() {
      this.currentPage = 1
      this.loadLogs()
    },

    async loadLogs() {
      this.loading = true
      try {
        const params = {
          page: this.currentPage,
          per_page: this.perPage,
          ...this.filters
        }

        // Supprimer les paramètres vides
        Object.keys(params).forEach(key => {
          if (params[key] === '' || params[key] === null || params[key] === undefined) {
            delete params[key]
          }
        })

        const response = await axiosInstance.get('/api/security/activity-logs', { params })
        
        if (response.data.success) {
          this.logsData = response.data.data
          this.availableFilters = response.data.filters
        }
      } catch (error) {
        console.error('Erreur lors du chargement des logs:', error)
        this.$toast.error('Erreur lors du chargement des logs d\'activité')
      } finally {
        this.loading = false
      }
    },

    async loadStatistics() {
      try {
        const response = await axiosInstance.get('/api/security/activity-logs/statistics')
        if (response.data.success) {
          this.statistics = response.data.statistics
        }
      } catch (error) {
        console.error('Erreur lors du chargement des statistiques:', error)
      }
    },

    async exportLogs() {
      try {
        const params = { ...this.filters }
        
        // Supprimer les paramètres vides
        Object.keys(params).forEach(key => {
          if (params[key] === '' || params[key] === null || params[key] === undefined) {
            delete params[key]
          }
        })

        const response = await axiosInstance.get('/api/security/activity-logs/export', {
          params,
          responseType: 'blob',
        })

        const contentDisposition = response.headers['content-disposition'] ?? response.headers['Content-Disposition']
        let filename = `logs-activite-${new Date().toISOString().slice(0, 10)}.pdf`

        if (typeof contentDisposition === 'string') {
          const matches = /filename="?([^"]+)"?/i.exec(contentDisposition)
          if (matches && matches[1]) {
            filename = matches[1]
          }
        }

        const blob = new Blob([response.data], {
          type: response.headers['content-type'] ?? 'application/octet-stream',
        })
        const url = URL.createObjectURL(blob)
        const link = document.createElement('a')
        link.href = url
        link.download = filename
        document.body.appendChild(link)
        link.click()
        link.remove()
        URL.revokeObjectURL(url)

        this.$toast.success('Export des logs généré avec succès')
      } catch (error) {
        console.error('Erreur lors de l\'export:', error)
        this.$toast.error('Erreur lors de l\'export des logs')
      }
    },

    resetFilters() {
      this.filters = {
        search: '',
        user_id: '',
        action: '',
        resource: '',
        date_from: '',
        date_to: ''
      }
      this.loadLogsFromFirstPage()
    },

    debounceSearch() {
      clearTimeout(this.searchTimeout)
      this.searchTimeout = setTimeout(() => {
        this.loadLogsFromFirstPage()
      }, 500)
    },

    changePage(page) {
      if (page >= 1 && page <= this.logsData.last_page) {
        this.currentPage = page
        this.loadLogs()
      }
    },

    getPageNumbers() {
      if (!this.logsData) return []
      
      const current = this.logsData.current_page
      const last = this.logsData.last_page
      const pages = []
      
      // Afficher maximum 5 pages
      const start = Math.max(1, current - 2)
      const end = Math.min(last, start + 4)
      
      for (let i = start; i <= end; i++) {
        pages.push(i)
      }
      
      return pages
    },

    toggleLogDetails(logId) {
      const index = this.expandedLogs.indexOf(logId)
      if (index > -1) {
        this.expandedLogs.splice(index, 1)
      } else {
        this.expandedLogs.push(logId)
      }
    },

    getActionIcon(action) {
      const icons = {
        created: '➕',
        updated: '✏️',
        deleted: '🗑️',
        viewed: '👁️',
        exported: '📤',
        imported: '📥',
        restored: '🔄',
        accessed: '🔍'
      }
      return icons[action] || '📋'
    },

    getActionIconClass(action) {
      const classes = {
        created: 'bg-green-100 text-green-800',
        updated: 'bg-blue-100 text-blue-800',
        deleted: 'bg-red-100 text-red-800',
        viewed: 'bg-gray-100 text-gray-800',
        exported: 'bg-purple-100 text-purple-800',
        imported: 'bg-indigo-100 text-indigo-800',
        restored: 'bg-yellow-100 text-yellow-800',
        accessed: 'bg-gray-100 text-gray-800'
      }
      return classes[action] || 'bg-gray-100 text-gray-800'
    }
  }
}
</script>
