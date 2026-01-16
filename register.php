<?php include 'config.php'; ?>
<?php
$msg = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nom = $_POST['nom'];
    $email = $_POST['email'];
    $pass = password_hash($_POST['mot_de_passe'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    // 📸 Gestion de la photo
    $photo = null;
    if (!empty($_FILES['photo']['name'])) {
        $targetDir = "uploads/";
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }
        $photoName = time() . "_" . basename($_FILES["photo"]["name"]);
        $targetFile = $targetDir . $photoName;

        if (move_uploaded_file($_FILES["photo"]["tmp_name"], $targetFile)) {
            $photo = $photoName;
        }
    }

    // ✅ Correction de la requête SQL
    $stmt = $pdo->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe, role, photo) VALUES (?, ?, ?, ?, ?)");
    try {
        $stmt->execute([$nom, $email, $pass, $role, $photo]);
        $msg = "✅ Inscription réussie ! En attente de validation par l’admin.";
    } catch (PDOException $e) {
        $msg = "❌ Erreur : " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
  <title>Inscription</title>
</head>
<body class="bg-light">
  <div class="container d-flex justify-content-center align-items-center vh-100">
    <div class="card shadow-lg p-4" style="width: 400px;">
      <h3 class="text-center mb-3">📝 Inscription</h3>
      <?php if($msg): ?><div class="alert alert-info"><?= $msg ?></div><?php endif; ?>
      <form method="post" enctype="multipart/form-data">
        <div class="mb-3"><label>Nom</label><input class="form-control" type="text" name="nom" required></div>
        <div class="mb-3"><label>Email</label><input class="form-control" type="email" name="email" required></div>
        <div class="mb-3"><label>Mot de passe</label><input class="form-control" type="password" name="mot_de_passe" required></div>
        <div class="mb-3">
          <label>Rôle</label>
          <select class="form-control" name="role" required>
            <option value="developpeur">Développeur</option>
            <option value="secretaire">Secrétaire</option>
            <option value="coursier">Coursier</option>
          </select>
        </div>
        <div class="mb-3">
          <label>Photo de profil</label>
          <input class="form-control" type="file" name="photo" accept="image/*">
        </div>
        <button class="btn btn-success w-100">S’inscrire</button>
        <p class="mt-2 text-center"><a href="login.php">🔙 Retour Connexion</a></p>
      </form>
    </div>
  </div>
</body>
</html>
