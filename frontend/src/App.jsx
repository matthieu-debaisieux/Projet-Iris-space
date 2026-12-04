import { Outlet, Route, Routes } from 'react-router-dom';
import RequireDroit from '@/routes/RequireDroit.jsx';
import { NAV_LINKS } from '@/routes/navigation.js';
import Layout from '@/Layout.jsx';

import Login from '@/pages/Login.jsx';
import MotDePasseOublie from '@/pages/MotDePasseOublie.jsx';
import ReinitialiserMotDePasse from '@/pages/ReinitialiserMotDePasse.jsx';
import Accueil from '@/pages/Accueil.jsx';
import Actualites from '@/pages/Actualites.jsx';
import Messages from '@/pages/Messages.jsx';
import Profil from '@/pages/Profil.jsx';
import APropos from '@/pages/APropos.jsx';
import Contact from '@/pages/Contact.jsx';
import MentionsLegales from '@/pages/MentionsLegales.jsx';
import PolitiqueConfidentialite from '@/pages/PolitiqueConfidentialite.jsx';
import CGU from '@/pages/CGU.jsx';
import PageIntrouvable from '@/pages/PageIntrouvable.jsx';

import MediaschoolAccueil from '@/pages/mediaschool/Accueil.jsx';
import Plages from '@/pages/mediaschool/Plages.jsx';
import Events from '@/pages/mediaschool/Events.jsx';

// Une page = une URL pour tout le monde. Ce qui s'affiche dedans
// dépend des droits de l'utilisateur (`useAuth().can('droit')`).
export default function App() {
  return (
    <Routes>
      {/* Connexion et réinitialisation de mot de passe : pages seules, sans navbar ni footer */}
      <Route path="/" element={<Login />} />
      <Route path="/mot-de-passe-oublie" element={<MotDePasseOublie />} />
      <Route path="/reinitialiser-mot-de-passe" element={<ReinitialiserMotDePasse />} />

      <Route element={<Layout />}>
        {/* Public */}
        <Route path="/visiteur" element={<Actualites />} />
        <Route path="/visiteur/a-propos" element={<APropos />} />
        <Route path="/visiteur/contact" element={<Contact />} />
        <Route path="/mentions-legales" element={<MentionsLegales />} />
        <Route path="/politique-de-confidentialite" element={<PolitiqueConfidentialite />} />
        <Route path="/cgu" element={<CGU />} />

        {/* Connecté */}
        <Route element={<RequireDroit><Outlet /></RequireDroit>}>
          <Route path="/accueil" element={<Accueil />} />
          {NAV_LINKS.map(({ path, droit, Page }) => (
            <Route key={path} path={`/${path}`} element={<RequireDroit droit={droit}><Page /></RequireDroit>} />
          ))}
          <Route path="/messages" element={<RequireDroit droit="messagerie"><Messages /></RequireDroit>} />
          <Route path="/profil" element={<Profil />} />
        </Route>

        <Route path="*" element={<PageIntrouvable />} />
      </Route>

      {/* Mini-site MediaSchool (public) */}
      <Route path="/mediaschool" element={<Layout mediaschool />}>
        <Route index element={<MediaschoolAccueil />} />
        <Route path="plages" element={<Plages />} />
        <Route path="events" element={<Events />} />
      </Route>
    </Routes>
  );
}
