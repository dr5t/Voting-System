<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'action' => ['nullable', 'string', 'max:80'],
        ]);

        $actionFilter = isset($validated['action']) ? trim($validated['action']) : '';

        $logs = AuditLog::query()
            ->with('actor:id,name,email')
            ->when($actionFilter !== '', fn ($query) => $query->where('action', $actionFilter))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $actions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('admin.audit-logs.index', compact('logs', 'actions', 'actionFilter'));
    }
}
