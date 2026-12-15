<?php

declare(strict_types=1);

namespace App\Validation;

use App\Contracts\InvoiceValidator;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Runs the official KoSIT validator (Java, standalone JAR) with the XRechnung configuration.
 *
 * The XML is written to a temporary directory that is deleted after the run.
 */
final class KositValidator implements InvoiceValidator
{
    private const REPORT_NS = 'http://www.xoev.de/de/validator/varl/1';

    public function __construct(
        private readonly string $javaBinary,
        private readonly string $validatorJar,
        private readonly string $configDirectory,
        private readonly int $timeoutSeconds,
        private readonly string $workDirectory,
    ) {}

    public function validate(string $xml): ValidationResult
    {
        if (!is_file($this->validatorJar)) {
            return ValidationResult::unavailable(
                'Der KoSIT-Validator wurde nicht gefunden (KOSIT_VALIDATOR_JAR). Siehe README, Abschnitt „Validator herunterladen“.'
            );
        }
        if (!is_file($this->configDirectory . DIRECTORY_SEPARATOR . 'scenarios.xml')) {
            return ValidationResult::unavailable(
                'Die XRechnung-Konfiguration für den Validator wurde nicht gefunden (KOSIT_CONFIG_DIR).'
            );
        }

        $runDirectory = $this->workDirectory . DIRECTORY_SEPARATOR . Str::uuid()->toString();
        File::ensureDirectoryExists($runDirectory);

        try {
            $input = $runDirectory . DIRECTORY_SEPARATOR . 'invoice.xml';
            File::put($input, $xml);

            $process = new Process([
                $this->javaBinary, '-jar', $this->validatorJar,
                '-s', $this->configDirectory . DIRECTORY_SEPARATOR . 'scenarios.xml',
                '-r', $this->configDirectory,
                '-o', $runDirectory,
                $input,
            ]);
            $process->setTimeout($this->timeoutSeconds);
            // The validator probes stdin for piped input; an empty input keeps that probe from failing.
            $process->setInput('');

            try {
                $process->run();
            } catch (ProcessTimedOutException) {
                return ValidationResult::unavailable("Die Prüfung hat das Zeitlimit von {$this->timeoutSeconds} Sekunden überschritten.");
            } catch (Throwable) {
                return ValidationResult::unavailable('Java konnte nicht gestartet werden. Für die Prüfung wird Java 11 oder neuer benötigt (JAVA_BINARY).');
            }

            $report = $runDirectory . DIRECTORY_SEPARATOR . 'invoice-report.xml';
            if (!is_file($report)) {
                return ValidationResult::unavailable($this->explainMissingReport($process));
            }

            return $this->parseReport((string) file_get_contents($report));
        } finally {
            File::deleteDirectory($runDirectory);
        }
    }

    private function parseReport(string $reportXml): ValidationResult
    {
        $dom = new DOMDocument();
        if (!$dom->loadXML($reportXml, LIBXML_NONET)) {
            return ValidationResult::unavailable('Der Prüfbericht des Validators konnte nicht gelesen werden.');
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('rep', self::REPORT_NS);

        $scenario = $xpath->query('//rep:scenarioMatched/*[local-name()="scenario"]/*[local-name()="name"]')->item(0)?->textContent;

        $messages = [];
        foreach ($xpath->query('//rep:message') as $node) {
            /** @var DOMElement $node */
            $messages[] = new ValidationMessage(
                level: $node->getAttribute('level'),
                code: $node->getAttribute('code'),
                text: trim(preg_replace('/\s+/', ' ', $node->textContent) ?? ''),
                location: $node->getAttribute('xpathLocation') ?: null,
            );
        }

        if ($scenario === null) {
            // No scenario matched: the document is not an invoice type the configuration knows.
            $messages[] = new ValidationMessage('error', 'KOSIT-SCENARIO',
                'Kein passendes Prüfszenario gefunden – das Dokument ist keine XRechnung/EN-16931-Rechnung in CII- oder UBL-Syntax.');
        }

        $accepted = $xpath->query('//rep:assessment/rep:accept')->length > 0;

        return $accepted
            ? ValidationResult::acceptable($messages, $scenario)
            : ValidationResult::rejected($messages, $scenario);
    }

    private function explainMissingReport(Process $process): string
    {
        $output = $process->getErrorOutput() . $process->getOutput();
        if (preg_match('/UnsupportedClassVersionError|class file version/i', $output) === 1) {
            return 'Die installierte Java-Version ist zu alt. Der KoSIT-Validator benötigt Java 11 oder neuer.';
        }
        if ($process->getExitCode() === 1 && $output === '') {
            return 'Java konnte nicht gestartet werden. Für die Prüfung wird Java 11 oder neuer benötigt (JAVA_BINARY).';
        }

        return 'Der Validator hat keinen Prüfbericht erzeugt (Exit-Code ' . $process->getExitCode() . ').';
    }
}
