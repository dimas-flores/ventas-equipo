<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Configuración de la empresa</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            @if(session('success'))
                <div class="mb-6 rounded-lg border border-green-300 bg-green-50 p-4 text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            <form method="POST" action="{{ route('business.update') }}" enctype="multipart/form-data"
                class="overflow-hidden rounded-xl bg-white shadow-sm">
                @csrf
                @method('PUT')

                <div class="border-b p-6">
                    <h3 class="text-lg font-semibold text-gray-900">Identidad del negocio</h3>
                    <p class="mt-1 text-sm text-gray-500">Estos datos se usarán automáticamente en los tickets de venta.</p>

                    <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-3">
                        <div class="md:col-span-1">
                            <label class="block text-sm font-medium text-gray-700">Logo</label>
                            <div class="mt-2 flex min-h-40 items-center justify-center rounded-lg border-2 border-dashed border-gray-300 bg-gray-50 p-4">
                                @if($business->logo)
                                    <img src="{{ route('business.logo') }}?v={{ $business->updated_at?->timestamp }}"
                                        alt="Logo actual" class="max-h-32 max-w-full object-contain">
                                @else
                                    <span class="text-center text-sm text-gray-400">Aún no se cargó un logo</span>
                                @endif
                            </div>
                            <input type="file" name="logo" accept="image/png,image/jpeg,image/webp"
                                class="mt-3 block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-indigo-700">
                            <p class="mt-1 text-xs text-gray-500">PNG, JPG o WebP. Máximo 2 MB. Se recomienda fondo transparente.</p>
                            @if($business->logo)
                                <label class="mt-3 flex items-center gap-2 text-sm text-red-700">
                                    <input type="checkbox" name="remove_logo" value="1" class="rounded border-gray-300 text-red-600">
                                    Eliminar logo actual
                                </label>
                            @endif
                            @error('logo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror

                            <div class="mt-6 border-t pt-5">
                                <label class="block text-sm font-medium text-gray-700">Icono del sistema</label>
                                <div class="mt-2 flex h-20 w-20 items-center justify-center rounded-xl border border-gray-300 bg-gray-50 p-2">
                                    @if($business->icon || $business->logo)
                                        <img src="{{ route('business.icon') }}?v={{ $business->updated_at?->timestamp }}"
                                            alt="Icono actual" class="max-h-full max-w-full object-contain">
                                    @else
                                        <span class="text-xs text-gray-400">Sin icono</span>
                                    @endif
                                </div>
                                <input type="file" name="icon" accept="image/png,image/jpeg,image/webp"
                                    class="mt-3 block w-full text-sm text-gray-600 file:mr-3 file:rounded-md file:border-0 file:bg-indigo-50 file:px-3 file:py-2 file:text-indigo-700">
                                <p class="mt-1 text-xs text-gray-500">Opcional. Ideal: imagen cuadrada. Si falta, se utilizará el logo.</p>
                                @if($business->icon)
                                    <label class="mt-3 flex items-center gap-2 text-sm text-red-700">
                                        <input type="checkbox" name="remove_icon" value="1" class="rounded border-gray-300 text-red-600">
                                        Eliminar icono actual
                                    </label>
                                @endif
                                @error('icon') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-5 md:col-span-2 md:grid-cols-2">
                            <div class="md:col-span-2">
                                <label for="name" class="block text-sm font-medium text-gray-700">Nombre comercial *</label>
                                <input id="name" name="name" value="{{ old('name', $business->name) }}" required
                                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="nit_ruc" class="block text-sm font-medium text-gray-700">RUC / NIT *</label>
                                <input id="nit_ruc" name="nit_ruc" value="{{ old('nit_ruc', $business->nit_ruc) }}" required
                                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                @error('nit_ruc') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="receipt_series" class="block text-sm font-medium text-gray-700">Serie de boleta *</label>
                                <input id="receipt_series" name="receipt_series" maxlength="4"
                                    value="{{ old('receipt_series', $business->receipt_series ?: 'B001') }}" required
                                    placeholder="B001"
                                    class="mt-1 w-full uppercase rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <p class="mt-1 text-xs text-gray-500">Ejemplo: B001. Las ventas conservan la serie con la que fueron creadas.</p>
                                @error('receipt_series') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="business_activity" class="block text-sm font-medium text-gray-700">Giro del negocio</label>
                                <input id="business_activity" name="business_activity" value="{{ old('business_activity', $business->business_activity) }}"
                                    placeholder="Ej. Venta de abarrotes"
                                    class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="border-b p-6">
                    <h3 class="text-lg font-semibold text-gray-900">Contacto</h3>
                    <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div>
                            <label for="phone" class="block text-sm font-medium text-gray-700">Teléfono</label>
                            <input id="phone" name="phone" value="{{ old('phone', $business->phone) }}"
                                class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label for="mobile" class="block text-sm font-medium text-gray-700">Celular / WhatsApp</label>
                            <input id="mobile" name="mobile" value="{{ old('mobile', $business->mobile) }}"
                                class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label for="email" class="block text-sm font-medium text-gray-700">Correo electrónico</label>
                            <input id="email" type="email" name="email" value="{{ old('email', $business->email) }}"
                                class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="website" class="block text-sm font-medium text-gray-700">Página web</label>
                            <input id="website" type="url" name="website" value="{{ old('website', $business->website) }}"
                                placeholder="https://miempresa.com"
                                class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('website') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>

                <div class="p-6">
                    <h3 class="text-lg font-semibold text-gray-900">Ubicación</h3>
                    <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-2">
                        <div class="md:col-span-2">
                            <label for="address" class="block text-sm font-medium text-gray-700">Dirección</label>
                            <input id="address" name="address" value="{{ old('address', $business->address) }}"
                                placeholder="Av., calle, número y referencia"
                                class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label for="district" class="block text-sm font-medium text-gray-700">Distrito</label>
                            <input id="district" name="district" value="{{ old('district', $business->district) }}"
                                class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label for="province" class="block text-sm font-medium text-gray-700">Provincia</label>
                            <input id="province" name="province" value="{{ old('province', $business->province) }}"
                                class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label for="department" class="block text-sm font-medium text-gray-700">Departamento / Región</label>
                            <input id="department" name="department" value="{{ old('department', $business->department) }}"
                                class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                        <div>
                            <label for="country" class="block text-sm font-medium text-gray-700">País</label>
                            <input id="country" name="country" value="{{ old('country', $business->country ?: 'Perú') }}"
                                class="mt-1 w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        </div>
                    </div>

                    <div class="mt-7 flex justify-end">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-6 py-3 font-semibold text-white hover:bg-indigo-700">
                            Guardar datos de la empresa
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
