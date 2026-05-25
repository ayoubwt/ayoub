<?php

session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);


if (!isset($_SESSION['user']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php"); 
    exit();
}

$host = "localhost";
$user = "root";
$pass = "";
$db   = "Gestion_Informatique"; 

$conn = new mysqli($host, $user, $pass, $db);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}


if (isset($_GET['download_backup'])) {
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="backup_justice_db_' . date('Y-m-d') . '.sql"');
    
    $tables = array();
    $result = $conn->query("SHOW TABLES");
    while($row = $result->fetch_row()) { $tables[] = $row[0]; }
    
    $return = "";
    foreach($tables as $table) {
        $result = $conn->query("SELECT * FROM " . $table);
        $num_fields = $result->field_count;
        
        $return .= "DROP TABLE IF EXISTS " . $table . ";";
        $row2 = $conn->query("SHOW CREATE TABLE " . $table)->fetch_row();
        $return .= "\n\n" . $row2[1] . ";\n\n";
        
        for ($i = 0; $i < $num_fields; $i++) {
            while($row = $result->fetch_row()) {
                $return .= "INSERT INTO " . $table . " VALUES(";
                for($j=0; $j<$num_fields; $j++) {
                    $row[$j] = addslashes($row[$j]);
                    if (isset($row[$j])) { $return.= '"'.$row[$j].'"' ; } else { $return.= '""'; }
                    if ($j<($num_fields-1)) { $return.= ','; }
                }
                $return.= ");\n";
            }
        }
        $return.="\n\n\n";
    }
    echo $return;
    exit();
}


if (isset($_GET['action']) && $_GET['action'] === 'approuver') {
    $uid = intval($_GET['uid']);
    $conn->query("UPDATE utilisateurs SET statut='approuve' WHERE id=$uid");
    $_SESSION['msg_admin'] = "✅ Compte approuvé avec succès !";
    header("Location: admin.php");
    exit();
}


if (isset($_GET['action']) && $_GET['action'] === 'refuser') {
    $uid = intval($_GET['uid']);
    $conn->query("UPDATE utilisateurs SET statut='refuse' WHERE id=$uid");
    $_SESSION['msg_admin'] = "❌ Inscription refusée !";
    header("Location: admin.php");
    exit();
}


if (isset($_POST['add_tribunal'])) {
    $nom_t = $conn->real_escape_string($_POST['nom_tribunal']);
    $conn->query("INSERT INTO Tribunaux (nom_tribunal) VALUES ('$nom_t')");
    $_SESSION['msg_admin'] = "🏢 Tribunal ajouté avec succès !";
}


if (isset($_POST['modifier_tribunal_confirm'])) {
    $id_mod = intval($_POST['id_tribunal']);
    $nom_mod = $conn->real_escape_string($_POST['nom_tribunal']);
    $conn->query("UPDATE Tribunaux SET nom_tribunal='$nom_mod' WHERE id_tribunal=$id_mod");
    $_SESSION['msg_admin'] = "🔄 Tribunal mis à jour avec succès !";
}


if (isset($_GET['del_tribunal'])) {
    $id_del = intval($_GET['del_tribunal']);
    $conn->query("DELETE FROM Tribunaux WHERE id_tribunal=$id_del");
    $_SESSION['msg_admin'] = "🗑️ Tribunal supprimé avec succès !";
    header("Location: admin.php");
    exit();
}


if (isset($_POST['update_role'])) {
    $uid = intval($_POST['user_id']);
    $new_role = $_POST['new_role'];
    $conn->query("UPDATE utilisateurs SET role='$new_role' WHERE id=$uid");
    $_SESSION['msg_admin'] = "🔄 Privilèges mis à jour !";
}


if (isset($_GET['del_user'])) {
    $uid = intval($_GET['del_user']);
    $conn->query("DELETE FROM utilisateurs WHERE id=$uid");
    $_SESSION['msg_admin'] = "🗑️ Compte supprimé !";
    header("Location: admin.php");
    exit();
}


