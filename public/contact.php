<?php

/* =========================================================
   CONTACT ALEXANDRA COIRIER
   Protection :
   - Cloudflare Turnstile
   - Honeypot
   - Temps minimum
   - Validation des champs
   - Limitation des liens
   - Rate limiting IP
========================================================= */

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Méthode non autorisée");
}


/* =========================================================
   FONCTIONS
========================================================= */

function clean($value) {
    return trim(strip_tags($value ?? ""));
}

function redirectError() {
    header("Location: /contact/?error=1#form-status", true, 303);
    exit;
}

function redirectSuccess() {
    header("Location: /contact/?success=1#form-status", true, 303);
    exit;
}


/* =========================================================
   CHARGEMENT DU .ENV
   Le .env doit être EN DEHORS du dossier public
========================================================= */

function loadEnvFile($path) {

    if (!is_readable($path)) {
        return [];
    }

    $env = [];

    $lines = file(
        $path,
        FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES
    );

    foreach ($lines as $line) {

        $line = trim($line);

        if ($line === "" || str_starts_with($line, "#")) {
            continue;
        }

        $parts = explode("=", $line, 2);

        if (count($parts) !== 2) {
            continue;
        }

        $key = trim($parts[0]);
        $value = trim($parts[1]);

        // Retire éventuellement "..." ou '...'
        if (
            strlen($value) >= 2 &&
            (
                ($value[0] === '"' && substr($value, -1) === '"') ||
                ($value[0] === "'" && substr($value, -1) === "'")
            )
        ) {
            $value = substr($value, 1, -1);
        }

        $env[$key] = $value;
    }

    return $env;
}


/*
 * contact.php est dans le dossier public.
 * Le .env est placé dans le dossier parent.
 */
$envPath = dirname(__DIR__) . "/.env";

$env = loadEnvFile($envPath);

$turnstileSecret = $env["TURNSTILE_SECRET_KEY"] ?? "";

if ($turnstileSecret === "") {
    error_log("TURNSTILE_SECRET_KEY absente");
    redirectError();
}


/* =========================================================
   1. HONEYPOT
========================================================= */

$website = trim($_POST["website"] ?? "");

if ($website !== "") {

    /*
     * Un robot a rempli le champ invisible.
     * On lui fait croire que l'envoi a fonctionné.
     */
    redirectSuccess();
}


/* =========================================================
   2. TEMPS MINIMUM DE REMPLISSAGE
========================================================= */

$formStarted = intval($_POST["form_started"] ?? 0);
$now = time();

if (!$formStarted) {
    redirectError();
}

$elapsed = $now - $formStarted;

/*
 * Moins de 3 secondes = probablement bot.
 * Plus de 2 heures = formulaire trop ancien.
 */
if ($elapsed < 3 || $elapsed > 7200) {
    redirectError();
}


/* =========================================================
   3. CLOUDFLARE TURNSTILE
========================================================= */

$turnstileToken = trim(
    $_POST["cf-turnstile-response"] ?? ""
);

if ($turnstileToken === "") {
    redirectError();
}

$ch = curl_init(
    "https://challenges.cloudflare.com/turnstile/v0/siteverify"
);

curl_setopt_array($ch, [

    CURLOPT_POST => true,

    CURLOPT_POSTFIELDS => http_build_query([
        "secret"   => $turnstileSecret,
        "response" => $turnstileToken,
        "remoteip" => $_SERVER["REMOTE_ADDR"] ?? ""
    ]),

    CURLOPT_RETURNTRANSFER => true,

    CURLOPT_TIMEOUT => 10,

    CURLOPT_CONNECTTIMEOUT => 5
]);

$response = curl_exec($ch);

$curlError = curl_error($ch);

curl_close($ch);

if ($response === false) {
    error_log("Erreur Turnstile : " . $curlError);
    redirectError();
}

$turnstileResult = json_decode(
    $response,
    true
);

