<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class CompanyController extends Controller
{
    public function index(): View
    {
        $company = Company::current();

        return view('company.index', compact('company'));
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'logo' => [
                'nullable',
                'image',
                'mimes:png,jpg,jpeg,webp',
                'max:'.Company::MAX_LOGO_KB,
            ],
        ], [
            'name.required' => 'Nama perusahaan wajib diisi.',
            'name.max' => 'Nama perusahaan maksimal 150 karakter.',
            'phone.max' => 'Nomor perusahaan maksimal 50 karakter.',
            'address.max' => 'Alamat maksimal 500 karakter.',
            'logo.image' => 'Logo harus berupa gambar.',
            'logo.mimes' => 'Format logo harus PNG, JPG, JPEG, atau WEBP.',
            'logo.max' => 'Ukuran logo maksimal 500 KB.',
        ]);

        $company = Company::current();

        $company->fill([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
        ])->save();

        if ($request->hasFile('logo')) {
            $company->attachLogo($request->file('logo'));
        }

        Company::forgetCurrent();

        return redirect()->route('company.index')
            ->with('success', 'Data perusahaan berhasil disimpan.');
    }

    public function destroyLogo(): RedirectResponse
    {
        $company = Company::current();

        if ($company->exists) {
            $company->forceFill([
                'logo_base64' => null,
                'logo_mime' => null,
                'logo_size' => null,
            ])->save();

            Company::forgetCurrent();
        }

        return redirect()->route('company.index')
            ->with('success', 'Logo perusahaan berhasil dihapus.');
    }

    /**
     * Sajikan logo perusahaan sebagai favicon (tanpa autentikasi).
     */
    public function favicon(): Response
    {
        $company = Company::current();
        $binary = $company->logoBinary();

        if ($binary !== null) {
            return response($binary, 200, [
                'Content-Type' => $company->logo_mime ?: 'image/png',
                'Content-Length' => (string) strlen($binary),
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        return response($this->defaultFavicon(), 200, [
            'Content-Type' => 'image/svg+xml',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * Logo ukuran penuh untuk ditampilkan pada halaman & sidebar.
     */
    public function logo(): Response
    {
        $company = Company::current();
        $binary = $company->logoBinary();

        abort_if($binary === null, 404);

        return response($binary, 200, [
            'Content-Type' => $company->logo_mime ?: 'image/png',
            'Content-Length' => (string) strlen($binary),
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }

    /**
     * Favicon bawaan (ikon sinyal) bila perusahaan belum mengunggah logo.
     */
    private function defaultFavicon(): string
    {
        return <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32">
    <rect width="32" height="32" rx="7" fill="#991b1b"/>
    <g fill="none" stroke="#ffffff" stroke-width="2.4" stroke-linecap="round">
        <path d="M7 13a18 18 0 0 1 18 0"/>
        <path d="M10 18a12 12 0 0 1 12 0"/>
        <path d="M13 23a6 6 0 0 1 6 0"/>
    </g>
    <circle cx="16" cy="26.5" r="1.7" fill="#fb923c"/>
</svg>
SVG;
    }
}
