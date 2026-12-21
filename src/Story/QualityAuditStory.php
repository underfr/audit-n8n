<?php

namespace App\Story;

use App\DataFixtures\Faker\CategoryProvider;
use App\Entity\Category;
use App\Entity\User;
use App\Factory\BookFactory;
use App\Factory\CategoryFactory;
use App\Factory\UserFactory;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Zenstruck\Foundry\Attribute\AsFixture;
use Zenstruck\Foundry\Story;

/**
 * Realistic catalogue for the n8n data-quality audit: clean books plus known anomalies (rules Q01 to Q09).
 * Expected findings are listed in docs/jeu-de-test-qualite.md.
 *
 * Clean reload (empties the database): symfony console foundry:load-fixtures audit
 */
#[AsFixture(name: 'audit')]
final class QualityAuditStory extends Story
{
    /** @var array<string, Category> */
    private array $categories = [];

    public function __construct(
        #[Autowire('%upload_directory%')] private readonly string $uploadDirectory,
    ) {
    }

    public function build(): void
    {
        foreach (CategoryProvider::GENRES as $genre) {
            $this->categories[$genre] = CategoryFactory::findOrCreate(['name' => $genre]);
        }

        $this->user('admin@library.test', 'Admin', 'Bibliothèque', ['ROLE_ADMIN']);
        $this->user('n8n@library.test', 'Compte', 'n8n');
        $claire = $this->user('claire.martin@library.test', 'Claire', 'Martin');
        $hugo = $this->user('hugo.bernard@library.test', 'Hugo', 'Bernard');
        $ines = $this->user('ines.dubois@library.test', 'Inès', 'Dubois');
        $lucas = $this->user('lucas.petit@library.test', 'Lucas', 'Petit');

        // Clean books: no finding expected (except the two Q08 pairs completed further down).
        $this->book('Fondation', 'Isaac Asimov', '1951-01-01', ['Science Fiction', 'Classique'], 'Le mathématicien Hari Seldon prévoit la chute de l’Empire galactique et crée une fondation pour abréger l’âge sombre qui suivra.');
        $this->book('Dune', 'Frank Herbert', '1965-01-01', ['Science Fiction', 'Classique'], 'Sur la planète désertique Arrakis, Paul Atréides affronte trahisons et prophéties autour de l’épice, la ressource la plus précieuse de l’univers.', readers: [$claire, $hugo]);
        $this->book('1984', 'George Orwell', '1949-01-01', ['Science Fiction', 'Classique'], 'Winston Smith travaille au ministère de la Vérité et tente de penser librement sous l’œil permanent de Big Brother.', readers: [$ines]);
        $this->book('Fahrenheit 451', 'Ray Bradbury', '1953-01-01', ['Science Fiction'], 'Montag est pompier : son métier consiste à brûler les livres, jusqu’au jour où il commence à les lire.');
        $this->book('Le Hobbit', 'J. R. R. Tolkien', '1937-01-01', ['Fantastique'], 'Bilbon Sacquet quitte son confort pour aider treize nains à reprendre leur trésor, gardé par le dragon Smaug.');
        $this->book('Frankenstein', 'Mary Shelley', '1818-01-01', ['Fantastique', 'Classique'], 'Victor Frankenstein donne vie à une créature qu’il rejette aussitôt, et doit affronter les conséquences de son ambition.');
        $this->book('Shining', 'Stephen King', '1977-01-01', ['Fantastique', 'Thriller'], 'Jack Torrance garde un hôtel isolé pendant l’hiver avec sa famille, mais l’Overlook a ses propres projets pour eux.', readers: [$lucas, $claire]);
        $this->book('Ça', 'Stephen King', '1986-01-01', ['Fantastique', 'Thriller'], 'Sept amis de Derry affrontent une créature qui prend la forme de leurs pires peurs, enfants puis adultes.');
        $this->book('Les Misérables', 'Victor Hugo', '1862-01-01', ['Roman historique', 'Classique'], 'Jean Valjean, ancien forçat, cherche la rédemption dans une France marquée par la misère et les révolutions.');
        $this->book('Le Comte de Monte-Cristo', 'Alexandre Dumas', '1844-01-01', ['Roman historique'], 'Emprisonné à tort au château d’If, Edmond Dantès s’évade et prépare patiemment sa vengeance.');
        $this->book('Madame Bovary', 'Gustave Flaubert', '1857-01-01', ['Roman', 'Classique'], 'Emma, épouse d’un médecin de campagne, s’étourdit de rêves romanesques et de dettes pour fuir l’ennui.');
        $this->book('Germinal', 'Émile Zola', '1885-01-01', ['Roman', 'Classique'], 'Étienne Lantier arrive dans un bassin minier du Nord et prend la tête d’une grève qui va tout bouleverser.', readers: [$lucas]);
        $this->book('L’Étranger', 'Albert Camus', '1942-01-01', ['Roman', 'Classique'], 'Meursault, employé à Alger, commet un meurtre presque par hasard et assiste à son propre procès avec indifférence.');
        $this->book('Le Petit Prince', 'Antoine de Saint-Exupéry', '1943-01-01', ['Contes'], 'Un aviateur en panne dans le désert rencontre un petit garçon venu d’une autre planète.', readers: [$ines]);
        $this->book('Le Crime de l’Orient-Express', 'Agatha Christie', '1934-01-01', ['Polar'], 'Bloqué par la neige, l’Orient-Express devient le théâtre d’un meurtre qu’Hercule Poirot doit élucider.');
        $this->book('Le Chien des Baskerville', 'Arthur Conan Doyle', '1902-01-01', ['Polar'], 'Sherlock Holmes enquête sur une malédiction familiale et sur un chien démoniaque qui hanterait la lande.');
        $this->book('Une brève histoire du temps', 'Stephen Hawking', '1988-01-01', ['Science', 'Essai'], 'Du big bang aux trous noirs, l’auteur explique sans équations les grandes questions de la cosmologie.');
        $this->book('Sapiens', 'Yuval Noah Harari', '2011-01-01', ['Science', 'Essai'], 'Une histoire de l’humanité, des premiers chasseurs-cueilleurs aux révolutions agricole, scientifique et industrielle.', readers: [$hugo]);
        $this->book('Cosmos', 'Carl Sagan', '1980-01-01', ['Science'], 'Un voyage à travers l’univers et l’histoire des sciences, porté par la curiosité et l’esprit critique.');
        $this->book('Terre des hommes', 'Antoine de Saint-Exupéry', '1939-01-01', ['Biographique'], 'Souvenirs d’un pilote de l’Aéropostale : les vols de nuit, le désert et la solidarité entre les hommes.');

        // Boundary cases that must NOT be flagged.
        $this->book('Holly', 'Stephen King', '2023-01-01', ['Polar', 'Thriller'], 'Holly Gibney enquête sur des disparitions en Ohio.'); // exactly 50 characters
        $this->book('Guide des nouveautés de la médiathèque', 'Bibliothèque municipale', 'today', ['Essai'], 'Sélection commentée des ouvrages reçus ce mois-ci, classés par genre, avec un mot de l’équipe pour chacun.');

        // Known anomalies.
        $this->book('La Peste', 'Albert Camus', '1947-01-01', ['Roman', 'Classique'], 'À Oran, une épidémie isole la ville ; le docteur Rieux et quelques volontaires luttent contre le fléau.', cover: null); // Q01
        $this->book('Le Horla', 'Guy de Maupassant', '1887-01-01', ['Fantastique'], 'Le journal d’un homme persuadé qu’une présence invisible s’installe chez lui et prend le contrôle de sa volonté.', cover: ''); // Q01
        $this->book('Dracula', 'Bram Stoker', '1897-01-01', ['Fantastique', 'Classique'], 'Le clerc de notaire Jonathan Harker se rend en Transylvanie chez un comte dont il découvre peu à peu la vraie nature.', cover: 'dracula-couverture.jpg'); // Q02: file missing
        $this->book('Les Trois Mousquetaires', 'Alexandre Dumas', '1844-01-01', [], 'Le jeune d’Artagnan monte à Paris et se lie avec Athos, Porthos et Aramis au service du roi Louis XIII.'); // Q03
        $this->book('Le Rouge et le Noir', 'Stendhal', '1830-01-01', [], 'Julien Sorel, fils de charpentier ambitieux, tente de s’élever dans la société de la Restauration.', cover: null); // Q01 + Q03
        $this->book('Mort sur le Nil', 'Agatha Christie', '1937-01-01', ['Polar'], 'À compléter.'); // Q04: placeholder
        $this->book('Carrie', 'Stephen King', '1974-01-01', ['Fantastique', 'Thriller'], 'Une lycéenne humiliée se venge grâce à ses dons !'); // Q04: 49 characters
        $this->book('Notre-Dame de Paris', 'Victor Hugo', '1831-01-01', ['Roman historique', 'Classique'], mb_substr('Dans le Paris de 1482, la belle Esméralda, danseuse bohémienne, attire malgré elle le désir de l’archidiacre Claude Frollo, la dévotion silencieuse de Quasimodo, le sonneur de cloches difforme, et l’amour léger du capitaine Phoebus. Autour de la cathédrale, foule, justice et superstition se mêlent jusqu’au drame final.', 0, 255)); // Q05: cut at the column limit
        $this->book('L’Institut', 'Stephen King', '2091-01-01', ['Science Fiction', 'Thriller'], 'Luke Ellis, enfant surdoué, se réveille dans un établissement secret qui exploite les pouvoirs de ses pensionnaires.'); // Q06: typo for 2019
        $this->book('La Ferme des animaux', 'George Orwell', '1045-01-01', ['Roman', 'Classique'], 'Les animaux d’une ferme chassent leur maître, mais les cochons qui prennent le pouvoir deviennent pires que lui.'); // Q07: typo for 1945
        $this->book('l\'etranger', 'albert camus ', '1942-01-01', ['Roman'], 'Roman de l’absurde : un homme détaché de tout est jugé autant pour son indifférence que pour son crime.'); // Q08 with « L’Étranger »
        $this->book('Le Petit Prince', 'Antoine de Saint-Exupéry', '1943-01-01', ['Classique'], 'Conte poétique sur l’amitié, le sens des responsabilités et le regard des enfants sur le monde des adultes.'); // Q08: second copy
        $this->book('Les Fleurs du mal', '   ', '1857-01-01', ['Classique'], 'Recueil de poèmes où Baudelaire oppose le spleen à l’idéal et cherche la beauté jusque dans le mal.'); // Q09: blank author
        $this->book('Vingt mille lieues sous les mers', 'Jules Verne', '1870-01-01', [], 'TODO', cover: null); // Q01 + Q03 + Q04
    }

