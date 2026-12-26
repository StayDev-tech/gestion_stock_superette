<?php // Formulaire commun à ajouter.php et modifier.php. Il utilise $produit, $erreur et $nouveau. ?>
<form class="carte fiche" method="post">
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
            <label for="code">Code</label>
            <input type="text" id="code" name="code" maxlength="10" autocomplete="off" required value="<?= e($produit['code']) ?>">
            <p class="aide">10 caractères maximum, sans espace.</p>
        </div>
        <div class="champ">
            <label for="unite">Vendu</label>
            <select id="unite" name="unite">
                <?php foreach (UNITES as $valeur => $unite) { ?>
                    <option value="<?= $valeur ?>" <?= $valeur === $produit['unite'] ? 'selected' : '' ?>><?= $unite['nom'] ?></option>
                <?php } ?>
            </select>
        </div>
    </div>
    <div class="deux-champs">
        <div class="champ">
            <label for="prix">Prix (DA)</label>
            <input type="text" id="prix" name="prix" inputmode="decimal" autocomplete="off" maxlength="12" required value="<?= e($produit['prix']) ?>">
            <p class="aide">Pour une unité, un kilo ou un mètre.</p>
        </div>
        <div class="champ">
            <label for="minimum">Minimum</label>
            <input type="text" id="minimum" name="minimum" inputmode="decimal" autocomplete="off" maxlength="12" required value="<?= e($produit['minimum']) ?>">
            <p class="aide">En dessous, le produit passe dans « À commander ».</p>
        </div>
    </div>
    <?php if ($nouveau) { ?>
        <div class="champ">
            <label for="quantite">Quantité de départ</label>
            <input type="text" id="quantite" name="quantite" inputmode="decimal" autocomplete="off" maxlength="12" required value="<?= e($produit['quantite']) ?>">
            <p class="aide">Ensuite, elle change seulement avec les entrées et les sorties.</p>
        </div>
    <?php } ?>
    <div class="boutons">
        <button class="bouton" type="submit"><?= $nouveau ? 'Ajouter le produit' : 'Enregistrer' ?></button>
        <a href="stock.php">Annuler</a>
    </div>
</form>
