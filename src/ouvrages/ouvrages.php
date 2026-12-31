<?php

session_start();

require_once __DIR__ . '/../config/database.php';

$errors = [];
$success = '';

$titre = '';
$auteur = '';
$isbn = '';
$annee = '';
$nombre = '';
$categories = [];

$sqlCategories = "SELECT * FROM categories";

$stmtCategories = $pdo->query($sqlCategories);

$resultsCategories = $stmtCategories->fetchAll(PDO::FETCH_ASSOC);


//modifier un ouvrage code

$ouvrageModefier = null;

if (isset($_GET['modefier'])) {

    $id = filter_var($_GET['modefier'], FILTER_VALIDATE_INT);

    if ($id !== false && $id > 0) {

        $sqlmodefier = "SELECT * FROM ouvrages WHERE id_ouvrage = :id";

        $stmtmodefier = $pdo->prepare($sqlmodefier);

        $stmtmodefier->execute([
            'id' => $id
        ]);

        $ouvrageModefier = $stmtmodefier->fetch(PDO::FETCH_ASSOC);

        if ($ouvrageModefier) {

            $sqlCategoriesOuvrage = "SELECT id_categorie
                                     FROM ouvrages_categories
                                     WHERE id_ouvrage = :id";

            $stmtCategoriesOuvrage = $pdo->prepare($sqlCategoriesOuvrage);

            $stmtCategoriesOuvrage->execute([
                'id' => $id
            ]);

            $categories = $stmtCategoriesOuvrage->fetchAll(PDO::FETCH_COLUMN);
        }
    }
}


//valider form


