<?php
include 'config.php';
include 'auth.php';

// Vérifier que l'utilisateur est approuvé
if ($_SESSION['user']['statut'] !== 'approuve') {
    header("Location: login.php");
    exit;
}

// Récupérer les annonces publiées par l'admin
$annonces = $pdo->query("SELECT * FROM annonces ORDER BY date_publication DESC")->fetchAll();
?>
<?php include 'header.php'; ?>

<div class="container mt-4">
  <h2 class="mb-4 text-center text-primary">📢 Annonces</h2>

  <div class="row">
    <?php if(count($annonces) > 0): ?>
      <?php foreach($annonces as $a): ?>
        <div class="col-md-6 mb-4">
          <div class="card h-100 shadow-sm border-0">
            <?php if($a['fichier']): ?>
              <img src="<?= $a['fichier'] ?>" class="card-img-top" alt="Fichier joint">
            <?php endif; ?>
            <div class="card-body">
              <h5 class="card-title text-primary"><?= htmlspecialchars($a['titre']) ?></h5>
              <p class="card-text"><?= nl2br(htmlspecialchars($a['contenu'])) ?></p>
            </div>
            <div class="card-footer bg-light">
              <small class="text-muted">Publié le <?= $a['date_publication'] ?></small>
              <?php if($a['fichier']): ?>
                <br><a href="<?= $a['fichier'] ?>" target="_blank" class="btn btn-sm btn-outline-primary mt-2">📎 Télécharger</a>
              <?php endif; ?>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    <?php else: ?>
      <div class="col-12">
        <div class="alert alert-info text-center">
          Aucune annonce disponible pour l'instant.
        </div>
      </div>
    <?php endif; ?>
  </div>
</div>


