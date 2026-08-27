<template>
    <div class="space-y-4">
        <!-- En-tête -->
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold">Balance Comptable</h2>
            <div class="text-sm text-gray-500">
                {{ balance.balance?.length || 0 }} comptes
            </div>
        </div>

        <!-- Tableau de la balance -->
        <div class="bg-white rounded-lg border overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Compte
                            </th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Libellé
                            </th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Total Débit
                            </th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Total Crédit
                            </th>
                            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                Solde
                            </th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <template v-for="(compte, index) in balance.balance || []" :key="index">
                            <tr :class="index % 2 === 0 ? 'bg-white' : 'bg-gray-50'">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-blue-600">
                                    {{ compte.compte }}
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    {{ getLibelleCompte(compte.compte, compte.libelle_client) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                                    <span v-if="compte.total_debit > 0" class="text-green-600 font-medium">
                                        {{ formatMontant(compte.total_debit) }}
                                    </span>
                                    <span v-else class="text-gray-400">-</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                                    <span v-if="compte.total_credit > 0" class="text-red-600 font-medium">
                                        {{ formatMontant(compte.total_credit) }}
                                    </span>
                                    <span v-else class="text-gray-400">-</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-right">
                                    <span :class="getSoldeClass(compte.solde)" class="font-medium">
                                        {{ formatMontant(compte.solde) }}
                                    </span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Résumé de la balance -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <Card>
                <CardHeader>
                    <CardTitle class="text-sm">Total Débit</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-green-600">
                        {{ formatMontant(totalDebit) }}
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-sm">Total Crédit</CardTitle>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold text-red-600">
                        {{ formatMontant(totalCredit) }}
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-sm">Solde Général</CardTitle>
                </CardHeader>
                <CardContent>
                    <div :class="soldeGeneral >= 0 ? 'text-green-600' : 'text-red-600'" class="text-2xl font-bold">
                        {{ formatMontant(soldeGeneral) }}
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-sm">Équilibre</CardTitle>
                </CardHeader>
                <CardContent>
                    <div :class="isEquilibre ? 'text-green-600' : 'text-red-600'" class="text-2xl font-bold">
                        {{ isEquilibre ? '✓ Équilibré' : '✗ Déséquilibré' }}
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Graphique des comptes par type -->
        <Card>
            <CardHeader>
                <CardTitle>Répartition par type de compte</CardTitle>
            </CardHeader>
            <CardContent>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                    <div v-for="(total, type) in repartitionParType" :key="type" class="text-center">
                        <div class="text-2xl font-bold text-blue-600">{{ formatMontant(total) }}</div>
                        <div class="text-sm text-gray-500 capitalize">{{ type }}</div>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>

<script setup>
import { computed } from 'vue'
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card'

const props = defineProps({
    balance: {
        type: Object,
        default: () => ({
            balance: [],
            total_debit: 0,
            total_credit: 0,
            solde_general: 0
        })
    }
})

// Calculs
const totalDebit = computed(() => props.balance.total_debit || 0)
const totalCredit = computed(() => props.balance.total_credit || 0)
const soldeGeneral = computed(() => props.balance.solde_general || 0)
const isEquilibre = computed(() => Math.abs(soldeGeneral.value) < 0.01)

const repartitionParType = computed(() => {
    const repartition = {
        'actif': 0,
        'passif': 0,
        'charge': 0,
        'produit': 0
    }

    props.balance.balance?.forEach(compte => {
        const type = getTypeCompte(compte.compte)
        if (type && repartition[type] !== undefined) {
            repartition[type] += Math.abs(compte.solde || 0)
        }
    })

    return repartition
})

// Méthodes
const formatMontant = (montant) => {
    // Vérifier si le montant est valide
    if (montant === null || montant === undefined || isNaN(montant)) {
        return '0 FCFA'
    }

    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XAF',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
    }).format(montant)
}

