@extends('layouts.app')

@section('title', 'Gestion des Banques')

@section('content')
    <div class="container mx-auto px-4 py-8">
        <div class="bg-white rounded-lg shadow-lg p-6">
            <div class="flex justify-between items-center mb-6">
                <h1 class="text-3xl font-bold text-gray-900">Gestion des Banques</h1>
                <a href="{{ route('banques.create') }}"
                    class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md shadow-sm">
                    ➕ Nouvelle Banque
                </a>
            </div>

            <!-- Filtres -->
            <div class="mb-6 p-4 bg-gray-50 rounded-lg">
                <form method="GET" action="{{ route('banques.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Recherche</label>
                        <input type="text" name="search" value="{{ request('search') }}"
                            placeholder="Code, libellé, pays..." class="w-full px-3 py-2 border border-gray-300 rounded-md">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Pays</label>
                        <select name="pays" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">Tous les pays</option>
                            <option value="Burkina Faso" {{ request('pays') == 'Burkina Faso' ? 'selected' : '' }}>Burkina
                                Faso</option>
                            <option value="Côte d'Ivoire" {{ request('pays') == 'Côte d\'Ivoire' ? 'selected' : '' }}>Côte
                                d'Ivoire</option>
                            <option value="Mali" {{ request('pays') == 'Mali' ? 'selected' : '' }}>Mali</option>
                            <option value="Niger" {{ request('pays') == 'Niger' ? 'selected' : '' }}>Niger</option>
                            <option value="Sénégal" {{ request('pays') == 'Sénégal' ? 'selected' : '' }}>Sénégal</option>
                            <option value="Togo" {{ request('pays') == 'Togo' ? 'selected' : '' }}>Togo</option>
                            <option value="Bénin" {{ request('pays') == 'Bénin' ? 'selected' : '' }}>Bénin</option>
                            <option value="Guinée-Bissau" {{ request('pays') == 'Guinée-Bissau' ? 'selected' : '' }}>
                                Guinée-Bissau</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Devise</label>
                        <select name="devise" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">Toutes les devises</option>
                            <option value="FCFA" {{ request('devise') == 'FCFA' ? 'selected' : '' }}>FCFA</option>
                            <option value="EUR" {{ request('devise') == 'EUR' ? 'selected' : '' }}>EUR</option>
                            <option value="USD" {{ request('devise') == 'USD' ? 'selected' : '' }}>USD</option>
                            <option value="GBP" {{ request('devise') == 'GBP' ? 'selected' : '' }}>GBP</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Statut</label>
                        <select name="statut" class="w-full px-3 py-2 border border-gray-300 rounded-md">
                            <option value="">Tous les statuts</option>
                            <option value="actif" {{ request('statut') == 'actif' ? 'selected' : '' }}>Actif</option>
                            <option value="inactif" {{ request('statut') == 'inactif' ? 'selected' : '' }}>Inactif</option>
                        </select>
                    </div>
                    <div class="md:col-span-4 flex justify-between">
                        <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-md">
                            🔍 Appliquer les filtres
                        </button>
                        <a href="{{ route('banques.index') }}"
                            class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-md">
                            🔄 Réinitialiser
                        </a>
                    </div>
                </form>
            </div>

            <!-- Tableau des banques -->
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Code
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Libellé</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pays
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Devise</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Comptes</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Statut</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($banques as $banque)
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $banque->code }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $banque->libelle }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $banque->pays }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $banque->devise }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">{{ $banque->nombre_comptes ?? 0 }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span
                                        class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $banque->actif ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                        {{ $banque->actif ? 'Actif' : 'Inactif' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                    <a href="{{ route('banques.show', $banque) }}" class="text-blue-600 hover:text-blue-900">👁️
                                        Voir</a>
                                    <a href="{{ route('banques.edit', $banque) }}"
                                        class="text-indigo-600 hover:text-indigo-900">✏️ Modifier</a>
                                    <form method="POST" action="{{ route('banques.toggle-status', $banque) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-orange-600 hover:text-orange-900">
                                            {{ $banque->actif ? '🔒 Désactiver' : '🔓 Activer' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('banques.destroy', $banque) }}" class="inline"
                                        onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette banque ?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-red-600 hover:text-red-900">🗑️ Supprimer</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-4 text-center text-gray-500">
                                    Aucune banque trouvée
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($banques->hasPages())
                <div class="mt-6">
                    {{ $banques->links() }}
                </div>
            @endif

            <!-- Export -->
            <div class="mt-6 flex justify-end">
                <div class="flex items-center space-x-2">
                    <select id="exportType" class="px-3 py-2 border border-gray-300 rounded-md">
                        <option value="pdf">PDF</option>
                        <option value="csv">CSV</option>
                        <option value="txt">TXT</option>
                    </select>
                    <button onclick="exportData()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-md">
                        🖨️ Exporter
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function exportData() {
            const type = document.getElementById('exportType').value;
            window.open(`/banques/export?type=${type}`, '_blank');
        }
    </script>
@endsection