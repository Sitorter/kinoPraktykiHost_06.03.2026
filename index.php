<?php require_once 'db.php'; ?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="<?= SITE_CHARSET ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= SITE_TITLE ?> – Rezerwacja biletów</title>
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
</head>
<body>

<header>
    <h1><?= SITE_TITLE ?></h1>
    <p>Wybierz film i zarezerwuj miejsca</p>
</header>

<main class="filmy-grid">
    <?php
    $stmt = $pdo->query("SELECT id, tytul FROM filmy ORDER BY tytul");
    while ($film = $stmt->fetch()) {
        ?>
        <a href="book.php?film=<?= $film['id'] ?>" class="film-card">
            <h2><?= htmlspecialchars($film['tytul']) ?></h2>
            <div class="film-action">Wybierz miejsca →</div>
        </a>
    <?php } ?>
</main>

</body>
</html>