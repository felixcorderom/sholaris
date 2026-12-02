<?php

namespace App\Filament\Teacher\Resources\GradeResource\Pages;

use App\Filament\Teacher\Pages\GradeReport;
use App\Filament\Teacher\Resources\GradeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListGrades extends ListRecords
{
    protected static string $resource = GradeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('gradeReport')
                ->label('Reporte de calificaciones')
                ->icon('heroicon-o-clipboard-document-list')
                ->color('gray')
                ->url(fn () => GradeReport::getUrl()),
            Actions\CreateAction::make()->label('Nueva Calificación'),
        ];
    }
}
