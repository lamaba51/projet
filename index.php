<?php
require_once 'db.php';

$message = "";


if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['ajouter_colis'])) {
    $numero_suivi = trim($_POST['numero_suivi']);
    $client = trim($_POST['client']);
    $telephone = trim($_POST['telephone']);
    $description = trim($_POST['description']);
    $statut = trim($_POST['statut']);

    if (!empty($numero_suivi) && !empty($client) && !empty($telephone) && !empty($statut)) {
        try {
            $sql = "INSERT INTO colis (numero_suivi, client, telephone, description, statut) 
                    VALUES (:numero_suivi, :client, :telephone, :description, :statut)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':numero_suivi' => $numero_suivi,
                ':client' => $client,
                ':telephone' => $telephone,
                ':description' => $description,
                ':statut' => $statut
            ]);
            $message = "<p style='color: green;'>Le colis a été ajouté avec succès !</p>";
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { 
                $message = "<p style='color: red;'>Erreur : Ce numéro de suivi existe déjà.</p>";
            } else {
                $message = "<p style='color: red;'>Erreur lors de l'ajout : " . $e->getMessage() . "</p>";
            }
        }
    } else {
        $message = "<p style='color: red;'>Veuillez remplir tous les champs obligatoires.</p>";
    }
}

// --- 2. TRAITEMENT DE LA RECHERCHE ET AFFICHAGE ---
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

if (!empty($search)) {
    
    $sql_select = "SELECT * FROM colis WHERE numero_suivi LIKE :search OR telephone LIKE :search ORDER BY id DESC";
    $stmt_select = $pdo->prepare($sql_select);
    $stmt_select->execute([':search' => "%$search%"]);
} else {
 
    $sql_select = "SELECT * FROM colis ORDER BY id DESC";
    $stmt_select = $pdo->query($sql_select);
}
$les_colis = $stmt_select->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Suivi de Colis</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 30px; background-color: #f4f4f9; }
        .container { max-width: 900px; margin: auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h1, h2 { color: #333; }
        form { margin-bottom: 30px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], select, textarea { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        button { padding: 10px 15px; background-color: #007BFF; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background-color: #0056b3; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #f2f2f2; }
        .search-box { margin-bottom: 20px; display: flex; gap: 10px; }
        .search-box input { width: 70%; }
        .badge { padding: 5px 10px; border-radius: 4px; font-size: 12px; color: white; font-weight: bold; }
        .en-attente { background-color: #ffc107; color: black; }
        .en-cours { background-color: #17a2b8; }
        .livre { background-color: #28a745; }
    </style>
</head>
<body>

<div class="container">
    <h1>Gestionnaire de Suivi de Colis</h1>
    
    <?php echo $message; ?>

    <!-- FORMULAIRE D'AJOUT -->
    <h2>1. Enregistrer un nouveau colis</h2>
    <form action="index.php" method="POST">
        <div class="form-group">
            <label for="numero_suivi">Numéro de suivi *</label>
            <input type="text" id="numero_suivi" name="numero_suivi" required placeholder="Ex: FR-12345-XYZ">
        </div>
        <div class="form-group">
            <label for="client">Nom du client *</label>
            <input type="text" id="client" name="client" required placeholder="Nom et prénom">
        </div>
        <div class="form-group">
            <label for="telephone">Téléphone *</label>
            <input type="text" id="telephone" name="telephone" required placeholder="Ex: 221 77 092 75 36">
        </div>
        <div class="form-group">
            <label for="description">Description du colis</label>
            <textarea id="description" name="description" rows="3" placeholder="Contenu, poids, fragilité..."></textarea>
        </div>
        <div class="form-group">
            <label for="statut">Statut initial *</label>
            <select id="statut" name="statut" required>
                <option value="En attente">En attente</option>
                <option value="En cours">En cours</option>
                <option value="Livré">Livré</option>
            </select>
        </div>
        <button type="submit" name="ajouter_colis">Enregistrer le colis</button>
    </form>

    <hr>

    <!-- BARRE DE RECHERCHE -->
    <h2>2. Liste des colis et Recherche</h2>
    <form action="index.php" method="GET" class="search-box">
        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Rechercher par numéro de suivi ou téléphone...">
        <button type="submit">Rechercher</button>
        <?php if (!empty($search)): ?>
            <a href="index.php" style="padding-top: 8px; color: #dc3545;">Réinitialiser</a>
        <?php endif; ?>
    </form>

    <!-- TABLEAU D'AFFICHAGE -->
    <table>
        <thead>
            <tr>
                <th>Numéro de suivi</th>
                <th>Client</th>
                <th>Téléphone</th>
                <th>Description</th>
                <th>Statut</th>
            </tr>
        </thead>
        <tbody>
            <?php if (count($les_colis) > 0): ?>
                <?php foreach ($les_colis as $colis): ?>
                    <?php 
                        // Détermination de la classe CSS selon le statut pour le design
                        $classe_statut = '';
                        if($colis['statut'] == 'En attente') $classe_statut = 'en-attente';
                        elseif($colis['statut'] == 'En cours') $classe_statut = 'en-cours';
                        elseif($colis['statut'] == 'Livré') $classe_statut = 'livre';
                    ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($colis['numero_suivi']); ?></strong></td>
                        <td><?php echo htmlspecialchars($colis['client']); ?></td>
                        <td><?php echo htmlspecialchars($colis['telephone']); ?></td>
                        <td><?php echo nl2br(htmlspecialchars($colis['description'])); ?></td>
                        <td><span class="badge <?php echo $classe_statut; ?>"><?php echo htmlspecialchars($colis['statut']); ?></span></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5" style="text-align: center; color: #777;">Aucun colis trouvé.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

</body>
</html>