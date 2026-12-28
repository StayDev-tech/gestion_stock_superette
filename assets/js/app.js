// « Voir mon mot de passe » : évite les fautes de frappe qu'on ne voit pas
document.querySelectorAll('.voir').forEach((etiquette) => {
    const case_ = etiquette.querySelector('input');
    const champ = document.getElementById(case_.dataset.champ);
    etiquette.hidden = false;
    case_.addEventListener('change', () => {
        champ.type = case_.checked ? 'text' : 'password';
    });
});

// Suppression ou annulation : on demande confirmation avant d'envoyer le formulaire
const fenetre = document.querySelector('#confirmation');
if (fenetre) {
    let formulaire = null;
    document.querySelectorAll('.supprimer').forEach((element) => {
        element.addEventListener('submit', (evenement) => {
            evenement.preventDefault();
            formulaire = element;
            fenetre.querySelector('h2').textContent = element.dataset.question || `Supprimer ${element.dataset.nom} ?`;
            fenetre.querySelector('#confirmer').textContent = element.dataset.bouton || 'Supprimer';
            fenetre.querySelector('#detail').textContent = element.dataset.detail;
            fenetre.showModal();
        });
    });
    fenetre.querySelector('#annuler').addEventListener('click', () => fenetre.close());
    fenetre.querySelector('#confirmer').addEventListener('click', () => formulaire.submit());
}

// Page d'un produit : boutons + et −, et ce qu'il en restera si c'est vendu.
// C'est une aide à l'écran : le vrai contrôle est fait par le serveur.
const noter = document.querySelector('.noter');
if (noter) {
    const champ = noter.querySelector('#quantite');
    const apercu = noter.querySelector('.apercu');
    const enRayon = Number(noter.dataset.quantite);
    const lire = () => Number(champ.value.replace(/\s/g, '').replace(',', '.'));
    const ecrire = (nombre) => nombre.toLocaleString('fr-FR', { maximumFractionDigits: 3 });

    const actualiser = () => {
        const saisie = lire();
        apercu.hidden = !(saisie > 0);
        const reste = enRayon - saisie;
        const insuffisant = reste < -0.0001; // petite marge pour les arrondis
        apercu.classList.toggle('rupture', insuffisant);
        apercu.querySelector('span').textContent = insuffisant ? 'Pas assez en rayon pour en vendre autant' : 'Il en restera, si c’est vendu';
        apercu.querySelector('strong').textContent = insuffisant ? '' : ecrire(Math.abs(reste));
    };

    noter.querySelectorAll('[data-pas]').forEach((bouton) => {
        bouton.hidden = false;
        bouton.addEventListener('click', () => {
            champ.value = ecrire(Math.max(1, (lire() || 0) + Number(bouton.dataset.pas)));
            actualiser();
        });
    });
    champ.addEventListener('input', actualiser);
    actualiser();
}
