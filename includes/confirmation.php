<?php // Fenêtre de confirmation, remplie par app.js avant chaque suppression ?>
<dialog id="confirmation" aria-labelledby="question">
    <h2 id="question">Supprimer ?</h2>
    <p id="detail"></p>
    <div class="boutons">
        <button class="bouton bouton-simple" type="button" id="annuler">Non, revenir</button>
        <button class="bouton bouton-rouge" type="button" id="confirmer">Supprimer</button>
    </div>
</dialog>
