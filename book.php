<?php
require_once 'db.php';

$film_id = (int) ($_GET['film'] ?? 0);

$stmt = $pdo->prepare("SELECT tytul FROM filmy WHERE id = ?");
$stmt->execute([$film_id]);
$film = $stmt->fetch();

if (!$film) {
    header('Location: index.php');
    exit;
}

$zajete = [];
$q = $pdo->prepare("SELECT rzad, miejsce FROM rezerwacje WHERE film_id = ?");
$q->execute([$film_id]);
while ($row = $q->fetch()) {
    $zajete[$row['rzad']][$row['miejsce']] = true;
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="<?= SITE_CHARSET ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($film['tytul']) ?> – <?= SITE_TITLE ?></title>
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    <style>
        /* --- DODATKOWE STYLE DLA DRAG SELECT --- */
        .miejsce.selected {
            background: #ffb300 !important;  /* amber / złoty po zaznaczeniu */
            color: #111 !important;
            box-shadow: 0 0 8px rgba(255, 179, 0, 0.7);
        }

        .miejsce input:checked + span {
            background: #ffb300;
            color: #111;
        }

        .sala-container {
            user-select: none;           /* zapobiega zaznaczaniu tekstu podczas drag */
            -webkit-user-select: none;
        }

        .drag-select-active {
            cursor: crosshair !important;
        }
    </style>
</head>
<body>

<header>
    <h1><?= htmlspecialchars($film['tytul']) ?></h1>
    <p>Klikaj lub przeciągnij myszą, aby wybrać wiele miejsc</p>
</header>

<form action="reserve.php" method="post" id="rezerwacja-form">
    <input type="hidden" name="film_id" value="<?= $film_id ?>">
    <input type="hidden" name="tytul" value="<?= htmlspecialchars($film['tytul']) ?>">

    <div class="sala-container" id="sala">
        <div class="ekran">EKRAN</div>

        <?php for ($r = 1; $r <= ILE_RZEDOW; $r++): ?>
            <div class="rzad" data-row="<?= $r ?>">
                <div class="rzad-numer">Rząd <?= $r ?></div>
                <?php for ($m = 1; $m <= ILE_MIEJSC_W_RZEDZIE; $m++):
                    $klasa = isset($zajete[$r][$m]) ? 'zajete' : 'wolne';
                    ?>
                    <label class="miejsce <?= $klasa ?>"
                           data-col="<?= $m ?>"
                           data-seat="<?= $r ?>-<?= $m ?>">
                        <input type="checkbox"
                               name="miejsca[]"
                               value="<?= $r ?>-<?= $m ?>"
                            <?= $klasa === 'zajete' ? 'disabled' : '' ?>>
                        <span><?= $m ?></span>
                    </label>
                <?php endfor; ?>
            </div>
        <?php endfor; ?>
    </div>

    <div class="dane-klienta">
        <h2>Dane osoby rezerwującej</h2>
        <input type="text" name="imie_nazwisko" placeholder="Imię i nazwisko" required>
        <input type="email" name="email" placeholder="E-mail" required>
        <button type="submit">Zarezerwuj wybrane miejsca</button>
    </div>
</form>

<a href="index.php" class="back-link">← Powrót do wyboru filmu</a>

<script>
    const sala = document.getElementById('sala');
    let isDragging = false;
    let startSeat = null;

    function getSeatElement(value) {
        return sala.querySelector(`[data-seat="${value}"]`);
    }

    function toggleSeat(seatElement) {
        if (!seatElement || seatElement.classList.contains('zajete')) return;
        const checkbox = seatElement.querySelector('input[type="checkbox"]');
        if (checkbox) {
            checkbox.checked = !checkbox.checked;
            seatElement.classList.toggle('selected', checkbox.checked);
        }
    }

    // ------------------- obsługa kliknięcia -------------------
    sala.addEventListener('click', (e) => {
        const label = e.target.closest('.miejsce');
        if (!label || label.classList.contains('zajete')) return;
        toggleSeat(label);
    });

    // ------------------- obsługa przeciągania (drag select) -------------------
    sala.addEventListener('mousedown', (e) => {
        const label = e.target.closest('.miejsce');
        if (!label || label.classList.contains('zajete')) return;

        e.preventDefault();
        isDragging = true;
        startSeat = label.dataset.seat;
        toggleSeat(label);   // od razu zaznaczamy miejsce startowe
        sala.classList.add('drag-select-active');
    });

    sala.addEventListener('mousemove', (e) => {
        if (!isDragging) return;

        const label = e.target.closest('.miejsce');
        if (!label || label.classList.contains('zajete')) return;

        // zaznaczamy wszystkie miejsca między startSeat a obecnym (prosty prostokąt)
        const [startRow, startCol] = startSeat.split('-').map(Number);
        const [currRow, currCol]   = label.dataset.seat.split('-').map(Number);

        const minRow = Math.min(startRow, currRow);
        const maxRow = Math.max(startRow, currRow);
        const minCol = Math.min(startCol, currCol);
        const maxCol = Math.max(startCol, currCol);

        // odznaczamy wszystko najpierw (opcjonalnie – można usunąć jeśli chcesz additive tylko)
        document.querySelectorAll('.miejsce.selected:not(.zajete)').forEach(el => {
            const cb = el.querySelector('input');
            if (cb) cb.checked = false;
            el.classList.remove('selected');
        });

        // zaznaczamy prostokąt
        for (let r = minRow; r <= maxRow; r++) {
            for (let c = minCol; c <= maxCol; c++) {
                const seatVal = `${r}-${c}`;
                const el = getSeatElement(seatVal);
                if (el && !el.classList.contains('zajete')) {
                    const cb = el.querySelector('input');
                    if (cb) cb.checked = true;
                    el.classList.add('selected');
                }
            }
        }
    });

    document.addEventListener('mouseup', () => {
        if (isDragging) {
            isDragging = false;
            startSeat = null;
            sala.classList.remove('drag-select-active');
        }
    });

    // na wszelki wypadek – puszczamy mysz poza sala
    document.addEventListener('mouseleave', () => {
        if (isDragging) {
            isDragging = false;
            startSeat = null;
            sala.classList.remove('drag-select-active');
        }
    });
</script>

</body>
</html>