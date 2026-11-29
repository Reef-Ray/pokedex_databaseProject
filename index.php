<?php
require 'db.php';

$msg = '';
$err = '';
$entryPkm = null;
$entryAbilities = [];
$entryMoves = [];
$tableTitle = 'All Pokemon';
$tableHeaders = [];
$tableRows = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'add_pokemon') {
            $id    = trim($_POST['pkm_id'] ?? '');
            $name  = trim($_POST['name'] ?? '');
            $hp    = (int)$_POST['hp'];
            $atk   = (int)$_POST['atk'];
            $def   = (int)$_POST['def'];
            $spa   = (int)$_POST['spa'];
            $sdf   = (int)$_POST['sdf'];
            $spd   = (int)$_POST['spd'];
            $type1 = (int)$_POST['type1'];
            $type2 = (int)$_POST['type2'];

            if (!preg_match('/^[0-9]+$/', $id)) {
                throw new Exception("P.ID must contain digits only (ex; 25 or 025).");
            }
            foreach ([$hp, $atk, $def, $spa, $sdf, $spd] as $s) {
                if ($s < 1 || $s > 255) {
                    throw new Exception("All stats must be between 1 and 255.");
                }
            }

            $stmt = $pdo->prepare("CALL sp_add_pokemon_with_types(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$id, $name, $hp, $atk, $def, $spa, $sdf, $spd, $type1, $type2]);
            $msg = "Added Pokemon #$id ($name)!";

        } elseif ($action === 'add_move') {
            $name  = trim($_POST['move_name'] ?? '');
            $power = $_POST['power'] === '' ? null : (int)$_POST['power'];
            $acc   = $_POST['accuracy'] === '' ? null : (int)$_POST['accuracy'];
            $type  = (int)$_POST['type_id'];
            $spec  = isset($_POST['isSpecial']) ? 1 : 0;

            if ($power !== null && ($power < 1 || $power > 999)) {
                throw new Exception("Move power must be 1-999 or blank for status moves.");
            }
            $stmt = $pdo->prepare("INSERT INTO Moves (name, power, accuracy, type_id, isSpecial) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $power, $acc, $type, $spec]);
            $msg = "Added Move: $name";

        } elseif ($action === 'add_ability') {
            $name = trim($_POST['ability_name'] ?? '');
            $desc = trim($_POST['description'] ?? '');
            $stmt = $pdo->prepare("INSERT INTO Abilities (name, description) VALUES (?, ?)");
            $stmt->execute([$name, $desc]);
            $msg = "Added Ability: $name";

        } elseif ($action === 'give_move') {
            $stmt = $pdo->prepare("INSERT INTO Pkm_Moves (pkm_id, move_id) VALUES (?, ?)");
            $stmt->execute([trim($_POST['pkm_id']), (int)$_POST['move_id']]);
            $msg = "Linked Move to Pokemon!";

        } elseif ($action === 'give_ability') {
            $hidden = isset($_POST['isHidden']) ? 1 : 0;
            $stmt = $pdo->prepare("INSERT INTO Pkm_Ability (pkm_id, ability_id, isHidden) VALUES (?, ?, ?)");
            $stmt->execute([trim($_POST['pkm_id']), (int)$_POST['ability_id'], $hidden]);
            $msg = "Linked Ability to Pokemon!";

        } elseif ($action === 'delete_pokemon') {
            $stmt = $pdo->prepare("DELETE FROM Pokemon WHERE pkm_id = ?");
            $stmt->execute([trim($_POST['pkm_id'])]);
            $msg = "Deleted Pokemon (and cascaded its types, moves, and abilities).";
        }
    } catch (Exception $e) {
        $err = $e->getMessage();
    }
}

$q = $_GET['q'] ?? 'show_pkm';

