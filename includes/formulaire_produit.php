<?php // Formulaire commun à ajouter.php et modifier.php. Il utilise $produit, $erreur et $nouveau. ?>
<form class="fiche" method="post" enctype="multipart/form-data">
    <?= champJeton() ?>
    <?php if ($erreur) { ?>
        <p class="message message-erreur" role="alert"><?= e($erreur) ?></p>
    <?php } ?>
    <div class="champ">
        <label for="designation">Nom</label>
        <input type="text" id="designation" name="designation" maxlength="50" required value="<?= e($produit['designation']) ?>">
    </div>
    <div class="deux-champs">
        <div class="champ">
            <label for="rayon">Rayon</label>
            <select id="rayon" name="rayon">
                <?php foreach (RAYONS as $valeur => $nom) { ?>
                    <option value="<?= $valeur ?>" <?= $valeur === $produit['rayon'] ? 'selected' : '' ?>><?= $nom ?></option>
                <?php } ?>
            </select>
        </div>
        <div class="champ">
            <label for="code">Code</label>
            <input type="text" id="code" name="code" maxlength="10" autocomplete="off" required value="<?= e($produit['code']) ?>">
            <p class="aide">10 caractères maximum, sans espace.</p>
        </div>
    </div>
    <div class="deux-champs">
        <div class="champ">
            <label for="prix">Prix en francs</label>
            <input type="text" id="prix" name="prix" inputmode="numeric" autocomplete="off" maxlength="9" required value="<?= e($produit['prix']) ?>">
        </div>
        <div class="champ">
            <label for="unite">Pour</label>
            <select id="unite" name="unite">
                <?php foreach (UNITES as $valeur => $unite) { ?>
                    <option value="<?= $valeur ?>" <?= $valeur === $produit['unite'] ? 'selected' : '' ?>><?= $unite['le'] ?></option>
                <?php } ?>
            </select>
        </div>
    </div>
    <div class="deux-champs">
        <div class="champ">
            <label for="minimum">Minimum</label>
            <input type="text" id="minimum" name="minimum" inputmode="decimal" autocomplete="off" maxlength="12" required value="<?= e($produit['minimum']) ?>">
            <p class="aide">En dessous, le produit passe dans « À commander ».</p>
        </div>
        <?php if ($nouveau) { ?>
        <div class="champ">
            <label for="quantite">Quantité de départ</label>
            <input type="text" id="quantite" name="quantite" inputmode="decimal" autocomplete="off" maxlength="12" required value="<?= e($produit['quantite']) ?>">
            <p class="aide">Ensuite, elle change seulement avec ce qui est vendu ou reçu.</p>
        </div>
        <?php } ?>
    </div>
    <div class="champ">
        <label for="photo"><?= $nouveau ? 'Photo' : 'Changer la photo' ?></label>
        <input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
        <p class="aide">Facultatif. JPG, PNG ou WebP, 2 Mo maximum.</p>
    </div>
    <div class="boutons">
        <button class="bouton" type="submit"><?= $nouveau ? 'Ajouter le produit' : 'Enregistrer' ?></button>
        <a href="stock.php">Annuler</a>
    </div>
</form>
