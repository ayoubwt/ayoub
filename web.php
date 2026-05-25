<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

$host = "localhost";
$user = "root";
$pass = "";
$db   = "Gestion_Informatique"; 

$conn = new mysqli($host, $user, $pass, $db);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("<div class='alert alert-danger'>Erreur de connexion : " . $conn->connect_error . "</div>");
}

if (isset($_GET['set_dashboard_entered'])) {
    $_SESSION['dashboard_entered'] = true;
    exit();
}

$auth_error = "";


if (isset($_POST['register'])) {
    $u = $_POST['username'];
    $p = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    $stmt = $conn->prepare("SELECT username FROM utilisateurs WHERE username = ?");
    $stmt->bind_param("s", $u);
    $stmt->execute();
    $check = $stmt->get_result();
    
    if($check->num_rows == 0) {
        $stmt_reg = $conn->prepare("INSERT INTO utilisateurs (username, password, role) VALUES (?, ?, 'user')");
        $stmt_reg->bind_param("ss", $u, $p);
        if($stmt_reg->execute()) {
            $_SESSION['user'] = $u;
            $_SESSION['role'] = 'user';
            unset($_SESSION['dashboard_entered']);
            header("Location: web.php");
            exit();
        } else {
            $auth_error = "Erreur lors de l'inscription : " . $conn->error;
        }
    } else { 
        $auth_error = "Cet utilisateur existe déjà !"; 
    }
}

if (isset($_POST['login'])) {
    $u = $_POST['username'];
    $p = $_POST['password'];
    
    $stmt = $conn->prepare("SELECT * FROM utilisateurs WHERE username = ?");
    $stmt->bind_param("s", $u);
    $stmt->execute();
    $res = $stmt->get_result();
    
    if ($res->num_rows > 0) {
        $row = $res->fetch_assoc();
        if (password_verify($p, $row['password'])) { 
            
            $_SESSION['user'] = $u; 
            $_SESSION['role'] = $row['role']; 
            unset($_SESSION['dashboard_entered']);
            
           
            if ($_SESSION['role'] === 'admin') {
                header("Location: admin.php");
                exit();
            } else {
                header("Location: web.php");
                exit();
            }
            
        } else { $auth_error = "Mot de passe incorrect !"; }
    } else { $auth_error = "Utilisateur non trouvé !"; }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: web.php");
    exit();
}

if (isset($_GET['delete_id']) && isset($_SESSION['user'])) {
    $id_del = $_GET['delete_id'];
    $stmt_del = $conn->prepare("DELETE FROM Produits_Details WHERE id_produit = ?");
    $stmt_del->bind_param("i", $id_del);
    if ($stmt_del->execute()) {
        $_SESSION['msg_success'] = "🗑️ Matériel supprimé avec succès !";
        header("Location: web.php");
        exit();
    }
}


if (isset($_POST['modifier_confirm']) && isset($_SESSION['user'])) {
    $id_mod = $_POST['id_produit'];
    $sn = $_POST['num_serie'];
    $inv = $_POST['num_inventaire'];
    $marque = $_POST['marque'];
    $ref_m = $_POST['ref_marche']; 
    $cat = $_POST['id_categorie'];
    $trib = $_POST['id_tribunal'];
    
    $stmt_up = $conn->prepare("UPDATE Produits_Details SET num_serie=?, num_inventaire=?, marque=?, ref_marche=?, id_categorie=?, id_tribunal=? WHERE id_produit=?");
    $stmt_up->bind_param("ssssiii", $sn, $inv, $marque, $ref_m, $cat, $trib, $id_mod);
    if ($stmt_up->execute()) {
        $_SESSION['msg_success'] = "🔄 Matériel mis à jour avec succès !";
    }
}

