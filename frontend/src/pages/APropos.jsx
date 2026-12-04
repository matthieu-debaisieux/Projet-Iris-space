import '@tabler/icons-webfont/dist/tabler-icons.min.css';
import logoIrisSpace from '@/assets/img/Logo_IRIS_SPACE.svg';

const REPERES = [
  { icon: 'map-pin', label: 'Campus de Nice' },
  { icon: 'school', label: '6 formations, du BTS au Mastère' },
  { icon: 'briefcase', label: 'Alternance dès la 1re année' },
  { icon: 'building', label: '8 campus IRIS en France' },
];

const FORMATIONS = [
  'BTS SIO option SISR',
  'BTS SIO option SLAM',
  'Bachelor Développement web',
  "Bachelor Administrateur d'infrastructures sécurisées",
  'Mastère Expert IT, cybersécurité réseau et système',
  'Mastère Expert IT, développement et base de données',
];

export default function APropos() {
  return (
    <main className="flex-1 overflow-y-auto bg-[#F7F8FB] p-6 md:p-10">
      <div className="mx-auto w-full max-w-5xl">
        <article className="card lg:card-side bg-base-100 border border-base-300 shadow-xl overflow-hidden">
          {/* Panneau présentation aux couleurs de l'école */}
          <div className="lg:w-2/5 bg-[#001257] text-white p-8 flex flex-col justify-between gap-8">
            <div className="flex flex-col items-start gap-4">
              <img src={logoIrisSpace} alt="Iris Space" className="w-44 h-auto" />
              <p className="text-sm text-white/80 leading-relaxed">
                33 avenue Notre-Dame, 06000 Nice
              </p>
            </div>

            <ul className="flex flex-col gap-3">
              {REPERES.map(item => (
                <li key={item.label} className="flex items-center gap-3 text-sm font-medium">
                  <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white/10 text-[#F8B005]">
                    <i className={`ti ti-${item.icon} text-lg`} aria-hidden="true" />
                  </span>
                  <span>{item.label}</span>
                </li>
              ))}
            </ul>
          </div>

          {/* Texte */}
          <div className="card-body gap-4 p-8 lg:p-12">
            <span className="badge badge-soft border-0 bg-[#07A6A6]/15 font-bold uppercase tracking-widest text-[#07A6A6]">
              Qui sommes-nous ?
            </span>
            <h1 className="card-title text-3xl md:text-4xl font-bold text-[#001257]">À propos</h1>
            <span className="h-1 w-16 rounded-full bg-[#F8B005]" aria-hidden="true" />

            <p className="text-base leading-relaxed text-[#1A1D2E]">
              IRIS est une école d'informatique du groupe MediaSchool, lancé en 2002 pour aligner les
              formations avec les réalités des métiers grâce à un modèle professionnalisant et à
              l'intervention de professionnels. Implantée sur 8 campus en France (Angoulême,
              Montpellier, Nice, Paris, Reims, Rouen, Strasbourg, Toulouse), l'école vous accueille à
              Nice au 33 avenue Notre-Dame, dans un campus moderne et central, véritable lieu de vie
              et d'échange ouvert sur le monde professionnel local.
            </p>

            <div>
              <h2 className="text-base font-bold text-[#001257] mb-2">Les formations à Nice</h2>
              <ul className="grid grid-cols-1 sm:grid-cols-2 gap-2 text-sm text-[#1A1D2E]">
                {FORMATIONS.map(formation => (
                  <li key={formation} className="flex items-start gap-2">
                    <i className="ti ti-check text-[#07A6A6] mt-0.5 shrink-0" aria-hidden="true" />
                    <span>{formation}</span>
                  </li>
                ))}
              </ul>
            </div>

            <p className="text-base leading-relaxed text-base-content/80">
              Vous pouvez suivre votre parcours en alternance de la 1re année au Mastère, avec des
              frais de formation pris en charge par l'entreprise (par exemple sur un rythme de 3 jours
              en entreprise et 2 jours en formation). Le campus propose également des opportunités de
              stages, d'alternance et de mise en réseau avec des entreprises.
            </p>

            <p className="text-base leading-relaxed text-base-content/80">
              Iris Space est l'espace numérique du campus : vous y retrouvez l'emploi du temps, les
              devoirs, les notes, les absences, les documents, la messagerie et les actualités. Il a
              été réalisé par les étudiants en BTS SIO du campus IRIS Nice dans le cadre d'un projet
              de classe.
            </p>

            <div className="card-actions pt-2 flex flex-wrap gap-3">
              <a
                href="https://ecoleiris.fr/campus/nice"
                target="_blank"
                rel="noreferrer"
                className="btn bg-[#001257] text-white border-0 hover:bg-[#001257]/90"
              >
                Découvrir le campus
                <i className="ti ti-external-link" aria-hidden="true" />
              </a>
              <a
                href="https://ecoleiris.fr/modalites-admission"
                target="_blank"
                rel="noreferrer"
                className="btn btn-outline border-2 border-[#001257] text-[#001257] hover:bg-[#001257] hover:text-white"
              >
                Candidater
                <i className="ti ti-external-link" aria-hidden="true" />
              </a>
            </div>
          </div>
        </article>
      </div>
    </main>
  );
}
