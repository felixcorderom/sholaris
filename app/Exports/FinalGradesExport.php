<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class FinalGradesExport extends DefaultValueBinder implements FromArray, WithCustomValueBinder, WithEvents, WithHeadings, WithStrictNullComparison
{
    private const HEADER_ROW = 7;

    public function __construct(
        private readonly array $report,
        private readonly string $school,
        private readonly string $teacher,
    ) {}

    public function headings(): array
    {
        $columns = ['Estudiante'];

        foreach ($this->report['rubrics'] as $rubric) {
            $columns[] = $rubric->name.' (máx. '.(float) $rubric->percentage.' %)';
        }

        return [
            ['Reporte de calificaciones', $this->school],
            ['Materia', $this->report['subject']],
            ['Sección', $this->report['course']],
            ['Semestre', $this->report['semester'], $this->report['year']],
            ['Docente', $this->teacher],
            ['Ponderación', $this->report['warnings'] === [] ? 'Completa' : implode(' ', $this->report['warnings'])],
            [...$columns, 'Nota final', 'Estado'],
        ];
    }

    public function array(): array
    {
        return array_map(function (array $row): array {
            return [$row['name'], ...array_column($row['components'], 'contribution'), $row['final'], $row['status']];
        }, $this->report['rows']);
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $header = self::HEADER_ROW;
                $lastColumn = $sheet->getHighestColumn();
                $lastColumnIndex = Coordinate::columnIndexFromString($lastColumn);
                $lastRow = $sheet->getHighestRow();
                $finalColumn = Coordinate::stringFromColumnIndex($lastColumnIndex - 1);

                $sheet->freezePane('B'.($header + 1));
                $sheet->setAutoFilter("A{$header}:{$lastColumn}{$lastRow}");
                $sheet->getStyle("A{$header}:{$lastColumn}{$header}")->getFont()->setBold(true);
                $sheet->getStyle("A{$header}:{$lastColumn}{$header}")->getAlignment()->setWrapText(true);
                $sheet->getRowDimension($header)->setRowHeight(45);
                $sheet->getStyle('A1:A6')->getFont()->setBold(true);
                $sheet->mergeCells("B6:{$lastColumn}6");
                $sheet->getStyle('B6')->getAlignment()->setWrapText(true);
                $sheet->getRowDimension(6)->setRowHeight(16 * max(1, count($this->report['warnings'])));
                $sheet->getColumnDimension('A')->setWidth(32);
                $sheet->getColumnDimension($lastColumn)->setWidth(44);

                $firstGradeRow = $header + 1;
                for ($index = 2; $index < $lastColumnIndex; $index++) {
                    $column = Coordinate::stringFromColumnIndex($index);
                    $sheet->getColumnDimension($column)->setWidth(16);
                    // Keep the underlying values in percentage points so the cells can be added directly.
                    $sheet->getStyle("{$column}{$firstGradeRow}:{$column}{$lastRow}")
                        ->getNumberFormat()->setFormatCode($column === $finalColumn ? '0.00' : '0.00 \%');
                }

                $sheet->getStyle("{$finalColumn}{$firstGradeRow}:{$finalColumn}{$lastRow}")->getFont()->setBold(true);
            },
        ];
    }
}
