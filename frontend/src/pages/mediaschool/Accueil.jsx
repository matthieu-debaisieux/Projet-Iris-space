import { Link } from 'react-router-dom';
import '@tabler/icons-webfont/dist/tabler-icons.min.css';

const CATEGORIES = [
  { to: '/mediaschool/plages', label: 'Les plages', icon: 'beach' },
  { to: '/mediaschool/events', label: 'Events', icon: 'calendar-event' },
  { href: 'https://ecoleiris.fr/campus/nice', label: 'Portes ouvertes', icon: 'school' },
];

const tileClass =
  'w-full aspect-square rounded-lg border border-gray-200 bg-white text-[var(--color-mediaschool)] flex items-center justify-center shadow-sm group-hover:bg-[var(--color-mediaschool)] group-hover:text-white group-hover:border-[var(--color-mediaschool)] group-hover:shadow-md transition-all duration-200';

export default function Accueil() {
  return (
    <main className="flex-1 overflow-y-auto p-6 md:p-10 bg-[var(--color-page)]">
      <h1 className="text-center text-2xl font-bold tracking-wide uppercase mb-4 text-[var(--color-principal)]">
        Les Bons Plans de MediaSchool
      </h1>

      {/* Edito */}
      <p className="text-sm text-center max-w-2xl mx-auto mb-2 leading-relaxed">
        <span className="font-semibold text-[var(--color-principal)]">Edito : </span>
        <span className="text-gray-600">
          Retrouvez ici les bons plans des étudiants du campus de Nice. Profitez des plages de
          Nice, ne manquez pas les grands événements de la ville et notez les prochaines portes
          ouvertes de l'école.
        </span>
      </p>

      {/* Grille des catégories */}
      <div className="grid grid-cols-3 gap-4 md:gap-6 max-w-2xl mx-auto mt-8">
        {CATEGORIES.map(cat => {
          const contenu = (
            <>
              <div className={tileClass}>
                <i className={`ti ti-${cat.icon} text-5xl md:text-6xl`} aria-hidden="true" />
              </div>
              <span className="text-sm text-gray-700 font-medium text-center">{cat.label}</span>
            </>
          );

          return cat.href ? (
            <a
              key={cat.label}
              href={cat.href}
              target="_blank"
              rel="noreferrer"
              className="flex flex-col items-center gap-2 group cursor-pointer"
            >
              {contenu}
            </a>
          ) : (
            <Link
              key={cat.label}
              to={cat.to}
              className="flex flex-col items-center gap-2 group cursor-pointer"
            >
              {contenu}
            </Link>
          );
        })}
      </div>
    </main>
  );
}
