import '@tabler/icons-webfont/dist/tabler-icons.min.css';

const PLAGES = [
  {
    nom: 'Centenaire',
    surveillance: "Surveillée jusqu'au 13 septembre 2026",
    horaires: '9 h à 18 h 30 (1er juillet – 31 août 2026), puis 9 h à 18 h en septembre',
    handiplage: {
      adresse: '1 promenade des Anglais',
      ouverture: 'Handiplage ouverte du 1er juillet au 13 septembre 2026',
    },
  },
  {
    nom: 'Carras',
    surveillance: "Surveillée jusqu'au 13 septembre 2026",
    horaires: '9 h à 18 h 30 (1er juillet – 31 août 2026), puis 9 h à 18 h en septembre',
    handiplage: {
      adresse: '285 promenade des Anglais',
      ouverture: 'Handiplage ouverte du 13 juin au 31 août 2026',
    },
  },
  {
    nom: 'Ponchettes',
    surveillance: "Surveillée jusqu'au 13 septembre 2026",
    horaires: '9 h à 18 h 30 (1er juillet – 31 août 2026), puis 9 h à 18 h en septembre',
  },
  {
    nom: 'Forum',
    surveillance: "Surveillée jusqu'au 13 septembre 2026",
    horaires: '9 h à 18 h 30 (1er juillet – 31 août 2026), puis 9 h à 18 h en septembre',
  },
  {
    nom: 'Blue Beach',
    surveillance: "Surveillée jusqu'au 31 août 2026",
    horaires: '9 h à 18 h 30 (1er juillet – 31 août 2026)',
  },
  {
    nom: 'Magnan',
    surveillance: "Surveillée jusqu'au 31 août 2026",
    horaires: '9 h à 18 h 30 (1er juillet – 31 août 2026)',
  },
];

export default function Plages() {
  return (
    <main className="flex-1 overflow-y-auto p-6 md:p-10 bg-[var(--color-page)]">
      <h1 className="text-center text-2xl font-bold tracking-wide uppercase mb-6 text-[var(--color-principal)]">
        Les Plages
      </h1>

      {/* Mobile : empilé | Desktop (md+) : 2 colonnes */}
      <div className="max-w-5xl mx-auto flex flex-col md:flex-row md:gap-10 md:items-start">
        {/* Description + infos Handiplages + sources */}
        <div className="w-full md:w-2/5 mb-6 md:mb-0 flex flex-col gap-4">
          <p className="text-sm leading-relaxed">
            <span className="font-semibold text-[var(--color-principal)]">Description : </span>
            <span className="text-gray-600">
              Les plages publiques de Nice s'étendent le long de la promenade des Anglais. Pendant l'été 2026, les postes de surveillance sont ouverts de 9 h à
              18 h 30 du 1er juillet au 31 août 2026, puis de 9 h à 18 h pour les postes maintenus
              en septembre.
            </span>
          </p>

          <div className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm text-sm text-gray-600 leading-relaxed">
            <p className="font-semibold text-[var(--color-principal)] flex items-center gap-2 mb-1.5">
              <i className="ti ti-accessible text-[var(--color-mediaschool)] text-lg" aria-hidden="true" />
              Deux Handiplages gratuites (été 2026)
            </p>
            <p>
              Les plages Carras et Centenaire disposent du label « 3 bouées » avec fauteuils
              amphibies, rampe d'accès, poste de secours à moins de 60 m, ombrage, douches,
              sanitaires et espace pour se changer accessibles, ainsi qu'un encadrement par des
              handiplagistes diplômés en sauvetage aquatique.
            </p>
          </div>

          <div className="text-xs text-gray-600 flex flex-col gap-1.5 pt-1">
            <p>
              Source :{' '}
              <a
                href="https://www.nice.fr/profiter-de-lete-a-nice/page/3/"
                target="_blank"
                rel="noreferrer"
                className="font-semibold text-[var(--color-principal)] hover:underline"
              >
                Ville de Nice
              </a>
            </p>
            <p>
              <a
                href="https://www.explorenicecotedazur.com/structure/plages-pour-tous-handiplages-ville-de-nice/"
                target="_blank"
                rel="noreferrer"
                className="font-semibold text-[var(--color-principal)] hover:underline"
              >
                Plages pour tous (Handiplages)
              </a>
            </p>
          </div>
        </div>

        {/* Cartes des plages */}
        <div className="w-full md:w-3/5">
          <p className="text-sm font-semibold text-[var(--color-principal)] mb-3">
            Plages surveillées — saison d'été 2026 :
          </p>

          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            {PLAGES.map(plage => (
              <article
                key={plage.nom}
                className="rounded-xl border border-gray-200 bg-white p-4 shadow-sm flex flex-col gap-2"
              >
                <div className="flex items-center justify-between gap-2">
                  <h2 className="text-base font-bold text-[var(--color-principal)] flex items-center gap-2">
                    <i className="ti ti-beach text-[var(--color-mediaschool)]" aria-hidden="true" />
                    {plage.nom}
                  </h2>
                  {plage.handiplage && (
                    <span className="badge badge-sm border-0 bg-[var(--color-mediaschool)]/15 text-[var(--color-mediaschool)] font-semibold">
                      Handiplage
                    </span>
                  )}
                </div>

                <p className="text-xs font-semibold text-[var(--color-mediaschool)] flex items-center gap-1.5">
                  <i className="ti ti-lifebuoy shrink-0" aria-hidden="true" />
                  <span>{plage.surveillance}</span>
                </p>

                <p className="text-xs text-gray-600 flex items-start gap-1.5">
                  <i className="ti ti-clock shrink-0 mt-0.5" aria-hidden="true" />
                  <span>{plage.horaires}</span>
                </p>

                {plage.handiplage && (
                  <div className="mt-1 border-t border-gray-100 pt-2 text-xs text-gray-600 flex flex-col gap-1">
                    <p className="flex items-start gap-1.5">
                      <i className="ti ti-map-pin shrink-0 mt-0.5 text-[var(--color-principal)]" aria-hidden="true" />
                      <span>{plage.handiplage.adresse}</span>
                    </p>
                    <p className="flex items-start gap-1.5">
                      <i className="ti ti-accessible shrink-0 mt-0.5 text-[var(--color-mediaschool)]" aria-hidden="true" />
                      <span>{plage.handiplage.ouverture}</span>
                    </p>
                  </div>
                )}
              </article>
            ))}
          </div>
        </div>
      </div>
    </main>
  );
}
