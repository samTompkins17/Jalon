import {
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    LinearScale,
    Tooltip,
} from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

const graphiques = {};

function themeCourant() {
    return document.documentElement.dataset.theme === 'dark' ? 'sombre' : 'clair';
}

function couleur(nom) {
    return getComputedStyle(document.documentElement).getPropertyValue(nom).trim();
}

const etiquetteValeurs = {
    id: 'etiquetteValeurs',
    afterDatasetsDraw(graphique) {
        if (!graphique.options.plugins?.etiquetteValeurs?.actif) {
            return;
        }

        const { ctx } = graphique;
        const couleurTexte = couleur('--c-ink');

        ctx.save();
        ctx.fillStyle = couleurTexte;
        ctx.font = '500 12px "Instrument Sans", sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'bottom';

        graphique.data.datasets.forEach((jeu, indexJeu) => {
            const meta = graphique.getDatasetMeta(indexJeu);
            if (meta.hidden) {
                return;
            }

            meta.data.forEach((barre, index) => {
                const valeur = jeu.data[index];
                if (valeur === null || valeur === undefined) {
                    return;
                }

                ctx.fillText(String(valeur).replace('.', ','), barre.x, barre.y - 6);
            });
        });

        ctx.restore();
    },
};

Chart.register(etiquetteValeurs);

function construireGraphique(canvas, options) {
    const sombre = themeCourant() === 'sombre';
    const couleurTexte = couleur('--c-muted');

    const jeux = options.series.map((serie) => ({
        label: serie.label,
        data: serie.data,
        backgroundColor: couleur(serie.couleur),
        borderRadius: options.arrondi ?? 6,
        borderSkipped: false,
        maxBarThickness: options.epaisseur ?? 42,
        categoryPercentage: options.groupe ? 0.7 : 0.62,
        barPercentage: options.groupe ? 0.86 : 0.7,
    }));

    return new Chart(canvas, {
        type: 'bar',
        data: { labels: options.labels, datasets: jeux },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: { duration: 500 },
            layout: { padding: { top: options.etiquettes ? 20 : 6, right: 4 } },
            plugins: {
                legend: { display: false },
                etiquetteValeurs: { actif: Boolean(options.etiquettes) },
                tooltip: {
                    backgroundColor: sombre ? '#f3eee8' : '#1a1917',
                    titleColor: sombre ? '#16130f' : '#ffffff',
                    bodyColor: sombre ? '#16130f' : '#ffffff',
                    padding: 10,
                    cornerRadius: 8,
                    displayColors: false,
                    callbacks: {
                        label: (contexte) => {
                            const valeur = contexte.parsed.y ?? 0;
                            const suffixe = options.suffixe ?? '';

                            return `${contexte.dataset.label} : ${valeur.toLocaleString('fr-FR')}${suffixe}`;
                        },
                    },
                },
            },
            scales: {
                x: {
                    grid: { display: false, drawBorder: false },
                    border: { display: false },
                    ticks: {
                        color: couleurTexte,
                        font: { size: 12, family: 'Instrument Sans' },
                        padding: 6,
                    },
                },
                y: {
                    display: false,
                    beginAtZero: true,
                    grid: { display: false, drawBorder: false },
                    border: { display: false },
                    suggestedMax: options.maximum ?? undefined,
                    ticks: { display: false },
                },
            },
        },
    });
}

export function creerGraphique(canvas, options) {
    if (!canvas) {
        return null;
    }

    if (graphiques[canvas.id]) {
        graphiques[canvas.id].destroy();
    }

    const graphique = construireGraphique(canvas, options);
    graphiques[canvas.id] = graphique;

    return graphique;
}

export function actualiserGraphiques() {
    document.querySelectorAll('canvas[data-graphique]').forEach((canvas) => {
        const options = canvas._jalonOptions;
        if (options) {
            creerGraphique(canvas, options);
        }
    });

    Object.values(graphiques).forEach((graphique) => graphique.update());
}
