<?php
include 'config.php';
include 'auth.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// -------------------------
// Supprimer une annonce
// -------------------------
if (isset($_GET['delete_annonce'])) {
    $idAnnonce = $_GET['delete_annonce'];
    $stmt = $pdo->prepare("SELECT * FROM annonces WHERE id=?");
    $stmt->execute([$idAnnonce]);
    $ann = $stmt->fetch();
    if ($ann) {
        if ($ann['fichier'] && file_exists($ann['fichier'])) unlink($ann['fichier']);
        $stmt = $pdo->prepare("DELETE FROM annonces WHERE id=?");
        $stmt->execute([$idAnnonce]);
    }
    header("Location: admin_dashboard.php");
    exit;
}

// -------------------------
// Modifier une annonce
// -------------------------
$ann_edit = null;
if (isset($_GET['edit_annonce'])) {
    $idAnnonce = $_GET['edit_annonce'];
    $stmt = $pdo->prepare("SELECT * FROM annonces WHERE id=?");
    $stmt->execute([$idAnnonce]);
    $ann_edit = $stmt->fetch();
}

// -------------------------
// Ajouter / Mettre à jour une annonce
// -------------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Approve / Refuse utilisateur
    if (isset($_POST['approve_user']) || isset($_POST['refuse_user'])) {
        $user_id = $_POST['user_id'];
        $status = isset($_POST['approve_user']) ? 'approuve' : 'refuse';
        $stmt = $pdo->prepare("UPDATE utilisateurs SET statut=? WHERE id=?");
        $stmt->execute([$status, $user_id]);
        header("Location: admin_dashboard.php");
        exit;
    }

    // Annonces
    $titre = $_POST['titre'] ?? '';
    $contenu = $_POST['contenu'] ?? '';
    $fichier = $_POST['old_fichier'] ?? null;

    if (!empty($_FILES['fichier']['name'])) {
        $uploadDir = "uploads/";
        if (!is_dir($uploadDir)) mkdir($uploadDir);
        $fichier = $uploadDir . time() . "_" . basename($_FILES['fichier']['name']);
        move_uploaded_file($_FILES['fichier']['tmp_name'], $fichier);
    }

    if (isset($_POST['update_annonce'])) {
        $idAnnonce = $_POST['id'];
        $stmt = $pdo->prepare("UPDATE annonces SET titre=?, contenu=?, fichier=? WHERE id=?");
        $stmt->execute([$titre, $contenu, $fichier, $idAnnonce]);
    } elseif (isset($_POST['add_annonce'])) {
        $stmt = $pdo->prepare("INSERT INTO annonces (titre, contenu, fichier, admin_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$titre, $contenu, $fichier, $_SESSION['user']['id']]);
    }

    header("Location: admin_dashboard.php");
    exit;
}

// -------------------------
// Liste inscriptions en attente
// -------------------------
$inscriptions = $pdo->query("SELECT * FROM utilisateurs WHERE statut='en_attente'")->fetchAll();

