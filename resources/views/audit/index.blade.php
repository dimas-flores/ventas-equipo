<x-app-layout>
    <x-slot name="header"><h2>Auditoría y seguridad</h2></x-slot>

    <div class="mx-auto max-w-7xl space-y-5 p-4 sm:p-6 lg:p-8">
        <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <article class="dashboard-stat"><div><p class="dashboard-stat-label">Ingresos de hoy</p><p class="dashboard-stat-value text-emerald-600">{{ $todayLogins }}</p></div></article>
            <article class="dashboard-stat"><div><p class="dashboard-stat-label">Accesos fallidos</p><p class="dashboard-stat-value text-red-600">{{ $todayFailures }}</p></div></article>
            <article class="dashboard-stat"><div><p class="dashboard-stat-label">Movimientos de hoy</p><p class="dashboard-stat-value text-blue-700">{{ $todayChanges }}</p></div></article>
            <article class="dashboard-stat"><div><p class="dashboard-stat-label">Direcciones IP</p><p class="dashboard-stat-value text-violet-700">{{ $todayIps }}</p></div></article>
        </section>

        <section class="app-panel p-5 sm:p-6">
            <form method="GET" action="{{ route('audit.index') }}" class="grid gap-3 md:grid-cols-2 xl:grid-cols-6 xl:items-end">
                <div>
                    <x-input-label for="from" value="Desde" />
                    <x-text-input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="to" value="Hasta" />
                    <x-text-input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}" class="mt-1 block w-full" />
                </div>
                <div>
                    <x-input-label for="user_id" value="Usuario" />
                    <select id="user_id" name="user_id" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-700 focus:ring-brand-700">
                        <option value="">Todos</option>
                        @foreach($users as $user)
                            <option value="{{ $user->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $user->id)>{{ $user->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="event_type" value="Tipo" />
                    <select id="event_type" name="event_type" class="mt-1 block w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-brand-700 focus:ring-brand-700">
                        <option value="">Todos</option>
                        <option value="login_success" @selected(($filters['event_type'] ?? '') === 'login_success')>Inicio de sesión</option>
                        <option value="login_failed" @selected(($filters['event_type'] ?? '') === 'login_failed')>Acceso fallido</option>
                        <option value="login_blocked" @selected(($filters['event_type'] ?? '') === 'login_blocked')>Acceso bloqueado</option>
                        <option value="logout" @selected(($filters['event_type'] ?? '') === 'logout')>Cierre de sesión</option>
                        <option value="data_change" @selected(($filters['event_type'] ?? '') === 'data_change')>Movimiento</option>
                    </select>
                </div>
                <div>
                    <x-input-label for="search" value="Buscar" />
                    <x-text-input id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Usuario, IP o módulo" class="mt-1 block w-full" />
                </div>
                <div class="flex gap-2">
                    <button class="btn-primary flex-1 justify-center">Filtrar</button>
                    <a href="{{ route('audit.index') }}" class="btn-secondary justify-center">Limpiar</a>
                </div>
            </form>
        </section>

        <section class="app-panel overflow-hidden">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h3 class="font-bold text-slate-900">Registro de actividad</h3>
                <p class="mt-1 text-xs text-slate-500">Los datos sensibles, como contraseñas y tokens, se excluyen automáticamente.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead>
                        <tr class="text-[11px] uppercase tracking-wider text-slate-500">
                            <th class="px-5 py-3 sm:px-6">Fecha</th>
                            <th class="px-5 py-3 sm:px-6">Usuario</th>
                            <th class="px-5 py-3 sm:px-6">Evento</th>
                            <th class="px-5 py-3 sm:px-6">Actividad</th>
                            <th class="px-5 py-3 sm:px-6">Equipo</th>
                            <th class="px-5 py-3 text-center sm:px-6">Resultado</th>
                            <th class="px-5 py-3 text-right sm:px-6">Detalle</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($logs as $log)
                            @php($successful = is_null($log->status_code) || $log->status_code < 400)
                            <tr class="align-top">
                                <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500 sm:px-6">
                                    <span class="block font-semibold text-slate-700">{{ $log->created_at->format('d/m/Y') }}</span>
                                    {{ $log->created_at->format('H:i:s') }}
                                </td>
                                <td class="px-5 py-3 sm:px-6">
                                    <span class="block font-semibold text-slate-800">{{ $log->user?->name ?? $log->user_identifier ?? 'Sin identificar' }}</span>
                                    @if($log->user?->email)<span class="text-xs text-slate-400">{{ $log->user->email }}</span>@endif
                                </td>
                                <td class="px-5 py-3 sm:px-6">
                                    <span class="status-pill {{ in_array($log->event_type, ['login_failed', 'login_blocked']) ? 'status-danger' : 'status-ok' }}">{{ $log->event_label }}</span>
                                </td>
                                <td class="min-w-56 px-5 py-3 sm:px-6">
                                    <span class="block font-medium text-slate-800">{{ $log->action }}</span>
                                    <span class="text-xs text-slate-400">{{ $log->route_name ?? $log->path }}</span>
                                </td>
                                <td class="min-w-52 px-5 py-3 text-xs text-slate-600 sm:px-6">
                                    <span class="block font-semibold">{{ $log->device }} · {{ $log->platform }}</span>
                                    <span class="block">{{ $log->browser }}</span>
                                    <span class="font-mono text-[11px] text-slate-400">IP {{ $log->ip_address ?? 'No disponible' }}</span>
                                </td>
                                <td class="px-5 py-3 text-center sm:px-6">
                                    <span class="status-pill {{ $successful ? 'status-ok' : 'status-danger' }}">{{ $log->status_code ?? ($log->event_type === 'login_failed' ? 'Falló' : 'Correcto') }}</span>
                                </td>
                                <td class="px-5 py-3 text-right sm:px-6">
                                    <details class="relative text-left">
                                        <summary class="cursor-pointer list-none text-xs font-bold text-brand-700">Ver</summary>
                                        <div class="mt-2 w-72 rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs shadow-sm sm:w-96">
                                            <p><strong>Método:</strong> {{ $log->method ?? '—' }}</p>
                                            <p class="break-all"><strong>Ruta:</strong> {{ $log->path ?? '—' }}</p>
                                            <p class="mt-2 break-all"><strong>Agente:</strong> {{ $log->user_agent ?? '—' }}</p>
                                            @if($log->metadata)
                                                <pre class="mt-2 max-h-48 overflow-auto whitespace-pre-wrap break-words rounded bg-slate-900 p-2 text-[10px] text-slate-100">{{ json_encode($log->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                            @endif
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-6 py-12 text-center text-slate-500">No hay actividad para los filtros seleccionados.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($logs->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">{{ $logs->links() }}</div>
            @endif
        </section>
    </div>
</x-app-layout>
