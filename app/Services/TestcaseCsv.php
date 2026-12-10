<?php

namespace App\Services;

/**
 * Parses and validates the test-case CSV format.
 *
 * Format (header row required, UTF-8, comma separated, RFC 4180 quoting):
 *
 *   input,expected_output,is_sample
 *   "3
 *   1 2 3","6",1
 *   "2
 *   5 5","10",0
 *
 *  - input           text sent to the program's stdin (may span lines when quoted)
 *  - expected_output text the program must print to stdout (compared after trimming)
 *  - is_sample       optional; 1/true/yes = shown to students and used by "Run"
 *
 * Excel and Google Sheets export this layout natively ("Save as CSV UTF-8").
 */
class TestcaseCsv
{
    public const MAX_ROWS = 2000;
    public const MAX_CELL_BYTES = 65535;
    public const HEADERS = ['input', 'expected_output', 'is_sample'];

    /** @return array{rows: array<int, array{testcase: string, expected_output: string, is_trivial: bool}>, errors: string[]} */
    public static function parse(string $path): array
    {
        $rows = [];
        $errors = [];

        $handle = @fopen($path, 'r');
        if (!$handle) {
            return ['rows' => [], 'errors' => ['Could not read the uploaded file.']];
        }

        $header = fgetcsv($handle, 0, ',', '"', '');
        if ($header === false) {
            fclose($handle);
            return ['rows' => [], 'errors' => ['The file is empty.']];
        }
        $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);   // strip UTF-8 BOM
        $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);

        $inputCol = array_search('input', $header, true);
        $outputCol = array_search('expected_output', $header, true);
        $sampleCol = array_search('is_sample', $header, true);

        if ($inputCol === false || $outputCol === false) {
            fclose($handle);
            return ['rows' => [], 'errors' => ['Header row must contain the columns "input" and "expected_output" (optional: "is_sample").']];
        }

        $line = 1;
        while (($cells = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            $line++;
            if ($cells === [null] || count(array_filter($cells, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;   // blank line
            }

            $input = self::normalise($cells[$inputCol] ?? '');
            $output = self::normalise($cells[$outputCol] ?? '');
            $sample = $sampleCol === false ? '' : strtolower(trim((string) ($cells[$sampleCol] ?? '')));

            if ($input === '' && $output === '') {
                continue;
            }
            if ($output === '') {
                $errors[] = "Row $line: expected_output is empty.";
                continue;
            }
            if (strlen($input) > self::MAX_CELL_BYTES || strlen($output) > self::MAX_CELL_BYTES) {
                $errors[] = "Row $line: a cell exceeds " . self::MAX_CELL_BYTES . " bytes.";
                continue;
            }
            if (!in_array($sample, ['', '0', '1', 'true', 'false', 'yes', 'no', 'y', 'n'], true)) {
                $errors[] = "Row $line: is_sample must be 1/0, true/false or yes/no (got \"$sample\").";
                continue;
            }

            $rows[] = [
                'testcase' => $input,
                'expected_output' => $output,
                'is_trivial' => in_array($sample, ['1', 'true', 'yes', 'y'], true),
            ];

            if (count($rows) > self::MAX_ROWS) {
                $errors[] = 'Too many rows (max ' . self::MAX_ROWS . ').';
                break;
            }
        }
        fclose($handle);

        if (!$rows && !$errors) {
            $errors[] = 'No test cases found in the file.';
        }

        return ['rows' => $rows, 'errors' => $errors];
    }

    public static function template(): string
    {
        $out = fopen('php://temp', 'w+');
        fputcsv($out, self::HEADERS, ',', '"', '');
        fputcsv($out, ["3\n1 2 3", '6', 1], ',', '"', '');
        fputcsv($out, ["2\n5 5", '10', 1], ',', '"', '');
        fputcsv($out, ["4\n10 20 30 40", '100', 0], ',', '"', '');
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);
        return "\xEF\xBB\xBF" . $csv;   // BOM so Excel opens it as UTF-8
    }

    public static function export(iterable $testcases): string
    {
        $out = fopen('php://temp', 'w+');
        fputcsv($out, self::HEADERS, ',', '"', '');
        foreach ($testcases as $tc) {
            fputcsv($out, [$tc->testcase, $tc->expected_output, $tc->is_trivial ? 1 : 0], ',', '"', '');
        }
        rewind($out);
        $csv = stream_get_contents($out);
        fclose($out);
        return "\xEF\xBB\xBF" . $csv;
    }

    private static function normalise(?string $value): string
    {
        return rtrim(str_replace(["\r\n", "\r"], "\n", (string) $value));
    }
}
