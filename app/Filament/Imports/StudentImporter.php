<?php

namespace App\Filament\Imports;

use App\Models\Course;
use App\Models\Student;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;

class StudentImporter extends Importer
{
    protected static ?string $model = Student::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('first_name')
                ->label('Nombre(s)')
                ->requiredMapping()
                ->rules(['required', 'max:255']),

            ImportColumn::make('last_name')
                ->label('Apellidos')
                ->requiredMapping()
                ->rules(['required', 'max:255']),

            ImportColumn::make('date_of_birth')
                ->label('Fecha de Nacimiento (YYYY-MM-DD)')
                ->rules(['required', 'date']),

            ImportColumn::make('parent_name')
                ->label('Nombre del Tutor')
                ->rules(['required', 'max:255']),

            ImportColumn::make('parent_contact')
                ->label('Teléfono del Tutor')
                ->rules(['required', 'max:20']),

            ImportColumn::make('course_id')
                ->label('Sección (nombre exacto)')
                ->fillRecordUsing(function (Student $record, string $state, array $options): void {
                    $course = Course::where('name', trim($state))
                        ->where('school_id', static::schoolIdFrom($options))
                        ->first();
                    $record->course_id = $course?->id;
                }),
        ];
    }

    public function resolveRecord(): ?Student
    {
        return new Student;
    }

    protected function beforeSave(): void
    {
        $this->record->school_id = static::schoolIdFrom($this->options);
    }

    /**
     * The school is fixed when the import starts (StudentResource passes it in
     * the options), because a queued job has no session to read it from.
     */
    public static function schoolIdFrom(array $options): int
    {
        $schoolId = (int) ($options['school_id'] ?? 0);

        if (! $schoolId) {
            throw new \RuntimeException('La importación de estudiantes no indica el centro educativo.');
        }

        return $schoolId;
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'La importación de estudiantes completó. '
            .number_format($import->successful_rows).' '
            .str('fila')->plural($import->successful_rows).' importadas correctamente.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' '.number_format($failedRowsCount).' fallaron.';
        }

        return $body;
    }
}
