<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

trait HandlesBulkStatusAndDelete
{
    /**
     * Execute a validated bulk activate, deactivate, or delete operation for an Eloquent model.
     */
    protected function handleBulkModelAction(
        Request $request,
        string $modelClass,
        array $allowedActions = ['activate', 'deactivate', 'delete'],
        ?callable $beforeDelete = null,
        string $singularLabel = 'item',
        string $pluralLabel = 'items'
    ) {
        $validated = $request->validate([
            'action' => 'required|in:' . implode(',', $allowedActions),
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));
        $action = $validated['action'];

        $items = $modelClass::whereIn('id', $ids)->get();
        if ($items->isEmpty()) {
            return back()->with('warning', "No matching {$pluralLabel} were found.");
        }

        $count = $items->count();
        $label = $count === 1 ? $singularLabel : $pluralLabel;

        if ($action === 'activate') {
            $modelClass::whereIn('id', $items->pluck('id'))->update(['is_active' => true]);

            return back()->with('success', "{$count} {$label} activated successfully.");
        }

        if ($action === 'deactivate') {
            $modelClass::whereIn('id', $items->pluck('id'))->update(['is_active' => false]);

            return back()->with('success', "{$count} {$label} deactivated successfully.");
        }

        DB::transaction(function () use ($items, $beforeDelete): void {
            foreach ($items as $item) {
                if ($beforeDelete !== null) {
                    $beforeDelete($item);
                }
                $item->delete();
            }
        });

        return back()->with('success', "{$count} {$label} deleted successfully.");
    }
}
