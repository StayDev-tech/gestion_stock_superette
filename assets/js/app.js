// Menu du petit écran : le bouton l'ouvre et le ferme
const boutonMenu = document.querySelector('.bouton-menu');
if (boutonMenu) {
    const menu = document.querySelector('.menu');
    boutonMenu.hidden = false;
    menu.toggleAttribute('data-ferme', true);
    boutonMenu.addEventListener('click', () => {
        const ferme = menu.toggleAttribute('data-ferme');
        boutonMenu.setAttribute('aria-expanded', String(!ferme));
    });
}

// Suppression : on demande confirmation avant d'envoyer le formulaire
const fenetre = document.querySelector('#confirmation');
if (fenetre) {
    let formulaire = null;
    document.querySelectorAll('.supprimer').forEach((element) => {
        element.addEventListener('submit', (evenement) => {
            evenement.preventDefault();
            formulaire = element;
            fenetre.querySelector('h2').textContent = `Supprimer ${element.dataset.nom} ?`;
            fenetre.querySelector('#detail').textContent = element.dataset.detail;
            fenetre.showModal();
        });
    });
    fenetre.querySelector('#annuler').addEventListener('click', () => fenetre.close());
    fenetre.querySelector('#confirmer').addEventListener('click', () => formulaire.submit());
}

// Entrée ou sortie : montre le stock après validation, pendant la saisie.
// C'est une aide à l'écran : le vrai contrôle est fait par le serveur.
const mouvement = document.querySelector('#mouvement');
if (mouvement) {
    const { code, quantite, motif } = mouvement.elements;
    const apercu = mouvement.querySelector('#apercu');
    const resultat = apercu.querySelector('strong');
    const symboleQuantite = mouvement.querySelector('#symbole');
    const bouton = mouvement.querySelector('button');

    const actualiser = () => {
        const sortie = mouvement.elements.sens.value === 'sortie';
        bouton.textContent = sortie ? 'Enregistrer la sortie' : 'Enregistrer l’entrée';

        // Seuls les motifs du mouvement choisi restent disponibles
        motif.querySelectorAll('optgroup').forEach((groupe) => {
            const utile = groupe.dataset.sens === mouvement.elements.sens.value;
            groupe.hidden = groupe.disabled = !utile;
            if (utile && !groupe.querySelector(':checked')) {
                groupe.querySelector('option').selected = true;
            }
        });

        const produit = code.selectedOptions[0].dataset;
        symboleQuantite.textContent = produit.symbole ? `(${produit.symbole})` : '';

        const saisie = Number(quantite.value.replace(/\s/g, '').replace(',', '.'));
        apercu.hidden = !(code.value && saisie > 0);
        if (apercu.hidden) {
            return;
        }
        const reste = Number(produit.quantite) + (sortie ? -saisie : saisie);
        const insuffisant = reste < -0.0001; // petite marge pour les arrondis
        apercu.classList.toggle('rupture', insuffisant);
        resultat.textContent = insuffisant
            ? 'Pas assez de stock'
            : `${Math.abs(reste).toLocaleString('fr-FR', { maximumFractionDigits: 3 })} ${produit.symbole}`.trim();
    };

    mouvement.addEventListener('input', actualiser);
    actualiser();
}
