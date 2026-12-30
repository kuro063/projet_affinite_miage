<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class FormController extends AbstractController
{
    private const CIVILITES = [
        'M.' => 'M.',
        'Mme' => 'Mme',
    ];

    private const SECTEURS = [
        'banque' => 'Banque / Assurance',
        'industrie' => 'Industrie',
        'sante' => 'Santé',
        'services' => 'Services numériques',
        'admin' => 'Administration',
    ];

    public const COMPETENCES = [
        'web' => 'Développement web',
        'java' => 'Java',
        'devops' => 'DevOps',
        'cyber' => 'Cybersécurité',
        'data' => 'Data / IA',
    ];

    private const LANGUES = [
        'fr' => 'Français',
        'en' => 'Anglais',
        'es' => 'Espagnol',
        'de' => 'Allemand',
        'br' => 'Breton',
    ];

    #[Route('/tuteur/nouveau', name: 'tuteur_nouveau', methods: ['GET'])]
    public function nouveau(): Response
    {
        return $this->render('form/nouveau.html.twig', [
            'civilites' => self::CIVILITES,
            'secteurs' => self::SECTEURS,
            'competences' => self::COMPETENCES,
            'langues' => self::LANGUES,
            'valeurs' => [],
            'erreurs' => [],
        ]);
    }


    #[Route('/tuteur/enregistrer', name: 'tuteur_enregistrer', methods: ['POST'])]
    public function enregistrer(Request $request): Response
    {
        // 1. Récupération des données saisies
        $valeurs = [
            'nom' => trim((string) $request->request->get('nom', '')),
            'prenom' => trim((string) $request->request->get('prenom', '')),
            'email' => trim((string) $request->request->get('email', '')),
            'civilite' => (string) $request->request->get('civilite', ''),
            'secteur' => (string) $request->request->get('secteur', ''),
            'competences' => $request->request->all('competences'),
            'langues' => $request->request->all('langues'),
            'nb_stagiaires' => (string) $request->request->get('nb_stagiaires', ''),
            'disponible' => (string) $request->request->get('disponible', ''),
            'commentaire' => trim((string) $request->request->get('commentaire', '')),
        ];

        $style = $this->getStyle();

        // 2. Validation côté serveur (Question 17)
        $erreurs = [];

        if ($valeurs['nom'] === '') {
            $erreurs[] = 'Le nom est obligatoire.';
        }

        if ($valeurs['prenom'] === '') {
            $erreurs[] = 'Le prénom est obligatoire.';
        }

        if (filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL) === false) {
            $erreurs[] = 'L\'adresse email n\'est pas valide.';
        }

        if (!array_key_exists($valeurs['civilite'], self::CIVILITES)) {
            $erreurs[] = 'Veuillez sélectionner une civilité valide.';
        }

        if (!array_key_exists($valeurs['secteur'], self::SECTEURS)) {
            $erreurs[] = 'Veuillez sélectionner un secteur d\'activité valide.';
        }

        if (empty($valeurs['competences'])) {
            $erreurs[] = 'Veuillez cocher au moins une compétence.';
        } else {
            foreach ($valeurs['competences'] as $comp) {
                if (!array_key_exists($comp, self::COMPETENCES)) {
                    $erreurs[] = 'Une des compétences sélectionnées n\'est pas valide.';
                    break;
                }
            }
        }

        $nbStagiaires = filter_var($valeurs['nb_stagiaires'], FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'max_range' => 5],
        ]);
        if ($nbStagiaires === false) {
            $erreurs[] = 'Le nombre maximum de stagiaires doit être un entier compris entre 1 et 5.';
        }

        // 3. Si erreurs : réaffichage du formulaire pré-rempli
        if (!empty($erreurs)) {
            return $this->render('form/nouveau.html.twig', [
                'civilites' => self::CIVILITES,
                'secteurs' => self::SECTEURS,
                'competences' => self::COMPETENCES,
                'langues' => self::LANGUES,
                'valeurs' => $valeurs,
                'erreurs' => $erreurs,
            ]);
        }

        // 4. Si tout est valide : tableau récapitulatif avec libellés (Question 20)
        // Récupération des libellés pour civilité et secteur
        $civiliteTexte = $valeurs['civilite'];
        $secteurTexte = $valeurs['secteur'];

        // Récupération des libellés des compétences cochées
        $compLibelles = [];
        foreach ($valeurs['competences'] as $c) {
            $compLibelles[] = $c;
        }
        $compTexte = implode(', ', $compLibelles);

        // Récupération des libellés des langues choisies
        $languesLibelles = [];
        foreach ($valeurs['langues'] as $l) {
            if (array_key_exists($l, self::LANGUES)) {
                $languesLibelles[] = $l;
            }
        }
        $languesTexte = !empty($languesLibelles) ? implode(', ', $languesLibelles) : 'Aucune';

        // Protection contre les failles XSS sur les saisies libres
        $nom = htmlspecialchars($valeurs['nom']);
        $prenom = htmlspecialchars($valeurs['prenom']);
        $email = htmlspecialchars($valeurs['email']);
        $dispo = htmlspecialchars($valeurs['disponible']);
        $comm = htmlspecialchars($valeurs['commentaire']);

        $this->addFlash('success', "Le tuteur $prenom $nom a bien été enregistré.");
        return $this->redirectToRoute('tuteur_index');


        /**$html = <<<HTML
        <!DOCTYPE html>
        <html lang="fr">
        <head>
            <meta charset="UTF-8">
            <title>Tuteur enregistré</title>
            $style
        </head>
        <body>
            <h1>Tuteur enregistré</h1>
            <table>
                <tbody>
                    <tr><th>Civilité</th><td>$civiliteTexte</td></tr>
                    <tr><th>Nom</th><td>$nom</td></tr>
                    <tr><th>Prénom</th><td>$prenom</td></tr>
                    <tr><th>Email</th><td>$email</td></tr>
                    <tr><th>Secteur</th><td>$secteurTexte</td></tr>
                    <tr><th>Compétences</th><td>$compTexte</td></tr>
                    <tr><th>Langues</th><td>$languesTexte</td></tr>
                    <tr><th>Nb stagiaires</th><td>$nbStagiaires</td></tr>
                    <tr><th>Disponible</th><td>$dispo</td></tr>
                    <tr><th>Commentaire</th><td>$comm</td></tr>
                </tbody>
            </table>
        </body>
        </html>
        HTML;

        return new Response($html);*/
    }

    /**private function formulaire(array $valeurs = [], array $erreurs = []): string
    {
        $style = $this->getStyle();

        // 1. Bloc erreurs
        $htmlErreurs = '';
        if (!empty($erreurs)) {
            $htmlErreurs = '<ul class="erreurs">';
            foreach ($erreurs as $erreur) {
                $htmlErreurs .= '<li>' . htmlspecialchars($erreur) . '</li>';
            }
            $htmlErreurs .= '</ul>';
        }

        // 2. Boutons radio (civilité)
        $radios = '';
        $civChoisie = $valeurs['civilite'] ?? '';
        foreach (self::CIVILITES as $civ => $libelle) {
            $coche = '';
            if ($civChoisie === $civ) {
                $coche = 'checked';
            }
            $radios .= "<label><input type=\"radio\" name=\"civilite\" value=\"$civ\" $coche> $libelle</label> ";
        }

        // 3. Liste déroulante (secteur)
        $optionsSecteur = '<option value="">-- Choisir --</option>';
        $secteurChoisi = $valeurs['secteur'] ?? '';
        foreach (self::SECTEURS as $s => $libelle) {
            $sel = '';
            if ($secteurChoisi === $s) {
                $sel = 'selected';
            }
            $optionsSecteur .= "<option value=\"$s\" $sel>$libelle</option>";
        }

        // 4. Cases à cocher (compétences)
        $cases = '';
        $compChoisies = $valeurs['competences'] ?? [];
        foreach (self::COMPETENCES as $c => $libelle) {
            $coche = '';
            if (in_array($c, $compChoisies, true)) {
                $coche = 'checked';
            }
            $cases .= "<label><input type=\"checkbox\" name=\"competences[]\" value=\"$c\" $coche> $libelle</label><br>";
        }

        // 5. Liste multiple (langues)
        $optionsLangues = '';
        $languesChoisies = $valeurs['langues'] ?? [];
        foreach (self::LANGUES as $l => $libelle) {
            $sel = '';
            if (in_array($l, $languesChoisies, true)) {
                $sel = 'selected';
            }
            $optionsLangues .= "<option value=\"$l\" $sel>$libelle</option>";
        }

        // 6. Champs simples
        $nom = htmlspecialchars($valeurs['nom'] ?? '');
        $prenom = htmlspecialchars($valeurs['prenom'] ?? '');
        $email = htmlspecialchars($valeurs['email'] ?? '');
        $nb = htmlspecialchars($valeurs['nb_stagiaires'] ?? '1');
        $dispo = htmlspecialchars($valeurs['disponible'] ?? '');
        $comm = htmlspecialchars($valeurs['commentaire'] ?? '');

        // 7. Page HTML finale
        return <<<HTML
        <!DOCTYPE html>
        <html lang="fr">
        <head>
            <meta charset="UTF-8">
            <title>Inscription d'un tuteur</title>
            $style
        </head>
        <body>
            <h1>Inscription d'un tuteur</h1>
            $htmlErreurs
            <form action="/tuteur/enregistrer" method="post">
                <p>Civilité : $radios</p>
                <p>Nom : <input type="text" name="nom" value="$nom"></p>
                <p>Prénom : <input type="text" name="prenom" value="$prenom"></p>
                <p>Email : <input type="email" name="email" value="$email"></p>
                <p>
                    Secteur :
                    <select name="secteur">
                        $optionsSecteur
                    </select>
                </p>
                <p>
                    Compétences :<br>
                    $cases
                </p>
                <p>
                    Langues :<br>
                    <select name="langues[]" multiple size="5">
                        $optionsLangues
                    </select>
                </p>
                <p>Nb stagiaires (1 à 5) : <input type="number" name="nb_stagiaires" min="1" max="5" value="$nb"></p>
                <p>Disponible à partir du : <input type="date" name="disponible" value="$dispo"></p>
                <p>
                    Commentaire :<br>
                    <textarea name="commentaire" rows="4" cols="40">$comm</textarea>
                </p>
                <p><button type="submit">Enregistrer</button></p>
            </form>
        </body>
        </html>
        HTML;
    }*/

    #[Route('/search_tuteur', name: 'tuteur_search', methods: ['GET'])]
    public function rechercher() : Response
    {
        $style = $this->getStyle();

        $cases = "";
        foreach (self::COMPETENCES as $c => $libelle) {
            $cases .= "<label><input type=\"checkbox\" name=\"competences[]\" value=\"$c\"> $libelle</label><br>";
        }

        $optionsLangues = "";
        foreach (self::LANGUES as $l => $libelle) {
            $optionsLangues .= "<option value=\"$l\">$libelle</option>";
        }

        $html = <<<HTML
        <!DOCTYPE html>
        <html lang="fr">
        <head>
            <meta charset="UTF-8">
            <title>Recherche d'un tuteur</title>
            $style
        </head>
        <body>
            <h1>Recherche d'un tuteur</h1>
            <form action="/verifier_tuteur" method="post">
                <p>Nom : <input type="text" name="nom"></p>
                <p>
                    Compétences :<br>
                    $cases
                </p>
                <p>
                    Langues :<br>
                    <select name="langues[]" multiple size="5">
                        $optionsLangues
                    </select>
                </p>
                <p><button type="submit">Enregistrer</button></p>
            </form>
        </body>
        </html>
        HTML;

        return new Response($html);
    }

    #[Route('/verifier_tuteur', name: 'tuteur_verifier', methods: ['POST'])]
    public function verify(Request $request) : Response
    {
        $tuteurs = [
            ['nom' => 'Johnson', 
            'prenom' => 'Paul',
            'competences' => ['java', 'devops'],
             'langues' => ['fr', 'en']],
            ['nom' => 'Walberg', 'prenom' => 'Mark',
            'competences' => ['web', 'cyber'], 'langues' => ['en']],
            ['nom' => 'Le Gall', 'prenom' => 'Maëlle',
            'competences' => ['data', 'java', 'cyber'], 'langues' => ['fr', 'br', 'en']],
        ];

        $style = $this->getStyle();

        $nomRecherche = trim((string) $request->request->get('nom', ''));
        $competencesRecherchees = $request->request->all('competences');
        $languesRecherchees = $request->request->all('langues');

        $resultats = [];

        foreach ($tuteurs as $t) {
            $correspond = true;

            // 1. Filtre sur le nom (insensible à la casse)
            if ($nomRecherche !== '' && stripos($t['nom'], $nomRecherche) === false) {
                $correspond = false;
            }

            // 2. Filtre sur les compétences : le tuteur doit posséder TOUTES celles cochées
            if (!empty($competencesRecherchees) && !empty(array_diff($competencesRecherchees, $t['competences']))) {
                $correspond = false;
            }

            // 3. Filtre sur les langues : le tuteur doit parler AU MOINS UNE de celles sélectionnées
            if (!empty($languesRecherchees) && empty(array_intersect($languesRecherchees, $t['langues']))) {
                $correspond = false;
            }

            if ($correspond) {
                $resultats[] = $t;
            }
        }
        
        // Génération du HTML selon qu'on a des résultats ou non
        if (empty($resultats)) {
            $contenu = '<p>Aucun tuteur ne correspond à vos critères de recherche.</p>';
        } else {
            $lignes = '';
            foreach ($resultats as $t) {

                $nom = htmlspecialchars($t['nom']);
                $prenom = htmlspecialchars($t['prenom']);
                $compTexte = htmlspecialchars(implode(', ', $t['competences']));
                $languesTexte = htmlspecialchars(implode(', ',  $t['langues']));

                $lignes .= "<tr>
                    <td>$nom</td>
                    <td>$prenom</td>
                    <td>$compTexte</td>
                    <td>$languesTexte</td>
                </tr>";
            }

            $contenu = <<<HTML
            <table>
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Prénom</th>
                        <th>Compétences</th>
                        <th>Langues</th>
                    </tr>
                </thead>
                <tbody>
                    $lignes
                </tbody>
            </table>
            HTML;
        }

        $html = <<<HTML
        <!DOCTYPE html>
        <html lang="fr">
        <head>
            <meta charset="UTF-8">
            <title>Résultats de recherche</title>
            $style
        </head>
        <body>
            <h1>Tuteur(s) trouvé(s) :</h1>
            $contenu
            <p><a href="/search_tuteur">Nouvelle recherche</a></p>
        </body>
        </html>
        HTML;

        return new Response($html);

    }

    private function getStyle(): string
    {
        return <<<HTML
        <style>
            body {
                font-family: Arial, sans-serif;
                max-width: 750px;
                margin: 30px auto;
                padding: 0 20px;
                background-color: #f7f9fc;
                color: #333;
            }
            h1 {
                color: #1a365d;
                border-bottom: 2px solid #cbd5e1;
                padding-bottom: 8px;
            }
            form {
                background: #fff;
                padding: 20px;
                border-radius: 8px;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
            }
            form p {
                margin-bottom: 14px;
            }
            label {
                display: inline-block;
                margin-bottom: 4px;
            }
            input[type="text"],
            input[type="email"],
            input[type="number"],
            input[type="date"],
            select,
            textarea {
                width: 100%;
                max-width: 350px;
                padding: 6px 8px;
                border: 1px solid #cbd5e1;
                border-radius: 4px;
                box-sizing: border-box;
                display: block;
                margin-top: 4px;
            }
            button[type="submit"] {
                background-color: #2563eb;
                color: #fff;
                border: none;
                padding: 10px 18px;
                border-radius: 4px;
                cursor: pointer;
                font-size: 15px;
            }
            button[type="submit"]:hover {
                background-color: #1d4ed8;
            }
            .erreurs {
                background-color: #fee2e2;
                border: 1px solid #ef4444;
                color: #b91c1c;
                padding: 12px 25px;
                border-radius: 6px;
                margin-bottom: 16px;
            }
            table {
                width: 100%;
                border-collapse: collapse;
                background: #fff;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
                margin-top: 15px;
            }
            th, td {
                padding: 10px 12px;
                border: 1px solid #cbd5e1;
                text-align: left;
            }
            th {
                background-color: #1a365d;
                color: #fff;
            }
            tr:nth-child(even) {
                background-color: #f1f5f9;
            }
            a {
                color: #2563eb;
                text-decoration: none;
            }
            a:hover {
                text-decoration: underline;
            }
        </style>
        HTML;
    }
}

