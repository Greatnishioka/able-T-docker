<?php

declare(strict_types=1);

/**
 * staged された composer.json の require に、未承認の本番 dependency が含まれていないか確認します。
 */
final class ProductionDependencyGuard
{
    private const APPROVED_DEPENDENCIES_PATH = 'approved-production-dependencies.json';

    public function __invoke(): int
    {
        $composerJson = $this->readJsonFromGitIndex('composer.json');

        if ($composerJson === null) {
            return 0;
        }

        $currentRequire = $this->packageNames($composerJson['require'] ?? []);
        $approved = $this->approvedPackages();
        $unapprovedPackages = array_values(array_diff($currentRequire, $approved));

        if ($unapprovedPackages === []) {
            return 0;
        }

        fwrite(STDERR, PHP_EOL.'本番環境に適用される、未承認のライブラリがあります。'.PHP_EOL);
        foreach ($unapprovedPackages as $package) {
            fwrite(STDERR, ' - '.$package.PHP_EOL);
        }

        $answer = $this->ask('プロジェクト責任者にライブラリの追加を確認し、合意は取れていますか？(y/n) ');

        if (strtolower($answer) === 'y') {
            $this->approvePackages($unapprovedPackages);

            return 0;
        }

        fwrite(STDERR, 'コミットを中止しました。'.PHP_EOL);

        return 1;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readJsonFromGitIndex(string $path): ?array
    {
        $output = [];
        $exitCode = 0;
        exec('git show :'.escapeshellarg($path).' 2>/dev/null', $output, $exitCode);

        if ($exitCode !== 0) {
            return null;
        }

        $json = json_decode(implode(PHP_EOL, $output), true);

        return is_array($json) ? $json : null;
    }

    /**
     * @return list<string>
     */
    private function approvedPackages(): array
    {
        $approved = $this->readJsonFile(self::APPROVED_DEPENDENCIES_PATH);

        return $this->packageNames($approved['packages'] ?? []);
    }

    /**
     * @param  list<string>  $packages
     */
    private function approvePackages(array $packages): void
    {
        $approved = $this->approvedPackages();
        $approved = array_values(array_unique([...$approved, ...$packages]));
        sort($approved);

        $json = json_encode(['packages' => $approved], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            fwrite(STDERR, '承認済み dependency list の更新に失敗しました。'.PHP_EOL);
            exit(1);
        }

        file_put_contents(self::APPROVED_DEPENDENCIES_PATH, $json.PHP_EOL);
        exec('git add '.escapeshellarg(self::APPROVED_DEPENDENCIES_PATH), result_code: $exitCode);

        if ($exitCode !== 0) {
            fwrite(STDERR, self::APPROVED_DEPENDENCIES_PATH.' の git add に失敗しました。'.PHP_EOL);
            exit(1);
        }

        fwrite(STDERR, self::APPROVED_DEPENDENCIES_PATH.' を更新し、stage しました。'.PHP_EOL);
    }

    /**
     * @return array<string, mixed>
     */
    private function readJsonFile(string $path): array
    {
        if (! is_file($path)) {
            return [];
        }

        $json = json_decode((string) file_get_contents($path), true);

        return is_array($json) ? $json : [];
    }

    /**
     * @return list<string>
     */
    private function packageNames(mixed $packages): array
    {
        if (! is_array($packages)) {
            return [];
        }

        $names = array_is_list($packages) ? $packages : array_keys($packages);

        return array_values(array_filter($names, static fn (mixed $name): bool => is_string($name)));
    }

    private function ask(string $question): string
    {
        fwrite(STDERR, $question);

        $tty = @fopen('/dev/tty', 'r');
        if ($tty === false) {
            return trim((string) fgets(STDIN));
        }

        $answer = trim((string) fgets($tty));
        fclose($tty);

        return $answer;
    }
}

exit((new ProductionDependencyGuard)());