if ($q === 'entire_entry' && !empty($_GET['val'])) {
    $val = trim($_GET['val']);
    $stmt = $pdo->prepare("SELECT * FROM vw_pokedex_full WHERE pkm_id = ? OR LOWER(name) = LOWER(?) LIMIT 1");
    $stmt->execute([$val, $val]);
    $entryPkm = $stmt->fetch();

    if ($entryPkm) {
        $stmtA = $pdo->prepare("SELECT a.ability_id, a.name, a.description, pa.isHidden FROM Pkm_Ability pa JOIN Abilities a ON pa.ability_id = a.ability_id WHERE pa.pkm_id = ?");
        $stmtA->execute([$entryPkm['pkm_id']]);
        $entryAbilities = $stmtA->fetchAll();

        $stmtM = $pdo->prepare("SELECT m.move_id, m.name, m.power, t.name AS type_name FROM Pkm_Moves pm JOIN Moves m ON pm.move_id = m.move_id JOIN Types t ON m.type_id = t.type_id WHERE pm.pkm_id = ?");
        $stmtM->execute([$entryPkm['pkm_id']]);
        $entryMoves = $stmtM->fetchAll();
    } else {
        $err = "No Pokemon found matching '$val'.";
    }
} elseif ($q === 'pkm_by_type' && !empty($_GET['val'])) {
    $stmt = $pdo->prepare("CALL sp_pokemon_by_type(?)");
    $stmt->execute([trim($_GET['val'])]);
    $tableRows = $stmt->fetchAll();
    $stmt->closeCursor();
    $tableTitle = "Pokemon of Type: " . htmlspecialchars($_GET['val']);
    $tableHeaders = ['P.ID', 'Name', 'HP', 'ATK', 'DEF', 'SPA', 'SDF', 'SPD', 'BST', 'Type 1', 'Type 2'];
} elseif ($q === 'moves_by_type' && !empty($_GET['val'])) {
    $stmt = $pdo->prepare("SELECT m.move_id, m.name, m.power, t.name AS type_name FROM Moves m JOIN Types t ON m.type_id = t.type_id WHERE LOWER(t.name) = LOWER(?)");
    $stmt->execute([trim($_GET['val'])]);
    $tableRows = $stmt->fetchAll();
    $tableTitle = "Moves of Type: " . htmlspecialchars($_GET['val']);
    $tableHeaders = ['M.ID', 'Name', 'Power', 'Type'];
} elseif ($q === 'pkm_with_move' && !empty($_GET['val'])) {
    $stmt = $pdo->prepare("SELECT p.pkm_id, p.name, m.name AS move_name FROM Pokemon p JOIN Pkm_Moves pm ON p.pkm_id = pm.pkm_id JOIN Moves m ON pm.move_id = m.move_id WHERE LOWER(m.name) = LOWER(?)");
    $stmt->execute([trim($_GET['val'])]);
    $tableRows = $stmt->fetchAll();
    $tableTitle = "Pokemon with Move: " . htmlspecialchars($_GET['val']);
    $tableHeaders = ['P.ID', 'Pokemon', 'Move'];
} elseif ($q === 'pkm_with_ability' && !empty($_GET['val'])) {
    $stmt = $pdo->prepare("SELECT p.pkm_id, p.name, a.name AS ability_name FROM Pokemon p JOIN Pkm_Ability pa ON p.pkm_id = pa.pkm_id JOIN Abilities a ON pa.ability_id = a.ability_id WHERE LOWER(a.name) = LOWER(?)");
    $stmt->execute([trim($_GET['val'])]);
    $tableRows = $stmt->fetchAll();
    $tableTitle = "Pokemon with Ability: " . htmlspecialchars($_GET['val']);
    $tableHeaders = ['P.ID', 'Pokemon', 'Ability'];
} elseif ($q === 'show_moves') {
    $tableRows = $pdo->query("SELECT m.move_id, m.name, m.power, t.name AS type_name FROM Moves m JOIN Types t ON m.type_id = t.type_id ORDER BY m.move_id")->fetchAll();
    $tableTitle = "All Moves";
    $tableHeaders = ['M.ID', 'Name', 'Power', 'Type'];
} elseif ($q === 'show_abilities') {
    $tableRows = $pdo->query("SELECT ability_id, name, description FROM Abilities ORDER BY ability_id")->fetchAll();
    $tableTitle = "All Abilities";
    $tableHeaders = ['A.ID', 'Name', 'Description'];
} else {
    $tableRows = $pdo->query("SELECT * FROM vw_pokedex_full ORDER BY CAST(pkm_id AS UNSIGNED), pkm_id")->fetchAll();
    $tableTitle = "All Pokemon";
    $tableHeaders = ['P.ID', 'Name', 'HP', 'ATK', 'DEF', 'SPA', 'SDF', 'SPD', 'BST', 'Type 1', 'Type 2'];
}