$count_mat = $conn->query("SELECT COUNT(*) as total FROM Produits_Details")->fetch_assoc()['total'];
$count_users = $conn->query("SELECT COUNT(*) as total FROM utilisateurs WHERE statut='approuve'")->fetch_assoc()['total'];
$count_demandes = $conn->query("SELECT COUNT(*) as total FROM utilisateurs WHERE statut='en_attente'")->fetch_assoc()['total'];
$count_tribs = $conn->query("SELECT COUNT(*) as total FROM Tribunaux")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Espace Supervision - DP Laâyoune</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root { --admin-bg: #0f172a; --gold: #d4af37; --sidebar-w: 280px; }
        body { background-color: #f1f5f9; font-family: 'Segoe UI', sans-serif; }
        .sidebar { width: var(--sidebar-w); background: var(--admin-bg); height: 100vh; position: fixed; left: 0; top: 0; color: white; padding: 2rem 1rem; z-index: 1000; }
        .sidebar .nav-link { color: #94a3b8; padding: 0.8rem 1rem; border-radius: 0.5rem; margin-bottom: 0.3rem; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: #1e293b; color: var(--gold); }
        .main-panel { margin-left: var(--sidebar-w); padding: 2.5rem; }
        .admin-card { background: white; border-radius: 1rem; border: none; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1); padding: 1.5rem; }
        .stat-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; }
    </style>
</head>
<body>

    <div class="sidebar">
        <div class="text-center mb-4">
            <i class="bi bi-shield-lock-fill text-warning display-5"></i>
            <h5 class="mt-2 fw-bold text-white">CONTROL PANEL</h5>
            <small class="text-muted">DP JUSTICE - LAÂYOUNE</small>
        </div>
        <nav class="nav flex-column">
            <a href="#" class="nav-link active"><i class="bi bi-sliders me-2"></i> Console Principale</a>
            <a href="#tribunaux-section" class="nav-link"><i class="bi bi-building me-2"></i> Les Tribunaux</a>
            <a href="web.php" class="nav-link"><i class="bi bi-pc-display me-2"></i> Vue Utilisateur</a>
            <div class="border-top border-secondary my-4"></div>
            <a href="?download_backup=1" class="btn btn-warning text-dark fw-bold mx-2 shadow-sm mb-3"><i class="bi bi-cloud-download-fill me-2"></i> Sauvegarde DB (.SQL)</a>
            <a href="web.php?logout=1" class="nav-link text-danger"><i class="bi bi-power me-2"></i> Déconnexion</a>
        </nav>
    </div>

    <div class="main-panel">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div>
                <h2 class="fw-bold text-slate-800">Supervision Globale du Système 🛡️</h2>
                <p class="text-muted small">Pilotage des accès, du parc informatique et configuration administrative.</p>
            </div>
            <div class="badge bg-dark p-3 px-4 rounded-pill">
                <i class="bi bi-person-circle text-warning me-2"></i> Admin: <span class="text-warning fw-bold"><?php echo htmlspecialchars($_SESSION['user']); ?></span>
            </div>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-md-3">
                <div class="admin-card d-flex align-items-center border-start border-warning border-4">
                    <div class="stat-icon bg-warning bg-opacity-10 text-warning me-3"><i class="bi bi-clock-history fs-3"></i></div>
                    <div><h3 class="fw-bold mb-0"><?php echo $count_demandes; ?></h3><small class="text-muted fw-bold">DEMANDES</small></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="admin-card d-flex align-items-center border-start border-success border-4">
                    <div class="stat-icon bg-success bg-opacity-10 text-success me-3"><i class="bi bi-people-fill fs-3"></i></div>
                    <div><h3 class="fw-bold mb-0"><?php echo $count_users; ?></h3><small class="text-muted fw-bold">COMPTES ACTIFS</small></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="admin-card d-flex align-items-center border-start border-primary border-4">
                    <div class="stat-icon bg-primary bg-opacity-10 text-primary me-3"><i class="bi bi-pc-display fs-3"></i></div>
                    <div><h3 class="fw-bold mb-0"><?php echo $count_mat; ?></h3><small class="text-muted fw-bold">MATÉRIELS</small></div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="admin-card d-flex align-items-center border-start border-info border-4">
                    <div class="stat-icon bg-info bg-opacity-10 text-info me-3"><i class="bi bi-building fs-3"></i></div>
                    <div><h3 class="fw-bold mb-0"><?php echo $count_tribs; ?></h3><small class="text-muted fw-bold">TRIBUNAUX</small></div>
                </div>
            </div>
        </div>

        <div class="admin-card mb-5 border-top border-warning border-3 shadow-sm">
            <h5 class="fw-bold mb-4 text-warning"><i class="bi bi-person-plus-fill me-2"></i> Inscriptions en attente d'approbation</h5>
            <table class="table table-hover align-middle">
                <thead class="table-light">
                    <tr><th>Username</th><th>Statut</th><th class="text-center" style="width: 250px;">Décision Admin</th></tr>
                </thead>
                <tbody>
                    <?php 
                    $demandes = $conn->query("SELECT * FROM utilisateurs WHERE statut='en_attente' ORDER BY id DESC");
                    if($demandes->num_rows == 0) echo "<tr><td colspan='3' class='text-center text-muted py-3'>🎉 Aucune demande d'inscription en attente.</td></tr>";
                    while($d = $demandes->fetch_assoc()): ?>
                    <tr>
                        <td class="fw-bold text-secondary"><?php echo htmlspecialchars($d['username']); ?></td>
                        <td><span class="badge bg-warning text-dark text-uppercase">En attente</span></td>
                        <td class="text-center">
                            <a href="?action=approuver&uid=<?php echo $d['id']; ?>" class="btn btn-success btn-sm px-3 fw-bold rounded-pill me-2"><i class="bi bi-check-lg"></i> Accepter</a>
                            <button onclick="confirmRefuser(<?php echo $d['id']; ?>)" class="btn btn-danger btn-sm px-3 fw-bold rounded-pill"><i class="bi bi-x-lg"></i> Refuser</button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div id="tribunaux-section" class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="admin-card border-top border-primary border-3">
                    <h5 class="fw-bold mb-3"><i class="bi bi-plus-circle-fill text-primary me-2"></i>Ajouter un Tribunal</h5>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="small fw-bold">Nom du Tribunal</label>
                            <input type="text" name="nom_tribunal" class="form-control" placeholder="ex: Tribunal de Première Instance" required>
                        </div>
                        <button type="submit" name="add_tribunal" class="btn btn-primary w-100 fw-bold shadow-sm">Enregistrer le المقر</button>
                    </form>
                </div>
            </div>
            <div class="col-md-8">
                <div class="admin-card">
                    <h5 class="fw-bold mb-3"><i class="bi bi-building-gear text-secondary me-2"></i>Registre des juridictions connectées</h5>
                    <table class="table table-sm align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>ID</th>
                                <th>Nom du Tribunal</th>
                                <th class="text-end" style="width: 120px;">Action</th> </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $tlist = $conn->query("SELECT * FROM Tribunaux ORDER BY id_tribunal DESC");
                            while($t = $tlist->fetch_assoc()): ?>
                                <tr>
                                    <td><small class='text-muted'>#<?php echo $t['id_tribunal']; ?></small></td>
                                    <td class='fw-bold text-dark'><php><?php echo htmlspecialchars($t['nom_tribunal']); ?></php></td>
                                    <td class="text-end">
                                        <button class="btn btn-link text-primary p-0 me-2" data-bs-toggle="modal" data-bs-target="#editTribModal<?php echo $t['id_tribunal']; ?>">
                                            <i class="bi bi-pencil-square fs-5"></i>
                                        </button>
                                        <button onclick="confirmDeleteTribunal(<?php echo $t['id_tribunal']; ?>)" class="btn btn-link text-danger p-0">
                                            <i class="bi bi-trash3 fs-5"></i>
                                        </button>
                                    </td>
                                </tr>

                                <div class="modal fade" id="editTribModal<?php echo $t['id_tribunal']; ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">Modifier le Tribunal #<?php echo $t['id_tribunal']; ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body text-start">
                                                    <input type="hidden" name="id_tribunal" value="<?php echo $t['id_tribunal']; ?>">
                                                    <div class="mb-3">
                                                        <label class="small fw-bold mb-2">Nom du Tribunal</label>
                                                        <input type="text" name="nom_tribunal" class="form-control" value="<?php echo htmlspecialchars($t['nom_tribunal']); ?>" required>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                                    <button type="submit" name="modifier_tribunal_confirm" class="btn btn-primary fw-bold">Mettre à jour</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="admin-card shadow-sm">
            <h5 class="fw-bold mb-4"><i class="bi bi-people-fill text-primary me-2"></i>Registre Général des Utilisateurs</h5>
            <table id="adminUsersTable" class="table table-hover align-middle w-100">
                <thead class="table-light">
                    <tr><th>ID</th><th>Utilisateur</th><th>Rôle</th><th>État</th><th>Changer Privilèges</th><th class="text-end">Action</th></tr>
                </thead>
                <tbody>
                    <?php 
                    $ulist = $conn->query("SELECT * FROM utilisateurs WHERE statut != 'en_attente' ORDER BY id DESC");
                    while($u = $ulist->fetch_assoc()): ?>
                    <tr>
                        <td class="text-muted">#<?php echo $u['id']; ?></td>
                        <td class="fw-bold"><?php echo htmlspecialchars($u['username']); ?></td>
                        <td><span class="badge <?php echo $u['role'] === 'admin' ? 'bg-danger' : 'bg-dark'; ?> text-uppercase px-3"><?php echo htmlspecialchars($u['role']); ?></span></td>
                        <td><span class="badge <?php echo $u['statut'] === 'approuve' ? 'bg-success' : 'bg-danger'; ?> rounded-pill px-3"><?php echo $u['statut'] === 'approuve' ? 'Actif' : 'Refusé'; ?></span></td>
                        <td>
                            <form method="POST" class="d-inline-flex gap-2">
                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>"><input type="hidden" name="u_name" value="<?php echo htmlspecialchars($u['username']); ?>">
                                <select name="new_role" class="form-select form-select-sm" style="width: 120px;">
                                    <option value="user" <?php echo $u['role'] === 'user' ? 'selected' : ''; ?>>Utilisateur</option>
                                    <option value="admin" <?php echo $u['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                </select>
                                <button type="submit" name="update_role" class="btn btn-sm btn-secondary">Changer</button>
                            </form>
                        </td>
                        <td class="text-end">
                            <?php if($u['username'] !== $_SESSION['user']): ?>
                                <button onclick="delUser(<?php echo $u['id']; ?>)" class="btn btn-link text-danger p-0"><i class="bi bi-trash3 fs-5"></i></button>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <script>
$(document).ready(function() {
    $('#adminUsersTable').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json' }
    });

    <?php if(isset($_SESSION['msg_admin'])): ?>
        Swal.fire({ icon: 'success', title: 'Admin System', text: '<?php echo $_SESSION['msg_admin']; ?>', timer: 2000, showConfirmButton: false });
        <?php unset($_SESSION['msg_admin']); ?>
    <?php endif; ?>
});


function confirmDeleteTribunal(id) {
    Swal.fire({
        title: 'Supprimer ce tribunal ?',
        text: "Voulez-vous vraiment supprimer cette juridiction ?",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Oui, supprimer',
        cancelButtonText: 'Annuler'
    }).then((result) => { if (result.isConfirmed) window.location.href = "?del_tribunal=" + id; });
}

function confirmRefuser(id) {
    Swal.fire({
        title: 'Refuser l\'inscription ?',
        text: "L'utilisateur ne pourra pas accéder à l'application.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Oui, refuser'
    }).then((result) => { if (result.isConfirmed) window.location.href = "?action=refuser&uid=" + id; });
}

function delUser(id) {
    Swal.fire({
        title: 'Supprimer définitivement ?',
        text: "Cette action va effacer complètement le compte de la base de données.",
        icon: 'error',
        showCancelButton: true,
        confirmButtonColor: '#1e293b',
        confirmButtonText: 'Oui, supprimer'
    }).then((result) => { if (result.isConfirmed) window.location.href = "?del_user=" + id; });
}
</script>
</body>
</html>