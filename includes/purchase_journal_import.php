<?php
declare(strict_types=1);

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

const PURCHASE_IMPORT_HEADERS = [
    'date' => 'Date', 'supplier' => 'Supplier', 'ref_page' => 'Ref Page',
    'tin' => 'TIN', 'vat_nvat' => 'VAT / NVAT', 'address' => 'Address',
    'category' => 'Category', 'description' => 'Description',
    'project_name' => 'Project Name', 'reference' => 'Reference',
    'input_vat' => 'Input VAT', 'vatable' => 'VATable', 'non_vat' => 'Non VAT',
    'total' => 'Total', 'freight_handling' => 'Freight & Handling', 'cash' => 'Cash',
    'account_title' => 'Account Title', 'debit' => 'Debit', 'credit' => 'Credit',
    'remarks' => 'Remarks',
];
const PURCHASE_IMPORT_AMOUNTS = [
    'input_vat', 'vatable', 'non_vat', 'total', 'freight_handling', 'cash', 'debit', 'credit',
];

function purchase_import_template(): Spreadsheet
{
    $workbook = new Spreadsheet();
    $sheet = $workbook->getActiveSheet()->setTitle('Purchase Journal');
    $sheet->fromArray(array_values(PURCHASE_IMPORT_HEADERS), null, 'A1');
    $sheet->getStyle('A1:T1')->getFont()->setBold(true);
    $sheet->freezePane('C2');
    foreach (array_keys(PURCHASE_IMPORT_HEADERS) as $index => $field) {
        $column = Coordinate::stringFromColumnIndex($index + 1);
        $sheet->getColumnDimension($column)->setWidth(20);
        $format = in_array($field, PURCHASE_IMPORT_AMOUNTS, true) ? '0.00' : NumberFormat::FORMAT_TEXT;
        $sheet->getStyle($column)->getNumberFormat()->setFormatCode($format);
    }
    return $workbook;
}

function purchase_import_amount(mixed $value): string
{
    $value = trim((string)$value);
    if ($value === '') {
        return '0.00';
    }
    if (preg_match('/^\(([^)]+)\)$/D', $value, $match)) {
        $value = '-' . $match[1];
    }
    if (!preg_match('/^[+-]?(?:\d+|\d{1,3}(?:,\d{3})+)(?:\.\d+)?$/D', $value)) {
        throw new InvalidArgumentException('Enter a valid amount.');
    }
    $amount = round((float)str_replace(',', '', $value), 2);
    if (abs($amount) >= 10000000000) {
        throw new InvalidArgumentException('Amount is too large.');
    }
    return number_format($amount == 0 ? 0 : $amount, 2, '.', '');
}

function purchase_import_match(array $row, array $candidate): ?string
{
    $reference = mb_strtolower(trim((string)$row['reference']), 'UTF-8');
    $otherReference = mb_strtolower(trim((string)$candidate['reference']), 'UTF-8');
    if ($reference !== '' && $otherReference !== '') {
        return $reference === $otherReference ? 'Matching supplier and reference' : null;
    }
    if ($row['date'] === $candidate['date'] && $row['total'] === purchase_import_amount($candidate['total'])) {
        return 'Possible duplicate: matching supplier, date, and total';
    }
    return null;
}

function purchase_import_conflicts(PDO $pdo, array $rows): array
{
    $bySupplier = [];
    $normalize = static fn (string $supplier): string => mb_strtolower(trim($supplier), 'UTF-8');
    foreach ($rows as $record) {
        $bySupplier[$normalize($record['supplier'])] = [];
    }
    $entries = $pdo->query('SELECT id, supplier, reference, date, total FROM purchase_entries');
    foreach ($entries as $entry) {
        $key = $normalize($entry['supplier']);
        if (isset($bySupplier[$key])) {
            $bySupplier[$key][] = $entry;
        }
    }

    $conflicts = [];
    foreach ($rows as $rowNumber => $record) {
        $key = $normalize($record['supplier']);
        foreach ($bySupplier[$key] as $candidate) {
            $reason = purchase_import_match($record, $candidate);
            if ($reason !== null) {
                $conflicts[] = [
                    'row' => $rowNumber,
                    'reason' => $reason,
                    'journal_entry_id' => $candidate['id'] ?? null,
                    'matching_excel_row' => $candidate['excel_row'] ?? null,
                    'supplier' => $record['supplier'],
                    'matching_date' => $candidate['date'],
                    'matching_reference' => $candidate['reference'],
                    'matching_total' => $candidate['total'],
                ];
                break;
            }
        }
        $bySupplier[$key][] = $record + ['excel_row' => $rowNumber];
    }
    return $conflicts;
}
