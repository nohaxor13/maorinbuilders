<?php
// PATH: /MaorinBuilders/journal_import.php
declare(strict_types=1);

ini_set('display_errors', '0');
error_reporting(E_ALL);

function respond_json($statusCode, array $payload) {
  http_response_code($statusCode);
  header('Content-Type: application/json; charset=utf-8');
  echo json_encode($payload);
  exit;
}


require "config.php";
require "helpers.php";
redirect_if_not_logged_in();
require_permission($pdo, 'import_journal');

// ----- autoload -----
$autoloadCandidates = [
  __DIR__ . '/vendor/autoload.php',
  __DIR__ . '/../vendor/autoload.php',
  dirname(__DIR__) . '/vendor/autoload.php',
];
$autoloadOk = false;
foreach ($autoloadCandidates as $cand) {
  if (is_file($cand)) { require_once $cand; $autoloadOk = true; break; }
}
if (!$autoloadOk) {
  respond_json(500, ['ok'=>false,'message'=>'PhpSpreadsheet autoloader not found. Install phpoffice/phpspreadsheet.']);
}

use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\Date as XlsDate;

require_once __DIR__ . '/includes/purchase_journal_import.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['template'])) {
  header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
  header('Content-Disposition: attachment; filename="Purchase Journal Import Template.xlsx"');
  header('Cache-Control: private, no-store');
  (new XlsxWriter(purchase_import_template()))->save('php://output');
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  ?>
  <!doctype html><html lang="en"><head><meta charset="utf-8"><title>Import Journal</title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"></head>
  <body class="p-4">
    <h3>Import Purchase Journal</h3>
    <a class="btn btn-outline-primary" href="?template=1">Download blank Excel template</a>
    <a class="btn btn-outline-secondary" href="purchase_list.php">Back to Purchase Journal</a>
    <p class="mt-3">Enter one purchase per row. Use YYYY-MM-DD for dates. Reference is optional.
      Keep the column headings. Preview first, then clear Preview only to add the purchases.</p>
    <form method="post" enctype="multipart/form-data" class="mt-3" id="import-form">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
      <div class="mb-3">
        <label class="form-label">Excel file (.xlsx)</label>
        <input type="file" name="file" accept=".xlsx" class="form-control" required>
      </div>
      <div class="form-check mb-3">
        <input class="form-check-input" type="checkbox" name="dry_run" value="1" id="dryrun" checked>
        <label class="form-check-label" for="dryrun">Preview only</label>
      </div>
      <button class="btn btn-primary" type="submit">Import</button>

    </form>
    <div id="import-result" class="mt-3" role="status"></div>
    <script>
      const form = document.getElementById('import-form');
      const result = document.getElementById('import-result');
      const button = form.querySelector('button[type="submit"]');
      form.addEventListener('submit', async (event) => {
        event.preventDefault();
        result.textContent = 'Checking workbook...';
        button.disabled = true;
        try {
          const response = await fetch(location.pathname, { method: 'POST', body: new FormData(form) });
          const data = await response.json();
          result.textContent = data.message || '';
          const details = data.errors || data.conflicts || data.rows;
          if (details?.length) {
            const list = document.createElement('ul');
            for (const item of details) {
              const line = document.createElement('li');
              if (item.reason) {
                const match = item.journal_entry_id
                  ? 'journal entry #' + item.journal_entry_id : 'Excel row ' + item.matching_excel_row;
                line.textContent = 'Excel row ' + item.row + ': ' + item.reason + ' (' + match + ', '
                  + item.supplier + ', ' + item.matching_date + ', ' + item.matching_total
                  + (item.matching_reference ? ', reference ' + item.matching_reference : '') + ').';
              } else if (item.message) {
                line.textContent = 'Excel row ' + item.row + ': ' + item.message;
              } else {
                line.textContent = 'Excel row ' + item.excel_row + ': ' + item.date + ', '
                  + item.supplier + ', total ' + item.total + (item.reference ? ', reference ' + item.reference : '');
              }
              list.append(line);
            }
            result.append(list);
          }
        } catch {
          result.textContent = 'Could not read the import result. Check the Purchase Journal before retrying.';
        } finally {
          button.disabled = false;
        }
      });
    </script>
  </body></html>
  <?php
  exit;
}