    /**
     * @param list<string> $roles
     */
    private function user(string $email, string $firstname, string $lastname, array $roles = []): User
    {
        return UserFactory::repository()->findOneBy(['email' => $email])
            ?? UserFactory::createOne(['email' => $email, 'firstname' => $firstname, 'lastname' => $lastname, 'roles' => $roles]);
    }

    /**
     * @param list<string> $genres
     * @param list<User>   $readers
     * @param bool|string|null $cover true generates an existing placeholder cover; any other value is stored as is
     */
    private function book(string $title, string $author, string $publishAt, array $genres, string $resume, bool|string|null $cover = true, array $readers = []): void
    {
        BookFactory::createOne([
            'title' => $title,
            'author' => $author,
            'publishAt' => new \DateTimeImmutable($publishAt),
            'categories' => array_map(fn (string $genre): Category => $this->categories[$genre], $genres),
            'resume' => $resume,
            'cover' => true === $cover ? $this->placeholderCover($title, $author) : $cover,
            'users' => $readers,
        ]);
    }

    private function placeholderCover(string $title, string $author): string
    {
        $file = 'audit-'.(new AsciiSlugger())->slug($title)->lower().'.svg';
        $lines = '';
        foreach (explode("\n", wordwrap($title, 18, "\n", true)) as $i => $line) {
            $lines .= sprintf('<text x="150" y="%d" font-size="26">%s</text>', 140 + 34 * $i, htmlspecialchars($line, ENT_XML1));
        }

        file_put_contents($this->uploadDirectory.'/'.$file, sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="300" height="450" viewBox="0 0 300 450"><rect width="300" height="450" fill="hsl(%d, 40%%, 32%%)"/><g font-family="Georgia, serif" fill="#f5f0e6" text-anchor="middle">%s<text x="150" y="400" font-size="18">%s</text></g></svg>',
            crc32($title) % 360,
            $lines,
            htmlspecialchars($author, ENT_XML1),
        ));

        return $file;
    }
}