if (
    !is_array($turnstileResult) ||
    empty($turnstileResult["success"])
) {
    error_log(
        "Turnstile refusé : " . $response
    );

    redirectError();
}


/* =========================================================
   4. RECUPERATION DES DONNEES
========================================================= */

$nom = clean(
    $_POST["nom"] ?? ""
);

$emailRaw = trim(
    $_POST["email"] ?? ""
);

$email = filter_var(
    $emailRaw,
    FILTER_VALIDATE_EMAIL
);

$telephone = clean(
    $_POST["telephone"] ?? ""
);

$message = trim(
    strip_tags($_POST["message"] ?? "")
);


/* =========================================================
   5. VALIDATIONS
========================================================= */

if (
    $nom === "" ||
    !$email ||
    $message === ""
) {
    redirectError();
}


/* ---------- NOM ---------- */

if (
    mb_strlen($nom) < 2 ||
    mb_strlen($nom) > 80
) {
    redirectError();
}

/*
 * Ton spam mettait justement
 * un énorme texte dans le champ Nom.
 */
if (
    str_contains($nom, "\r") ||
    str_contains($nom, "\n")
) {
    redirectError();
}


/* ---------- EMAIL ---------- */

if (mb_strlen($emailRaw) > 180) {
    redirectError();
}

if (
    str_contains($emailRaw, "\r") ||
    str_contains($emailRaw, "\n")
) {
    redirectError();
}


/* ---------- TELEPHONE ---------- */

if (mb_strlen($telephone) > 40) {
    redirectError();
}


/* ---------- MESSAGE ---------- */

$messageLength = mb_strlen($message);

if (
    $messageLength < 10 ||
    $messageLength > 5000
) {
    redirectError();
}


/* =========================================================
   6. LIMITE DE LIENS
========================================================= */

preg_match_all(
    '~https?://|www\.~i',
    $message,
    $links
);

if (count($links[0]) > 2) {
    redirectError();
}


/* =========================================================
   7. RATE LIMITING PAR IP
   1 véritable envoi toutes les 60 secondes
========================================================= */

$ip = $_SERVER["REMOTE_ADDR"] ?? "unknown";

$ipHash = hash(
    "sha256",
    $ip
);

$rateFile =
    sys_get_temp_dir()
    . "/alexandra-contact-"
    . $ipHash;

if (file_exists($rateFile)) {

    $lastSend = intval(
        file_get_contents($rateFile)
    );

    if (($now - $lastSend) < 60) {
        redirectError();
    }
}


/* =========================================================
   8. CONSTRUCTION DU MAIL
========================================================= */

$to = "contact@alexandracoirier-sophrologue.fr";

$subject =
    "Nouveau message depuis le formulaire du site";

$contenu =
    "Nouveau message depuis le formulaire du site\n\n";

$contenu .=
    "Nom : " . $nom . "\n";

$contenu .=
    "Email : " . $email . "\n";

$contenu .=
    "Téléphone : " . $telephone . "\n\n";

$contenu .=
    "Message :\n" . $message . "\n";


/* =========================================================
   9. HEADERS
========================================================= */

$headers = [];

$headers[] =
    "From: Alexandra Coirier Site "
    . "<no-reply@alexandracoirier-sophrologue.fr>";

$headers[] =
    "Reply-To: " . $email;

$headers[] =
    "MIME-Version: 1.0";

$headers[] =
    "Content-Type: text/plain; charset=UTF-8";


/* =========================================================
   10. ENVOI
========================================================= */

$success = mail(
    $to,
    $subject,
    $contenu,
    implode("\r\n", $headers)
);


/* =========================================================
   11. RESULTAT
========================================================= */

if ($success) {

    @file_put_contents(
        $rateFile,
        (string)$now,
        LOCK_EX
    );

    redirectSuccess();
}

error_log(
    "Échec mail formulaire Alexandra Coirier"
);

redirectError();