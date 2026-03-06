<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$film_id        = (int) ($_POST['film_id'] ?? 0);
$tytul          = trim($_POST['tytul'] ?? '—');
$imie_nazwisko  = trim($_POST['imie_nazwisko'] ?? '');
$email          = trim($_POST['email'] ?? '');
$miejsca        = $_POST['miejsca'] ?? [];

if ($film_id < 1 || empty($imie_nazwisko) || empty($email) || empty($miejsca)) {
    die("Nieprawidłowe dane rezerwacji.");
}

try {
    $pdo->beginTransaction();

    foreach ($miejsca as $pozycja) {
        [$rzad, $miejsce] = explode('-', $pozycja);
        $rzad   = (int)$rzad;
        $miejsce = (int)$miejsce;

        $q = $pdo->prepare(
            "INSERT INTO rezerwacje 
             (film_id, rzad, miejsce, imie_nazwisko, email) 
             VALUES (?, ?, ?, ?, ?)"
        );
        $q->execute([$film_id, $rzad, $miejsce, $imie_nazwisko, $email]);
    }

    $pdo->commit();

    // przygotowanie danych do biletu
    $ile_miejsc = count($miejsca);
    $miejsca_lista = [];
    $zaznaczone = [];

    foreach ($miejsca as $pozycja) {
        [$r, $m] = explode('-', $pozycja);
        $r = (int)$r;
        $m = (int)$m;
        $miejsca_lista[] = "Rząd $r / Miejsce $m";
        $zaznaczone[$r][$m] = true;
    }

    $miejsca_tekst = implode(", ", $miejsca_lista);
    $kod_rezerwacji = strtoupper(substr(md5(time() . $email . $film_id), 0, 8));
    $czas = date('d.m.Y H:i:s');

    ?>
    <!DOCTYPE html>
    <html lang="pl">
    <head>
        <meta charset="<?= SITE_CHARSET ?>">
        <title>Bilet – <?= SITE_TITLE ?></title>
        <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    </head>
    <body>

    <div class="bilecik-container">
        <div class="bilecik">

            <div class="bilecik-header">
                <h1>BILET</h1>
                <div class="bilecik-data"><?= htmlspecialchars(SITE_TITLE) ?> • <?= $czas ?></div>
            </div>

            <div class="bilecik-info">
                <div><strong>Film:</strong> <?= htmlspecialchars($tytul) ?></div>
                <div><strong>Osoba:</strong> <?= htmlspecialchars($imie_nazwisko) ?></div>
                <div><strong>Miejsca:</strong> <?= htmlspecialchars($miejsca_tekst) ?></div>
                <div><strong>Kod rezerwacji:</strong> <span class="kod"><?= $kod_rezerwacji ?></span></div>
            </div>

            <div class="sala-miniatura">
                <div class="mini-ekran">EKRAN</div>
                <?php for ($r = 1; $r <= ILE_RZEDOW; $r++): ?>
                    <div class="mini-rzad">
                        <?php for ($m = 1; $m <= ILE_MIEJSC_W_RZEDZIE; $m++):
                            $klasa = isset($zaznaczone[$r][$m]) ? 'zaznaczony' : '';
                            ?>
                            <div class="mini-miejsce <?= $klasa ?>"></div>
                        <?php endfor; ?>
                    </div>
                <?php endfor; ?>
            </div>

            <div class="bilecik-footer">
                Zachowaj kod rezerwacji – pokaż przy wejściu.
            </div>

        </div>

        <div class="buttons no-print">
            <button onclick="window.print()" class="btn-print">Drukuj bilet</button>
            <a href="index.php" class="btn-back">Strona główna</a>
        </div>
    </div>

    </body>
    </html>
    <?php

} catch (PDOException $e) {
    $pdo->rollBack();
    $msg = ($e->getCode() == 23000)
        ? "Jedno lub więcej miejsc zostało już zarezerwowane."
        : "Błąd podczas zapisywania rezerwacji.";
    ?>
    <!DOCTYPE html>
    <html lang="pl">
    <head>
        <meta charset="<?= SITE_CHARSET ?>">
        <title>Błąd – <?= SITE_TITLE ?></title>
        <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    </head>
    <body>
    <div class="error-container">
        <h1>Błąd</h1>
        <p><?= htmlspecialchars($msg) ?></p>
        <a href="javascript:history.back()" class="btn">Wróć</a>
    </div>
    </body>
    </html>
    <?php
}