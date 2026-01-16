<?php
include 'config.php';
include 'auth.php';

// Vérifie si un utilisateur est connecté
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// Récupère les infos de l'utilisateur connecté
$user = $_SESSION['user'];

// Récupère tous les utilisateurs depuis la base de données
$stmt = $pdo->query("SELECT id, nom, email, role, photo FROM utilisateurs");
$utilisateurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Si une suppression est demandée (uniquement par un admin)
if (isset($_GET['delete']) && $user['role'] === 'admin') {
    $id = $_GET['delete'];
    
    // Supprime l'utilisateur (sauf l'admin lui-même pour éviter erreur)
    if ($id != $user['id']) {
        $stmt = $pdo->prepare("DELETE FROM utilisateurs WHERE id = ?");
        $stmt->execute([$id]);
        header("Location: listage.php");
        exit();
    }
}
?>
<?php include 'header.php' ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des utilisateurs</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f8; }
        table { border-collapse: collapse; width: 80%; margin: 30px auto; background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        th, td { padding: 12px 15px; border-bottom: 1px solid #ddd; text-align: center; }
        th { background-color: #007BFF; color: white; }
        img { width: 50px; height: 50px; border-radius: 50%; object-fit: cover; }
        .btn-supprimer {
            color: white;
            background-color: #dc3545;
            padding: 6px 12px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-supprimer:hover { background-color: #c82333; }
    </style>
</head>
<body>

<h2 style="text-align:center;">Liste des utilisateurs</h2>

<table>
    <thead>
        <tr>
            <th>Photo</th>
            <th>Nom</th>
            <th>Rôle</th>
            <th>Email</th>
            <?php if ($user['role'] === 'admin'): ?>
                <th>Action</th>
            <?php endif; ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($utilisateurs as $u): ?>
            <tr>
                <td>
                    <?php if (!empty($u['photo'])): ?>
                        <img src="uploads/<?php echo htmlspecialchars($u['photo']); ?>" alt="Photo">
                    <?php else: ?>
                        <img src="uploads/default.png" alt="Photo">
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($u['nom']); ?></td>
                <td><?php echo htmlspecialchars($u['role']); ?></td>
                <td><?php echo htmlspecialchars($u['email']); ?></td>
                <?php if ($user['role'] === 'admin'): ?>
                    <td>
                        <?php if ($u['id'] != $user['id']): ?>
                            <a class="btn-supprimer" href="listage.php?delete=<?php echo $u['id']; ?>" onclick="return confirm('Supprimer cet utilisateur ?');">Supprimer</a>
                        <?php else: ?>
                            <em>Moi</em>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

</body>
</html>
