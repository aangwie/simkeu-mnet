<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CollectorController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepositController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LedgerController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

/*
|--------------------------------------------------------------------------
| Autentikasi
|--------------------------------------------------------------------------
*/
Route::get('/login', [AuthController::class, 'create'])->name('login');
Route::post('/login', [AuthController::class, 'store'])->name('login.store');
Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

/*
|--------------------------------------------------------------------------
| Penjaga token CSRF (mencegah "419 Page Expired")
|--------------------------------------------------------------------------
| Dipanggil berkala oleh JavaScript untuk menyegarkan token sekaligus
| memperpanjang umur sesi selama halaman masih terbuka.
| Sengaja publik agar halaman login juga ikut terjaga.
*/
Route::get('csrf-token', function () {
    return response()
        ->json(['token' => csrf_token()])
        ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
})->name('csrf.token');

/*
|--------------------------------------------------------------------------
| Identitas perusahaan (favicon & logo dipakai juga di halaman login)
|--------------------------------------------------------------------------
*/
Route::get('favicon.ico', [CompanyController::class, 'favicon'])->name('company.favicon');
Route::get('logo-perusahaan', [CompanyController::class, 'logo'])->name('company.logo');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    /*
    |----------------------------------------------------------------------
    | Ekspor PDF & Excel (filter mengikuti query string halaman asal)
    |----------------------------------------------------------------------
    */
    Route::get('ekspor/{dataset}/{format}', [ExportController::class, 'download'])
        ->where('format', 'pdf|xlsx')
        ->name('exports.download');

    /*
    |----------------------------------------------------------------------
    | Khusus Admin (Pemilik / Bendahara)
    |----------------------------------------------------------------------
    */
    Route::middleware('role:admin')->group(function () {
        // Pelanggan
        Route::get('pelanggan/tambah', [CustomerController::class, 'create'])->name('customers.create');
        Route::post('pelanggan', [CustomerController::class, 'store'])->name('customers.store');
        Route::get('pelanggan/impor/template', [CustomerController::class, 'template'])->name('customers.import.template');
        Route::post('pelanggan/impor', [CustomerController::class, 'import'])->name('customers.import');
        Route::get('pelanggan/{customer}/ubah', [CustomerController::class, 'edit'])->name('customers.edit');
        Route::put('pelanggan/{customer}', [CustomerController::class, 'update'])->name('customers.update');
        Route::delete('pelanggan/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

        // Tagihan
        Route::get('tagihan/tambah', [InvoiceController::class, 'create'])->name('invoices.create');
        Route::post('tagihan', [InvoiceController::class, 'store'])->name('invoices.store');
        Route::post('tagihan/generate', [InvoiceController::class, 'generate'])->name('invoices.generate');
        Route::delete('tagihan/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy');

        // Pembayaran
        Route::delete('pembayaran/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');

        // Setoran
        Route::post('setoran/{deposit}/verifikasi', [DepositController::class, 'verify'])->name('deposits.verify');
        Route::post('setoran/{deposit}/tolak', [DepositController::class, 'reject'])->name('deposits.reject');

        // Honor
        Route::post('honor/hitung', [PayrollController::class, 'build'])->name('payroll.build');
        Route::post('honor/{payroll}/cairkan', [PayrollController::class, 'pay'])->name('payroll.pay');

        // Pengeluaran
        Route::post('pengeluaran/{expense}/setujui', [ExpenseController::class, 'approve'])->name('expenses.approve');
        Route::post('pengeluaran/{expense}/tolak', [ExpenseController::class, 'reject'])->name('expenses.reject');

        // Petugas
        Route::get('petugas', [CollectorController::class, 'index'])->name('collectors.index');
        Route::get('petugas/tambah', [CollectorController::class, 'create'])->name('collectors.create');
        Route::post('petugas', [CollectorController::class, 'store'])->name('collectors.store');
        Route::get('petugas/{collector}/ubah', [CollectorController::class, 'edit'])->name('collectors.edit');
        Route::put('petugas/{collector}', [CollectorController::class, 'update'])->name('collectors.update');
        Route::delete('petugas/{collector}', [CollectorController::class, 'destroy'])->name('collectors.destroy');

        // Data perusahaan
        Route::get('perusahaan', [CompanyController::class, 'index'])->name('company.index');
        Route::post('perusahaan', [CompanyController::class, 'update'])->name('company.update');
        Route::delete('perusahaan/logo', [CompanyController::class, 'destroyLogo'])->name('company.logo.destroy');

        // Buku kas & laporan kas utama
        Route::get('buku-kas', [LedgerController::class, 'index'])->name('ledger.index');
        Route::get('laporan/arus-kas', [ReportController::class, 'cashflow'])->name('reports.cashflow');
        Route::get('laporan/audit-setoran', [ReportController::class, 'audit'])->name('reports.audit');

        // Pengaturan sistem (pull GitHub, migrasi, cache, symlink)
        Route::get('pengaturan', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('pengaturan', [SettingsController::class, 'update'])->name('settings.update');
        Route::delete('pengaturan/token', [SettingsController::class, 'forgetToken'])->name('settings.token.destroy');
        Route::post('pengaturan/pull', [SettingsController::class, 'pull'])->name('settings.pull');
        Route::post('pengaturan/migrate', [SettingsController::class, 'migrate'])->name('settings.migrate');
        Route::post('pengaturan/clear-cache', [SettingsController::class, 'clearCache'])->name('settings.clear-cache');
        Route::post('pengaturan/symlink', [SettingsController::class, 'symlink'])->name('settings.symlink');
        Route::delete('pengaturan/log', [SettingsController::class, 'clearLog'])->name('settings.log.destroy');
    });

    /*
    |----------------------------------------------------------------------
    | Dipakai Admin & Petugas (data otomatis difilter per role)
    |----------------------------------------------------------------------
    */
    Route::get('pelanggan', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('pelanggan/{customer}', [CustomerController::class, 'show'])->name('customers.show');

    Route::get('tagihan', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('tagihan/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');

    Route::get('pembayaran', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('pembayaran/baru', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('pembayaran', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('pembayaran/{payment}', [PaymentController::class, 'show'])->name('payments.show');

    Route::get('setoran', [DepositController::class, 'index'])->name('deposits.index');
    Route::get('setoran/baru', [DepositController::class, 'create'])->name('deposits.create');
    Route::post('setoran', [DepositController::class, 'store'])->name('deposits.store');
    Route::get('setoran/{deposit}', [DepositController::class, 'show'])->name('deposits.show');
    Route::post('setoran/{deposit}/batal', [DepositController::class, 'cancel'])->name('deposits.cancel');

    Route::get('honor', [PayrollController::class, 'index'])->name('payroll.index');
    Route::get('honor/{payroll}', [PayrollController::class, 'show'])->name('payroll.show');

    Route::get('pengeluaran', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::get('pengeluaran/baru', [ExpenseController::class, 'create'])->name('expenses.create');
    Route::post('pengeluaran', [ExpenseController::class, 'store'])->name('expenses.store');

    Route::get('laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('laporan/rekap-petugas', [ReportController::class, 'collectors'])->name('reports.collectors');
});
