<?php
include 'config.php';
include 'auth.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user']['id'];

// -------------------------
// Supprimer message privé
// -------------------------
if (isset($_GET['delete_msg'])) {
    $idMsg = $_GET['delete_msg'];
    $stmt = $pdo->prepare("SELECT * FROM messages WHERE id=? AND expediteur_id=?");
    $stmt->execute([$idMsg, $user_id]);
    $msg = $stmt->fetch();
    if ($msg) {
        if ($msg['fichier'] && file_exists($msg['fichier'])) unlink($msg['fichier']);
        $stmt = $pdo->prepare("DELETE FROM messages WHERE id=?");
        $stmt->execute([$idMsg]);
    }
    header("Location: messages.php?user=" . ($_GET['user'] ?? ''));
    exit;
}

// -------------------------
// Supprimer message groupe
// -------------------------
if (isset($_GET['delete_group_msg'])) {
    $idMsg = $_GET['delete_group_msg'];
    $stmt = $pdo->prepare("SELECT * FROM messages_groupes WHERE id=? AND expediteur_id=?");
    $stmt->execute([$idMsg, $user_id]);
    $msg = $stmt->fetch();
    if ($msg) {
        if ($msg['fichier'] && file_exists($msg['fichier'])) unlink($msg['fichier']);
        $stmt = $pdo->prepare("DELETE FROM messages_groupes WHERE id=?");
        $stmt->execute([$idMsg]);
    }
    header("Location: messages.php?groupe=" . urlencode($_GET['groupe']));
    exit;
}

// -------------------------
// Charger message privé ou groupe pour modification
// -------------------------
$msg_edit = null;
$msg_group_edit = null;

if (isset($_GET['edit_msg'])) {
    $stmt = $pdo->prepare("SELECT * FROM messages WHERE id=? AND expediteur_id=?");
    $stmt->execute([$_GET['edit_msg'], $user_id]);
    $msg_edit = $stmt->fetch();
}

if (isset($_GET['edit_group_msg'])) {
    $stmt = $pdo->prepare("SELECT * FROM messages_groupes WHERE id=? AND expediteur_id=?");
    $stmt->execute([$_GET['edit_group_msg'], $user_id]);
    $msg_group_edit = $stmt->fetch();
}

// -------------------------
// Envoi ou modification message privé
// -------------------------
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Message privé
    if (isset($_POST['send_msg']) || isset($_POST['update_msg'])) {
        $destinataire_id = $_POST['destinataire_id'] ?? null;
        $contenu = $_POST['contenu'] ?? '';
        $fichier = $_POST['old_fichier'] ?? null;

        if (!empty($_FILES['fichier']['name'])) {
            $uploadDir = "uploads/";
            if (!is_dir($uploadDir)) mkdir($uploadDir);
            $fichier = $uploadDir . time() . "_" . basename($_FILES['fichier']['name']);
            move_uploaded_file($_FILES['fichier']['tmp_name'], $fichier);
        }

        if (isset($_POST['update_msg'])) {
            $stmt = $pdo->prepare("UPDATE messages SET contenu=?, fichier=? WHERE id=? AND expediteur_id=?");
            $stmt->execute([$contenu, $fichier, $_POST['id'], $user_id]);
            $redirect = "messages.php?user=" . ($_GET['user'] ?? '');
        } else {
            $stmt = $pdo->prepare("INSERT INTO messages (expediteur_id, destinataire_id, contenu, fichier, lu) VALUES (?, ?, ?, ?, 0)");
            $stmt->execute([$user_id, $destinataire_id, $contenu, $fichier]);
            $redirect = "messages.php?user=" . $destinataire_id;
        }

        header("Location: $redirect");
        exit;
    }

    // Message de groupe
    if (isset($_POST['send_group_msg']) || isset($_POST['update_group_msg'])) {
        $role = $_POST['role'] ?? '';
        $contenu = $_POST['contenu_group'] ?? '';
        $fichier = $_POST['old_fichier'] ?? null;

        if (!empty($_FILES['fichier_group']['name'])) {
            $uploadDir = "uploads/";
            if (!is_dir($uploadDir)) mkdir($uploadDir);
            $fichier = $uploadDir . time() . "_" . basename($_FILES['fichier_group']['name']);
            move_uploaded_file($_FILES['fichier_group']['tmp_name'], $fichier);
        }

        if (isset($_POST['update_group_msg'])) {
            $stmt = $pdo->prepare("UPDATE messages_groupes SET contenu=?, fichier=? WHERE id=? AND expediteur_id=?");
            $stmt->execute([$contenu, $fichier, $_POST['id'], $user_id]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO messages_groupes (expediteur_id, role, contenu, fichier) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user_id, $role, $contenu, $fichier]);
        }

        header("Location: messages.php?groupe=" . urlencode($role));
        exit;
    }
}

