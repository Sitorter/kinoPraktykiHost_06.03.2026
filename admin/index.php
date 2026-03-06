<?php
session_start();
require_once '../db.php';

if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// --------------------------------------------------
// USUWANIE WSZYSTKICH REZERWACJI
// --------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_all_reservations') {
    try {
        $pdo->exec("DELETE FROM rezerwacje");
        $success_message = "Wszystkie rezerwacje zostały usunięte.";
    } catch (Exception $e) {
        $error_message = "Błąd podczas usuwania rezerwacji: " . $e->getMessage();
    }

    // przekierowanie z komunikatem
    header("Location: index.php?msg=" . urlencode($success_message ?? $error_message));
    exit;
}

// --------------------------------------------------
// POBIERANIE REZERWACJI
// --------------------------------------------------
$stmt = $pdo->query("
    SELECT 
        r.id, r.imie_nazwisko, r.email, r.rzad, r.miejsce,
        r.data_rezerwacji, r.seans_id,
        f.tytul, s.data_godzina, s.sala
    FROM rezerwacje r
    LEFT JOIN seanse s ON r.seans_id = s.id
    LEFT JOIN filmy f ON s.film_id = f.id OR r.film_id = f.id
    ORDER BY r.data_rezerwacji DESC
");
$rezerwacje = $stmt->fetchAll();

// komunikat po przekierowaniu
$msg = $_GET['msg'] ?? '';
?>
    <!DOCTYPE html>
    <html lang="pl">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Panel admina – Rezerwacje</title>
        <link rel="stylesheet" href="../style.css?v=<?= time() ?>">
        <style>
            table { width:100%; border-collapse:collapse; margin-top:1.5rem; }
            th, td { padding:12px; text-align:left; border-bottom:1px solid #e2e8f0; }
            th { background:#eff6ff; color:#1d4ed8; }
            tr:hover { background:#f1f5f9; }
            .actions a { color:#dc2626; text-decoration:none; font-weight:500; }
            .actions a:hover { text-decoration:underline; }
            .top-bar {
                display:flex;
                justify-content:space-between;
                align-items:center;
                margin-bottom:2rem;
                flex-wrap:wrap;
                gap:1rem;
            }
            .danger-btn {
                background:#dc2626;
                color:white;
                border:none;
                padding:0.7rem 1.5rem;
                border-radius:6px;
                cursor:pointer;
                font-weight:500;
            }
            .danger-btn:hover {
                background:#b91c1c;
            }
            .message {
                padding:1rem;
                margin:1rem 0 2rem;
                border-radius:6px;
                text-align:center;
            }
            .success { background:#dcfce7; color:#166534; }
            .error   { background:#fee2e2; color:#991b1b; }
        </style>
    </head>
    <body>

    <header>
        <h1>Panel administracyjny</h1>
        <p>Zarządzanie rezerwacjami i seansami</p>
    </header>

    <div style="max-width:1200px; margin:0 auto; padding:0 1rem;">

        <div class="top-bar">
            <div>
                <a href="seanse.php" style="
                background:#1d4ed8;
                color:white;
                padding:0.7rem 1.4rem;
                border-radius:6px;
                text-decoration:none;
                font-weight:500;
            ">
                    Zarządzaj seansami →
                </a>
            </div>
            <div style="display:flex; align-items:center; gap:1.5rem;">
                <form method="post" onsubmit="return confirm('Czy NA PEWNO chcesz USUNĄĆ WSZYSTKIE rezerwacje?\n\nTa operacja jest nieodwracalna i nie da się jej cofnąć!');">
                    <input type="hidden" name="action" value="delete_all_reservations">
                    <button type="submit" class="danger-btn">
                        Usuń wszystkie rezerwacje
                    </button>
                </form>

                <a href="logout.php" style="color:#dc2626; font-weight:500; text-decoration:none;">
                    Wyloguj się
                </a>
            </div>
        </div>

        <?php if ($msg): ?>
            <div class="message <?= strpos($msg, 'usunięte') !== false ? 'success' : 'error' ?>">
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <h2>Aktualne rezerwacje (<?= count($rezerwacje) ?>)</h2>

        <?php if (empty($rezerwacje)): ?>
            <p style="text-align:center; color:#64748b; padding:2rem 0;">
                Brak rezerwacji w systemie.
            </p>
        <?php else: ?>
            <table>
                <thead>
                <tr>
                    <th>ID</th>
                    <th>Klient</th>
                    <th>Email</th>
                    <th>Miejsce</th>
                    <th>Film / Seans</th>
                    <th>Data rezerwacji</th>
                    <th>Akcje</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rezerwacje as $r): ?>
                    <tr>
                        <td><?= $r['id'] ?></td>
                        <td><?= htmlspecialchars($r['imie_nazwisko']) ?></td>
                        <td><?= htmlspecialchars($r['email']) ?></td>
                        <td>Rząd <?= $r['rzad'] ?> / Miejsce <?= $r['miejsce'] ?></td>
                        <td>
                            <?= htmlspecialchars($r['tytul'] ?? '—') ?><br>
                            <small style="color:#64748b;">
                                <?= $r['data_godzina']
                                    ? date('d.m.Y H:i', strtotime($r['data_godzina']))
                                    : '—' ?>
                                (<?= $r['sala'] ?? '—' ?>)
                            </small>
                        </td>
                        <td><?= date('d.m.Y H:i', strtotime($r['data_rezerwacji'])) ?></td>
                        <td class="actions">
                            <a href="?delete=<?= $r['id'] ?>"
                               onclick="return confirm('Na pewno usunąć tę rezerwację?')">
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

<?php
// pojedyncze usuwanie rezerwacji (już było wcześniej)
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM rezerwacje WHERE id = ?")->execute([$id]);
    header("Location: index.php");
    exit;
}