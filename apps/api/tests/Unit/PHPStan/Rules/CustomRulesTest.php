<?php

namespace Tests\Unit\PHPStan\Rules;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

final class CustomRulesTest extends TestCase
{
    /**
     * 指定 fixture を PHPStan で analyse し、検出された error の identifier 一覧を返す。
     * subprocess の `vendor/bin/phpstan` は shebang 経由で php を探すため、git hook など PATH が minimal な
     * 環境で php が見つからず起動失敗するケースがある。これを避けるため PHP_BINARY を明示的に第 1 引数で渡し、
     * 全 path も絶対 path に解決する。JSON parse に失敗した場合は stderr を含む診断情報を例外として上げる。
     *
     * @return list<string>
     */
    private function analyseFixture(string $fixturePath): array
    {
        $projectRoot = dirname(__DIR__, 4);

        $process = new Process([
            PHP_BINARY,
            $projectRoot.'/vendor/bin/phpstan',
            'analyse',
            $projectRoot.'/'.$fixturePath,
            '--configuration',
            $projectRoot.'/phpstan-fixtures.neon',
            '--debug',
            '--no-progress',
            '--error-format=json',
            '--no-ansi',
        ], cwd: $projectRoot, timeout: 120);
        $process->run();

        $stdout = $process->getOutput();
        $jsonStart = strpos($stdout, '{');
        $json = $jsonStart === false ? $stdout : substr($stdout, $jsonStart);

        /**
         * laravel/pao が AI agent 環境を検知した時の wrap 形式と、native PHPStan の `--error-format=json`
         * 形式の両方に対応する。pao 環境 (Claude Code 等) では `error_details` を、
         * 通常 shell / git hook 環境では `files[*].messages` を返す。
         *
         * @var array{
         *     error_details?: array<string, list<array{identifier?: string|null}>>,
         *     files?: array<string, array{messages?: list<array{identifier?: string|null}>}>,
         * }|null $decoded
         */
        $decoded = json_decode($json, true);

        if (! is_array($decoded)) {
            $this->fail(sprintf(
                "phpstan subprocess did not return valid JSON.\nfixture: %s\nexit code: %d\nstdout: %s\nstderr: %s",
                $fixturePath,
                $process->getExitCode() ?? -1,
                $stdout,
                $process->getErrorOutput(),
            ));
        }

        $identifiers = [];

        foreach ($decoded['error_details'] ?? [] as $messages) {
            foreach ($messages as $message) {
                $identifier = $message['identifier'] ?? null;
                if (is_string($identifier)) {
                    $identifiers[] = $identifier;
                }
            }
        }

        foreach ($decoded['files'] ?? [] as $fileResult) {
            foreach ($fileResult['messages'] ?? [] as $message) {
                $identifier = $message['identifier'] ?? null;
                if (is_string($identifier)) {
                    $identifiers[] = $identifier;
                }
            }
        }

        return $identifiers;
    }

    /**
     * 何をテストしているか: Domain ValueObject が readonly modifier を持たない場合、
     * DomainValueObjectMustBeReadonlyRule が違反を検出すること。readonly を持つ場合は誤検知しないこと。
     * どの仕様をテストしているか: ARGENTS.md「VO は可能な限り readonly とし」「DTOや、VOには readonly 句を使用し」規約。
     * Top 2 修正で Uuid VO に readonly を付与した変更が、他の実装者により revert されないよう regression を検知する。
     */
    public function test_domain_value_object_must_be_readonly_rule_detects_violation_and_passes_compliant(): void
    {
        $violations = $this->analyseFixture('phpstan/Fixtures/NonReadonlyValueObject.php');
        $this->assertContains(
            'architecture.domainValueObjectMustBeReadonly',
            $violations,
            'Non-readonly Domain ValueObject must be detected by DomainValueObjectMustBeReadonlyRule.'
        );

        $compliantViolations = $this->analyseFixture('phpstan/Fixtures/ReadonlyValueObject.php');
        $this->assertNotContains(
            'architecture.domainValueObjectMustBeReadonly',
            $compliantViolations,
            'Readonly Domain ValueObject must not be flagged by DomainValueObjectMustBeReadonlyRule.'
        );
    }

