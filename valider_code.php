<?php
// Définit le type de contenu pour afficher un HTML propre
header('Content-Type: text/html; charset=utf-8');

// =========================================================
// 1. CONFIGURATION DE LA BASE DE DONNÉES (À MODIFIER !)
// =========================================================
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'utilisateur_db'); // Remplacez par votre utilisateur
define('DB_PASSWORD', 'mot_de_passe_db'); // Remplacez par votre mot de passe
define('DB_NAME', 'votre_base_de_donnees'); // Remplacez par le nom de votre DB

// =========================================================
// 2. LOGIQUE DE SÉCURITÉ DE VÉRIFICATION
// =========================================================

// Récupère le code de validation à partir du paramètre 'code' dans l'URL
$code_validation = isset($_GET['code']) ? trim($_GET['code']) : '';

// ---------------------------------------------------------
// Connexion à la base de données
// ---------------------------------------------------------
$mysqli = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Vérifie la connexion
if ($mysqli->connect_errno) {
    die(afficher_message_validation("❌ ERREUR DE CONNEXION", "Impossible de se connecter à la base de données : " . $mysqli->connect_error, "danger"));
}

// ---------------------------------------------------------
// Validation du format du code
// ---------------------------------------------------------
if (empty($code_validation) || strlen($code_validation) !== 5) {
    afficher_message_validation("❌ CODE INVALIDE", "Le format du code est incorrect.", "danger");
    $mysqli->close();
    exit();
}

// ---------------------------------------------------------
// Requête sécurisée pour vérifier et récupérer le code
// ---------------------------------------------------------
$stmt = $mysqli->prepare("SELECT type_gain, statut FROM codes_gagnants WHERE code_unique = ?");
$stmt->bind_param("s", $code_validation);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    // Code non trouvé dans la base de données (probablement un faux code)
    afficher_message_validation("⚠️ CODE INCONNU", "Ce code de validation n'existe pas.", "warning");
} else {
    $stmt->bind_result($type_gain, $statut);
    $stmt->fetch();

    if ($statut === 'UTILISE') {
        // Code déjà utilisé
        afficher_message_validation("❌ CODE DÉJÀ UTILISÉ", "Ce code pour " . strtoupper($type_gain) . " a déjà été validé le " . $date_utilisation . ".", "danger");
    } else {
        // Code valide et non utilisé : MARQUAGE COMME UTILISÉ
        $update_stmt = $mysqli->prepare("UPDATE codes_gagnants SET statut = 'UTILISE', date_utilisation = NOW() WHERE code_unique = ?");
        $update_stmt->bind_param("s", $code_validation);

        if ($update_stmt->execute()) {
            // Succès de la validation
            afficher_message_validation("✅ VALIDATION RÉUSSIE !", "Gain validé pour : <strong>" . strtoupper($type_gain) . "</strong>.", "success", $code_validation);
        } else {
            // Échec de la mise à jour (très rare)
            afficher_message_validation("⚠️ ERREUR SYSTÈME", "Impossible de marquer le code comme utilisé. Veuillez contacter le support.", "warning");
        }
        $update_stmt->close();
    }
}

$stmt->close();
$mysqli->close();


// =========================================================
// 3. FONCTION D'AFFICHAGE DU MESSAGE (POUR LE CAISSIER)
// =========================================================

/**
 * Affiche une page HTML simple pour informer le caissier du statut du code.
 */
function afficher_message_validation($titre, $message, $type, $code = '') {
    // Styles basiques pour l'affichage mobile/caisse
    $style = "";
    if ($type === 'success') {
        $style = "background-color: #d4edda; color: #155724; border-color: #c3e6cb;";
    } elseif ($type === 'danger') {
        $style = "background-color: #f8d7da; color: #721c24; border-color: #f5c6cb;";
    } else {
        $style = "background-color: #fff3cd; color: #856404; border-color: #ffeeba;";
    }

    echo "
    <!DOCTYPE html>
    <html lang='fr'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Validation Code | $titre</title>
        <style>
            body { font-family: sans-serif; margin: 20px; text-align: center; }
            .alert { 
                padding: 20px; 
                margin: 20px auto; 
                border: 1px solid; 
                border-radius: .25rem; 
                max-width: 400px;
                $style
            }
            h1 { font-size: 1.5em; margin-top: 0; }
            strong { font-size: 1.2em; }
        </style>
    </head>
    <body>
        <div class='alert'>
            <h1>$titre</h1>
            <p>$message</p>";
    
    if (!empty($code)) {
        echo "<hr><p>Code validé: <strong>$code</strong></p>";
    }
    
    echo "
        </div>
    </body>
    </html>";
}

?>