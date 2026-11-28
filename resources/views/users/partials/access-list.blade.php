@php($initialAccess = $selectedAccess ?? ($accessByRole[$selectedRole] ?? []))

<section class="mb-8 rounded-xl border border-slate-200 bg-slate-50 p-5" data-role-access>
    <input type="hidden" name="access_configured" value="1">
    <div class="mb-4">
        <h4 class="text-sm font-bold text-slate-900">Acceso a las ventanas</h4>
        <p class="mt-1 text-xs text-slate-500">El cargo carga una selección recomendada. Puedes marcar o desmarcar cada acceso antes de guardar.</p>
    </div>
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        @foreach($moduleLabels as $module => $label)
            <label class="flex items-center gap-3 rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm font-medium text-slate-700">
                <input type="checkbox" name="access_modules[]" value="{{ $module }}" data-access-key="{{ $module }}" @checked(in_array($module, $initialAccess, true))
                    class="rounded border-slate-300 text-brand-700 focus:ring-brand-700">
                <span>{{ $label }}</span>
            </label>
        @endforeach
    </div>
</section>

@once
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const accessByRole = @json($accessByRole);
            document.querySelectorAll('[data-role-access]').forEach(section => {
                const form = section.closest('form');
                const roleSelect = form?.querySelector('[data-role-select]');
                if (!roleSelect) return;

                const refreshStyles = () => {
                    section.querySelectorAll('[data-access-key]').forEach(checkbox => {
                        checkbox.closest('label').classList.toggle('ring-1', checkbox.checked);
                        checkbox.closest('label').classList.toggle('ring-brand-700/40', checkbox.checked);
                    });
                };
                const applyRoleDefaults = () => {
                    const allowed = accessByRole[roleSelect.value] || [];
                    section.querySelectorAll('[data-access-key]').forEach(checkbox => {
                        checkbox.checked = allowed.includes(checkbox.dataset.accessKey);
                    });
                    refreshStyles();
                };

                roleSelect.addEventListener('change', applyRoleDefaults);
                section.addEventListener('change', refreshStyles);
                refreshStyles();
            });
        });
    </script>
@endonce
