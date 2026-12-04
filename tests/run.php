<?php
/**
 * Lanceur de la suite de tests TT Smart Choice.
 *
 * Etapes :
 *   1. controle syntaxique de tous les fichiers PHP (php -l) ;
 *   2. controle syntaxique de app.js (node --check) ;
 *   3. tests unitaires PHP (tests/unit.php) ;
 *   4. tests unitaires JavaScript (tests/js.test.js, si Node est installe) ;
 *   5. tests d'integration HTTP (tests/http.php, si un serveur tourne).
 *
 * Usage :
 *   php tests/run.php
 *   php tests/run.php --no-http      (ne lance pas les tests HTTP)
 *   php tests/run.php --base=URL     (URL du serveur, defaut http://127.0.0.1:8080)
 *
 * Code de retour : 0 si tout reussit, 1 sinon.
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

$root = dirname(__DIR__);

$options = [
    'http' => true,
    'base' => getenv('TT_BASE_URL') ?: 'http://127.0.0.1:8080',
];

foreach (array_slice($argv, 1) as $argument) {
    if ($argument === '--no-http') {
        $options['http'] = false;
    } elseif (str_starts_with($argument, '--base=')) {
        $options['base'] = substr($argument, 7);
    } else {
        echo "Option inconnue : " . $argument . PHP_EOL;
    }
}

/**
 * Resultats globaux.
 */
$failures = [];

/**
 * Affiche un titre de section.
 */
function section(string $title): void
{
    echo PHP_EOL . "\033[1;36m══ " . $title . " ══\033[0m" . PHP_EOL;
}

/**
 * Execute une commande et renvoie [code, sortie].
 *
 * @param array<string,string> $env Variables d'environnement supplementaires.
 *
 * @return array{0:int,1:string}
 */
function run_command(string $command, string $cwd, array $env = []): array
{
    $descriptors = [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ];

    $pipes   = [];
    $envVars = null;

    if ($env !== []) {
        $parent  = getenv();
        $envVars = array_merge(is_array($parent) ? $parent : [], $env);
    }

    $process = @proc_open($command, $descriptors, $pipes, $cwd, $envVars);

    if (!is_resource($process)) {
        return [127, 'Commande impossible a executer : ' . $command];
    }

    fclose($pipes[0]);
    $stdout = (string) stream_get_contents($pipes[1]);
    $stderr = (string) stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    $code = proc_close($process);

    return [$code, trim($stdout . "\n" . $stderr)];
}

/**
 * Liste les fichiers PHP du projet (hors dossiers techniques).
 *
 * @return array<int,string>
 */
function php_files(string $root): array
{
    $files    = [];
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
    );

    foreach ($iterator as $file) {
        /** @var SplFileInfo $file */
        if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
            continue;
        }

        $path = $file->getPathname();

        if (strpos($path, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR) !== false) {
            continue;
        }

        $files[] = $path;
    }

    sort($files);

    return $files;
}

/* ========================================================================= */
/* 1. Controle syntaxique PHP                                               */
/* ========================================================================= */

section('1. Controle syntaxique PHP');

$files = php_files($root);
$bad   = [];

foreach ($files as $file) {
    [$code, $output] = run_command(escapeshellarg(PHP_BINARY) . ' -l ' . escapeshellarg($file), $root);

    if ($code !== 0) {
        $bad[] = $file . ' : ' . $output;
        echo "  \033[31m✗\033[0m " . str_replace($root . DIRECTORY_SEPARATOR, '', $file) . PHP_EOL;
    }
}

if ($bad === []) {
    echo "  \033[32m✓\033[0m " . count($files) . " fichiers PHP sans erreur de syntaxe." . PHP_EOL;
} else {
    $failures[] = 'Des fichiers PHP comportent des erreurs de syntaxe.';
    foreach ($bad as $message) {
        echo "      \033[31m" . $message . "\033[0m" . PHP_EOL;
    }
}

/* ========================================================================= */
/* 2. Controle syntaxique JavaScript                                         */
/* ========================================================================= */

section('2. Controle syntaxique JavaScript');

[$nodeCode, $nodePath] = run_command(escapeshellarg(PHP_OS_FAMILY === 'Windows' ? 'where' : 'which') . ' node', $root);
$hasNode = $nodeCode === 0 && $nodePath !== '';

if (!$hasNode) {
    echo "  \033[33m•\033[0m Node.js n'est pas installe : controle JS ignore." . PHP_EOL;
} else {
    [$code, $output] = run_command('node --check ' . escapeshellarg($root . DIRECTORY_SEPARATOR . 'app.js'), $root);

    if ($code === 0) {
        echo "  \033[32m✓\033[0m app.js est syntaxiquement valide." . PHP_EOL;
    } else {
        $failures[] = 'app.js comporte une erreur de syntaxe.';
        echo "  \033[31m✗\033[0m app.js : " . $output . PHP_EOL;
    }
}

/* ========================================================================= */
/* 3. Tests unitaires PHP                                                   */
/* ========================================================================= */

section('3. Tests unitaires PHP (tests/unit.php)');

[$code, $output] = run_command(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . 'unit.php'), $root);
echo $output . PHP_EOL;

if ($code !== 0) {
    $failures[] = 'Les tests unitaires PHP ont echoue.';
}

/* ========================================================================= */
/* 4. Tests unitaires JavaScript                                            */
/* ========================================================================= */

section('4. Tests unitaires JavaScript (tests/js.test.js)');

if (!$hasNode) {
    echo "  \033[33m•\033[0m Node.js n'est pas installe : tests JS ignores." . PHP_EOL;
} else {
    [$code, $output] = run_command('node ' . escapeshellarg($root . DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . 'js.test.js'), $root);
    echo $output . PHP_EOL;

    if ($code !== 0) {
        $failures[] = 'Les tests unitaires JavaScript ont echoue.';
    }
}

/* ========================================================================= */
/* 5. Tests d'integration HTTP                                              */
/* ========================================================================= */

section('5. Tests d\'integration HTTP (tests/http.php)');

if (!$options['http']) {
    echo "  \033[33m•\033[0m Tests HTTP ignores (--no-http)." . PHP_EOL;
} else {
    $probe = @file_get_contents(
        rtrim($options['base'], '/') . '/index.php',
        false,
        stream_context_create(['http' => ['timeout' => 5, 'ignore_errors' => true]])
    );

    if ($probe === false) {
        echo "  \033[33m•\033[0m Aucun serveur ne repond sur " . $options['base'] . " : tests HTTP ignores." . PHP_EOL;
        echo "      Demarrez-le avec : php -S 127.0.0.1:8080 -t \"" . $root . "\"" . PHP_EOL;
    } else {
        [$code, $output] = run_command(
            escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($root . DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . 'http.php'),
            $root,
            ['TT_BASE_URL' => $options['base']]
        );
        echo $output . PHP_EOL;

        if ($code !== 0) {
            $failures[] = 'Les tests d\'integration HTTP ont echoue.';
        }
    }
}

/* ========================================================================= */
/* Resume                                                                    */
/* ========================================================================= */

section('Résumé');

if ($failures === []) {
    echo "\033[32m✓ Toutes les etapes sont passees.\033[0m" . PHP_EOL;
    exit(0);
}

echo "\033[31m✗ " . count($failures) . " etape(s) en echec :\033[0m" . PHP_EOL;
foreach ($failures as $failure) {
    echo '  • ' . $failure . PHP_EOL;
}

exit(1);