const getLibelleCompte = (numeroCompte, libelleClient = null) => {
    // Vérifier que numeroCompte existe
    if (!numeroCompte) {
        return 'Compte inconnu'
    }

    // Si on a un libellé client automatique, l'utiliser en priorité
    if (libelleClient) {
        return libelleClient
    }

    // Mapping des comptes principaux selon le plan comptable OHADA
    const libelles = {
        // Comptes spécifiques du système
        '4457': 'État - TVA collectée',
        '707': 'Ventes de marchandises',

        // Plan comptable OHADA général
        '1': 'Comptes de capitaux',
        '10': 'Capital et réserves',
        '101': 'Capital social',
        '106': 'Réserves',
        '11': 'Report à nouveau',
        '12': 'Résultat de l\'exercice',
        '13': 'Subventions d\'investissement',
        '14': 'Provisions réglementées',
        '15': 'Emprunts et dettes assimilées',
        '16': 'Dettes de financement',
        '17': 'Dettes rattachées à des participations',
        '18': 'Comptes de liaison des établissements et succursales',
        '19': 'Dépréciations des comptes de capitaux',

        '2': 'Comptes d\'immobilisations',
        '20': 'Immobilisations incorporelles',
        '21': 'Immobilisations corporelles',
        '22': 'Immobilisations en cours',
        '23': 'Immobilisations financières',
        '28': 'Amortissements des immobilisations',
        '29': 'Dépréciations des immobilisations',

        '3': 'Comptes de stocks et en-cours',
        '31': 'Matières premières',
        '35': 'Stocks de produits',
        '37': 'Stocks de marchandises',
        '39': 'Dépréciations des stocks',

        '4': 'Comptes de tiers',
        '40': 'Fournisseurs et comptes rattachés',
        '401': 'Fournisseurs',
        '403': 'Fournisseurs - Effets à payer',
        '404': 'Fournisseurs d\'immobilisations',
        '405': 'Fournisseurs de services',
        '409': 'Fournisseurs - Factures non parvenues',
        '41': 'Personnel et comptes rattachés',
        '411': 'Clients et comptes rattachés',
        '412': 'Clients',
        '413': 'Clients - Effets à recevoir',
        '415': 'Clients - Factures à établir',
        '416': 'Clients douteux',
        '418': 'Clients - Produits non encore facturés',
        '419': 'Clients - Factures à établir',
        '42': 'Personnel',
        '421': 'Personnel - Rémunérations dues',
        '422': 'Personnel - Avances et acomptes',
        '423': 'Personnel - Oppositions',
        '424': 'Personnel - Cotisations',
        '425': 'Personnel - Charges à payer',
        '426': 'Personnel - Dépôts',
        '427': 'Personnel - Paiements par anticipation',
        '428': 'Personnel - Autres comptes',
        '43': 'Sécurité sociale et autres organismes sociaux',
        '431': 'Sécurité sociale',
        '432': 'Organismes sociaux',
        '437': 'Autres organismes sociaux',
        '438': 'Organismes sociaux - Charges à payer',
        '44': 'État et autres collectivités publiques',
        '441': 'État - Impôts sur les bénéfices',
        '443': 'État - Impôts sur les bénéfices',
        '444': 'État - Impôts sur les bénéfices',
        '445': 'État - TVA',
        '4457': 'État - TVA collectée',
        '4458': 'État - TVA déductible',
        '447': 'État - Autres impôts',
        '448': 'État - Autres comptes',
        '45': 'Groupe et associés',
        '451': 'Groupe',
        '456': 'Associés - Opérations courantes',
        '46': 'Débiteurs et créditeurs divers',
        '467': 'Autres débiteurs',
        '468': 'Autres créditeurs',
        '47': 'Dépréciations des comptes de tiers',
        '48': 'Comptes de régularisation',
        '49': 'Dépréciations des comptes de tiers',

        '5': 'Comptes financiers',
        '50': 'Valeurs mobilières de placement',
        '51': 'Banques, établissements financiers et assimilés',
        '511': 'Banques',
        '512': 'Banques',
        '53': 'Caisse',
        '54': 'Régies d\'avance et d\'accréditif',
        '56': 'Virements internes',
        '57': 'Caisse',
        '58': 'Virements internes',

        '6': 'Comptes de charges',
        '60': 'Achats',
        '601': 'Achats stockés - Matières premières',
        '602': 'Achats stockés - Autres approvisionnements',
        '603': 'Achats d\'études et prestations de services',
        '604': 'Achats d\'études et prestations de services',
        '605': 'Achats d\'études et prestations de services',
        '606': 'Achats non stockés de matières et fournitures',
        '607': 'Achats de marchandises',
        '608': 'Frais accessoires d\'achat',
        '609': 'Rabais, remises et ristournes obtenus sur achats',
        '61': 'Services extérieurs',
        '611': 'Sous-traitance générale',
        '612': 'Redevances pour brevets, licences',
        '613': 'Locations',
        '614': 'Locations',
        '615': 'Entretien et réparations',
        '616': 'Primes d\'assurance',
        '617': 'Études et recherches',
        '618': 'Divers',
        '619': 'Rabais, remises et ristournes obtenus',
        '62': 'Autres services extérieurs',
        '621': 'Personnel extérieur à l\'entreprise',
        '622': 'Rémunérations d\'intermédiaires',
        '623': 'Publicité, publications, relations publiques',
        '624': 'Transports de biens et transports collectifs',
        '625': 'Déplacements, missions et réceptions',
        '626': 'Frais postaux et de télécommunications',
        '627': 'Services bancaires et assimilés',
        '628': 'Services divers',
        '629': 'Rabais, remises et ristournes obtenus',
        '63': 'Impôts, taxes et versements assimilés',
        '631': 'Impôts, taxes et versements assimilés sur rémunérations',
        '632': 'Autres impôts, taxes et versements assimilés',
        '633': 'Impôts, taxes et versements assimilés sur rémunérations',
        '635': 'Impôts, taxes et versements assimilés',
        '64': 'Charges de personnel',
        '641': 'Rémunérations du personnel',
        '642': 'Rémunérations du personnel',
        '643': 'Rémunérations du personnel',
        '645': 'Charges de sécurité sociale et de prévoyance',
        '646': 'Charges de sécurité sociale et de prévoyance',
        '647': 'Autres charges sociales',
        '648': 'Autres charges sociales',
        '65': 'Autres charges de gestion courante',
        '651': 'Redevances pour brevets, licences',
        '652': 'Jetons de présence et rémunérations d\'administrateurs',
        '653': 'Rémunérations d\'intermédiaires et honoraires',
        '654': 'Pertes sur créances irrécouvrables',
        '655': 'Quote-part de résultat sur opérations faites en commun',
        '656': 'Charges exceptionnelles sur opérations de gestion',
        '658': 'Charges diverses de gestion courante',
        '66': 'Charges financières',
        '661': 'Charges d\'intérêts',
        '664': 'Pertes de change',
        '665': 'Escomptes accordés',
        '666': 'Pertes nettes sur cessions de valeurs mobilières de placement',
        '67': 'Charges exceptionnelles',
        '671': 'Charges exceptionnelles sur opérations de gestion',
        '675': 'Charges exceptionnelles sur opérations en capital',
        '678': 'Reprises sur dépréciations et provisions',
        '68': 'Dotations aux amortissements et aux provisions',
        '681': 'Dotations aux amortissements',
        '686': 'Dotations aux amortissements',
        '687': 'Dotations aux provisions',
        '69': 'Charges d\'exploitation',
        '691': 'Charges d\'exploitation',
        '695': 'Charges d\'exploitation',
        '696': 'Charges d\'exploitation',
        '697': 'Charges d\'exploitation',
        '698': 'Charges d\'exploitation',
        '699': 'Charges d\'exploitation',

        '7': 'Comptes de produits',
        '70': 'Produits des activités ordinaires',
        '701': 'Ventes de produits finis',
        '702': 'Ventes de produits résiduels',
        '703': 'Ventes de produits intermédiaires',
        '704': 'Ventes de produits fabriqués, prestations de services',
        '705': 'Prestations de services',
        '706': 'Prestations de services',
        '707': 'Ventes de marchandises',
        '708': 'Produits annexes',
        '709': 'Rabais, remises et ristournes accordés par l\'entreprise',
        '71': 'Production stockée',
        '711': 'Production stockée',
        '712': 'Production stockée',
        '713': 'Production stockée',
        '72': 'Production immobilisée',
        '721': 'Production immobilisée',
        '73': 'Subventions d\'exploitation',
        '74': 'Subventions d\'exploitation',
        '75': 'Autres produits de gestion courante',
        '751': 'Revenus des titres de placement et autres obligations assimilées',
        '752': 'Revenus des autres titres immobilisés',
        '753': 'Revenus des créances immobilisées',
        '754': 'Revenus des autres immobilisations financières',
        '755': 'Produits des autres immobilisations financières',
        '756': 'Revenus des créances rattachées à des participations',
        '758': 'Produits divers de gestion courante',
        '76': 'Produits financiers',
        '761': 'Produits de participations',
        '762': 'Produits de participations',
        '763': 'Produits de participations',
        '764': 'Revenus des autres titres immobilisés',
        '765': 'Revenus des créances immobilisées',
        '766': 'Revenus des créances rattachées à des participations',
        '767': 'Produits des autres immobilisations financières',
        '768': 'Produits financiers divers',
        '77': 'Produits exceptionnels',
        '771': 'Produits exceptionnels sur opérations de gestion',
        '775': 'Produits exceptionnels sur opérations en capital',
        '778': 'Produits exceptionnels',
        '78': 'Reprises sur dépréciations et transferts de charges',
        '781': 'Reprises sur dépréciations',
        '786': 'Reprises sur dépréciations',
        '787': 'Reprises sur provisions',
        '79': 'Produits d\'exploitation',
        '791': 'Produits d\'exploitation',
        '795': 'Produits d\'exploitation',
        '796': 'Produits d\'exploitation',
        '797': 'Produits d\'exploitation',
        '798': 'Produits d\'exploitation',
        '799': 'Produits d\'exploitation'
    }

    // Chercher le libellé exact ou par préfixe
    // Trier les comptes par longueur décroissante pour prioriser les correspondances les plus longues
    const comptesTries = Object.keys(libelles).sort((a, b) => b.length - a.length)

    for (const compte of comptesTries) {
        if (numeroCompte.startsWith(compte)) {
            return libelles[compte]
        }
    }

    // Si aucun libellé trouvé, essayer de déduire le type de compte
    const premierChiffre = numeroCompte.charAt(0)
    const deuxiemeChiffre = numeroCompte.charAt(1)

    if (premierChiffre === '4' && deuxiemeChiffre === '1') {
        return 'Clients'
    } else if (premierChiffre === '4' && deuxiemeChiffre === '4') {
        return 'État - TVA'
    } else if (premierChiffre === '7' && deuxiemeChiffre === '0') {
        return 'Ventes'
    }

    return `Compte ${numeroCompte}`
}

const getTypeCompte = (numeroCompte) => {
    // Vérifier que numeroCompte existe
    if (!numeroCompte) {
        return null
    }

    const premierChiffre = numeroCompte.charAt(0)
    const deuxiemeChiffre = numeroCompte.charAt(1)

    switch (premierChiffre) {
        case '1': return 'actif'
        case '2': return 'passif'
        case '4':
            // Comptes de tiers - distinguer les clients, fournisseurs, TVA, etc.
            if (deuxiemeChiffre === '1') return 'actif' // Clients (actif)
            if (deuxiemeChiffre === '4') return 'passif' // TVA, État (passif)
            return 'passif' // Autres comptes de tiers
        case '6': return 'charge'
        case '7': return 'produit'
        default: return null
    }
}

const getSoldeClass = (solde) => {
    // Vérifier si le solde est valide
    if (solde === null || solde === undefined || isNaN(solde)) {
        return 'text-gray-500'
    }

    if (solde > 0) return 'text-green-600'
    if (solde < 0) return 'text-red-600'
    return 'text-gray-500'
}
</script>