    /**
     * 何をテストしているか: Domain Entity が App\Domain\Common\Entity\Entity interface を実装していない場合、
     * DomainEntityMustImplementEntityInterfaceRule が違反を検出すること。実装している場合は誤検知しないこと。
     * どの仕様をテストしているか: ARGENTS.md「Domain Entity は App\Domain\Common\Entity\Entity を実装し、
     * identity や不変条件を Entity / VO の constructor または factory method で保証してください」規約。
     * Top 1 修正で CustomTables の全 Entity に Entity interface 実装を付与した変更が、新規 Entity 追加時に
     * 守られなくなる regression を検知する。
     */
    public function test_domain_entity_must_implement_entity_interface_rule_detects_violation_and_passes_compliant(): void
    {
        $violations = $this->analyseFixture('phpstan/Fixtures/EntityWithoutInterface.php');
        $this->assertContains(
            'architecture.domainEntityMustImplementEntityInterface',
            $violations,
            'Domain Entity without Entity interface must be detected by DomainEntityMustImplementEntityInterfaceRule.'
        );

        $compliantViolations = $this->analyseFixture('phpstan/Fixtures/EntityWithInterface.php');
        $this->assertNotContains(
            'architecture.domainEntityMustImplementEntityInterface',
            $compliantViolations,
            'Domain Entity that implements Entity interface must not be flagged by DomainEntityMustImplementEntityInterfaceRule.'
        );
    }

    /**
     * 何をテストしているか: Responder が App\Http\Responders\BaseResponder を継承していない場合、
     * ResponderMustExtendBaseResponderRule が違反を検出すること。継承している場合は誤検知しないこと。
     * どの仕様をテストしているか: ARGENTS.md「Responder は受け取った HttpResponseCode を ... 実際の
     * HTTP status code にも必ず反映してください」規約。Top 3 修正で CustomTables Responder 17 件を
     * BaseResponder 継承に統一した変更が、新規 Responder 追加時に守られなくなる regression を検知する。
     */
    public function test_responder_must_extend_base_responder_rule_detects_violation_and_passes_compliant(): void
    {
        $violations = $this->analyseFixture('phpstan/Fixtures/ResponderWithoutBase.php');
        $this->assertContains(
            'architecture.responderMustExtendBaseResponder',
            $violations,
            'Responder without BaseResponder inheritance must be detected by ResponderMustExtendBaseResponderRule.'
        );

        $compliantViolations = $this->analyseFixture('phpstan/Fixtures/ResponderWithBase.php');
        $this->assertNotContains(
            'architecture.responderMustExtendBaseResponder',
            $compliantViolations,
            'Responder that extends BaseResponder must not be flagged by ResponderMustExtendBaseResponderRule.'
        );
    }

    /**
     * 何をテストしているか: Application Dto namespace 配下の class-like 名が Dto suffix を持つこと。
     * どの仕様をテストしているか: Dto ディレクトリの各クラスは必ず *Dto とする規約。
     */
    public function test_application_dto_must_have_dto_suffix_rule_detects_violation_and_passes_compliant(): void
    {
        $violations = $this->analyseFixture('phpstan/Fixtures/DtoWithoutSuffix.php');
        $this->assertContains(
            'architecture.applicationDtoMustHaveDtoSuffix',
            $violations,
            'Application Dto without Dto suffix must be detected.'
        );

        $compliantViolations = $this->analyseFixture('phpstan/Fixtures/DtoWithSuffix.php');
        $this->assertNotContains(
            'architecture.applicationDtoMustHaveDtoSuffix',
            $compliantViolations,
            'Application Dto with Dto suffix must not be flagged.'
        );
    }

    /**
     * 何をテストしているか: Application Port namespace 配下の class-like 名が Repository suffix を持つこと。
     * どの仕様をテストしているか: Port ディレクトリの各クラスは必ず *Repository とする規約。
     */
    public function test_application_port_must_have_repository_suffix_rule_detects_violation_and_passes_compliant(): void
    {
        $violations = $this->analyseFixture('phpstan/Fixtures/PortWithoutSuffix.php');
        $this->assertContains(
            'architecture.applicationPortMustHaveRepositorySuffix',
            $violations,
            'Application Port without Repository suffix must be detected.'
        );

        $compliantViolations = $this->analyseFixture('phpstan/Fixtures/PortWithSuffix.php');
        $this->assertNotContains(
            'architecture.applicationPortMustHaveRepositorySuffix',
            $compliantViolations,
            'Application Port with Repository suffix must not be flagged.'
        );
    }

    /**
     * 何をテストしているか: DB migration で enum column を定義した場合に違反を検出すること。
     * どの仕様をテストしているか: DB 内には絶対に Enum を使用しない規約。
     */
    public function test_no_enum_column_in_migration_rule_detects_violation_and_passes_compliant(): void
    {
        $violations = $this->analyseFixture('phpstan/Fixtures/MigrationWithEnumColumn.php');
        $this->assertContains(
            'architecture.noEnumColumnInMigration',
            $violations,
            'Migration enum column must be detected.'
        );

        $compliantViolations = $this->analyseFixture('phpstan/Fixtures/MigrationWithoutEnumColumn.php');
        $this->assertNotContains(
            'architecture.noEnumColumnInMigration',
            $compliantViolations,
            'Migration without enum column must not be flagged.'
        );
    }
}
