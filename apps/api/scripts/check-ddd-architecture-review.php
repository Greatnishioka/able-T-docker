<?php

declare(strict_types=1);

/**
 * Branch-scoped DDD/Clean Architecture gate for pre-push.
 */
$options = getopt('', ['base::', 'min-score::', 'include-working-tree']);
$base = is_string($options['base'] ?? null) ? $options['base'] : 'main';
$minScore = isset($options['min-score']) && is_numeric($options['min-score']) ? (int) $options['min-score'] : 80;
$includeWorkingTree = array_key_exists('include-working-tree', $options);

$changedFiles = changedFiles($base, $includeWorkingTree);
$phpFiles = array_values(array_filter($changedFiles, static fn (string $file): bool => str_ends_with($file, '.php') && is_file($file)));
$findings = [];

foreach ($phpFiles as $file) {
    $contents = (string) file_get_contents($file);

    checkDomainLayer($file, $contents, $findings);
    checkApplicationLayer($file, $contents, $findings);
    checkPresentationLayer($file, $contents, $findings);
    checkNamingAndContracts($file, $contents, $findings);
}

foreach ($changedFiles as $file) {
    if ($file === 'routes/api.php' && is_file($file)) {
        checkApiRoutes($file, (string) file_get_contents($file), $findings);
    }
}

$score = max(0, 100 - array_sum(array_map(static fn (array $finding): int => $finding['points'], $findings)));

echo "DDD architecture review scope: {$base}...HEAD";
echo $includeWorkingTree ? " + working tree\n" : "\n";
echo sprintf("Reviewed PHP files: %d\n", count($phpFiles));
echo sprintf("Score: %d / 100 (minimum: %d)\n", $score, $minScore);

if ($findings !== []) {
    echo "\nFindings:\n";

    foreach ($findings as $finding) {
        echo sprintf(
            "  - [%s] -%d %s: %s\n",
            $finding['severity'],
            $finding['points'],
            $finding['file'],
            $finding['message'],
        );
    }
}

if ($score < $minScore) {
    fwrite(STDERR, "\nDDD architecture score is below {$minScore}. Fix the findings before push.\n");
    exit(1);
}

echo "\nDDD architecture review OK.\n";

/**
 * @return list<string>
 */
function changedFiles(string $base, bool $includeWorkingTree): array
{
    $files = gitChangedFiles("diff --name-only --diff-filter=ACMR {$base}...HEAD");

    if ($files === []) {
        $files = gitChangedFiles('diff --name-only --diff-filter=ACMR HEAD');
    }

    if ($includeWorkingTree) {
        $files = array_merge(
            $files,
            gitChangedFiles('diff --name-only --diff-filter=ACMR'),
            gitChangedFiles('diff --cached --name-only --diff-filter=ACMR'),
            gitChangedFiles('ls-files --others --exclude-standard'),
        );
    }

    $files = array_values(array_unique(array_filter($files, static fn (string $file): bool => $file !== '')));
    sort($files);

    return $files;
}

/**
 * @return list<string>
 */
function gitChangedFiles(string $arguments): array
{
    $output = [];
    $exitCode = 0;
    exec('git '.$arguments.' 2>/dev/null', $output, $exitCode);

    if ($exitCode !== 0) {
        return [];
    }

    return $output;
}

/**
 * @param  list<array{severity:string,points:int,file:string,message:string}>  $findings
 */
function checkDomainLayer(string $file, string $contents, array &$findings): void
{
    if (! str_starts_with($file, 'app/Domain/')) {
        return;
    }

    if (preg_match('/^use Illuminate\\\\/m', $contents) === 1) {
        addFinding($findings, 'High', 20, $file, 'Domain layer depends on Laravel framework classes.');
    }

    if (preg_match('/^use App\\\\Models\\\\/m', $contents) === 1) {
        addFinding($findings, 'High', 20, $file, 'Domain layer depends on Eloquent models.');
    }

    if (preg_match('/^use App\\\\(?:Http|Infrastructure)\\\\/m', $contents) === 1) {
        addFinding($findings, 'High', 20, $file, 'Domain layer depends on an outer layer.');
    }

    if (preg_match('/(?:DB::|Schema::|response\(|request\()/m', $contents) === 1) {
        addFinding($findings, 'High', 15, $file, 'Domain layer contains framework/database helper usage.');
    }
}

/**
 * @param  list<array{severity:string,points:int,file:string,message:string}>  $findings
 */
