<?php

namespace App\Filament\Filters;

use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;

class CreatedAtFilter extends SelectFilter
{
    public static function make(?string $name = 'created_at'): static
    {
        return parent::make($name)
            ->label(__('Creado'))
            ->options([
                'today' => __('Hoy'),
                'week' => __('Esta semana'),
                'month' => __('Este mes'),
                'year' => __('Este año'),
            ])
            ->query(function (Builder $query, array $data): void {
                match ($data['value'] ?? null) {
                    'today' => $query->whereDate('created_at', today()),
                    'week' => $query->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]),
                    'month' => $query->whereMonth('created_at', now()->month)->whereYear('created_at', now()->year),
                    'year' => $query->whereYear('created_at', now()->year),
                    default => null,
                };
            });
    }
}
