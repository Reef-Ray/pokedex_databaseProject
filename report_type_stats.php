<?php
require 'db.php';
$rows = $pdo->query("
    SELECT t.type_id, t.name AS type_name,
           COUNT(DISTINCT pt.pkm_id) AS pokemon_count,
           ROUND(AVG(p.hp + p.atk + p.def + p.spa + p.sdf + p.spd), 1) AS avg_bst,
           MAX(p.hp + p.atk + p.def + p.spa + p.sdf + p.spd) AS max_bst
    FROM Types t
    JOIN Pkm_Types pt ON t.type_id = pt.type_id
    JOIN Pokemon p ON pt.pkm_id = p.pkm_id
    WHERE t.type_id <> 0
    GROUP BY t.type_id, t.name
    ORDER BY avg_bst DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html><head><title>Report 2: Type Stat Averages</title></head>
<body style="font-family: Arial; max-width: 900px; margin: 20px auto;">
    <a href="index.php">&larr; Back to Pokedex</a>
    <h2>Report 2: Pokemon Count & Average BST by Type</h2>
    <table border="1" cellpadding="6" cellspacing="0" width="100%">
        <tr><th>Type ID</th><th>Type</th><th>Pokemon Count</th><th>Average BST</th><th>Max BST</th></tr>
        <?php foreach ($rows as $r): ?>
        <tr>
            <td><?= $r['type_id'] ?></td><td><?= htmlspecialchars($r['type_name']) ?></td>
            <td><?= $r['pokemon_count'] ?></td><td><?= $r['avg_bst'] ?></td><td><?= $r['max_bst'] ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</body></html>