if (isset($_POST['ajouter']) && isset($_SESSION['user'])) {
    $sn = $_POST['num_serie'];
    $inv = $_POST['num_inventaire'];
    $marque = $_POST['marque'];
    $ref_m = $_POST['ref_marche']; 
    $cat = $_POST['id_categorie'];
    $trib = $_POST['id_tribunal'];

    $stmt_ins = $conn->prepare("INSERT INTO Produits_Details (num_serie, num_inventaire, marque, ref_marche, id_categorie, id_tribunal) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt_ins->bind_param("ssssii", $sn, $inv, $marque, $ref_m, $cat, $trib);
    if ($stmt_ins->execute()) {
        $_SESSION['msg_success'] = "✅ Matériel ajouté avec succès !";
    }
}

$total_materiel = $conn->query("SELECT COUNT(*) as total FROM Produits_Details")->fetch_assoc()['total'];
$total_tribunaux = $conn->query("SELECT COUNT(*) as total FROM Tribunaux")->fetch_assoc()['total'];


$sql_inv = "SELECT i.marque, i.quantite_min, c.nom_categorie, COUNT(p.id_produit) as stock_actuel 
            FROM Inventaire i 
            LEFT JOIN Produits_Details p ON i.marque = p.marque 
            LEFT JOIN Categories_Materiel c ON p.id_categorie = c.id_categorie 
            GROUP BY i.marque, i.quantite_min, c.nom_categorie";
$res_inv = $conn->query($sql_inv);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Direction Provinciale Safi - Gestion IT</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root { --sidebar-width: 260px; --primary-color: #1e3a8a; --gold: #d4af37; }
        body { background-color: #f1f5f9; font-family: 'Segoe UI', sans-serif; overflow-x: hidden; margin: 0; }
        
        .hero-poster {
            height: 100vh;
            width: 100%;
            background: linear-gradient(rgba(15, 23, 42, 0.9), rgba(15, 23, 42, 0.9)), 
                        url('https://images.unsplash.com/photo-1589829545856-d10d557cf95f?auto=format&fit=crop&w=1920&q=80');
            background-size: cover;
            background-position: center;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: white;
            position: fixed;
            top: 0; left: 0;
            z-index: 20000;
            transition: transform 0.8s cubic-bezier(0.77, 0, 0.175, 1);
        }
        .hero-poster.hide { transform: translateY(-100%); display: none !important; }
        .hero-content { 
            backdrop-filter: blur(10px); background: rgba(255, 255, 255, 0.05);
            padding: 3.5rem; border-radius: 2rem; border: 1px solid rgba(212, 175, 55, 0.3);
        }
        
        .sidebar { width: var(--sidebar-width); background: #1e293b; height: 100vh; position: fixed; left: 0; top: 0; color: white; padding: 1.5rem; z-index: 1000; }
        .main-content { margin-left: var(--sidebar-width); padding: 2rem; opacity: 0; transition: 1s; }
        .main-content.show { opacity: 1; }
        
        .auth-overlay { position: fixed; inset: 0; background: #0f172a; z-index: 15000; display: flex; align-items: center; justify-content: center; }
        .auth-card { background: white; padding: 2.5rem; border-radius: 1.5rem; width: 100%; max-width: 400px; border-top: 5px solid var(--gold); }
        
        .stat-card { border: none; border-radius: 1rem; background: white; transition: 0.3s; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .stat-card:hover { transform: translateY(-5px); }
        .nav-link { color: #94a3b8; border-radius: 0.5rem; margin-bottom: 0.5rem; }
        .nav-link:hover, .nav-link.active { background: #334155; color: white; }
        .table-container { background: white; border-radius: 1rem; padding: 1.5rem; }
        .inv-alerte { border: 2px solid #ef4444 !important; background-color: #fef2f2; }
        .no-scroll { overflow: hidden; }
    </style>
</head>
<body class="<?php echo !isset($_SESSION['dashboard_entered']) ? 'no-scroll' : ''; ?>">

<?php if (isset($_SESSION['user']) && !isset($_SESSION['dashboard_entered'])): ?>
<div id="heroPoster" class="hero-poster">
    <div class="hero-content">
        <h5 class="text-uppercase mb-2" style="letter-spacing: 3px; color: var(--gold);">Royaume du Maroc</h5>
        <h1 class="display-4 fw-bold mb-0">Ministère de la Justice</h1>
        <h3 class="mb-4 fw-light">Direction Provinciale de Safi</h3>
        <div style="width: 60px; height: 3px; background: var(--gold); margin: 20px auto;"></div>
        <p class="lead mb-4">Système de gestion du parc informatique et des stocks.</p>
        <button onclick="enterDashboard()" class="btn btn-outline-light btn-lg px-5 rounded-pill fw-bold border-2">
            Entrer au Dashboard <i class="bi bi-arrow-right ms-2"></i>
        </button>
    </div>
</div>
<?php endif; ?>

<?php if (!isset($_SESSION['user'])): ?>
    <div class="auth-overlay">
        <div class="auth-card shadow-lg">
            <div class="text-center mb-4">
                <i class="bi bi-shield-lock-fill text-warning display-4"></i>
                <h2 class="fw-bold mt-2" id="auth-title" style="color: #1e293b;">Connexion</h2>
            </div>
            <?php if($auth_error) echo "<div class='alert alert-danger small text-center'>$auth_error</div>"; ?>
            
            <form method="POST">
                <div class="mb-3">
                    <label class="small fw-bold">Utilisateur (Username)</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="mb-4">
                    <label class="small fw-bold">Mot de passe</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" name="login" id="auth-btn" class="btn btn-primary w-100 py-2 fw-bold" style="background: var(--primary-color);">Accéder</button>
            </form>
            <div class="text-center mt-3">
                <a href="javascript:void(0)" onclick="toggleAuth()" id="toggle-link" class="text-muted small">S'inscrire</a>
            </div>
        </div>
    </div>
<?php else: ?>

    <div class="sidebar">
        <div class="mb-5 px-2">
            <h4 class="fw-bold text-white"><i class="bi bi-cpu-fill me-2 text-primary"></i>IT Safi</h4>
            <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <span class="badge bg-danger text-uppercase w-100 mt-2 py-2">Mode Admin Active</span>
            <?php endif; ?>
        </div>
        <nav class="nav flex-column">
            <a class="nav-link active" href="#"><i class="bi bi-speedometer2 me-2"></i> Dashboard</a>
            <a class="nav-link" href="#inventaire-section" onclick="scrollToStock(event)"><i class="bi bi-box-seam me-2"></i> Inventaire</a>
            <a class="nav-link" href="#ajout-section"><i class="bi bi-plus-circle me-2"></i> Ajouter Ressource</a>
            
            <?php if(isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                <a class="nav-link text-warning fw-bold mt-3" href="admin.php"><i class="bi bi-shield-shaded me-2"></i> Retour Panel Admin</a>
            <?php endif; ?>
            
            <div class="mt-5 pt-3 border-top border-secondary">
                <a class="nav-link text-danger" href="?logout=1"><i class="bi bi-door-open me-2"></i> Déconnexion</a>
            </div>
        </nav>
    </div>

    <div id="mainUI" class="main-content <?php echo isset($_SESSION['dashboard_entered']) ? 'show' : ''; ?>">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="fw-bold mb-0">Direction Provinciale - Safi</h2>
                <p class="text-muted small">Gestion du parc informatique</p>
            </div>
            <div class="badge bg-white text-dark p-2 px-3 border shadow-sm rounded-pill">
                <i class="bi bi-person-fill text-primary me-1"></i> <?php echo $_SESSION['user']; ?> 
                <span class="badge bg-light text-muted ms-1 text-uppercase" style="font-size: 10px;"><?php echo $_SESSION['role'] ?? 'user'; ?></span>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-4">
                <div class="stat-card p-4 d-flex align-items-center">
                    <div class="bg-primary bg-opacity-10 p-3 rounded-3 me-3 text-primary"><i class="bi bi-pc-display fs-3"></i></div>
                    <div><h3 class="fw-bold mb-0"><?php echo $total_materiel; ?></h3><small class="text-muted fw-bold">MATÉRIELS</small></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card p-4 d-flex align-items-center border-start border-success border-4">
                    <div class="bg-success bg-opacity-10 p-3 rounded-3 me-3 text-success"><i class="bi bi-building fs-3"></i></div>
                    <div><h3 class="fw-bold mb-0"><?php echo $total_tribunaux; ?></h3><small class="text-muted fw-bold">TRIBUNAUX</small></div>
                </div>
            </div>
        </div>

        <div id="inventaire-section" class="mb-5 p-4 rounded-4 bg-white border shadow-sm">
            <h5 class="fw-bold mb-4">📊 Alertes de Stock</h5>
            <div class="row">
                <?php $res_inv->data_seek(0); while($inv = $res_inv->fetch_assoc()): $low = ($inv['stock_actuel'] < $inv['quantite_min']); ?>
                <div class="col-md-3 mb-3">
                    <div class="card p-3 border-0 bg-light <?php echo $low ? 'inv-alerte' : ''; ?>">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold small text-uppercase">
                                <?php echo ($inv['nom_categorie'] ?? 'MATÉRIEL') . " - " . $inv['marque']; ?>
                            </span>
                            <span class="badge <?php echo $low ? 'bg-danger' : 'bg-dark'; ?>">Seuil: <?php echo $inv['quantite_min']; ?></span>
                        </div>
                        <h2 class="fw-bold mb-0 <?php echo $low ? 'text-danger' : 'text-primary'; ?>"><?php echo $inv['stock_actuel']; ?></h2>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4" id="ajout-section">
                <div class="table-container shadow-sm border mb-4 sticky-top" style="top: 20px;">
                    <h5 class="fw-bold mb-4">Nouvel Ressource</h5>
                    <form method="POST">
                        <div class="mb-3"><label class="small fw-bold">S/N (N° de Série)</label><input type="text" name="num_serie" class="form-control bg-light" required></div>
                        <div class="mb-3"><label class="small fw-bold text-primary">Numéro Inventaire</label><input type="text" name="num_inventaire" class="form-control border-primary" placeholder="Saisir n° inventaire..."></div>
                        <div class="mb-3"><label class="small fw-bold">Marque</label><input type="text" name="marque" class="form-control bg-light" required></div>
                        <div class="mb-3"><label class="small fw-bold text-success">Référence Marché</label><input type="text" name="ref_marche" class="form-control border-success" placeholder="ex: 12/2024/DPS"></div>
                        <div class="mb-3">
                            <label class="small fw-bold">Catégorie</label>
                            <select name="id_categorie" class="form-select bg-light"><?php $cats=$conn->query("SELECT * FROM Categories_Materiel"); while($c=$cats->fetch_assoc()) echo "<option value='{$c['id_categorie']}'>{$c['nom_categorie']}</option>"; ?></select>
                        </div>
                        <div class="mb-4">
                            <label class="small fw-bold">Tribunal</label>
                            <select name="id_tribunal" class="form-select bg-light" required><option value="">Choisir...</option><?php $tribs=$conn->query("SELECT * FROM Tribunaux"); while($t=$tribs->fetch_assoc()) echo "<option value='{$t['id_tribunal']}'>{$t['nom_tribunal']}</option>"; ?></select>
                        </div>
                        <button type="submit" name="ajouter" class="btn btn-primary w-100 py-2 shadow-sm fw-bold">Enregistrer</button>
                    </form>
                </div>
            </div>
            <div class="col-md-8">
                <div class="table-container shadow-sm border">
                    <h5 class="fw-bold mb-4">Base de Données Ressources</h5>
                    <table id="mainTable" class="table table-hover align-middle w-100">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>S/N</th>
                                <th>Inventaire</th> 
                                <th>Marque / Marché</th>
                                <th>Tribunal</th>
                                <th>Date d'entrée</th> 
                                <th class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $res_list = $conn->query("SELECT p.*, t.nom_tribunal FROM Produits_Details p LEFT JOIN Tribunaux t ON p.id_tribunal = t.id_tribunal ORDER BY p.id_produit DESC");
                            while($row = $res_list->fetch_assoc()): ?>
                                <tr>
                                    <td class="text-muted">#<?php echo $row['id_produit']; ?></td>
                                    <td><span class="badge bg-light text-dark border"><?php echo $row['num_serie']; ?></span></td>
                                    <td class="fw-bold text-primary"><?php echo $row['num_inventaire'] ?: '-'; ?></td> 
                                    <td>
                                        <div class="fw-bold"><?php echo $row['marque']; ?></div>
                                        <div class="small text-success fw-bold"><?php echo $row['ref_marche'] ?: 'SANS MARCHÉ'; ?></div>
                                    </td>
                                    <td><small class="fw-bold text-muted"><?php echo $row['nom_tribunal'] ?? 'N/A'; ?></small></td>
                                    <td><small class="text-muted"><?php echo isset($row['date_ajout']) ? date('d/m/Y', strtotime($row['date_ajout'])) : '--/--/--'; ?></small></td>
                                    <td class="text-center">
                                        <button class="btn btn-link text-primary p-0 me-2" data-bs-toggle="modal" data-bs-target="#editModal<?php echo $row['id_produit']; ?>">
                                            <i class="bi bi-pencil-square fs-5"></i>
                                        </button>
                                        <button onclick="confirmDelete(<?php echo $row['id_produit']; ?>)" class="btn btn-link text-danger p-0">
                                            <i class="bi bi-trash3-fill fs-5"></i>
                                        </button>
                                    </td>
                                </tr>

                                <div class="modal fade" id="editModal<?php echo $row['id_produit']; ?>" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog">
                                        <div class="modal-content">
                                            <div class="modal-header">
                                                <h5 class="modal-title fw-bold">Modifier l'Asset #<?php echo $row['id_produit']; ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <form method="POST">
                                                <div class="modal-body">
                                                    <input type="hidden" name="id_produit" value="<?php echo $row['id_produit']; ?>">
                                                    <div class="mb-3">
                                                        <label class="small fw-bold">S/N</label>
                                                        <input type="text" name="num_serie" class="form-control" value="<?php echo $row['num_serie']; ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="small fw-bold text-primary">Numéro Inventaire</label>
                                                        <input type="text" name="num_inventaire" class="form-control border-primary" value="<?php echo $row['num_inventaire']; ?>">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="small fw-bold">Marque</label>
                                                        <input type="text" name="marque" class="form-control" value="<?php echo $row['marque']; ?>" required>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="small fw-bold text-success">Référence Marché</label>
                                                        <input type="text" name="ref_marche" class="form-control border-success" value="<?php echo $row['ref_marche']; ?>">
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="small fw-bold">Catégorie</label>
                                                        <select name="id_categorie" class="form-select">
                                                            <?php 
                                                            $cats2 = $conn->query("SELECT * FROM Categories_Materiel");
                                                            while($c2 = $cats2->fetch_assoc()): ?>
                                                                <option value="<?php echo $c2['id_categorie']; ?>" <?php echo ($c2['id_categorie'] == $row['id_categorie']) ? 'selected' : ''; ?>>
                                                                    <?php echo $c2['nom_categorie']; ?>
                                                                </option>
                                                            <?php endwhile; ?>
                                                        </select>
                                                    </div>
                                                    <div class="mb-3">
                                                        <label class="small fw-bold">Tribunal</label>
                                                        <select name="id_tribunal" class="form-select">
                                                            <?php 
                                                            $tribs2 = $conn->query("SELECT * FROM Tribunaux");
                                                            while($t2 = $tribs2->fetch_assoc()): ?>
                                                                <option value="<?php echo $t2['id_tribunal']; ?>" <?php echo ($t2['id_tribunal'] == $row['id_tribunal']) ? 'selected' : ''; ?>>
                                                                    <?php echo $t2['nom_tribunal']; ?>
                                                                </option>
                                                            <?php endwhile; ?>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                                                    <button type="submit" name="modifier_confirm" class="btn btn-primary fw-bold">Mettre à jour</button>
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
    </div>
<?php endif; ?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(() => {
    $('#mainTable').DataTable({
        language: { url: '//cdn.datatables.net/plug-ins/1.13.4/i18n/fr-FR.json' },
        pageLength: 10
    });

    <?php if(isset($_SESSION['msg_success'])): ?>
        Swal.fire({ icon: 'success', title: 'Réussi', text: '<?php echo $_SESSION['msg_success']; ?>', timer: 2000, showConfirmButton: false });
        <?php unset($_SESSION['msg_success']); ?>
    <?php endif; ?>
});

function enterDashboard() {
    const poster = document.getElementById('heroPoster');
    const main = document.getElementById('mainUI');
    
    fetch('?set_dashboard_entered=1');

    poster.classList.add('hide');
    main.classList.add('show');
    document.body.classList.remove('no-scroll');
}

function scrollToStock(e) {
    e.preventDefault();
    document.querySelector('#inventaire-section').scrollIntoView({ behavior: 'smooth' });
}

function confirmDelete(id) {
    Swal.fire({
        title: 'Supprimer ?',
        text: "Cette action est irréversible !",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Oui, supprimer'
    }).then((result) => {
        if (result.isConfirmed) window.location.href = "?delete_id=" + id;
    })
}

function toggleAuth() {
    const title = document.getElementById('auth-title');
    const btn = document.getElementById('auth-btn');
    const link = document.getElementById('toggle-link');

    if (btn.name === 'login') {
        title.innerText = 'Inscription'; btn.name = 'register'; btn.innerText = "Créer mon compte"; link.innerText = "Déjà inscrit ? Login";
    } else {
        title.innerText = 'Connexion'; btn.name = 'login'; btn.innerText = "Accéder"; link.innerText = "S'inscrire";
    }
}
</script>
</body>
</html>