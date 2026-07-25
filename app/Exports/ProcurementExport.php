<?php

namespace App\Exports;

use App\Models\Procurement;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class ProcurementExport implements FromView, WithStyles, WithEvents
{
    protected $monthYear;
    protected $phase;

    public function __construct($monthYear = null, $phase = null)
    {
        $this->monthYear = $monthYear;
        $this->phase = $phase;
    }

    /**
     * Query all procurement data ordered by latest.
     */
    public function query()
    {
        $query = Procurement::query()->orderBy('tanggal_masuk', 'asc');
        if ($this->monthYear) {
            $query->whereRaw("DATE_FORMAT(tanggal_masuk, '%Y-%m') = ?", [$this->monthYear]);
        }
        if ($this->phase) {
            $query->where('phase', $this->phase);
        }
        return $query;
    }

    /**
     * Helper method for test suite compatibility.
     */
    public function collection()
    {
        return $this->query()->get();
    }

    /**
     * Return view for Excel export.
     */
    public function view(): View
    {
        return view('exports.procurement-excel', [
            'procurements' => $this->query()->get(),
            'generatedAt'  => now()->format('d M Y H:i:s'),
        ]);
    }

    /**
     * Style the header row and Kop Surat.
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'size' => 14],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
            2 => [
                'font' => ['bold' => true, 'size' => 11],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
            3 => [
                'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '555555']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
            5 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '2F3F52'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }

    /**
     * Register events to apply styles, auto-filter on row 5, and custom column widths.
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function(AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $highestRow = $sheet->getHighestRow();

                // Merge cells for Kop Surat
                $sheet->mergeCells('A1:R1');
                $sheet->mergeCells('A2:R2');
                $sheet->mergeCells('A3:R3');

                if ($highestRow >= 5) {
                    // Borders
                    $sheet->getStyle("A5:R{$highestRow}")->applyFromArray([
                        'borders' => [
                            'allBorders' => [
                                'borderStyle' => Border::BORDER_THIN,
                                'color'       => ['rgb' => 'CCCCCC'],
                            ],
                        ],
                    ]);

                    // Set Auto Filter from Row 5 onwards
                    $sheet->setAutoFilter("A5:R{$highestRow}");

                    // Text formatting
                    $sheet->getStyle("A5:R{$highestRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
                    $sheet->getStyle("E5:E{$highestRow}")->getAlignment()->setWrapText(true); // Description
                    $sheet->getStyle("Q5:Q{$highestRow}")->getAlignment()->setWrapText(true); // Vendor
                }

                // Custom Auto-sizing: ignores row 1 to 4 (Kop Surat) to prevent extremely wide columns
                foreach (range('A', 'R') as $col) {
                    $maxLength = 0;
                    for ($row = 5; $row <= $highestRow; $row++) {
                        $val = $sheet->getCell($col . $row)->getValue();
                        if ($val !== null) {
                            $maxLength = max($maxLength, strlen((string)$val));
                        }
                    }
                    $width = max($maxLength + 4, 10);
                    if ($col === 'E') { // Description
                        $width = min($width, 40);
                    }
                    if ($col === 'Q') { // Vendor
                        $width = min($width, 30);
                    }
                    $sheet->getColumnDimension($col)->setWidth($width);
                }
            }
        ];
    }
}
