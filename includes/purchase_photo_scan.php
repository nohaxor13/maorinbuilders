<?php
declare(strict_types=1);

/** Run local OCR against PHP's temporary upload, with a bounded processing time. */
function purchase_photo_text(string $image): string
{
    $configured = getenv('MAORIN_TESSERACT_PATH');
    $candidates = $configured ? [$configured] : [
        'D:/Program Files/Tesseract-OCR/tesseract.exe',
        'C:/Program Files/Tesseract-OCR/tesseract.exe',
        '/usr/bin/tesseract',
    ];
    $paths = array_values(array_filter($candidates, 'is_file'));
    if (!$paths || !function_exists('proc_open')) {
        throw new RuntimeException('Local photo scanning is unavailable on this server.');
    }

    $output = tempnam(sys_get_temp_dir(), 'maorin_ocr_');
    if ($output === false) {
        throw new RuntimeException('Could not start the photo scan.');
    }

    $process = null;
    try {
        $null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $process = proc_open(
            [$paths[0], $image, 'stdout', '-l', 'eng', '--psm', '6'],
            [0 => ['file', $null, 'r'], 1 => ['file', $output, 'w'], 2 => ['file', $null, 'w']],
            $pipes,
            null,
            null,
            ['bypass_shell' => true]
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start the local scanner.');
        }

        $deadline = microtime(true) + 20;
        do {
            $status = proc_get_status($process);
            if (!$status['running']) {
                break;
            }
            if (microtime(true) >= $deadline) {
                proc_terminate($process);
                throw new RuntimeException('The scan timed out. Try a smaller or clearer photo.');
            }
            usleep(50000);
        } while (true);

        if ($status['exitcode'] !== 0) {
            throw new RuntimeException('The scanner could not read this photo.');
        }
        return trim((string)file_get_contents($output));
    } finally {
        if (is_resource($process)) {
            proc_close($process);
        }
        unlink($output);
    }
}

function purchase_photo_fields(string $text): array
{
    $fields = [];
    $patterns = [
        'supplier' => '/^(?:supplier|seller|merchant|sold by)\s*[:#-]\s*(.+)$/imu',
        'address' => '/^(?:(?:supplier|seller|merchant)\s+)?address\s*[:#-]\s*(.+)$/imu',
        'project_name' => '/^project(?: name)?\s*[:#-]\s*(.+)$/imu',
        'description' => '/^(?:description|particulars|items?)\s*[:#-]\s*(.+)$/imu',
        'reference' => '/^(?:(?:sales )?invoice|receipt|reference|s\.?i\.?|o\.?r\.?)\s*(?:no\.?(?!\w)|number)?\s*[:#-]?\s*([\pL\d-]*\d[\pL\d\/-]*)\s*$/imu',
        'tin' => '/^(?:vat\b[^\r\n\d]{0,24}?)?(?:supplier\s+|seller\s+)?t\.?i\.?n\.?\s*[:#-]?\s*(\d{3}[- ]?\d{3}[- ]?\d{3}(?:[- ]?\d{3,5})?)(?!\d)/imu',
    ];
    $dateText = null;
    // Invoice forms can put Date beside Sold To on the same line.
    if (preg_match_all('/\bdate(?:[ \t]*[:#-][ \t]*|[ \t]+)(\d{4}[-\/]\d{1,2}[-\/]\d{1,2}|\d{1,2}[-\/]\d{1,2}[-\/]\d{4}|[A-Za-z]+[ \t]+\d{1,2},?[ \t]+\d{4}|\d{1,2}[ \t]+[A-Za-z]+[ \t]+\d{4})(?!\d)/imu', $text, $matches)) {
        $dates = array_unique($matches[1]);
        if (count($dates) === 1) {
            $dateText = $dates[0];
        }
    }
    foreach ($patterns as $field => $pattern) {
        if (preg_match_all($pattern, $text, $matches)) {
            $values = array_unique(array_map('trim', $matches[1]));
            if (count($values) === 1 && $values[0] !== '') {
                $fields[$field] = $values[0];
            }
        }
    }

    $lines = preg_split('/\R/u', trim($text)) ?: [];
    $header = array_slice($lines, 0, 8);
    foreach ($header as $line) {
        $line = trim($line);
        if (preg_match('/\b(?:incorporated|inc\.?|corp\.?|corporation|trading|enterprise[s]?|supplies|hardware|store|company|ltd\.?)\s*$/iu', $line)
            && preg_match('/^\pL/u', $line)) {
            $fields['supplier'] ??= $line;
            break;
        }
    }
    foreach ($header as $line) {
        $line = trim($line);
        if (preg_match('/\b(?:street|avenue|road|city|barangay|brgy\.?|bldg\.?)\b/iu', $line)
            && !preg_match('/^(?:buyer|customer|sold to|ship to|bill to|deliver to)\b/i', $line)) {
            $fields['address'] ??= $line;
            break;
        }
        if (preg_match('/^(?:buyer|customer|sold to|ship to|bill to)\b/i', $line)) {
            break;
        }
    }

    if (!isset($fields['description'])) {
        $items = [];
        $inItems = false;
        foreach ($lines as $line) {
            if (preg_match('/\b(?:description|particulars|item)\b.*\b(?:amount|price|qty|quantity)\b|\b(?:qty|quantity)\b.*\b(?:description|particulars|item)\b/i', $line)) {
                $inItems = true;
                continue;
            }
            if ($inItems && preg_match('/\b(?:sub\s*total|total|vat|amount due|payment)\b/i', $line)) {
                break;
            }
            if ($inItems && preg_match('/^\s*(?:\d+\s*[xX]?\s+)?(.+?)\s+(?:\d[\d,]*\.\d{2}\s+)*\d[\d,]*\.\d{2}\s*$/u', $line, $m)
                && preg_match('/\pL/u', $m[1])) {
                $items[] = trim($m[1]);
            }
        }
        if ($items) {
            $fields['description'] = implode("\n", $items);
        }
    }

    if ($dateText !== null) {
        foreach (['Y-m-d', 'Y/m/d', 'm/d/Y', 'm-d-Y', 'M j, Y', 'F j, Y', 'j M Y', 'j F Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $dateText);
            $issues = DateTimeImmutable::getLastErrors();
            if ($date && !$issues && $date->format('Y') >= '2000' && $date->format('Y') <= '2100') {
                $fields['date'] = $date->format('Y-m-d');
                break;
            }
        }
    }

    // The form divides its Net helper by 1.12 for VAT purchases, so it expects the amount including tax.
    if (preg_match_all('/^(?:(?:grand\s+)?total(?: amount)?(?: due| payable| incl(?:usive)?\.? of vat)?|amount (?:due|payable)|net (?:amount )?payable|total sales inclusive of vat)\s*[:=]?\s*(?:PHP|₱|P)?\s*(\d+(?:,\d{3})*(?:\.\d{2})?)\s*$/imu', $text, $matches)) {
        $amounts = array_unique(array_map(static fn (string $value): string =>
            number_format((float)str_replace(',', '', $value), 2, '.', ''), $matches[1]));
        if (count($amounts) === 1) {
            $fields['net_view'] = $amounts[0];
        }
    }
    return $fields;
}