// -------------------------
// Liste annonces
// -------------------------
$annonces = $pdo->query("
    SELECT a.*, u.nom AS admin_nom 
    FROM annonces a 
    LEFT JOIN utilisateurs u ON a.admin_id = u.id
    ORDER BY date_publication DESC
")->fetchAll();
?>
<?php include 'header.php'; ?>

<div class="container mt-4">
  <h2 class="mb-4">📢 Tableau de bord Admin</h2>

  <div class="row">
    <!-- COLONNE GAUCHE -->
    <div class="col-md-6 mb-3">

      <!-- INSCRIPTIONS EN ATTENTE -->
      <div class="card p-3 mb-3" style="background:#ffdddd;">
        <h5>✉️ Demandes d'inscription</h5>
        <?php if(count($inscriptions) > 0): ?>
          <?php foreach($inscriptions as $u): ?>
            <div class="d-flex justify-content-between p-2 mb-2 rounded shadow-sm" style="background:#ffe6e6;">
              <div>
                <p class="mb-1">  NOM:   <?= htmlspecialchars($u['nom']) ?></p>
                <p class="mb-1">  EMAIL:   <?= htmlspecialchars($u['email']) ?></p>
                <p class="mb-1">  ROLE:    <?= htmlspecialchars($u['role']) ?></p>               
              </div>
              <div class="d-flex flex-column">
                <form method="POST" class="mb-1">
                  <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                  <button class="btn btn-success btn-sm" name="approve_user">✔️ Approuver</button>
                </form>
                <form method="POST">
                  <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
                  <button class="btn btn-danger btn-sm" name="refuse_user">❌ Refuser</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-center text-muted">Aucune demande en attente.</p>
        <?php endif; ?>
      </div>

      <!-- LISTE DES ANNONCES -->
      <div class="card p-3" style="height: 400px; overflow-y: scroll; background:#ddffdd;">
        <h5>📢 Annonces publiées</h5>
        <?php if(count($annonces) > 0): ?>
          <?php foreach($annonces as $a): ?>
            <div class="d-flex justify-content-between p-2 mb-2< rounded shadow-sm" style="background:#eeffee;">
              <div>
                <p class="mb-1"><strong><?= htmlspecialchars($a['titre']) ?></strong></p>
                <p class="mb-1"><?= nl2br(htmlspecialchars($a['contenu'])) ?></p>
                <?php if($a['fichier']): ?>
                  <a href="<?= $a['fichier'] ?>" target="_blank">📎 Voir le fichier</a><br>
                <?php endif; ?>
                <small class="text-muted">Publié par <?= htmlspecialchars($a['admin_nom']) ?> le <?= $a['date_publication'] ?></small>
              </div>
              <div class="d-flex flex-column justify-content-start">
                <a href="?edit_annonce=<?= $a['id'] ?>" class="btn btn-warning btn-sm mb-1">✏️</a>
                <a href="?delete_annonce=<?= $a['id'] ?>" class="btn btn-danger btn-sm"
                   onclick="return confirm('Voulez-vous vraiment supprimer cette annonce ?')">🗑</a>
              </div>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-center text-muted">Aucune annonce pour le moment.</p>
        <?php endif; ?>
      </div>

      <!-- FORMULAIRE MODIFICATION -->
      <?php if($ann_edit): ?>
        <div class="card mt-3 shadow-sm" style="background:#fff3cd;">
          <div class="card-header bg-warning text-white">✏️ Modifier l'annonce</div>
          <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
              <input type="hidden" name="id" value="<?= $ann_edit['id'] ?>">
              <input type="hidden" name="old_fichier" value="<?= $ann_edit['fichier'] ?>">
              <input type="hidden" name="update_annonce" value="1">

              <div class="mb-2">
                <label>Titre</label>
                <input type="text" name="titre" class="form-control" value="<?= htmlspecialchars($ann_edit['titre']) ?>" required>
              </div>

              <div class="mb-2">
                <label>Contenu</label>
                <textarea name="contenu" class="form-control" required><?= htmlspecialchars($ann_edit['contenu']) ?></textarea>
              </div>

              <div class="mb-2">
                <label>Fichier (optionnel)</label>
                <input type="file" name="fichier" class="form-control">
                <?php if($ann_edit['fichier']): ?>
                  <small>Fichier actuel : <a href="<?= $ann_edit['fichier'] ?>" target="_blank">Voir</a></small>
                <?php endif; ?>
              </div>

              <button class="btn btn-success">Mettre à jour</button>
            </form>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- COLONNE DROITE: Ajouter une annonce -->
    <div class="col-md-6 mb-3">
      <div class="card p-3 shadow-sm" style="background:#ddeeff;">
        <h5>Publier une nouvelle annonce</h5>
        <form method="POST" enctype="multipart/form-data">
          <div class="mb-2">
            <label>Titre</label>
            <input type="text" name="titre" class="form-control" placeholder="Titre de l'annonce" required>
          </div>

          <div class="mb-2">
            <label>Contenu</label>
            <textarea name="contenu" class="form-control" placeholder="Contenu de l'annonce" required></textarea>
          </div>

          <div class="mb-2">
            <label>Fichier (optionnel)</label>
            <input type="file" name="fichier" class="form-control">
          </div>

          <button class="btn btn-primary" name="add_annonce">📢 Publier</button>
        </form>
      </div>
    </div>
  </div>
</div>
