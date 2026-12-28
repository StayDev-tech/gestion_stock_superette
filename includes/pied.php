</main>
<?php if (!isset($_SESSION['login']) || estClient()) { ?>
    <footer class="pied">
        <span><?= NOM_SITE ?>, supérette, quartier Essos à Yaoundé</span>
        <a href="credits.php">Crédits des photos</a>
        <?php if (!isset($_SESSION['login'])) { ?>
            <a href="connexion.php">Espace de l’équipe</a>
        <?php } ?>
    </footer>
<?php } ?>
</body>
</html>
