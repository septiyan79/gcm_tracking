<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderCylinder;
use App\Models\OrderWorkflowLog;
use App\Models\Role;
use App\Models\User;
use App\Models\FormSection;
use App\Models\UserSectionPermission;

class Book1DataSeeder extends Seeder
{
    public function run(): void
    {
        $filePath = base_path('SOURCE/Book1.xlsx');

        if (!file_exists($filePath)) {
            $this->command->error("File Excel tidak ditemukan di: {$filePath}");
            return;
        }

        $this->command->info("Membaca file Excel: {$filePath} ...");

        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getSheetByName('November 2026') ?? $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();

        $userRole = Role::where('name', 'user')->first();
        $sections = FormSection::all();

        $importedCount = 0;

        DB::transaction(function () use ($sheet, $highestRow, $userRole, $sections, &$importedCount) {
            // Data pada Book1.xlsx dimulai dari baris ke-5
            for ($row = 5; $row <= $highestRow; $row++) {
                $articleName = trim((string) $this->getCellValue($sheet, "B{$row}"));

                // Lewati baris kosong (misal baris 116 hanya ada nomor urut tanpa artikel)
                if ($articleName === '') {
                    continue;
                }

                // 1. Master Customer (Kolom C)
                $customerName = trim(preg_replace('/\s+/', ' ', (string) $this->getCellValue($sheet, "C{$row}")));
                if ($customerName === '') {
                    $customerName = 'Unknown Customer';
                }
                $customer = Customer::firstOrCreate(['name' => $customerName]);

                // 2. Sales PIC (Kolom D) -> Relasi ke tabel users
                $salesName = trim((string) $this->getCellValue($sheet, "D{$row}"));
                $salesId = null;

                if ($salesName !== '') {
                    $salesEmail = Str::slug($salesName) . '@gcm.local';
                    $salesUser = User::firstOrCreate(
                        ['email' => $salesEmail],
                        [
                            'name'       => ucwords(strtolower($salesName)),
                            'password'   => Hash::make('password'),
                            'department' => 'Sales',
                            'is_active'  => true,
                        ]
                    );

                    // Berikan role 'user' dan hak akses default Seksi 1 jika user baru dibuat
                    if ($salesUser->wasRecentlyCreated && $userRole) {
                        $salesUser->roles()->syncWithoutDetaching([$userRole->id]);
                        foreach ($sections as $sec) {
                            UserSectionPermission::firstOrCreate(
                                [
                                    'user_id'      => $salesUser->id,
                                    'section_code' => $sec->section_code,
                                ],
                                [
                                    'can_view' => true,
                                    'can_edit' => $sec->section_code === 'ORDER_INFO',
                                ]
                            );
                        }
                    }

                    $salesId = $salesUser->id;
                }

                // 3. Normalisasi Atribut Order
                $noRegisterMdg     = $this->cleanString($this->getCellValue($sheet, "E{$row}"));
                $noOrder           = $this->cleanString($this->getCellValue($sheet, "F{$row}"));
                $rawStatusOrder    = strtoupper(trim((string) $this->getCellValue($sheet, "G{$row}")));
                $statusOrder       = str_contains($rawStatusOrder, 'CHG') ? 'CHANGE' : 'NEW';
                $kodeProfilGravure = $this->cleanString($this->getCellValue($sheet, "H{$row}"));

                $rawAcc = strtoupper(trim((string) $this->getCellValue($sheet, "I{$row}")));
                $accType = in_array($rawAcc, ['SLS', 'CUST', 'GRV']) ? $rawAcc : null;

                $lebarMaterial = $this->toDecimal($this->getCellValue($sheet, "J{$row}"));
                $width         = $this->toDecimal($this->getCellValue($sheet, "K{$row}"));
                $circum        = $this->toDecimal($this->getCellValue($sheet, "L{$row}"));
                $pitch         = $this->toDecimal($this->getCellValue($sheet, "M{$row}"));
                $totalColor    = (int) ($this->getCellValue($sheet, "N{$row}") ?? 0);

                $targetPrintingDate = $this->parseExcelDate($this->getCellValue($sheet, "Y{$row}"));
                $notes              = $this->cleanString($this->getCellValue($sheet, "Z{$row}"));

                // Simpan atau perbarui Order
                $order = Order::updateOrCreate(
                    [
                        'article_name' => $articleName,
                        'no_order'     => $noOrder,
                    ],
                    [
                        'customer_id'          => $customer->id,
                        'sales_id'             => $salesId,
                        'no_register_mdg'      => $noRegisterMdg,
                        'kode_profil_gravure'  => $kodeProfilGravure,
                        'status_order'         => $statusOrder,
                        'acc_type'             => $accType,
                        'lebar_material'       => $lebarMaterial,
                        'width'                => $width,
                        'circum'               => $circum,
                        'pitch'                => $pitch,
                        'total_color'          => $totalColor,
                        'target_printing_date' => $targetPrintingDate,
                        'notes'                => $notes,
                    ]
                );

                // 4. Matrix Silinder 1 s/d 9 (Kolom P sampai X)
                $cylinderCols = ['P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X'];
                foreach ($cylinderCols as $idx => $colLetter) {
                    $colorIndex = $idx + 1;
                    $rawCyl = $this->getCellValue($sheet, "{$colLetter}{$row}");
                    $isProcessed = ((int) $rawCyl === 1);

                    OrderCylinder::updateOrCreate(
                        [
                            'order_id'    => $order->id,
                            'color_index' => $colorIndex,
                        ],
                        [
                            'is_processed' => $isProcessed,
                        ]
                    );
                }
                $order->recalculateColorProses();

                // 5. Log 5 Tahapan Proses (AA s/d AT)
                $stagesMap = [
                    'BLACK_PRINT'     => ['in' => 'AA', 'out' => 'AB', 'remark' => 'AD'],
                    'TOOL_LINK'       => ['in' => 'AE', 'out' => 'AF', 'remark' => 'AH'],
                    'SO_DOCUMENT'     => ['in' => 'AI', 'out' => 'AJ', 'remark' => 'AL'],
                    'MDG'             => ['in' => 'AM', 'out' => 'AN', 'remark' => 'AP'],
                    'CYLINDER_MAKING' => ['in' => 'AQ', 'out' => 'AR', 'remark' => 'AT'],
                ];

                foreach ($stagesMap as $stageType => $cols) {
                    $dateIn  = $this->parseExcelDate($this->getCellValue($sheet, "{$cols['in']}{$row}"));
                    $dateOut = $this->parseExcelDate($this->getCellValue($sheet, "{$cols['out']}{$row}"));
                    $remark  = $this->cleanString($this->getCellValue($sheet, "{$cols['remark']}{$row}"));

                    $durationDays = ($dateIn && $dateOut)
                        ? (int) Carbon::parse($dateIn)->diffInDays(Carbon::parse($dateOut), false)
                        : null;

                    $targetH2Days = ($stageType === 'CYLINDER_MAKING' && $dateOut && $targetPrintingDate)
                        ? (int) Carbon::parse($targetPrintingDate)->diffInDays(Carbon::parse($dateOut), false)
                        : null;

                    OrderWorkflowLog::updateOrCreate(
                        [
                            'order_id'   => $order->id,
                            'stage_type' => $stageType,
                        ],
                        [
                            'date_in'        => $dateIn,
                            'date_out'       => $dateOut,
                            'duration_days'  => $durationDays,
                            'target_h2_days' => $targetH2Days,
                            'remark'         => $remark,
                        ]
                    );
                }

                // 6. Hitung Ulang Scoring AY-BF & Update Status Order
                $order->recalculateScoring();
                $importedCount++;
            }
        });

        $this->command->info("Selesai! Berhasil mengimpor {$importedCount} order dari Book1.xlsx ke SQL Server.");
    }

    private function getCellValue($sheet, string $coord)
    {
        $cell = $sheet->getCell($coord);
        $val = $cell->getValue();

        if (is_string($val) && str_starts_with($val, '=')) {
            try {
                return $cell->getCalculatedValue();
            } catch (\Throwable $e) {
                return $cell->getOldCalculatedValue();
            }
        }

        return $val;
    }

    private function parseExcelDate($value): ?string
    {
        if ($value === null || $value === '' || $value === 0) {
            return null;
        }

        if (is_numeric($value) && (float) $value > 25569) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $value)->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }

        if (is_string($value)) {
            try {
                return Carbon::parse($value)->format('Y-m-d');
            } catch (\Throwable $e) {
                return null;
            }
        }

        return null;
    }

    private function cleanString($value): ?string
    {
        if ($value === null) {
            return null;
        }
        $str = trim((string) $value);
        return $str === '' ? null : $str;
    }

    private function toDecimal($value): ?float
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }
        return round((float) $value, 2);
    }
}