function checkApplicationLayer(string $file, string $contents, array &$findings): void
{
    if (! str_starts_with($file, 'app/Application/')) {
        return;
    }

    if (preg_match('/^use App\\\\(?:Infrastructure|Models|Http)\\\\/m', $contents) === 1) {
        addFinding($findings, 'High', 15, $file, 'Application layer depends on Infrastructure, Models, or Http.');
    }

    if (preg_match('/^use Illuminate\\\\(?:Database|Http|Support\\\\Facades)\\\\/m', $contents) === 1) {
        addFinding($findings, 'High', 15, $file, 'Application layer depends on Laravel database/http/facade APIs.');
    }

    if (preg_match('/(?:DB::|Schema::|response\(|request\()/m', $contents) === 1) {
        addFinding($findings, 'Medium', 10, $file, 'Application layer contains framework/database helper usage.');
    }
}

/**
 * @param  list<array{severity:string,points:int,file:string,message:string}>  $findings
 */
function checkPresentationLayer(string $file, string $contents, array &$findings): void
{
    if (! str_starts_with($file, 'app/Http/')) {
        return;
    }

    if (preg_match('/^use App\\\\Infrastructure\\\\/m', $contents) === 1) {
        addFinding($findings, 'High', 15, $file, 'Presentation layer depends directly on Infrastructure.');
    }

    if (preg_match('/^use App\\\\Models\\\\/m', $contents) === 1 && str_contains($file, '/Actions/')) {
        addFinding($findings, 'High', 15, $file, 'Action depends directly on Eloquent models.');
    }

    if (str_contains($file, '/Actions/') && preg_match('/(?:DB::|response\(|new JsonResponse|JsonResponse::)/m', $contents) === 1) {
        addFinding($findings, 'Medium', 10, $file, 'Action should delegate persistence and response creation.');
    }
}

/**
 * @param  list<array{severity:string,points:int,file:string,message:string}>  $findings
 */
function checkNamingAndContracts(string $file, string $contents, array &$findings): void
{
    if (str_starts_with($file, 'app/Application/') && str_contains($file, '/Dto/') && ! str_ends_with($file, 'Dto.php')) {
        addFinding($findings, 'Low', 5, $file, 'Application DTO filename should end with Dto.php.');
    }

    if (str_starts_with($file, 'app/Application/') && str_contains($file, '/Port/') && ! str_ends_with($file, 'Repository.php')) {
        addFinding($findings, 'Low', 5, $file, 'Application Port filename should end with Repository.php.');
    }

    if (
        str_starts_with($file, 'app/Domain/')
        && str_contains($file, '/Entity/')
        && isConcreteClass($contents)
        && preg_match('/final readonly class \w+ implements Entity\b/', $contents) !== 1
    ) {
        addFinding($findings, 'Medium', 10, $file, 'Domain Entity should be readonly and implement the common Entity interface.');
    }

    if (
        str_starts_with($file, 'app/Domain/')
        && str_contains($file, '/ValueObject/')
        && isConcreteClass($contents)
        && preg_match('/(?:final readonly class|readonly class)/', $contents) !== 1
    ) {
        addFinding($findings, 'Medium', 10, $file, 'Domain ValueObject should be readonly where possible.');
    }
}

/**
 * @param  list<array{severity:string,points:int,file:string,message:string}>  $findings
 */
function checkApiRoutes(string $file, string $contents, array &$findings): void
{
    if (preg_match('/Route::(?:get|post|put|patch|delete|options|any|match)\([^;]*(?:function\s*\(|Closure::)/s', $contents) === 1) {
        addFinding($findings, 'Medium', 10, $file, 'API routes should use invokable Action classes, not closures.');
    }

    if (preg_match('/Route::(?:get|post|put|patch|delete|options)\([^;]*\[[^\]]+::class\s*,/s', $contents) === 1) {
        addFinding($findings, 'Medium', 10, $file, 'API routes should use invokable Action classes, not controller method arrays.');
    }
}

/**
 * @param  list<array{severity:string,points:int,file:string,message:string}>  $findings
 */
function addFinding(array &$findings, string $severity, int $points, string $file, string $message): void
{
    $findings[] = [
        'severity' => $severity,
        'points' => $points,
        'file' => $file,
        'message' => $message,
    ];
}

function isConcreteClass(string $contents): bool
{
    return preg_match('/^\s*(?:final\s+)?(?:readonly\s+)?class\s+\w+/m', $contents) === 1
        && preg_match('/^\s*abstract\s+class\s+\w+/m', $contents) !== 1;
}
