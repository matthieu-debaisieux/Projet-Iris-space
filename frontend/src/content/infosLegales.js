// ─────────────────────────────────────────────────────────────────────────────
// Informations légales partagées par les pages Mentions légales,
// Politique de confidentialité et CGU. Remplacer chaque `null` par la vraie
// valeur : tant qu'un champ vaut `null`, les pages affichent « À compléter ».
// ─────────────────────────────────────────────────────────────────────────────
export const INFOS = {
  site: 'Iris Space',
  // Site réalisé dans le cadre d'un projet de classe : l'éditeur est le campus IRIS Nice, sans
  // société propre (pas de RCS, SIRET ni TVA à afficher). Source : https://ecoleiris.fr/campus/nice
  editeur: {
    raisonSociale: 'École IRIS, campus de Nice (groupe MediaSchool)',
    adresse: '33 avenue Notre-Dame, 06000 Nice',
    telephone: '04 93 91 42 96',
    email: 'nice@mediaschool.eu',
    site: 'https://ecoleiris.fr/campus/nice',
  },
  directeurPublication: 'Franck Kerfourn, directeur du campus IRIS Nice',
  realisation: 'Les étudiants en BTS SIO du campus IRIS Nice, dans le cadre du projet de classe Iris Space',
  hebergeur: {
    nom: null,
    adresse: null,
    telephone: null,
    site: null,
    localisation: null,       // pays où sont stockées les données, ex : France
  },
  // Service RGPD du groupe MediaSchool (https://ecoleiris.fr/mentions-legales)
  contactDonnees: 'rgpd.ecoles@mediaschool.eu',
  // Adresse du règlement intérieur : lien externe, ou PDF déposé dans
  // frontend/public/ (ex : '/reglement-interieur.pdf' pour public/reglement-interieur.pdf)
  reglementInterieur: 'https://mediaschool.me/reglement/',
  conservation: {
    compte: null,             // ex : durée de la scolarité + 1 an
    scolarite: null,          // notes, absences, emploi du temps
    messages: null,
    justificatifs: null,      // justificatifs d'absence
    contact: null,            // demandes envoyées via le formulaire de contact
    connexions: '12 mois, puis suppression automatique', // journal des connexions (SEC-04)
  },
};

// Date de dernière mise à jour de chaque page
export const MISES_A_JOUR = {
  mentions: '4 décembre 2026',
  confidentialite: '4 décembre 2026',
  cgu: '13 novembre 2026',
};
