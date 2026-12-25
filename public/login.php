<?php

session_start();

require_once __DIR__ . '/../src/config/database.php';

$messageErreur = '';
$email = '';

if (isset($_SESSION['bibliothecaire'])) {
    header('Location: index.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $motDePasse = $_POST['mot_de_passe'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $motDePasse === '') {

        $messageErreur = "Veuillez remplir tous les champs correctement.";

    } else {

        try {

            $sql = "SELECT * FROM bibliothecaires WHERE email = :email";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                'email' => $email
            ]);

            $bibliothecaire = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($bibliothecaire && password_verify($motDePasse, $bibliothecaire['mot_de_passe'])) {

                session_regenerate_id(true);

                $_SESSION['bibliothecaire'] = [
                    'id' => $bibliothecaire['id_bibliothecaire'],
                    'nom' => $bibliothecaire['nom'],
                    'prenom' => $bibliothecaire['prenom'],
                    'email' => $bibliothecaire['email'],
                    'role' => $bibliothecaire['role']
                ];
                

                header('Location: index.php');
                exit;

            } else {

                $messageErreur = "Email ou mot de passe incorrect.";

            }

        } catch (PDOException $e) {

            error_log($e->getMessage());

            $messageErreur = "Une erreur est survenue. Veuillez réessayer.";
        }
    }
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Connexion - Médiathèque</title>

    <link rel="stylesheet" href="/assets/style.css">
</head>

<body class="bg-slate-100 min-h-screen flex items-center justify-center">

    <main class="bg-white p-8 rounded-xl shadow-md w-full max-w-md">

        <h1 class="text-2xl font-bold text-center mb-6">
            Médiathèque
        </h1>

        <?php if ($messageErreur !== ''): ?>

            <div class="bg-red-100 text-red-700 p-3 rounded-lg mb-4">
                <?= htmlspecialchars($messageErreur, ENT_QUOTES, 'UTF-8') ?>
            </div>

            
        <?php endif; ?>

        <form method="POST" action="login.php">

            <div class="mb-4">

                <label for="email" class="block font-medium mb-2">
                    Adresse email
                </label>

                <input
                    type="email"
                    name="email"
                    id="email"
                    value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                    placeholder="exemple@email.com"
                    required
                    class="w-full border rounded-lg px-4 py-3"
                >

            </div>

            <div class="mb-6">

                <label for="mot_de_passe" class="block font-medium mb-2">
                    Mot de passe
                </label>

                <input
                    type="password"
                    name="mot_de_passe"
                    id="mot_de_passe"
                    placeholder="Votre mot de passe"
                    required
                    class="w-full border rounded-lg px-4 py-3"
                >

            </div>

            <button
                type="submit"
                class="w-full bg-blue-600 hover:bg-blue-700 text-white py-3 rounded-lg font-medium"
            >
                Se connecter
            </button>

        </form>

    </main>

</body>
</html>
