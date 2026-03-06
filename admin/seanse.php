<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

$message = '';

// Dodawanie nowego seansu + ewentualnie nowego filmu
if (isset($_POST['add_seans'])) {
    $tytul        = trim($_POST['tytul'] ?? '');
    $data_godzina = $_POST['data_godzina'] ?? '';
    $sala         = trim($_POST['sala'] ?? 'Sala 1');
    $cena_n       = (float)($_POST['cena_normalny'] ?? 32.00);
    $cena_u       = (float)($_POST['cena_ulgowy'] ?? 24.00);

    if (empty($tytul) || empty($data_godzina)) {
        $message = "Tytuł filmu i data/godzina są wymagane.";
    } else {
        try {
            $pdo->beginTransaction();

            // 1. Sprawdź czy film już istnieje
            $stmt = $pdo->prepare("SELECT id FROM filmy WHERE tytul = ? LIMIT 1");
            $stmt->execute([$tytul]);
            $film = $stmt->fetch();

            if ($film) {
                $film_id = $film['id'];
            } else {
                // 2. Dodaj nowy film
                $stmt = $pdo->prepare("INSERT INTO filmy (tytul) VALUES (?)");
                $stmt->execute([$tytul]);
                $film_id = $pdo->lastInsertId();
            }

            // 3. Dodaj seans
            $stmt = $pdo->prepare("
                INSERT INTO seanse 
                (film_id, data_godzina, sala, cena_normalny, cena_ulgowy)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([$film_id, $data_godzina, $sala, $cena_n, $cena_u]);

            $pdo->commit();
            $message = "Seans dodany pomyślnie (film: $tytul)";
        } catch (Exception $e) {
            $pdo->rollBack();
            $message = "Błąd: " . $e->getMessage();
        }
    }
}

// Usuwanie seansu
if (isset($_GET['delete_seans'])) {
    $id = (int)$_GET['delete_seans'];
    $pdo->prepare("DELETE FROM seanse WHERE id = ?")->execute([$id]);
    header("Location: seanse.php");
    exit;
}

// Lista wszystkich seansów
$seanse = $pdo->query("
    SELECT s.*, f.tytul 
    FROM seanse s 
    JOIN filmy f ON s.film_id = f.id 
    ORDER BY s.data_godzina DESC
")->fetchAll();

// Lista wszystkich filmów (tylko do podpowiedzi / informacyjna)
$filmy = $pdo->query("SELECT tytul FROM filmy ORDER BY tytul")->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel admina – Seanse</title>
    <link rel="stylesheet" href="../style.css?v=<?= time() ?>">
    <style>
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.2rem;
        }
        .form-grid > div { grid-column: span 2; }
        .form-grid > div.half { grid-column: span 1; }
        .message {
            padding: 1rem;
            margin: 1rem 0;
            border-radius: 6px;
            text-align: center;
        }
        .success { background: #dcfce7; color: #166534; }
        .error   { background: #fee2e2; color: #991b1b; }
        .existing-films {
            font-size: 0.9rem;
            color: #64748b;
            margin-top: 0.5rem;
        }
        @media (max-width: 800px) {
            .form-grid { grid-template-columns: 1fr; }
            .form-grid > div.half { grid-column: span 2; }
        }
    </style>
</head>
<body>

<header>
    <h1>Zarządzanie seansami</h1>
</header>

<div style="max-width:1100px; margin:0 auto; padding:0 1rem 3rem;">

    <a href="index.php" style="display:inline-block; margin:1.5rem 0; color:#1d4ed8; font-weight:500;">← Powrót do listy rezerwacji</a>

    <?php if ($message): ?>
        <div class="message <?= strpos($message, 'Błąd') === false ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <h2>Dodaj nowy seans (możesz wpisać nowy film)</h2>

    <form method="post" class="dane-klienta" style="margin-bottom:3rem;">
        <div class="form-grid">

            <div>
                <label>Tytuł filmu <small>(nowy lub istniejący)</small></label>
                <input type="text" name="tytul" required
                       placeholder="Np. Diuna: Część Trzecia"
                       list="filmy-list" autocomplete="off">
                <datalist id="filmy-list">
                    <?php foreach ($filmy as $tytul): ?>
                    <option value="<?= htmlspecialchars($tytul) ?>">
                        <?php endforeach; ?>
                </datalist>
                <div class="existing-films">
                    Istniejące filmy (podpowiedzi): <?= implode(', ', array_map('htmlspecialchars', $filmy)) ?>
                </div>
            </div>

            <div class="half">
                <label>Data i godzina</label>
                <input type="datetime-local" name="data_godzina" required>
            </div>

            <div class="half">
                <label>Sala</label>
                <input type="text" name="sala" value="Sala 1" required>
            </div>

            <div class="half">
                <label>Cena normalny (zł)</label>
                <input type="number" step="0.01" name="cena_normalny" value="32.00" required>
            </div>

            <div class="half">
                <label>Cena ulgowy (zł)</label>
                <input type="number" step="0.01" name="cena_ulgowy" value="24.00" required>
            </div>

        </div>

        <button type="submit" name="add_seans" style="margin-top:1.8rem; width:100%;">
            Dodaj seans
        </button>
    </form>

    <h2>Aktualne seanse (<?= count($seanse) ?>)</h2>

    <?php if (empty($seanse)): ?>
        <p style="color:#64748b;">Brak zaplanowanych seansów.</p>
    <?php else: ?>
        <table style="width:100%; border-collapse:collapse; margin-top:1rem;">
            <thead>
            <tr style="background:#eff6ff;">
                <th style="padding:12px; text-align:left;">Film</th>
                <th style="padding:12px; text-align:left;">Data i godzina</th>
                <th style="padding:12px; text-align:left;">Sala</th>
                <th style="padding:12px; text-align:left;">Ceny</th>
                <th style="padding:12px; text-align:center;">Akcje</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($seanse as $s): ?>
                <tr style="border-bottom:1px solid #e2e8f0;">
                    <td style="padding:12px;"><?= htmlspecialchars($s['tytul']) ?></td>
                    <td style="padding:12px;"><?= date('d.m.Y H:i', strtotime($s['data_godzina'])) ?></td>
                    <td style="padding:12px;"><?= htmlspecialchars($s['sala']) ?></td>
                    <td style="padding:12px;">
                        <?= number_format($s['cena_normalny'], 2) ?> /
                        <?= number_format($s['cena_ulgowy'], 2) ?>
                    </td>
                    <td style="padding:12px; text-align:center;">
                        <a href="?delete_seans=<?= $s['id'] ?>"
                           onclick="return confirm('Na pewno usunąć seans?\nPowiązane rezerwacje też znikną.')"
                           style="color:#dc2626; text-decoration:none;">
                            Usuń
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

</div>

</body>
</html>