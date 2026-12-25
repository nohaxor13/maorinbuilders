<?php
namespace PurchasesIO;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ExcelWriter {
  public static function write(array $rows, string $outPath): void {
    $ss = new Spreadsheet();
    $sheet = $ss->getActiveSheet();
    $sheet->setTitle('Purchase Journal');

    // Reference-like headers (order matters)
    $headers = [
      'Date','Supplier','Ref Page','TIN','VAT/NVAT','Address','Category',
      'Description','Project Name','Reference','Input VAT','Vatable','NonVAT',
      'Freight & Handling','Cash','Account Title','Debit','Credit','Remarks'
    ];

    // Header row
    $r = 1; $c = 1;
    foreach ($headers as $h) {
      $sheet->setCellValue([$c++, $r], $h);
    }

    // Data rows
    foreach ($rows as $row) {
      $r++; $c = 1;
      $sheet->setCellValue([$c++, $r], $row['date'] ?? null);
      $sheet->setCellValue([$c++, $r], $row['supplier'] ?? null);
      $sheet->setCellValue([$c++, $r], $row['ref_page'] ?? null);
      $sheet->setCellValueExplicit([$c++, $r], (string)($row['tin'] ?? ''), DataType::TYPE_STRING);
      $sheet->setCellValue([$c++, $r], $row['vat_nvat'] ?? null);
      $sheet->setCellValue([$c++, $r], $row['address'] ?? null);
      $sheet->setCellValue([$c++, $r], $row['category'] ?? null);
      $sheet->setCellValue([$c++, $r], $row['description'] ?? null);
      $sheet->setCellValue([$c++, $r], $row['project_name'] ?? null);
      $sheet->setCellValue([$c++, $r], $row['reference'] ?? null);
      $sheet->setCellValue([$c++, $r], $row['input_vat'] ?? null);
      $sheet->setCellValue([$c++, $r], $row['vatable'] ?? null);
      $sheet->setCellValue([$c++, $r], $row['non_vat'] ?? null);
      $sheet->setCellValue([$c++, $r], $row['freight_handling'] ?? null);
      $sheet->setCellValue([$c++, $r], $row['cash'] ?? null);
      $sheet->setCellValue([$c++, $r], $row['account_title'] ?? null);
      $sheet->setCellValue([$c++, $r], $row['debit'] ?? null);
      $sheet->setCellValue([$c++, $r], $row['credit'] ?? null);
      $sheet->setCellValue([$c++, $r], $row['remarks'] ?? null);
    }

    // Basic styling (freeze header)
    $sheet->freezePane('A2');

    $writer = new Xlsx($ss);
    $writer->setPreCalculateFormulas(false);
    $writer->save($outPath);
  }
}