$allTypes = $pdo->query("SELECT * FROM Types ORDER BY type_id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Pokedex - CSC 362</title>
<style>
    body { font-family: Arial, sans-serif; max-width: 960px; margin: 20px auto; padding: 0 15px; background: #fafafa; }
    h1 { text-align: center; border-bottom: 2px solid #222; padding-bottom: 8px; }
    .box { background: #fff; border: 2px solid #222; padding: 12px; margin-bottom: 15px; }
    .row { display: flex; gap: 12px; flex-wrap: wrap; }
    .col { flex: 1; min-width: 220px; }
    .msg { background: #d4edda; border: 1px solid #28a745; padding: 8px; margin-bottom: 12px; }
    .err { background: #f8d7da; border: 1px solid #dc3545; padding: 8px; margin-bottom: 12px; }
    table { width: 100%; border-collapse: collapse; margin-top: 8px; font-size: 13px; }
    th, td { border: 1px solid #444; padding: 5px; text-align: left; }
    th { background: #eee; }
    input, select, button { padding: 5px; margin: 3px 0; }
    button { cursor: pointer; }
    .hidden { display: none; }
    .nav-reports { text-align: center; margin-bottom: 15px; }
    .nav-reports a { margin: 0 8px; font-weight: bold; }
</style>
</head>
<body>

<h1>Pokedex</h1>

<div class="nav-reports">
    <a href="index.php">Home</a> |
    <a href="report_top_bst.php">Report 1: Top 20 BST</a> |
    <a href="report_type_stats.php">Report 2: Type Averages</a> |
    <a href="report_move_coverage.php">Report 3: Move Coverage</a>
</div>

<?php if ($msg): ?><div class="msg"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
<?php if ($err): ?><div class="err"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<div class="row">
    <div class="box col">
        <h3>Add Pokemon</h3>
        <form method="POST" id="pkmForm">
            <input type="hidden" name="action" value="add_pokemon">
            <div id="s1">P.ID (ex: 25):<br><input type="text" name="pkm_id" pattern="[0-9]+" required> <button type="button" onclick="next(1)">Next</button></div>
            <div id="s2" class="hidden">Name:<br><input type="text" name="name" required> <button type="button" onclick="next(2)">Next</button></div>
            <div id="s3" class="hidden">HP (1-255):<br><input type="number" name="hp" min="1" max="255" required> <button type="button" onclick="next(3)">Next</button></div>
            <div id="s4" class="hidden">ATK (1-255):<br><input type="number" name="atk" min="1" max="255" required> <button type="button" onclick="next(4)">Next</button></div>
            <div id="s5" class="hidden">DEF (1-255):<br><input type="number" name="def" min="1" max="255" required> <button type="button" onclick="next(5)">Next</button></div>
            <div id="s6" class="hidden">SPA (1-255):<br><input type="number" name="spa" min="1" max="255" required> <button type="button" onclick="next(6)">Next</button></div>
            <div id="s7" class="hidden">SDF (1-255):<br><input type="number" name="sdf" min="1" max="255" required> <button type="button" onclick="next(7)">Next</button></div>
            <div id="s8" class="hidden">SPD (1-255):<br><input type="number" name="spd" min="1" max="255" required> <button type="button" onclick="next(8)">Next</button></div>
            <div id="s9" class="hidden">Type 1:<br>
                <select name="type1" required><?php foreach ($allTypes as $t) echo "<option value='{$t['type_id']}'>{$t['name']}</option>"; ?></select>
                <button type="button" onclick="next(9)">Next</button>
            </div>
            <div id="s10" class="hidden">Type 2 (use ? / None for monotype):<br>
                <select name="type2" required><?php foreach ($allTypes as $t) echo "<option value='{$t['type_id']}'>{$t['name']}</option>"; ?></select>
                <button type="submit">Submit</button>
            </div>
        </form>
    </div>

    <div class="box col">
        <h3>Add Move</h3>
        <form method="POST">
            <input type="hidden" name="action" value="add_move">
            <input type="text" name="move_name" placeholder="Move Name" required><br>
            <input type="number" name="power" min="1" max="999" placeholder="Power (1-999 or blank)"><br>
            <input type="number" name="accuracy" min="1" max="100" placeholder="Accuracy (1-100 or blank)"><br>
            <select name="type_id"><?php foreach ($allTypes as $t) echo "<option value='{$t['type_id']}'>{$t['name']}</option>"; ?></select><br>
            <label><input type="checkbox" name="isSpecial"> Special Move</label><br>
            <button type="submit">Add Move</button>
        </form>
    </div>

    <div class="box col">
        <h3>Add Ability</h3>
        <form method="POST">
            <input type="hidden" name="action" value="add_ability">
            <input type="text" name="ability_name" placeholder="Ability Name" required><br>
            <input type="text" name="description" placeholder="Description"><br>
            <button type="submit">Add Ability</button>
        </form>
    </div>
</div>

<div class="row">
    <div class="box" style="flex: 3; min-width: 500px;">
        <form method="GET" style="margin-bottom: 10px;">
            <input type="hidden" name="q" value="entire_entry">
            <button type="submit">Show Entire Entry</button>
            <input type="text" name="val" placeholder="P.ID or Name (ex: 25 or Pikachu)" required>
        </form>

        <?php if ($entryPkm): ?>
            <h3>Entry: #<?= htmlspecialchars($entryPkm['pkm_id']) ?> <?= htmlspecialchars($entryPkm['name']) ?></h3>
            <table>
                <tr><th>P.ID</th><th>Name</th><th>HP</th><th>ATK</th><th>DEF</th><th>SPA</th><th>SDF</th><th>SPD</th><th>BST</th><th>Type 1</th><th>Type 2</th></tr>
                <tr>
                    <td><?= htmlspecialchars($entryPkm['pkm_id']) ?></td><td><?= htmlspecialchars($entryPkm['name']) ?></td>
                    <td><?= $entryPkm['hp'] ?></td><td><?= $entryPkm['atk'] ?></td><td><?= $entryPkm['def'] ?></td>
                    <td><?= $entryPkm['spa'] ?></td><td><?= $entryPkm['sdf'] ?></td><td><?= $entryPkm['spd'] ?></td>
                    <td><strong><?= $entryPkm['bst'] ?></strong></td><td><?= htmlspecialchars($entryPkm['type1']) ?></td><td><?= htmlspecialchars($entryPkm['type2']) ?></td>
                </tr>
            </table>
            <h4>Abilities</h4>
            <table>
                <tr><th>A.ID</th><th>Name</th><th>Hidden?</th><th>Description</th></tr>
                <?php foreach ($entryAbilities as $a): ?>
                    <tr><td><?= $a['ability_id'] ?></td><td><?= htmlspecialchars($a['name']) ?></td><td><?= $a['isHidden'] ? 'Yes' : 'No' ?></td><td><?= htmlspecialchars($a['description']) ?></td></tr>
                <?php endforeach; ?>
            </table>
            <h4>Moves</h4>
            <table>
                <tr><th>M.ID</th><th>Name</th><th>Power</th><th>Type</th></tr>
                <?php foreach ($entryMoves as $m): ?>
                    <tr><td><?= $m['move_id'] ?></td><td><?= htmlspecialchars($m['name']) ?></td><td><?= $m['power'] ?? 'Status' ?></td><td><?= htmlspecialchars($m['type_name']) ?></td></tr>
                <?php endforeach; ?>
            </table>
        <?php else: ?>
            <h3><?= $tableTitle ?></h3>
            <table>
                <tr><?php foreach ($tableHeaders as $h) echo "<th>$h</th>"; ?></tr>
                <?php foreach ($tableRows as $r): ?>
                    <tr><?php foreach ($r as $v) echo "<td>" . htmlspecialchars((string)($v ?? 'Status')) . "</td>"; ?></tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>

    <div class="box" style="flex: 1; min-width: 170px;">
        <h3>Types (21)</h3>
        <table>
            <tr><th>ID</th><th>Name</th></tr>
            <?php foreach ($allTypes as $t): ?>
                <tr><td><?= $t['type_id'] ?></td><td><?= htmlspecialchars($t['name']) ?></td></tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<div class="row">
    <div class="box col">
        <h3>Queries</h3>
        <form method="GET"><input type="hidden" name="q" value="pkm_by_type"><button type="submit">Show Pokemon of Type</button> <input type="text" name="val" placeholder="ex: Ghost" size="10"></form>
        <form method="GET"><input type="hidden" name="q" value="moves_by_type"><button type="submit">Show Moves of Type</button> <input type="text" name="val" placeholder="ex: Fire" size="10"></form>
        <form method="GET"><input type="hidden" name="q" value="pkm_with_move"><button type="submit">Show Pokemon w/ Move</button> <input type="text" name="val" placeholder="ex: Shadow Ball" size="10"></form>
        <form method="GET"><input type="hidden" name="q" value="pkm_with_ability"><button type="submit">Show Pokemon w/ Ability</button> <input type="text" name="val" placeholder="ex: Levitate" size="10"></form>
        <p>
            <a href="?q=show_pkm"><button type="button">Show Pkm</button></a>
            <a href="?q=show_moves"><button type="button">Show Moves</button></a>
            <a href="?q=show_abilities"><button type="button">Show Abilities</button></a>
        </p>
    </div>

    <div class="box col">
        <h3>Give Pkm Move / Ability</h3>
        <form method="POST">
            <input type="hidden" name="action" value="give_move">
            <input type="text" name="pkm_id" placeholder="P.ID (ex; 25)" size="10" required>
            <input type="number" name="move_id" placeholder="Move ID" size="8" required>
            <button type="submit">Give Move</button>
        </form>
        <form method="POST">
            <input type="hidden" name="action" value="give_ability">
            <input type="text" name="pkm_id" placeholder="P.ID (ex; 25)" size="10" required>
            <input type="number" name="ability_id" placeholder="Ability ID" size="8" required>
            <label><input type="checkbox" name="isHidden"> Hidden</label>
            <button type="submit">Give Ability</button>
        </form>
        <hr>
        <form method="POST" onsubmit="return confirm('Delete this Pokemon and cascade its links?');">
            <input type="hidden" name="action" value="delete_pokemon">
            <input type="text" name="pkm_id" placeholder="P.ID to Delete" size="12" required>
            <button type="submit">Delete Pokemon</button>
        </form>
    </div>
</div>

<script>
function next(n) {
    const cur = document.getElementById('s' + n);
    const inp = cur.querySelector('input, select');
    if (inp && !inp.checkValidity()) { inp.reportValidity(); return; }
    cur.classList.add('hidden');
    document.getElementById('s' + (n + 1)).classList.remove('hidden');
}
</script>
</body>
</html>
