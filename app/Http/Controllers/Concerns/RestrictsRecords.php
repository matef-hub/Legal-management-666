<?php

namespace App\Http\Controllers\Concerns;

trait RestrictsRecords
{
    /**
     * Narrow a query to the records this user is allowed to see.
     */
    protected function scopeRecords($query, string $module)
    {
        $user = auth()->user();

        if (! $user || ! $user->allowed($module, 'view')) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->isAdmin() || $user->recordsScope() === 'all') {
            return $query;
        }

        if ($user->recordsScope() === 'own') {
            return $query->where('created_by', $user->id);
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * Abort unless this user may open this particular record.
     */
    protected function authorizeRecord($record, string $module): void
    {
        abort_unless(auth()->user()?->canSeeRecord($module, $record), 403, 'لا تملك صلاحية لعرض هذا السجل.');
    }
}
