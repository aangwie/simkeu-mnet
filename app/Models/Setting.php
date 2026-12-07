<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class Setting extends Model
{
    protected $fillable = [
        'name',
        'value',
        'is_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
        ];
    }

    /**
     * Ambil nilai pengaturan (otomatis didekripsi bila perlu).
     */
    public static function get(string $name, ?string $default = null): ?string
    {
        $setting = static::query()->where('name', $name)->first();

        if (! $setting || $setting->value === null || $setting->value === '') {
            return $default;
        }

        if (! $setting->is_encrypted) {
            return $setting->value;
        }

        try {
            return Crypt::decryptString($setting->value);
        } catch (\Throwable) {
            return $default;
        }
    }

    /**
     * Simpan nilai pengaturan, opsional terenkripsi.
     */
    public static function put(string $name, ?string $value, bool $encrypted = false): void
    {
        $stored = $value;

        if ($encrypted && $value !== null && $value !== '') {
            $stored = Crypt::encryptString($value);
        }

        static::query()->updateOrCreate(
            ['name' => $name],
            [
                'value' => $stored,
                'is_encrypted' => $encrypted && $value !== null && $value !== '',
            ],
        );
    }

    /**
     * Cek apakah pengaturan sudah tersimpan (tanpa membuka isinya).
     */
    public static function has(string $name): bool
    {
        return static::query()
            ->where('name', $name)
            ->whereNotNull('value')
            ->where('value', '!=', '')
            ->exists();
    }

    /**
     * Tampilkan nilai sensitif dalam bentuk tersamar.
     */
    public static function masked(string $name): ?string
    {
        $value = static::get($name);

        if (! $value) {
            return null;
        }

        // Pertahankan awalan keluarga token agar mudah dikenali, contoh: github_pat_ atau ghp_.
        $prefix = preg_match('/^(github_pat_|ghp_|gho_|ghu_|ghs_|ghr_)/', $value, $matches) ? $matches[1] : '';

        return $prefix.str_repeat('•', 18).substr($value, -4);
    }
}
