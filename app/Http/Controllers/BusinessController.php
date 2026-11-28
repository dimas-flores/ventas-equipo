<?php

namespace App\Http\Controllers;

use App\Models\CompanyProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class BusinessController extends Controller
{
    public function edit(Request $request)
    {
        $this->ensureAdmin($request);

        $business = CompanyProfile::query()->first() ?? new CompanyProfile([
            'country' => 'Perú',
        ]);

        return view('business.edit', compact('business'));
    }

    public function update(Request $request)
    {
        $this->ensureAdmin($request);

        $request->merge([
            'receipt_series' => strtoupper(trim((string) $request->input('receipt_series', 'B001'))),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nit_ruc' => ['required', 'string', 'max:30'],
            'receipt_series' => ['required', 'regex:/^[A-Z0-9]{1,4}$/'],
            'business_activity' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
            'district' => ['nullable', 'string', 'max:100'],
            'province' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:2048'],
            'icon' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:1024'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_icon' => ['nullable', 'boolean'],
        ]);

        $business = CompanyProfile::query()->first() ?? new CompanyProfile;
        $oldLogo = $business->logo;
        $oldIcon = $business->icon;
        $newLogo = $request->hasFile('logo')
            ? $request->file('logo')->store('business-logos', 'public')
            : null;
        $newIcon = $request->hasFile('icon')
            ? $request->file('icon')->store('business-icons', 'public')
            : null;

        $business->fill(collect($data)->except(['logo', 'icon', 'remove_logo', 'remove_icon'])->all());

        if ($newLogo) {
            $business->logo = $newLogo;
        } elseif ($request->boolean('remove_logo')) {
            $business->logo = null;
        }

        if ($newIcon) {
            $business->icon = $newIcon;
        } elseif ($request->boolean('remove_icon')) {
            $business->icon = null;
        }

        try {
            $business->save();
        } catch (\Throwable $exception) {
            if ($newLogo) {
                Storage::disk('public')->delete($newLogo);
            }
            if ($newIcon) {
                Storage::disk('public')->delete($newIcon);
            }

            throw $exception;
        }

        if ($oldLogo && $oldLogo !== $business->logo) {
            Storage::disk('public')->delete($oldLogo);
        }
        if ($oldIcon && $oldIcon !== $business->icon) {
            Storage::disk('public')->delete($oldIcon);
        }

        return redirect()->route('business.edit')
            ->with('success', 'Los datos de la empresa se actualizaron correctamente.');
    }

    public function logo()
    {
        return $this->serveBrandAsset('logo');
    }

    public function icon()
    {
        return $this->serveBrandAsset('icon', 'logo');
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()?->canAccessModule('business'), 403);
    }

    private function serveBrandAsset(string $field, ?string $fallback = null)
    {
        $business = CompanyProfile::query()->first();
        $path = $business?->{$field} ?: ($fallback ? $business?->{$fallback} : null);

        abort_unless($path && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, [
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
