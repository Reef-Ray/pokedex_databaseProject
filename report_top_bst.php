<?php
require 'db.php';
$rows = $pdo->query("SELECT * FROM vw_top20_bst")->fetchAll();
?>
<!DOCTYPE html>
<html><head><title>Report 1: Top 20 BST</title></head>
<body style="font-family: Arial; max-width: 900px; margin: 20px auto;">
    <a href="index.php">&larr; Back to Pokedex</a>
    <h2>Report 1: Top 20 Highest Base Stat Total (BST) Pokemon</h2>
    <table border="1" cellpadding="6" cellspacing="0" width="100%">
        <tr><th>P.ID</th><th>Name</th><th>Type 1</th><th>Type 2</th><th>HP</th><th>ATK</th><th>DEF</th><th>SPA</th><th>SDF</th><th>SPD</th><th>BST</th></tr>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= htmlspecialchars($r['pkm_id']) ?></td><td><?= htmlspecialchars($r['name']) ?></td>
            <td><?= htmlspecialchars($r['type1']) ?></td><td><?= htmlspecialchars($r['type2']) ?></td>
            <td><?= $r['hp'] ?></td><td><?= $r['atk'] ?></td><td><?= $r['def'] ?></td>
            <td><?= $r['spa'] ?></td><td><?= $r['sdf'] ?></td><td><?= $r['spd'] ?></td>
            <td><strong><?= $r['bst'] ?></strong></td>
        </tr>
        <?php endforeach; ?>
    </table>
</body></html>