if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $titre = trim($_POST['titre'] ?? '');
    $auteur = trim($_POST['auteur'] ?? '');
    $isbn = trim($_POST['isbn'] ?? '');
    $annee = $_POST['annee_publication'] ?? '';
    $nombre = $_POST['nombre_exemplaires'] ?? '';
    $categories = $_POST['categories'] ?? [];


    if (empty($titre)) {
        $errors[] = "Le titre est obligatoire";
    }

    if (empty($auteur)) {
        $errors[] = "L'auteur est obligatoire";
    }

    if (empty($isbn)) {
        $errors[] = "L'ISBN est obligatoire.";
    }

    if (strlen($isbn) > 20) {
        $errors[] = "L'ISBN ne doit pas depasser 20 caracteres.";
    }

    if (
        filter_var($annee, FILTER_VALIDATE_INT) === false ||
        $annee < 1000 ||
        $annee > date('Y')
    ) {
        $errors[] = "L'année de publication est invalide.";
    }

    if (
        filter_var($nombre, FILTER_VALIDATE_INT) === false ||
        $nombre < 0
    ) {
        $errors[] = "Le nombre exemplaires est invalide.";
    }

    if (!is_array($categories) || empty($categories)) {
        $errors[] = "Voullez selectionner ou moins une categorie";
    } else {

        $categoriesValides = [];

        foreach ($categories as $idcategorie) {

            $idcategorie = filter_var($idcategorie, FILTER_VALIDATE_INT);

            if (
                $idcategorie === false ||
                $idcategorie <= 0
            ) {
                $errors[] = "Une catégorie sélectionnée est invalide.";
                break;
            }

            $categoriesValides[] = (int) $idcategorie;
        }

        $categories = array_unique($categoriesValides);

        if (empty($errors) && !empty($categories)) {

            $placeholders = implode(',', array_fill(0, count($categories), '?'));

            $sqlCheckCategories = "SELECT id_categorie
                                   FROM categories
                                   WHERE id_categorie IN ($placeholders)";

            $stmtCheckCategories = $pdo->prepare($sqlCheckCategories);

            $stmtCheckCategories->execute($categories);

            $categoriesExistantes = $stmtCheckCategories->fetchAll(PDO::FETCH_COLUMN);

            if (count($categoriesExistantes) != count($categories)) {
                $errors[] = "Une ou plusieurs catégories sont invalides.";
            }
        }
    }



    // Vérifier l'id de l'ouvrage

    $idOuvrage = null;

    if (isset($_POST['id_ouvrage'])) {

        $idOuvrage = filter_var(
            $_POST['id_ouvrage'],
            FILTER_VALIDATE_INT
        );

        if ($idOuvrage === false || $idOuvrage <= 0) {

            $errors[] = "L'identifiant de l'ouvrage est invalide.";

        } else {

            $sqlCheckOuvrage = "SELECT COUNT(*)
                                FROM ouvrages
                                WHERE id_ouvrage = :id";

            $stmtCheckOuvrage = $pdo->prepare($sqlCheckOuvrage);

            $stmtCheckOuvrage->execute([
                'id' => $idOuvrage
            ]);

            if (!$stmtCheckOuvrage->fetchColumn()) {
                $errors[] = "L'ouvrage demandé n'existe pas.";
            }
        }
    }

    //ajouter un ouvrage ou modefier

    if (empty($errors)) {

        try {

            $pdo->beginTransaction();

            // Modifier un ouvrage

            if ($idOuvrage !== null) {

                $sqlOuvrage = "UPDATE ouvrages
                               SET titre = :titre,
                                   auteur = :auteur,
                                   isbn = :isbn,
                                   annee_publication = :annee,
                                   nombre_exemplaires = :nombre
                               WHERE id_ouvrage = :id";

                $stmtOuvrage = $pdo->prepare($sqlOuvrage);

                $stmtOuvrage->execute([
                    'titre' => $titre,
                    'auteur' => $auteur,
                    'isbn' => $isbn,
                    'annee' => $annee,
                    'nombre' => $nombre,
                    'id' => $idOuvrage
                ]);


                $sqlDelete = "DELETE FROM ouvrages_categories
                              WHERE id_ouvrage = :id";

                $stmtDelete = $pdo->prepare($sqlDelete);

                $stmtDelete->execute([
                    'id' => $idOuvrage
                ]);

                $success = "Ouvrage modifié avec succès !";

            } else {

                //ajouter un ouvrage

                $sqlOuvrage = "INSERT INTO ouvrages
                (titre, auteur, isbn, annee_publication, nombre_exemplaires)
                VALUES (:titre, :auteur, :isbn, :annee, :nombre)";

                $stmtOuvrage = $pdo->prepare($sqlOuvrage);

                $stmtOuvrage->execute([
                    'titre' => $titre,
                    'auteur' => $auteur,
                    'isbn' => $isbn,
                    'annee' => $annee,
                    'nombre' => $nombre
                ]);

                $idOuvrage = $pdo->lastInsertId();

                $success = "Ouvrage ajouté avec succès !";
            }

            // Ajouter les catégories sélectionnées

            $sqlCategorie = "INSERT INTO ouvrages_categories
                             (id_ouvrage, id_categorie)
                             VALUES (:ouvrage, :categorie)";

            $stmtCategorie = $pdo->prepare($sqlCategorie);

            foreach ($categories as $idCategorie) {

                $stmtCategorie->execute([
                    'ouvrage' => $idOuvrage,
                    'categorie' => $idCategorie
                ]);
            }

            $pdo->commit();

            // Redirection après succès...

            $message = isset($_POST['id_ouvrage']) ? 'modified' : 'added';

            header('Location: /ouvrages.php?success=' . $message);
            exit;

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = "Une erreur est survenue lors de l'enregistrement.";
        }
    }
}


// Message de succès après redirection

if (isset($_GET['success'])) {

    if ($_GET['success'] === 'modified') {
        $success = "Ouvrage modifié avec succès !";
    }

    if ($_GET['success'] === 'added') {
        $success = "Ouvrage ajouté avec succès !";
    }
}


// Recherche des ouvrages

$search = trim($_GET['search'] ?? '');

$sql = "SELECT * FROM ouvrages
WHERE titre LIKE :titre OR auteur LIKE :auteur";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    'titre' => '%' . $search . '%',
    'auteur' => '%' . $search . '%'
]);

