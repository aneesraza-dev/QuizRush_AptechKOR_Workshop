<?php
// CSV padhna aur check karna (database se alag)
const CSV_COLUMNS = ['question' => 255, 'option_a' => 100, 'option_b' => 100, 'option_c' => 100, 'option_d' => 100, 'correct_answer' => 1];
const CSV_MAX_BYTES = 200000;
const CSV_MAX_ROWS = 200;

function questionKey(string $s): string
{
    return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $s)), 'UTF-8');
}

// File ka masla ho to RuntimeException; har row ka apna 'error' hota hai
function parseQuizCsv(string $path): array
{
    $raw = (string) file_get_contents($path, false, null, 0, CSV_MAX_BYTES + 1);
    if (strlen($raw) > CSV_MAX_BYTES) {
        throw new RuntimeException('File is too large (maximum 200 KB).');
    }
    if (str_contains($raw, "\0") || str_starts_with($raw, 'PK')) {
        throw new RuntimeException('This is not a CSV text file. In Excel use Save As > CSV UTF-8.');
    }
    if (!mb_check_encoding($raw, 'UTF-8')) {
        throw new RuntimeException('File is not UTF-8. In Excel use Save As > CSV UTF-8.');
    }
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
    $first = strtok($raw, "\r\n") ?: '';
    $sep = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';

    $f = fopen('php://temp', 'r+');
    fwrite($f, $raw);
    rewind($f);
    $header = array_map(fn($c) => strtolower(trim((string) $c)), fgetcsv($f, null, $sep, '"', '') ?: []);
    $missing = array_diff(array_keys(CSV_COLUMNS), $header);
    if ($missing) {
        throw new RuntimeException('Missing columns: ' . implode(', ', $missing) . '.');
    }
    if (count($header) !== count(array_unique($header))) {
        throw new RuntimeException('A column name appears twice in the header.');
    }

    $rows = [];
    $seen = [];
    $number = 1; // header = row 1
    while (($cells = fgetcsv($f, null, $sep, '"', '')) !== false) {
        $number++;
        if (trim(implode('', $cells)) === '') {
            continue;
        }
        if (count($rows) >= CSV_MAX_ROWS) {
            throw new RuntimeException('Too many rows (maximum ' . CSV_MAX_ROWS . ' questions).');
        }
        $row = ['number' => $number, 'error' => '', 'badAnswer' => false];
        foreach (CSV_COLUMNS as $name => $max) {
            $value = trim((string) ($cells[array_search($name, $header, true)] ?? ''));
            $row[$name] = $value;
            if ($name !== 'correct_answer' && ($value === '' || mb_strlen($value) > $max)) {
                $row['error'] = $value === '' ? "$name is empty." : "$name is longer than $max characters.";
            }
        }
        $choices = array_map('questionKey', [$row['option_a'], $row['option_b'], $row['option_c'], $row['option_d']]);
        if (trim(implode('', array_slice($cells, count($header)))) !== '') {
            $row['error'] = 'Too many values. Put text that contains commas inside "quotes".';
        } elseif (!$row['error'] && count(array_unique($choices)) < 4) {
            $row['error'] = 'Two options are the same.';
        }
        $key = questionKey($row['question']);
        if (!$row['error'] && isset($seen[$key])) {
            $row['error'] = "Duplicate of row {$seen[$key]}.";
        }
        if (!$row['error']) {
            $seen[$key] = $number;
            $row['correct_answer'] = strtoupper($row['correct_answer']);
            $row['badAnswer'] = !in_array($row['correct_answer'], ['A', 'B', 'C', 'D'], true);
        }
        $rows[] = $row;
    }
    fclose($f);
    if (!$rows) {
        throw new RuntimeException('The file has no questions under the header row.');
    }
    return $rows;
}
