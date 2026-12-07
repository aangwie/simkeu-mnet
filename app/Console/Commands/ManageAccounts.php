<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class ManageAccounts extends Command
{
    protected $signature = 'simkeu:akun
                            {--list : Tampilkan semua akun beserta statusnya}
                            {--email= : Email akun yang akan dibuat/diubah}
                            {--name= : Nama akun (opsional)}
                            {--password= : Kata sandi baru (minimal 6 karakter)}
                            {--role=admin : Role akun (admin|petugas)}
                            {--activate : Aktifkan akun}
                            {--demo : Pulihkan 3 akun demo bawaan (password: password)}';

    protected $description = 'Kelola / pulihkan akun login SIMKEU (buat, reset kata sandi, aktifkan)';

    public function handle(): int
    {
        if ($this->option('demo')) {
            return $this->restoreDemoAccounts();
        }

        if ($this->option('email')) {
            return $this->saveAccount();
        }

        return $this->listAccounts();
    }

    /**
     * Pulihkan akun demo bawaan tanpa menyentuh data transaksi.
     */
    private function restoreDemoAccounts(): int
    {
        $accounts = [
            ['name' => 'Admin Bendahara', 'email' => 'admin@simkeu.test', 'role' => User::ROLE_ADMIN],
            ['name' => 'Budi Santoso', 'email' => 'budi@simkeu.test', 'role' => User::ROLE_PETUGAS],
            ['name' => 'Sari Wulandari', 'email' => 'sari@simkeu.test', 'role' => User::ROLE_PETUGAS],
        ];

        foreach ($accounts as $account) {
            $user = User::updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => Hash::make('password'),
                    'role' => $account['role'],
                    'is_active' => true,
                ],
            );

            $this->line("  <fg=green>✓</> {$user->email} — {$user->role} — aktif — password: password");
        }

        Company::forgetCurrent();
        User::query()->whereIn('email', array_column($accounts, 'email'))->get()->each(fn ($u) => $u->touch());

        $this->newLine();
        $this->info('Akun demo berhasil dipulihkan. Silakan login di halaman /login.');
        $this->warn('Segera ubah kata sandi bawaan setelah berhasil masuk.');

        return self::SUCCESS;
    }

    private function saveAccount(): int
    {
        $email = (string) $this->option('email');
        $password = $this->option('password');
        $role = (string) $this->option('role');

        $validator = Validator::make(
            ['email' => $email, 'password' => $password, 'role' => $role],
            [
                'email' => ['required', 'email'],
                'password' => ['nullable', 'string', 'min:6'],
                'role' => ['required', 'in:admin,petugas'],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $existing = User::query()->where('email', $email)->first();

        if (! $existing && ! $password) {
            $this->error('Akun belum ada. Sertakan --password untuk membuat akun baru.');

            return self::FAILURE;
        }

        $attributes = [
            'name' => $this->option('name') ?: ($existing->name ?? str($email)->before('@')->headline()->toString()),
            'role' => $role,
            'is_active' => $this->option('activate') || ! $existing ? true : $existing->is_active,
        ];

        if ($password) {
            $attributes['password'] = Hash::make((string) $password);
        }

        $user = User::updateOrCreate(['email' => $email], $attributes);

        $this->info(($existing ? 'Akun diperbarui' : 'Akun dibuat').": {$user->email}");
        $this->line("  Role    : {$user->role}");
        $this->line('  Aktif   : '.($user->is_active ? 'ya' : 'tidak'));
        $this->line('  Password: '.($password ? 'diperbarui' : 'tidak diubah'));

        if ($password) {
            $this->warn('Catatan: kata sandi baru langsung berlaku, gunakan untuk login.');
        }

        return self::SUCCESS;
    }

    private function listAccounts(): int
    {
        $users = User::query()->orderBy('role')->orderBy('name')->get();

        if ($users->isEmpty()) {
            $this->warn('Belum ada akun sama sekali.');
            $this->line('Jalankan: <fg=yellow>php artisan simkeu:akun --demo</> untuk memulihkan akun demo.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Nama', 'Email', 'Role', 'Aktif', 'Dibuat'],
            $users->map(fn (User $user) => [
                $user->id,
                $user->name,
                $user->email,
                $user->role,
                $user->is_active ? 'ya' : 'TIDAK',
                $user->created_at?->format('d/m/Y H:i'),
            ])->all(),
        );

        $this->newLine();
        $this->line('Pulihkan akun demo : <fg=yellow>php artisan simkeu:akun --demo</>');
        $this->line('Reset kata sandi   : <fg=yellow>php artisan simkeu:akun --email=admin@simkeu.test --password=sandiBaru123 --role=admin</>');

        return self::SUCCESS;
    }
}