$ouvrages = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Catalogue des ouvrages</title>

    <link rel="stylesheet" href="/assets/style.css">
</head>

<body class="bg-slate-100 min-h-screen">

    <header class="bg-slate-900 text-white py-6 shadow-md">
        <div class="max-w-6xl mx-auto px-6">
            <h1 class="text-3xl font-bold">
                Médiathèque
            </h1>

            <p class="text-slate-300 mt-2">
                Découvrez notre catalogue d'ouvrages
            </p>
        </div>
    </header>


    <main class="max-w-6xl mx-auto px-6 py-10">


        <!-- Ajouter un ouvrage -->

        <section class="bg-white p-8 rounded-2xl shadow-sm border border-slate-200 mb-8">

            <h2 class="text-2xl font-bold text-slate-800 mb-2">
                <?= $ouvrageModefier ? 'Modifier un ouvrage' : 'Ajouter un ouvrage' ?>
            </h2>

            <p class="text-slate-500 mb-6">
                Remplissez les informations pour ajouter un nouvel ouvrage.
            </p>


            <!-- Message de succès -->

            <?php if (!empty($success)): ?>

                <div class="mb-5 rounded-lg bg-green-100 border border-green-300 p-4 text-green-800">

                    <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>

                </div>

            <?php endif; ?>


            <!-- Messages d'erreur -->

            <?php if (!empty($errors)): ?>

                <div class="mb-5 rounded-lg bg-red-100 border border-red-300 p-4 text-red-800">

                    <p class="font-semibold mb-2">
                        Veuillez corriger les erreurs suivantes :
                    </p>

                    <ul class="list-disc list-inside space-y-1">

                        <?php foreach ($errors as $error): ?>

                            <li>
                                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                            </li>

                        <?php endforeach; ?>

                    </ul>

                </div>

            <?php endif; ?>


            <form method="POST" action="" class="space-y-5">

                <?php if ($ouvrageModefier): ?>

                    <input
                        type="hidden"
                        name="id_ouvrage"
                        value="<?= $ouvrageModefier['id_ouvrage'] ?>"
                    >

                <?php endif; ?>


                <div>
                    <label for="titre" class="block text-sm font-semibold text-slate-700 mb-2">
                        Titre de l'ouvrage
                    </label>

                    <input
                        type="text"
                        name="titre"
                        id="titre"
                        placeholder="Ex : Le Petit Prince"
                        value="<?= htmlspecialchars(
                            $ouvrageModefier['titre'] ?? $titre,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        required
                        class="w-full border border-slate-300 rounded-lg px-4 py-3 outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    >
                </div>


                <div>
                    <label for="auteur" class="block text-sm font-semibold text-slate-700 mb-2">
                        Auteur
                    </label>

                    <input
                        type="text"
                        name="auteur"
                        id="auteur"
                        placeholder="Nom de l'auteur"
                        value="<?= htmlspecialchars(
                            $ouvrageModefier['auteur'] ?? $auteur,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        required
                        class="w-full border border-slate-300 rounded-lg px-4 py-3 outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    >
                </div>


                <div>
                    <label for="isbn" class="block text-sm font-semibold text-slate-700 mb-2">
                        ISBN
                    </label>

                    <input
                        type="text"
                        name="isbn"
                        id="isbn"
                        placeholder="Numéro ISBN"
                        value="<?= htmlspecialchars(
                            $ouvrageModefier['isbn'] ?? $isbn,
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>"
                        required
                        class="w-full border border-slate-300 rounded-lg px-4 py-3 outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    >
                </div>


                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">

                    <div>
                        <label for="annee_publication" class="block text-sm font-semibold text-slate-700 mb-2">
                            Année de publication
                        </label>

                        <input
                            type="number"
                            name="annee_publication"
                            id="annee_publication"
                            placeholder="Ex : 2020"
                            value="<?= htmlspecialchars(
                                (string)($ouvrageModefier['annee_publication'] ?? $annee),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            required
                            class="w-full border border-slate-300 rounded-lg px-4 py-3 outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        >
                    </div>


                    <div>
                        <label for="nombre_exemplaires" class="block text-sm font-semibold text-slate-700 mb-2">
                            Nombre d'exemplaires
                        </label>

                        <input
                            type="number"
                            name="nombre_exemplaires"
                            id="nombre_exemplaires"
                            placeholder="Ex : 10"
                            value="<?= htmlspecialchars(
                                (string)($ouvrageModefier['nombre_exemplaires'] ?? $nombre),
                                ENT_QUOTES,
                                'UTF-8'
                            ) ?>"
                            required
                            class="w-full border border-slate-300 rounded-lg px-4 py-3 outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                        >
                    </div>

                </div>


                <div>

                    <label for="categories" class="block text-sm font-semibold text-slate-700 mb-2">
                        Catégories
                    </label>

                    <select
                        name="categories[]"
                        id="categories"
                        multiple
                        required
                        class="w-full border border-slate-300 rounded-lg px-4 py-3 outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                    >

                        <?php foreach ($resultsCategories as $categorie): ?>

                            <option
                                value="<?= $categorie['id_categorie'] ?>"
                                <?= in_array(
                                    (string)$categorie['id_categorie'],
                                    array_map('strval', is_array($categories) ? $categories : []),
                                    true
                                ) ? 'selected' : '' ?>
                            >

                                <?= htmlspecialchars($categorie['libelle'], ENT_QUOTES, 'UTF-8') ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                    <p class="text-sm text-slate-500 mt-2">
                        Maintenez Ctrl pour sélectionner plusieurs catégories.
                    </p>

                </div>


                <button
                    type="submit"
                    class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold px-6 py-3 rounded-lg transition duration-200 shadow-sm"
                >
                    <?= $ouvrageModefier ? 'Enregistrer les modifications' : 'Ajouter l\'ouvrage' ?>
                </button>

            </form>

        </section>


        <!-- Catalogue des ouvrages -->

        <section class="bg-white p-6 rounded-xl shadow-sm mb-8">

            <h2 class="text-xl font-semibold text-slate-800 mb-4">
                Catalogue des ouvrages
            </h2>

            <form method="GET" action="" class="flex flex-col sm:flex-row gap-3">

                <input
                    type="search"
                    name="search"
                    placeholder="Rechercher par titre..."
                    value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                    class="flex-1 border border-slate-300 rounded-lg px-4 py-3 outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                >

                <button
                    type="submit"
                    class="bg-blue-600 hover:bg-blue-700 text-white font-medium px-6 py-3 rounded-lg transition"
                >
                    Rechercher
                </button>

            </form>

        </section>


        <?php if (count($ouvrages) > 0): ?>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">

                <?php foreach ($ouvrages as $ouvrage): ?>

                    <article class="bg-white rounded-xl shadow-sm p-6 border border-slate-200 hover:shadow-md transition">

                        <h3 class="text-xl font-bold text-slate-800 mb-3">
                            <?= htmlspecialchars($ouvrage['titre'], ENT_QUOTES, 'UTF-8') ?>
                        </h3>

                        <p class="text-slate-600">
                            <span class="font-semibold">Auteur :</span>

                            <?= htmlspecialchars($ouvrage['auteur'], ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <a
                            class="inline-block mt-4 bg-green-600 hover:bg-green-700 text-white font-medium px-6 py-3 rounded-lg transition duration-200"
                            href="ouvrages.php?modefier=<?= $ouvrage['id_ouvrage'] ?>"
                        >
                            Modifier
                        </a>


                    </article>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <div class="bg-white rounded-xl p-8 text-center shadow-sm">

                <p class="text-red-700 text-lg">
                    Aucun ouvrage trouvé.
                </p>

            </div>

        <?php endif; ?>

    </main>

</body>
</html>
