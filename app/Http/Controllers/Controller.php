<?php

namespace App\Http\Controllers;

abstract class Controller
{
    // How many rows each filter tab would show: the query carries every filter but the tab's own
    protected function tabCounts(\Illuminate\Database\Eloquent\Builder $query, string $column): array
    {
        $counts = (clone $query)->toBase()
            ->select($column . ' as tab')
            ->selectRaw('COUNT(*) as total')
            ->groupBy($column)
            ->pluck('total', 'tab');

        return ['all' => (int) $counts->sum()] + $counts->map(fn ($total) => (int) $total)->all();
    }

}
