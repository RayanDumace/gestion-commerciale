import { Chart, registerables } from 'chart.js'

Chart.register(...registerables)

const COULEURS = [
    '#2563eb',
    '#16a34a',
    '#7c3aed',
    '#f59e0b',
    '#db2777',
    '#0891b2',
    '#65a30d',
    '#e11d48',
]

export const formatMontant = (montant, compact = false) => {
    const valeur = Number(montant) || 0

    return new Intl.NumberFormat('fr-FR', {
        style: 'currency',
        currency: 'XAF',
        notation: compact ? 'compact' : 'standard',
        maximumFractionDigits: compact ? 1 : 0,
    }).format(valeur)
}

export const formatNombre = (nombre, decimales = 0) => {
    const valeur = Number(nombre) || 0

    return new Intl.NumberFormat('fr-FR', {
        minimumFractionDigits: decimales,
        maximumFractionDigits: decimales,
    }).format(valeur)
}

export const formatVariation = (variation) => {
    const valeur = Number(variation) || 0

    return `${valeur >= 0 ? '+' : ''}${formatNombre(valeur, 1)} %`
}

export const parametresAnalyse = (filtres) => {
    return Object.fromEntries(
        Object.entries(filtres).filter(
            ([, valeur]) => valeur !== '' && valeur !== null && valeur !== undefined,
        ),
    )
}

const optionsGraphique = {
    responsive: true,
    maintainAspectRatio: false,
    interaction: { intersect: false, mode: 'index' },
    plugins: {
        legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } },
        tooltip: {
            callbacks: {
                label: (contexte) => ` ${contexte.dataset.label} : ${formatMontant(contexte.parsed.y)}`,
            },
        },
    },
    scales: {
        x: { grid: { display: false } },
        y: {
            beginAtZero: true,
            ticks: { callback: (valeur) => formatMontant(valeur, true) },
        },
    },
}

export const creerGraphiqueEvolution = (canvas, points = []) => {
    if (!canvas) {
        return null
    }

    return new Chart(canvas.getContext('2d'), {
        type: 'line',
        data: {
            labels: points.map((point) => point.libelle),
            datasets: [
                {
                    label: 'CA TTC',
                    data: points.map((point) => Number(point.ca_ttc) || 0),
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.12)',
                    fill: true,
                    tension: 0.35,
                    pointRadius: 3,
                },
                {
                    label: 'Encaissements',
                    data: points.map((point) => Number(point.encaissements) || 0),
                    borderColor: '#16a34a',
                    backgroundColor: 'rgba(22, 163, 74, 0.08)',
                    tension: 0.35,
                    pointRadius: 3,
                },
                {
                    label: 'Créances',
                    data: points.map((point) => Number(point.creances) || 0),
                    borderColor: '#f59e0b',
                    backgroundColor: 'rgba(245, 158, 11, 0.08)',
                    tension: 0.35,
                    pointRadius: 3,
                },
            ],
        },
        options: optionsGraphique,
    })
}

export const creerGraphiqueRepartition = (canvas, elements = []) => {
    if (!canvas) {
        return null
    }

    return new Chart(canvas.getContext('2d'), {
        type: 'doughnut',
        data: {
            labels: elements.map((element) => element.libelle),
            datasets: [
                {
                    data: elements.map((element) => Number(element.ca_ttc) || 0),
                    backgroundColor: elements.map((_, index) => COULEURS[index % COULEURS.length]),
                    borderWidth: 1,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '58%',
            plugins: {
                legend: { position: 'right', labels: { boxWidth: 12, usePointStyle: true } },
                tooltip: {
                    callbacks: {
                        label: (contexte) => ` ${contexte.label} : ${formatMontant(contexte.parsed)}`,
                    },
                },
            },
        },
    })
}

export const creerGraphiqueBarres = (canvas, elements = []) => {
    if (!canvas) {
        return null
    }

    return new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: elements.map((element) => element.libelle),
            datasets: [
                {
                    label: 'CA TTC',
                    data: elements.map((element) => Number(element.ca_ttc) || 0),
                    backgroundColor: '#2563eb',
                    borderRadius: 4,
                },
            ],
        },
        options: {
            ...optionsGraphique,
            indexAxis: 'y',
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (contexte) => ` CA TTC : ${formatMontant(contexte.parsed.x)}`,
                    },
                },
            },
        },
    })
}

export const detruireGraphiques = (graphiques = []) => {
    graphiques.forEach((graphique) => graphique?.destroy?.())
}
