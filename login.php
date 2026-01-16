<?php include 'config.php'; ?>
<?php
$msg = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $pass  = $_POST['mot_de_passe'];

    $stmt = $pdo->prepare("SELECT * FROM utilisateurs WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!empty($user)) {

        if ($user['role'] == "admin" && password_verify($pass, $user['mot_de_passe'])) {

            if ($user['statut'] == "approuve") {
                $_SESSION['user'] = $user;
                header("Location: admin_dashboard.php");
            }
            exit;

        } else if ($user['role'] != "admin" && password_verify($pass, $user['mot_de_passe'])) {

            if ($user['statut'] == "approuve") {
                $_SESSION['user'] = $user;
                header("Location: acceuil.php");
            } else {
                $msg = "⏳ Votre compte est en attente de validation par l’administrateur.";
            }

        } else {
            $msg = "❌ Mot de passe incorrect.";
        }

    } else {
        $msg = "❌ Identifiants invalides.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
  <title>Connexion</title>
</head>
<body class="bg-light">
  <div class="container d-flex justify-content-center align-items-center vh-100">
    <div class="card shadow-lg p-4" style="width: 400px;">
      <h3 class="text-center mb-3">🔐 Connexion</h3>
      <?php if($msg): ?>
        <div class="alert alert-warning"><?= $msg ?></div>
      <?php endif; ?>
      <form method="post">
        <div class="mb-3"><label>Email</label><input class="form-control" type="email" name="email" required></div>
        <div class="mb-3"><label>Mot de passe</label><input class="form-control" type="password" name="mot_de_passe" required></div>
        <button class="btn btn-success w-100">Se connecter</button>
      </form>
      <p class="mt-3 text-center">Pas encore de compte ? <a href="register.php" class="btn btn-link">👉 S’inscrire</a></p>
    </div>
  </div>
</body>
</html>
