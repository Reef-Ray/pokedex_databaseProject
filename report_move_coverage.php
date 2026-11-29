<?php
require 'db.php';
$rows = $pdo->query("SELECT * FROM vw_move_coverage")->fetchAll();
?>
<!DOCTYPE html>
<html><head><title>Report 3: Move Coverage</title></head>
<body style="font-family: Arial; max-width: 900px; margin: 20px auto;">
    <a href="index.php">&larr; Back to Pokedex</a>
    <h2>Report 3: Move Coverage & Usage Summary</h2>
    <table border="1" cellpadding="6" cellspacing="0" width="100%">
        <tr><th>Move ID</th><th>Move</th><th>Type</th><th>Power</th><th>Accuracy</th><th>Category</th><th>Pokemon Count</th></tr>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= $r['move_id'] ?></td><td><?= htmlspecialchars($r['move_name']) ?></td>
            <td><?= htmlspecialchars($r['move_type']) ?></td><td><?= htmlspecialchars($r['power']) ?></td>
            <td><?= htmlspecialchars($r['accuracy']) ?></td><td><?= htmlspecialchars($r['category']) ?></td>
            <td><?= $r['pokemon_count'] ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</body></html>
