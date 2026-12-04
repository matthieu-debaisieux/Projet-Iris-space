import { Link } from 'react-router-dom';
import { useAuth } from '@/context/AuthContext.jsx';

// Page 404 : affichée dans le Layout pour toute route inconnue.
export default function PageIntrouvable() {
  const { user } = useAuth();

  return (
    <main className="flex-1 overflow-y-auto bg-[#F7F8FB] p-6 md:p-10 flex items-center justify-center">
      <div className="bg-white rounded-2xl border border-[#E1E5EE] p-8 sm:p-10 max-w-md w-full text-center shadow-[0_1px_2px_rgba(0,18,87,0.04)]">
        <span className="inline-block rounded-full bg-[#EEF1F7] px-3 py-1 text-xs font-bold tracking-widest text-[#001257]">
          404
        </span>
        <h1 className="mt-4 text-2xl sm:text-3xl font-bold text-[#001257]">Page introuvable</h1>
        <p className="mt-2 text-sm text-[#6B7185]">
          La page que vous demandez n&apos;existe pas ou a été déplacée.
        </p>
        <Link
          to={user ? '/accueil' : '/'}
          className="mt-6 inline-flex items-center justify-center rounded-lg bg-[#EC6F6F] px-5 py-2.5 text-sm font-bold text-[#001257] hover:opacity-90 transition"
        >
          {user ? "Retour à l'accueil" : 'Retour à la connexion'}
        </Link>
      </div>
    </main>
  );
}
