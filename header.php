<?php
if (!isset($_SESSION)) session_start();

$nbMessagesNonLus = 0;
if (isset($_SESSION['user'])) {
  $user_id = $_SESSION['user']['id'];

  // --- Messages privés non lus ---
  $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE destinataire_id = ? AND lu = 0");
  $stmt->execute([$user_id]);
  $nbPrivés = (int)$stmt->fetchColumn();

  // --- Messages de groupe non lus (envoyés par d'autres utilisateurs) ---
  $stmt2 = $pdo->prepare("SELECT COUNT(*) FROM messages_groupes WHERE lu = 0 AND expediteur_id != ?");
  $stmt2->execute([$user_id]);
  $nbGroupes = (int)$stmt2->fetchColumn();

  // Total
  $nbMessagesNonLus = $nbPrivés + $nbGroupes;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>

</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
  <div class="container-fluid">
    <a class="navbar-brand" href="#">🚀 Gestion Projet</a>
    <div class="collapse navbar-collapse">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0">
        <?php if (isset($_SESSION['user'])): ?>
          <?php if ($_SESSION['user']['role'] === 'admin'): ?>
            <li class="nav-item"><a class="nav-link" href="admin_dashboard.php">⚙️ Historique</a></li>
          <?php endif; ?>
          <?php if ($_SESSION['user']['role'] !== 'admin'): ?>
            <li class="nav-item"><a class="nav-link" href="acceuil.php">⚙️ Acceuil</a></li>
          <?php endif; ?>
          <li class="nav-item"><a class="nav-link" href="user_dashboard.php">📢 Annonces</a></li>
           <!-- ✅ Lien Messagerie avec notification -->
           <li class="nav-item position-relative">
            <a class="nav-link" href="messages.php">📩 Messagerie
              <?php if ($nbMessagesNonLus > 0): ?>
                <span class="badge bg-danger position-absolute top-0 start-100 translate-middle">
                  <?= $nbMessagesNonLus ?>
                </span>
              <?php endif; ?>
            </a>
          </li>
          <li class="nav-item"><a class="nav-link" href="listage.php">⏳listage employés</a></li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav">
        <?php if (isset($_SESSION['user'])): ?>
          <li class="nav-item"><a class="btn btn-danger" href="logout.php">🚪 Déconnexion</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
</body>
</html>

