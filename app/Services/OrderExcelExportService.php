<?php

namespace App\Services;

use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderExcelExportService
{
    public function download(Collection $orders, ?string $monthLabel = null): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();

        // =====================================================
        // SHEET 1: DAFTAR ORDER GCM
        // =====================================================
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Daftar Order GCM');

        $subtitle = $monthLabel
            ? "Periode Bulan Dibuat: {$monthLabel} | Dicetak: " . now()->format('d/m/Y H:i')
            : 'Semua Periode | Dicetak: ' . now()->format('d/m/Y H:i');

        $sheet->setCellValue('A1', 'DAFTAR RENCANA GCM - PRINTING');
        $sheet->setCellValue('A2', $subtitle);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('FF1F4E78');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->getColor()->setARGB('FF64748B');

        $headers = [
            'No', 'No. Order', 'Article', 'Customer', 'Sales', 'Status Order',
            'No. Register MDG', 'Profil Gravure', 'ACC',
            'Lebar Material', 'Width', 'Circum', 'Pitch', 'Total Color', 'Color Proses',
            'Cyl 1', 'Cyl 2', 'Cyl 3', 'Cyl 4', 'Cyl 5', 'Cyl 6', 'Cyl 7', 'Cyl 8', 'Cyl 9',
            'Tgl Printing', 'KET',
            'BP Date In', 'BP Date Out', 'BP Durasi', 'BP Remark',
            'Tool Link In', 'Tool Link Out', 'Tool Link Durasi', 'Tool Link Remark',
            'SO Date In', 'SO Date Out', 'SO Durasi', 'SO Remark',
            'MDG Date In', 'MDG Date Out', 'MDG Durasi', 'MDG Remark',
            'Cyl Date In', 'Cyl Date Out', 'Target H-2', 'Cyl Remark',
            'Skor BP', 'Skor Tool Link', 'Skor SO', 'Skor MDG', 'Skor Cyl', 'Skor Siap Cetak',
            'Total Skor', 'Status Proses',
        ];

        $headerRow = 4;
        foreach ($headers as $idx => $title) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetter}{$headerRow}", $title);
        }

        $lastColLetter = Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A{$headerRow}:{$lastColLetter}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1F4E78']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(24);
        $sheet->freezePane('D5');

        $rowNum = 5;
        foreach ($orders as $index => $order) {
            $cylMap = $order->cylinders->keyBy('color_index');
            $logMap = $order->workflowLogs->keyBy('stage_type');
            $score  = $order->stageScore;

            $bp  = $logMap['BLACK_PRINT'] ?? null;
            $tl  = $logMap['TOOL_LINK'] ?? null;
            $so  = $logMap['SO_DOCUMENT'] ?? null;
            $mdg = $logMap['MDG'] ?? null;
            $cyl = $logMap['CYLINDER_MAKING'] ?? null;

            $rowValues = [
                $index + 1,
                $order->no_order ?? '',
                $order->article_name,
                $order->customer->name ?? '',
                $order->sales->name ?? '',
                $order->status_order,
                $order->no_register_mdg ?? '',
                $order->kode_profil_gravure ?? '',
                $order->acc_type ?? '',
                $order->lebar_material !== null ? (float) $order->lebar_material : null,
                $order->width !== null ? (float) $order->width : null,
                $order->circum !== null ? (float) $order->circum : null,
                $order->pitch !== null ? (float) $order->pitch : null,
                (int) $order->total_color,
                (int) $order->color_proses,
            ];

            for ($i = 1; $i <= 9; $i++) {
                $rowValues[] = ($cylMap[$i]->is_processed ?? false) ? 1 : 0;
            }

            $rowValues = array_merge($rowValues, [
                $order->target_printing_date?->format('Y-m-d') ?? '',
                $order->notes ?? '',
                $bp?->date_in?->format('Y-m-d') ?? '',
                $bp?->date_out?->format('Y-m-d') ?? '',
                $bp?->duration_days,
                $bp?->remark ?? '',
                $tl?->date_in?->format('Y-m-d') ?? '',
                $tl?->date_out?->format('Y-m-d') ?? '',
                $tl?->duration_days,
                $tl?->remark ?? '',
                $so?->date_in?->format('Y-m-d') ?? '',
                $so?->date_out?->format('Y-m-d') ?? '',
                $so?->duration_days,
                $so?->remark ?? '',
                $mdg?->date_in?->format('Y-m-d') ?? '',
                $mdg?->date_out?->format('Y-m-d') ?? '',
                $mdg?->duration_days,
                $mdg?->remark ?? '',
                $cyl?->date_in?->format('Y-m-d') ?? '',
                $cyl?->date_out?->format('Y-m-d') ?? '',
                $cyl?->target_h2_days,
                $cyl?->remark ?? '',
                (int) ($score->score_bp ?? 0),
                (int) ($score->score_tool_link ?? 0),
                (int) ($score->score_so ?? 0),
                (int) ($score->score_mdg ?? 0),
                (int) ($score->score_cylinder ?? 0),
                (int) ($score->score_siap_cetak ?? 0),
                (int) $order->total_score,
                $order->current_status,
            ]);

            foreach ($rowValues as $colIdx => $val) {
                $coord = Coordinate::stringFromColumnIndex($colIdx + 1) . $rowNum;
                if (is_string($val)) {
                    // TYPE_STRING mencegah Excel mengeksekusi teks awalan '=', '+', '-' sebagai rumus
                    $sheet->setCellValueExplicit($coord, $val, DataType::TYPE_STRING);
                } elseif ($val !== null) {
                    $sheet->setCellValue($coord, $val);
                }
            }

            $rowNum++;
        }

        if ($rowNum > 5) {
            $lastDataRow = $rowNum - 1;
            $sheet->getStyle("A{$headerRow}:{$lastColLetter}{$lastDataRow}")
                ->getBorders()
                ->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)
                ->getColor()
                ->setARGB('FFD9E1F2');
        }

        for ($c = 1; $c <= count($headers); $c++) {
            $colLetter = Coordinate::stringFromColumnIndex($c);
            $sheet->getColumnDimension($colLetter)->setAutoSize(true);
        }

        // =====================================================
        // SHEET 2: REKAPITULASI DASHBOARD (BH-BL)
        // =====================================================
        $rekapSheet = $spreadsheet->createSheet();
        $rekapSheet->setTitle('Rekapitulasi');

        $rekapSheet->setCellValue('A1', 'TABEL REKAPITULASI PENCAPAIAN PROSES');
        $rekapSheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FF1F4E78');

        $rekapHeaders = ['NO', 'PROSES', 'HASIL (ORDER)', '%', 'JUMLAH CYLINDER'];
        foreach ($rekapHeaders as $idx => $title) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $rekapSheet->setCellValue("{$colLetter}3", $title);
        }
        $rekapSheet->getStyle('A3:E3')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1F4E78']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $statusList = [
            'WAITING',
            'BLACK PRINT',
            'PROSES TOOL LINK',
            'PROSES SO',
            'PROSES MDG',
            'PROSES CYLINDER',
            'SIAP CETAK',
        ];

        $totalAllOrders = $orders->count();
        $totalAllCyls   = 0;
        $rekapRow       = 4;

        foreach ($statusList as $idx => $statusName) {
            $filtered = $orders->where('current_status', $statusName);
            $count    = $filtered->count();
            $cylSum   = (int) $filtered->filter(fn ($o) => $o->color_proses > 0)->sum('color_proses');
            $pct      = $totalAllOrders > 0 ? round(($count / $totalAllOrders) * 100, 1) : 0;

            $totalAllCyls += $cylSum;

            $rekapSheet->setCellValue("A{$rekapRow}", $idx + 1);
            $rekapSheet->setCellValue("B{$rekapRow}", $statusName);
            $rekapSheet->setCellValue("C{$rekapRow}", $count);
            $rekapSheet->setCellValue("D{$rekapRow}", "{$pct}%");
            $rekapSheet->setCellValue("E{$rekapRow}", $cylSum);
            $rekapRow++;
        }

        $rekapSheet->setCellValue("A{$rekapRow}", 'JUMLAH');
        $rekapSheet->setCellValue("C{$rekapRow}", $totalAllOrders);
        $rekapSheet->setCellValue("D{$rekapRow}", $totalAllOrders > 0 ? '100%' : '0%');
        $rekapSheet->setCellValue("E{$rekapRow}", $totalAllCyls);
        $rekapSheet->getStyle("A{$rekapRow}:E{$rekapRow}")->getFont()->setBold(true);
        $rekapSheet->getStyle("A3:E{$rekapRow}")
            ->getBorders()
            ->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);

        foreach (['A', 'B', 'C', 'D', 'E'] as $col) {
            $rekapSheet->getColumnDimension($col)->setAutoSize(true);
        }

        $spreadsheet->setActiveSheetIndex(0);

        $fileName = 'Laporan_GCM_Printing_' . now()->format('Ymd_His') . '.xlsx';
        $writer   = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}