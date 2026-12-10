<?php

namespace App\Services;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Reads the first sheet of an .xlsx (or a .csv) into rows keyed by normalised header.
 * Dependency-free: .xlsx is a zip of XML, handled with ZipArchive + SimpleXML.
 */
class SpreadsheetReader
{
    /** canonical column => accepted header spellings (compared after lower-casing and stripping non-alphanumerics) */
    private const ALIASES = [
        'reg_no'     => ['regno', 'registerno', 'registernumber', 'registrationno', 'registrationnumber', 'regnumber', 'rollno', 'rollnumber'],
        'faculty_id' => ['facultyid', 'facid', 'empid', 'employeeid', 'staffid', 'id'],
        'name'       => ['name', 'studentname', 'facultyname', 'fullname'],
        'year'       => ['year', 'yearofstudy', 'yr'],
        'dept'       => ['dept', 'department', 'branch'],
        'section'    => ['section', 'sec'],
        'email'      => ['email', 'emailid', 'gmail', 'gmailid', 'mail', 'mailid', 'emailaddress'],
        'phone'      => ['phone', 'phoneno', 'phonenumber', 'mobile', 'mobileno', 'mobilenumber', 'contact', 'contactno'],
        'courses'    => ['courses', 'course', 'coursecode', 'coursecodes', 'coursehandled', 'coursesmapped', 'listofcoursesmapped', 'coursemapped', 'coursesenrolled'],
        'faculties'  => ['faculties', 'faculty', 'facultyids', 'facultiesmapped', 'listoffacultiesmapped', 'facultymapped', 'facultyidmapped'],
    ];

    /** @return array<int, array<string, string>> */
    public static function read(string $path, string $extension): array
    {
        $grid = strtolower($extension) === 'xlsx' ? self::xlsx($path) : self::csv($path);
        $grid = array_values(array_filter($grid, fn ($r) => count(array_filter($r, fn ($c) => trim((string) $c) !== '')) > 0));
        if (count($grid) < 2) return [];

        $headers = array_map([self::class, 'canonical'], array_shift($grid));
        $rows = [];
        foreach ($grid as $line) {
            $row = [];
            foreach ($headers as $i => $h) {
                if ($h !== null && !array_key_exists($h, $row)) $row[$h] = trim((string) ($line[$i] ?? ''));
            }
            $rows[] = $row;
        }
        return $rows;
    }

    private static function canonical(?string $header): ?string
    {
        // "Courses (codes)" and "Course Handled (code)" are the same columns as "Courses" / "Course Handled"
        $n = preg_replace('/[^a-z0-9]/', '', strtolower(preg_replace('/\(.*?\)/', '', (string) $header)));
        foreach (self::ALIASES as $key => $names) {
            if (in_array($n, $names, true)) return $key;
        }
        return null;
    }

    private static function csv(string $path): array
    {
        $raw = file_get_contents($path);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
        $f = fopen('php://temp', 'r+');
        fwrite($f, $raw);
        rewind($f);
        $first = strtok($raw, "\n") ?: '';
        $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : (substr_count($first, "\t") > substr_count($first, ',') ? "\t" : ',');
        $out = [];
        while (($r = fgetcsv($f, 0, $delim)) !== false) $out[] = $r;
        fclose($f);
        return $out;
    }

    private static function xlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw new RuntimeException('Not a valid .xlsx file.');

        $shared = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $ss = new SimpleXMLElement($xml);
            foreach ($ss->si as $si) {
                $text = '';
                if (isset($si->t)) $text = (string) $si->t;
                else foreach ($si->r as $run) $text .= (string) $run->t;
                $shared[] = $text;
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $n = $zip->getNameIndex($i);
                if (preg_match('#^xl/worksheets/[^/]+\.xml$#', $n)) { $sheetXml = $zip->getFromIndex($i); break; }
            }
        }
        $zip->close();
        if ($sheetXml === false) throw new RuntimeException('The workbook has no worksheet.');

        $sheet = new SimpleXMLElement($sheetXml);
        $grid = [];
        foreach ($sheet->sheetData->row as $row) {
            $line = [];
            foreach ($row->c as $c) {
                $col = self::colIndex((string) $c['r']);
                $type = (string) $c['t'];
                $val = match ($type) {
                    's' => $shared[(int) $c->v] ?? '',
                    'inlineStr' => (string) ($c->is->t ?? ''),
                    default => (string) $c->v,
                };
                if ($type === '' || $type === 'n') $val = self::number($val);
                $line[$col] = $val;
            }
            if ($line) {
                $max = max(array_keys($line));
                $grid[] = array_replace(array_fill(0, $max + 1, ''), $line);
            }
        }
        return $grid;
    }

    private static function colIndex(string $ref): int
    {
        preg_match('/^[A-Z]+/', strtoupper($ref), $m);
        $n = 0;
        foreach (str_split($m[0] ?? 'A') as $ch) $n = $n * 26 + (ord($ch) - 64);
        return $n - 1;
    }

    /** Excel stores 9876543210 as a number; avoid "9.87654321E9" in the output. */
    private static function number(string $v): string
    {
        if ($v !== '' && is_numeric($v) && stripos($v, 'e') !== false) return sprintf('%.0f', (float) $v);
        if (preg_match('/^-?\d+\.0+$/', $v)) return explode('.', $v)[0];
        return $v;
    }
}