// -------------------------
// Liste des contacts (affiche tous les utilisateurs, avec compteur de non lus)
// -------------------------
$stmt = $pdo->prepare("SELECT id, nom, photo, role FROM utilisateurs WHERE id != :id ORDER BY nom ASC");
$stmt->execute(['id' => $user_id]);
$contacts = $stmt->fetchAll();

// Compter les messages non lus de chaque contact
$nonlusStmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE expediteur_id = ? AND destinataire_id = ? AND lu = 0");
foreach ($contacts as &$c) {
    $nonlusStmt->execute([$c['id'], $user_id]);
    $c['non_lus'] = (int)$nonlusStmt->fetchColumn();
}
unset($c);

// -------------------------
// Messages privés
// -------------------------
$selected_user = $_GET['user'] ?? null;
$messages = [];
$selected_contact_name = '';
if ($selected_user) {
    $update = $pdo->prepare("UPDATE messages SET lu = 1 WHERE expediteur_id = ? AND destinataire_id = ? AND lu = 0");
    $update->execute([$selected_user, $user_id]);

    $stmt = $pdo->prepare("
        SELECT m.*, u.nom AS expediteur_nom, u.photo AS expediteur_photo
        FROM messages m 
        LEFT JOIN utilisateurs u ON m.expediteur_id = u.id
        WHERE (expediteur_id=? AND destinataire_id=?) OR (expediteur_id=? AND destinataire_id=?)
        ORDER BY date_envoi ASC
    ");
    $stmt->execute([$user_id, $selected_user, $selected_user, $user_id]);
    $messages = $stmt->fetchAll();

    foreach ($contacts as $c) {
        if ($c['id'] == $selected_user) $selected_contact_name = $c['nom'];
    }
    if (!$selected_contact_name) {
        $s = $pdo->prepare("SELECT nom FROM utilisateurs WHERE id=?");
        $s->execute([$selected_user]);
        $r = $s->fetch();
        $selected_contact_name = $r ? $r['nom'] : '';
    }
}

// -------------------------
// Messages groupe
// -------------------------
$selected_groupe = $_GET['groupe'] ?? null;
$messages_groupes = [];
if ($selected_groupe) {

    // Marquer les messages du groupe comme lus quand on ouvre le groupe
    $update = $pdo->prepare("UPDATE messages_groupes SET lu = 1 WHERE role = ? AND expediteur_id != ?");
    $update->execute([$selected_groupe, $user_id]);

    $stmt = $pdo->prepare("
        SELECT m.*, u.nom AS expediteur_nom, u.photo AS expediteur_photo
        FROM messages_groupes m
        LEFT JOIN utilisateurs u ON m.expediteur_id = u.id
        WHERE m.role = ?
        ORDER BY date_envoi ASC
    ");
    $stmt->execute([$selected_groupe]);
    $messages_groupes = $stmt->fetchAll();
}

include 'header.php';
?>

<div class="container mt-4">
  <h2 class="mb-4">💬 Messagerie</h2>

  <div class="row">
    <!-- COLONNE GAUCHE -->
    <div class="col-md-3">
      <div class="card p-3" style="background:#ffebcc; height:500px; overflow-y:scroll;">
      <h5>Groupes</h5>
<?php
$roles = ['developpeur', 'coursier', 'secretaire'];
$currentUserRole = $_SESSION['user']['role'] ?? '';

foreach ($roles as $r):
    if ($currentUserRole != 'admin' && $currentUserRole != $r) continue;

    // Compter membres du groupe
    $countGroup = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE role=?");
    $countGroup->execute([$r]);
    $nbMembres = $countGroup->fetchColumn();

    // Compter messages non lus du groupe (envoyés par d'autres)
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM messages_groupes WHERE role = ? AND expediteur_id != ? AND lu = 0");
    $stmt->execute([$r, $user_id]);
    $nonLusGroup = (int)$stmt->fetchColumn();
?>
    <a href="?groupe=<?= urlencode($r) ?>" 
       class="d-block mb-2 p-2 rounded shadow-sm d-flex align-items-center justify-content-between <?= ($selected_groupe == $r) ? 'bg-info text-white' : 'bg-secondary text-white' ?>" 
       style="text-decoration:none; position:relative;">
        <span>👥 <?= ucfirst($r) ?></span>
        <div>
            <span class="badge bg-light text-dark me-2"><?= $nbMembres ?></span>
            <?php if($nonLusGroup > 0): ?>
                <span class="badge bg-danger"><?= $nonLusGroup ?></span>
            <?php endif; ?>
        </div>
    </a>
<?php endforeach; ?>
<hr>

        <h5>Contacts</h5>
        <?php foreach($contacts as $c): ?>
            <a href="?user=<?= $c['id'] ?>" class="d-block mb-2 p-2 rounded shadow-sm d-flex align-items-center <?= ($selected_user == $c['id']) ? 'bg-info text-white' : 'bg-light' ?>" style="text-decoration:none; position:relative;">
                <img src="uploads/<?= $c['photo'] ? htmlspecialchars($c['photo']) : 'default.png' ?>" style="width:35px; height:35px; border-radius:50%; margin-right:8px;">
                <span><?= htmlspecialchars($c['nom']) ?></span>
                <?php if(!empty($c['non_lus'])): ?>
                    <span class="badge bg-danger" style="position:absolute; right:10px;"><?= $c['non_lus'] ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- COLONNE DROITE -->
    <div class="col-md-9">
      <!-- PRIVÉ -->
      <?php if($selected_user): ?>
        <div class="card p-3" style="background:#e6f7ff; height:400px; overflow-y:scroll;">
            <h5>Messages avec <?= htmlspecialchars($selected_contact_name) ?></h5>
            <?php foreach($messages as $m): ?>
                <div class="d-flex justify-content-between p-2 mb-2 rounded shadow-sm bg-white">
                    <div class="d-flex align-items-start">
                        <img src="uploads/<?= $m['expediteur_photo'] ? htmlspecialchars($m['expediteur_photo']) : 'default.png' ?>" style="width:35px; height:35px; border-radius:50%; margin-right:10px;">
                        <div>
                            <strong><?= htmlspecialchars($m['expediteur_nom']) ?></strong>
                            <p><?= nl2br(htmlspecialchars($m['contenu'])) ?></p>
                            <?php if($m['fichier']): ?><a href="<?= $m['fichier'] ?>" target="_blank">📎 Voir fichier</a><?php endif; ?>
                            <small class="text-muted d-block"><?= $m['date_envoi'] ?></small>
                        </div>
                    </div>
                    <?php if($m['expediteur_id'] == $user_id): ?>
                    <div>
                        <a href="?edit_msg=<?= $m['id'] ?>&user=<?= $selected_user ?>" class="btn btn-warning btn-sm">✏️</a>
                        <a href="?delete_msg=<?= $m['id'] ?>&user=<?= $selected_user ?>" class="btn btn-danger btn-sm" onclick="return confirm('Supprimer ?')">🗑</a>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card mt-3 p-3" style="background:#e6ffe6;">
            <form method="POST" enctype="multipart/form-data">
                <?php if($msg_edit): ?>
                    <input type="hidden" name="id" value="<?= $msg_edit['id'] ?>">
                    <input type="hidden" name="old_fichier" value="<?= $msg_edit['fichier'] ?>">
                    <input type="hidden" name="update_msg" value="1">
                <?php else: ?>
                    <input type="hidden" name="destinataire_id" value="<?= $selected_user ?>">
                    <input type="hidden" name="send_msg" value="1">
                <?php endif; ?>
                <textarea name="contenu" class="form-control mb-2" required><?= $msg_edit['contenu'] ?? '' ?></textarea>
                <input type="file" name="fichier" class="form-control mb-2">
                <?php if($msg_edit && $msg_edit['fichier']): ?><small><a href="<?= $msg_edit['fichier'] ?>" target="_blank">Voir fichier</a></small><?php endif; ?>
                <button class="btn btn-primary"><?= $msg_edit ? 'Mettre à jour' : 'Envoyer' ?></button>
            </form>
        </div>
      <?php endif; ?>

      <!-- GROUPE -->
      <?php if($selected_groupe): ?>
        <div class="card p-3" style="background:#fff3e6; height:400px; overflow-y:scroll;">
            <h5>Messages du groupe <?= ucfirst(htmlspecialchars($selected_groupe)) ?></h5>
            <?php foreach($messages_groupes as $m): ?>
                <div class="d-flex justify-content-between p-2 mb-2 rounded shadow-sm bg-white">
                    <div class="d-flex align-items-start">
                        <img src="uploads/<?= $m['expediteur_photo'] ? htmlspecialchars($m['expediteur_photo']) : 'default.png' ?>" style="width:35px; height:35px; border-radius:50%; margin-right:10px;">
                        <div>
                            <strong><?= htmlspecialchars($m['expediteur_nom']) ?></strong>
                            <p><?= nl2br(htmlspecialchars($m['contenu'])) ?></p>
                            <?php if($m['fichier']): ?><a href="<?= $m['fichier'] ?>" target="_blank">📎 Voir fichier</a><?php endif; ?>
                            <small class="text-muted d-block"><?= $m['date_envoi'] ?></small>
                        </div>
                    </div>
                    <?php if($m['expediteur_id'] == $user_id): ?>
                    <div>
                        <a href="?edit_group_msg=<?= $m['id'] ?>&groupe=<?= $selected_groupe ?>" class="btn btn-warning btn-sm">✏️</a>
                        <a href="?delete_group_msg=<?= $m['id'] ?>&groupe=<?= $selected_groupe ?>" class="btn btn-danger btn-sm" onclick="return confirm('Supprimer ?')">🗑</a>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="card mt-3 p-3" style="background:#fff7e6;">
            <form method="POST" enctype="multipart/form-data">
                <?php if($msg_group_edit): ?>
                    <input type="hidden" name="id" value="<?= $msg_group_edit['id'] ?>">
                    <input type="hidden" name="old_fichier" value="<?= $msg_group_edit['fichier'] ?>">
                    <input type="hidden" name="update_group_msg" value="1">
                <?php else: ?>
                    <input type="hidden" name="role" value="<?= htmlspecialchars($selected_groupe) ?>">
                    <input type="hidden" name="send_group_msg" value="1">
                <?php endif; ?>
                <textarea name="contenu_group" class="form-control mb-2" required><?= $msg_group_edit['contenu'] ?? '' ?></textarea>
                <input type="file" name="fichier_group" class="form-control mb-2">
                <?php if($msg_group_edit && $msg_group_edit['fichier']): ?><small><a href="<?= $msg_group_edit['fichier'] ?>" target="_blank">Voir fichier</a></small><?php endif; ?>
                <button class="btn btn-primary"><?= $msg_group_edit ? 'Mettre à jour' : 'Envoyer' ?></button>
            </form>
        </div>
      <?php endif; ?>