$lockHeld = false;
$status = 200;
try {
  csrf_verify();
  $uid = $_SESSION['user_id'] ?? 0;
  if (!$uid) throw new Exception("Unauthorized.");

  if (empty($_FILES['file']) || !empty($_FILES['file']['error'])) {
    $err = $_FILES['file']['error'] ?? 0;
    throw new InvalidArgumentException($err ? "Upload error code {$err}." : "No file uploaded.");
  }
  $tmp = $_FILES['file']['tmp_name'];
  if (!is_uploaded_file($tmp)) throw new InvalidArgumentException("Upload failed.");

  $dryRun = isset($_POST['dry_run']) && $_POST['dry_run'] === '1';

  // ---- load workbook ----
  try {
    $spreadsheet = (new Xlsx())->load($tmp);
  } catch (Throwable $e) {
    throw new InvalidArgumentException("Could not read the workbook. Upload a valid .xlsx file.");
  }
  $sheet = $spreadsheet->getSheetByName('Purchase Journal') ?? $spreadsheet->getActiveSheet();

  // ---- helpers (A1 addressing) ----
  $highestCol = $sheet->getHighestColumn();
  $highestIdx = Coordinate::columnIndexFromString($highestCol);

  $cellValue = function(int $col, int $row) use ($sheet): mixed {
    $addr = Coordinate::stringFromColumnIndex($col) . $row;
    return $sheet->getCell($addr)->getValue();
  };
  $cellCalc  = function(int $col, int $row) use ($sheet): mixed {
    $addr = Coordinate::stringFromColumnIndex($col) . $row;
    return $sheet->getCell($addr)->getCalculatedValue();
  };
  // ---- detect header top row (looks for DATE + SUPPLIER in same row) ----
  $headerTopRow = null;
  for ($r = 1; $r <= 80; $r++) {
    $vals = [];
    for ($c = 1; $c <= $highestIdx; $c++) {
      $vals[] = strtoupper(trim((string)$cellValue($c, $r)));
    }
    $hasDate = in_array('DATE', $vals, true);
    $hasSupplier = false;
    foreach ($vals as $v) { if (strpos($v, 'SUPPLIER') !== false) { $hasSupplier = true; break; } }
    if ($hasDate && $hasSupplier) { $headerTopRow = $r; break; }
  }
  if (!$headerTopRow) throw new InvalidArgumentException("Could not find the Date and Supplier headings. Use the blank template.");

  // The existing report layout uses grouped headers above its detail columns.
  $grouped = false;
  for ($c = 1; $c <= $highestIdx; $c++) {
    $heading = strtolower(preg_replace('/\s+/', '', (string)$cellValue($c, $headerTopRow)));
    if (in_array($heading, ['debit', 'sundry'], true)
        && trim((string)$cellValue($c, $headerTopRow + 1)) !== '') {
      $detail = strtolower(trim((string)$cellValue($c, $headerTopRow + 1)));
      $grouped = $grouped || in_array($detail, ['input vat', 'account title', 'direct materials'], true);
    }
  }
  $firstDataRow = $headerTopRow + ($grouped ? 2 : 1);

  // ---- build two-line header keys ----
  $colKeys = [];
  for ($c = 1; $c <= $highestIdx; $c++) {
    $top = trim((string)$cellValue($c, $headerTopRow));
    $sub = $grouped ? trim((string)$cellValue($c, $headerTopRow + 1)) : '';
    $key = $top && $sub ? ($top.' / '.$sub) : ($top ?: $sub);
    $key = preg_replace('/\s+/', ' ', $key);
    $colKeys[$c] = $key;
  }

  // ---- tolerant header normalization + mapping (with fuzzy resolver) ----
  $norm = function(string $s): string {
    $s = trim($s);
    $s = preg_replace('/\s+/', ' ', $s);
    $s = str_ireplace(['.', '–', '—'], '', $s);     // remove dots & long dashes
    $s = str_replace([' / ', '/', '-'], ' ', $s);   // unify separators to space
    $s = preg_replace('/\s+/', ' ', $s);
    return strtolower($s);
  };

  $mapNorm = [
    // basics
    'date' => 'date',
    'supplier' => 'supplier',
    'supplier ' => 'supplier',
    'ref page' => 'ref_page',
    'voucher no' => null,
    'tin' => 'tin',
    'vat nvat' => 'vat_nvat',
    'address' => 'address',
    'category' => 'category',
    'description' => 'description',
    'project id' => null,
    'project name' => 'project_name',
    'reference' => 'reference',
    'invoice no' => 'reference',
    'receipt no' => 'reference',
    'payment terms' => null,
    'remarks' => 'remarks',
    'remarks ' => 'remarks',

    // grouped/sundry
    'd e b i t input vat' => 'input_vat',
    'd e b i t direct materials' => 'vatable',
    'd e b i t direct materials 1' => 'non_vat',
    'd e b i t direct materials 2' => 'total',
    'd e b i t freight & handling' => 'freight_handling',
    'd e b i t cash' => 'cash',

    's u n d r y account title' => 'account_title',
    's u n d r y debit' => 'debit',
    's u n d r y credit' => 'credit',

    // single-row straightforward
    'input vat' => 'input_vat',
    'vatable'   => 'vatable',
    'vat able'  => 'vatable',
    'nonvat'    => 'non_vat',
    'non vat'   => 'non_vat',
    'total'     => 'total',
    'freight & handling' => 'freight_handling',
    'freight and handling' => 'freight_handling',
    'cash'      => 'cash',
    'account title' => 'account_title',
    'debit' => 'debit',
    'credit'=> 'credit',

    // single-row header used in your file
    'direct materials'   => 'vatable',
    'direct materials 1' => 'non_vat',
    'direct materials 2' => 'total',
  ];

  $fuzzyResolve = function(string $k) use ($mapNorm) : ?string {
    if (isset($mapNorm[$k])) return $mapNorm[$k];

    // generic contains checks
    if (strpos($k, 'input') !== false && strpos($k, 'vat') !== false) return 'input_vat';

    // VATable variants
    if (strpos($k, 'vatable') !== false) return 'vatable';
    if (strpos($k, 'vat able') !== false) return 'vatable';
    if (preg_match('/\bv\s*a\s*t\s*able\b/', $k)) return 'vatable';

    // Non-VAT variants
    if (strpos($k, 'non vat') !== false) return 'non_vat';
    if (strpos($k, 'nonvat') !== false)  return 'non_vat';
    if (preg_match('/\bnon\s*v\s*a\s*t\b/', $k)) return 'non_vat';

    // Total but not grand/subtotal headers
    if ($k === 'total') return 'total';
    if (preg_match('/(^|\s)total($|\s)/', $k) && stripos($k, 'grand') === false && stripos($k, 'sub') === false) return 'total';

    // Cash / Freight
    if (strpos($k, 'cash') !== false) return 'cash';
    if (strpos($k, 'freight') !== false) return 'freight_handling';

    return null;
  };

  $colToField = [];
  $debugHeaders = [];
  for ($c = 1; $c <= $highestIdx; $c++) {
    $rawKey = $colKeys[$c] ?? '';
    $kNorm  = $norm($rawKey);
    $field  = $fuzzyResolve($kNorm);
    $colToField[$c] = $field; // may be null
    $debugHeaders[] = ['col'=>$c,'raw'=>$rawKey,'norm'=>$kNorm,'field'=>$field];
  }

  // --- Heuristic: "Direct Materials" spans 3 columns with blank neighbors ---
  for ($c = 1; $c <= $highestIdx; $c++) {
    $kNorm = $norm((string)($colKeys[$c] ?? ''));
    if ($kNorm === 'direct materials') {
      // c = VATable
      if (!$colToField[$c]) $colToField[$c] = 'vatable';

      // c+1 = NonVAT (if exists & unmapped or blank header)
      if ($c + 1 <= $highestIdx) {
        $n1Norm = $norm((string)($colKeys[$c+1] ?? ''));
        if (!$colToField[$c+1] && ($n1Norm === '' || $n1Norm === 'direct materials 1')) {
          $colToField[$c+1] = 'non_vat';
        }
      }
      // c+2 = Total (if exists & unmapped or blank header)
      if ($c + 2 <= $highestIdx) {
        $n2Norm = $norm((string)($colKeys[$c+2] ?? ''));
        if (!$colToField[$c+2] && ($n2Norm === '' || $n2Norm === 'direct materials 2')) {
          $colToField[$c+2] = 'total';
        }
      }
    }
  }
  // refresh debug headers to reflect the heuristic
  $debugHeaders = [];
  for ($c = 1; $c <= $highestIdx; $c++) {
    $debugHeaders[] = ['col'=>$c,'raw'=>$colKeys[$c] ?? '', 'norm'=>$norm((string)($colKeys[$c] ?? '')), 'field'=>$colToField[$c] ?? null];
  }

  $mappedFields = array_filter($colToField);
  foreach (['date', 'supplier', 'total'] as $required) {
    if (!in_array($required, $mappedFields, true)) {
      throw new InvalidArgumentException('Missing column: ' . PURCHASE_IMPORT_HEADERS[$required] . '. Use the blank template.');
    }
  }
  if (count($mappedFields) !== count(array_unique($mappedFields))) {
    throw new InvalidArgumentException('More than one column maps to the same field. Use the blank template.');
  }

  $errors = [];
  $rows = [];
  $lastDate = null;
  for ($r = $firstDataRow, $last = $sheet->getHighestDataRow(); $r <= $last; $r++) {
    $values = [];
    foreach ($mappedFields as $c => $field) {
      $values[$field] = trim((string)$cellCalc($c, $r));
    }
    if (!array_filter($values, static fn (string $value): bool => $value !== '')) {
      continue;
    }
    if ($grouped && $r <= $firstDataRow + 1 && $values['date'] === '' && $values['supplier'] === ''
        && (in_array('Registered Name', $values, true) || in_array('Project ID', $values, true))) {
      continue;
    }
    if ($grouped && $values['date'] === '' &&
        preg_match('/^(?:grand\s+)?(?:sub\s*)?total:?$/i', $values['supplier'])) {
      continue;
    }

    try {
      $record = array_fill_keys(array_keys(PURCHASE_IMPORT_HEADERS), null);
      foreach ($values as $field => $value) {
        $record[$field] = $value !== '' ? $value : null;
      }
      foreach (PURCHASE_IMPORT_AMOUNTS as $field) {
        try {
          $record[$field] = purchase_import_amount($grouped && $record[$field] === '-' ? null : $record[$field]);
        } catch (InvalidArgumentException $e) {
          throw new InvalidArgumentException(PURCHASE_IMPORT_HEADERS[$field] . ': ' . $e->getMessage());
        }
      }

      $rawDate = $values['date'];
      $date = null;
      if ($rawDate === '' && $grouped) {
        $date = $lastDate;
      } elseif (is_numeric($rawDate) && (float)$rawDate >= 1 && (float)$rawDate < 2958466) {
        $date = XlsDate::excelToDateTimeObject((float)$rawDate)->format('Y-m-d');
      } elseif (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $rawDate, $parts)
          && checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])) {
        $date = $rawDate;
      } elseif ($grouped && preg_match('~^(\d{1,2})/(\d{1,2})/(\d{4})$~D', $rawDate, $parts)
          && checkdate((int)$parts[1], (int)$parts[2], (int)$parts[3])) {
        $date = sprintf('%04d-%02d-%02d', $parts[3], $parts[1], $parts[2]);
      }
      if ($date === null && $grouped && preg_match('/^\d{1,2} [A-Za-z]+ \d{4}$/D', $rawDate)) {
        $formatted = DateTimeImmutable::createFromFormat('!j F Y', $rawDate);
        if ($formatted && $formatted->format('j F Y') === ltrim($rawDate, '0')) {
          $date = $formatted->format('Y-m-d');
        }
      }
      if ($date === null) {
        throw new InvalidArgumentException('Enter a valid date as YYYY-MM-DD.');
      }
      $lastDate = $record['date'] = $date;
      if ($record['supplier'] === null || $values['total'] === '') {
        throw new InvalidArgumentException('Supplier and Total are required.');
      }
      if ($record['vat_nvat'] !== null && !in_array($record['vat_nvat'], ['VAT', 'NonVAT'], true)) {
        throw new InvalidArgumentException('VAT / NVAT must be VAT or NonVAT.');
      }
      foreach (['ref_page' => 120, 'tin' => 120, 'supplier' => 255, 'address' => 255,
                'category' => 255, 'project_name' => 255, 'reference' => 255, 'account_title' => 255] as $field => $max) {
        if (mb_strlen($record[$field] ?? '', 'UTF-8') > $max) {
          throw new InvalidArgumentException(PURCHASE_IMPORT_HEADERS[$field] . " exceeds $max characters.");
        }
      }
      $rows[$r] = $record;
    } catch (InvalidArgumentException $e) {
      $errors[] = ['row' => $r, 'message' => $e->getMessage()];
    }
  }

  if ($errors) {
    $status = 422;
    $result = ['ok' => false, 'inserted' => 0, 'message' => 'Fix the rows below. No purchases were saved.', 'errors' => $errors];
  } else {
    if (!$rows) {
      throw new InvalidArgumentException('The workbook contains no purchase rows.');
    }
    if (!$dryRun) {
      $lockHeld = (int)$pdo->query("SELECT GET_LOCK(CONCAT(DATABASE(), ':purchase_journal_import'), 10)")->fetchColumn() === 1;
      if (!$lockHeld) {
        throw new InvalidArgumentException('Another import is running. Try again shortly.');
      }
      $pdo->beginTransaction();
    }

    $conflicts = purchase_import_conflicts($pdo, $rows);
    if ($conflicts) {
      $status = 409;
      $result = ['ok' => false, 'inserted' => 0,
        'message' => 'Import stopped for duplicate review. No purchases were saved.', 'conflicts' => $conflicts];
    } elseif ($dryRun) {
      $preview = [];
      foreach ($rows as $number => $record) {
        $preview[] = $record + ['excel_row' => $number];
      }
      $result = ['ok' => true, 'dry_run' => true, 'inserted' => 0,
        'message' => count($rows) . ' purchases ready to import. No purchases were saved.',
        'rows' => $preview, 'headers' => $debugHeaders];
    } else {
      $fields = array_keys(PURCHASE_IMPORT_HEADERS);
      $names = implode(', ', array_map(static fn (string $field): string => chr(96) . $field . chr(96), $fields));
      $parameters = implode(', ', array_map(static fn (string $field): string => ":$field", $fields));
      $insert = $pdo->prepare("INSERT INTO purchase_entries (user_id, $names) VALUES (:user_id, $parameters)");
      foreach ($rows as $record) {
        $insert->execute($record + ['user_id' => $uid]);
      }
      $pdo->commit();
      $result = ['ok' => true, 'dry_run' => false, 'inserted' => count($rows),
        'message' => count($rows) . ' purchases added to the Purchase Journal.'];
    }
  }
} catch (InvalidArgumentException $e) {
  $status = 422;
  $result = ['ok' => false, 'inserted' => 0, 'message' => $e->getMessage()];
} catch (Throwable $e) {
  $status = 500;
  error_log('Purchase Journal import failed (' . get_class($e) . ').');
  $result = ['ok' => false, 'inserted' => 0, 'message' => 'The import could not be completed. No purchases were saved.'];
} finally {
  if ($pdo->inTransaction()) {
    $pdo->rollBack();
  }
  if ($lockHeld) {
    $pdo->query("SELECT RELEASE_LOCK(CONCAT(DATABASE(), ':purchase_journal_import'))");
  }
}

respond_json($status, $result);
