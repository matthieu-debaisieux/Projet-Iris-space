import '@tabler/icons-webfont/dist/tabler-icons.min.css';

const EVENEMENTS = [
  {
    mois: 'Janvier 2027',
    titre: 'Soirée Portes Ouvertes IRIS Nice',
    date: 'Mercredi 20 janvier 2027',
    lieu: 'Campus IRIS Nice — 33 avenue Notre-Dame, 06000 Nice',
    description:
      "Participez à la soirée Portes Ouvertes et à la conférence de présentation de l'école sur le campus de Nice.",
    href: 'https://ecoleiris.fr/news/evenements/jpo-nice-200127',
  },
  {
    mois: 'Janvier 2027',
    titre: 'Journée Portes Ouvertes IRIS Nice',
    date: 'Samedi 23 janvier 2027',
    lieu: 'Campus IRIS Nice — 33 avenue Notre-Dame, 06000 Nice',
    description:
      'Découvrez le campus de Nice, les formations du BTS au Mastère et les modalités en alternance.',
    href: 'https://ecoleiris.fr/news/evenements/jpo-nice-230127',
  },
  {
    mois: 'Février 2027',
    titre: 'Carnaval de Nice',
    date: 'Du mardi 9 au dimanche 28 février 2027',
    description: "Le Carnaval de Nice vous propose le programme « Vive l'amour ! ».",
    tempsForts: [
      'Bal du Veglione : vendredi 12 février 2027 à 19 h (Opéra)',
      'Course des garçons de café : dimanche 14 février 2027',
      'Bataille de fleurs : mercredi 17 février 2027 à 14 h 30 (place Masséna)',
    ],
    href: 'https://www.nice.fr/le-carnaval-de-nice/',
  },
  {
    mois: 'Juillet',
    titre: 'Nice Jazz Fest',
    date: 'Chaque été en juillet',
    lieu: 'Nice',
    description: 'Le rendez-vous estival de la ville de Nice, chaque été en juillet.',
    href: 'https://www.nice.fr/nice-jazz-fest/',
  },
  {
    mois: 'Juillet – Août',
    titre: 'Nice Classic Live',
    date: 'Chaque été, fin juillet et août',
    lieu: 'Nice',
    description: 'Un rendez-vous estival organisé chaque été, fin juillet et août, à Nice.',
    href: 'https://www.nice.fr/nice-classic-live/',
  },
];

export default function Events() {
  return (
    <main className="flex-1 overflow-y-auto p-6 md:p-10 bg-[var(--color-page)]">
      <h1 className="text-center text-2xl font-bold tracking-wide uppercase mb-8 text-[var(--color-mediaschool)]">
        Les Events
      </h1>

      <div className="max-w-3xl mx-auto flex flex-col gap-4">
        {EVENEMENTS.map(ev => (
          <article
            key={ev.titre}
            className="rounded-xl border border-gray-200 bg-white p-5 md:p-6 shadow-sm flex flex-col gap-3"
          >
            <div className="flex flex-wrap items-center justify-between gap-2">
              <span className="badge border-0 bg-[var(--color-mediaschool)]/15 text-[var(--color-mediaschool)] font-semibold">
                {ev.mois}
              </span>
              <span className="text-xs font-medium text-gray-500 flex items-center gap-1.5">
                <i className="ti ti-calendar-event" aria-hidden="true" />
                {ev.date}
              </span>
            </div>

            <h2 className="text-lg font-bold text-[var(--color-mediaschool)]">{ev.titre}</h2>

            {ev.lieu && (
              <p className="text-xs text-gray-600 flex items-start gap-1.5">
                <i className="ti ti-map-pin shrink-0 mt-0.5 text-[var(--color-mediaschool)]" aria-hidden="true" />
                <span>{ev.lieu}</span>
              </p>
            )}

            <p className="text-sm text-gray-600 leading-relaxed">{ev.description}</p>

            {ev.tempsForts && (
              <ul className="flex flex-col gap-1 text-xs text-gray-600 pl-1">
                {ev.tempsForts.map(tf => (
                  <li key={tf} className="flex items-start gap-2">
                    <i className="ti ti-point-filled text-[var(--color-mediaschool)] mt-0.5 shrink-0" aria-hidden="true" />
                    <span>{tf}</span>
                  </li>
                ))}
              </ul>
            )}

            <div className="pt-1">
              <a
                href={ev.href}
                target="_blank"
                rel="noreferrer"
                className="inline-flex items-center gap-1.5 text-sm font-semibold text-[var(--color-mediaschool)] hover:underline"
              >
                En savoir plus
                <i className="ti ti-external-link text-sm" aria-hidden="true" />
              </a>
            </div>
          </article>
        ))}
      </div>
    </main>
  );
}
