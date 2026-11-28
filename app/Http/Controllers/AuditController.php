<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->canAccessModule('audit'), 403);

        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'event_type' => ['nullable', 'string', 'max:40'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $logs = AuditLog::query()
            ->with('user:id,name,email')
            ->when($data['from'] ?? null, fn ($query, $from) => $query->whereDate('created_at', '>=', $from))
            ->when($data['to'] ?? null, fn ($query, $to) => $query->whereDate('created_at', '<=', $to))
            ->when($data['user_id'] ?? null, fn ($query, $userId) => $query->where('user_id', $userId))
            ->when($data['event_type'] ?? null, fn ($query, $type) => $query->where('event_type', $type))
            ->when($data['search'] ?? null, function ($query, $search) {
                $needle = '%'.mb_strtolower($search).'%';
                $query->where(function ($nested) use ($needle) {
                    $nested->whereRaw('LOWER(action) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(route_name) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(ip_address) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(user_identifier) LIKE ?', [$needle])
                        ->orWhereHas('user', fn ($userQuery) => $userQuery->whereRaw('LOWER(name) LIKE ?', [$needle]));
                });
            })
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('audit.index', [
            'logs' => $logs,
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $data,
            'todayLogins' => AuditLog::where('event_type', 'login_success')->whereDate('created_at', today())->count(),
            'todayFailures' => AuditLog::whereIn('event_type', ['login_failed', 'login_blocked'])->whereDate('created_at', today())->count(),
            'todayChanges' => AuditLog::where('event_type', 'data_change')->whereDate('created_at', today())->count(),
            'todayIps' => AuditLog::whereDate('created_at', today())->whereNotNull('ip_address')->distinct('ip_address')->count('ip_address'),
        ]);
    }
}
