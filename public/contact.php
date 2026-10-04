<?php

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Méthode non autorisée");
}

/* ---------------------------------
   FONCTIONS
--------------------------------- */

function clean($value) {
    return trim(strip_tags($value ?? ""));
}

function redirectError() {
    header("Location: /contact?error=1");
    exit;
}

/* ---------------------------------
   1. HONEYPOT
   Champ invisible que les robots
   remplissent souvent
--------------------------------- */

$website = trim($_POST["website"] ?? "");

if ($website !== "") {
    // On fait semblant que tout s'est bien passé
    header("Location: /contact?success=1");
    exit;
}

/* ---------------------------------
   2. TEMPS MINIMUM DE REMPLISSAGE
--------------------------------- */

$formStarted = intval($_POST["form_started"] ?? 0);
$now = time();

if (
    !$formStarted ||
    ($now - $formStarted) < 3 ||
    ($now - $formStarted) > 7200
) {
    redirectError();
}

/* ---------------------------------
   3. LIMITATION PAR IP
   1 envoi toutes les 60 secondes
--------------------------------- */

$ip = $_SERVER["REMOTE_ADDR"] ?? "unknown";
$ipHash = hash("sha256", $ip);

$rateFile = sys_get_temp_dir() . "/alexandra-contact-" . $ipHash;

if (file_exists($rateFile)) {
    $lastSend = intval(file_get_contents($rateFile));

    if (($now - $lastSend) < 60) {
        redirectError();
    }
}

/* ---------------------------------
   DONNÉES
--------------------------------- */

$nom = clean($_POST["nom"] ?? "");

if (
    mb_strlen($nom) < 2 ||
    mb_strlen($nom) > 80 ||
    preg_match('/[\r\n]/', $nom) ||
    str_word_count($nom) > 8
) {
    header("Location: /contact?error=1");
    exit;
}

$emailRaw = trim($_POST["email"] ?? "");
$email = filter_var($emailRaw, FILTER_VALIDATE_EMAIL);

$telephone = clean($_POST["telephone"] ?? "");
$message = trim(strip_tags($_POST["message"] ?? ""));

/* ---------------------------------
   VALIDATIONS
--------------------------------- */

if (!$nom || !$email || !$message) {
    redirectError();
}

if (strlen($nom) > 100) {
    redirectError();
}

if (strlen($emailRaw) > 180) {
    redirectError();
}

if (strlen($telephone) > 40) {
    redirectError();
}

if (strlen($message) < 10 || strlen($message) > 5000) {
    redirectError();
}

/* Empêche les tentatives d'injection */
if (
    str_contains($emailRaw, "\r") ||
    str_contains($emailRaw, "\n")
) {
    redirectError();
}

/* ---------------------------------
   FILTRE LIENS
   Beaucoup de spam contient
   plusieurs URL
--------------------------------- */

preg_match_all(
    '~https?://|www\.~i',
    $message,
    $links
);

if (count($links[0]) > 2) {
    redirectError();
}

/* ---------------------------------
   EMAIL
--------------------------------- */

$to = "contact@alexandracoirier-sophrologue.fr";

$subject = "Nouveau message depuis le site Alexandra Coirier";

$contenu  = "Nouveau message depuis le formulaire du site\n\n";
$contenu .= "Nom : " . $nom . "\n";
$contenu .= "Email : " . $email . "\n";
$contenu .= "Téléphone : " . $telephone . "\n\n";
$contenu .= "Message :\n" . $message . "\n";

$headers = [];

$headers[] =
    "From: Alexandra Coirier Site <no-reply@alexandracoirier-sophrologue.fr>";

$headers[] = "Reply-To: " . $email;

$headers[] = "MIME-Version: 1.0";
$headers[] = "Content-Type: text/plain; charset=UTF-8";

$success = mail(
    $to,
    $subject,
    $contenu,
    implode("\r\n", $headers)
);

/* ---------------------------------
   SUCCÈS
--------------------------------- */

if ($success) {

    // Enregistre l'heure du dernier envoi pour cette IP
    @file_put_contents($rateFile, (string)$now);

    header("Location: /contact?success=1");
    exit;
}

/* ---------------------------------
   ERREUR
--------------------------------- */

redirectError();