<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Throwable;

class Company extends Model
{
    /** Batas ukuran logo dalam byte (500 KB). */
    public const MAX_LOGO_BYTES = 512_000;

    /** Batas ukuran logo dalam kilobyte untuk aturan validasi. */
    public const MAX_LOGO_KB = 500;

    private const CACHE_KEY = 'company.current';

    protected $fillable = [
        'name',
        'phone',
        'address',
        'logo_base64',
        'logo_mime',
        'logo_size',
    ];

    protected function casts(): array
    {
        return [
            'logo_size' => 'integer',
        ];
    }

    /**
     * Profil perusahaan aktif (di-cache agar tidak query tiap request).
     * Selalu mengembalikan instance, memakai nilai default bila belum ada.
     */
    public static function current(): self
    {
        $data = null;

        try {
            $data = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()->orderBy('id')->first()?->toArray());
        } catch (Throwable) {
            try {
                $data = static::query()->orderBy('id')->first()?->toArray();
            } catch (Throwable) {
                $data = null;
            }
        }

        if (is_array($data)) {
            $model = new static;
            $model->forceFill($data);
            $model->exists = true;

            return $model;
        }

        return new static([
            'name' => (string) config('app.name', 'SIMKEU RT/RW Net'),
        ]);
    }

    public static function forgetCurrent(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (Throwable) {
            // Abaikan bila cache store belum siap.
        }
    }

    /**
     * Simpan (atau perbarui) satu-satunya baris profil perusahaan.
     *
     * @param  array{name:string, phone?:string|null, address?:string|null}  $data
     */
    public static function store(array $data): self
    {
        $company = static::query()->orderBy('id')->first() ?? new static;

        $company->fill($data);
        $company->save();

        static::forgetCurrent();

        return $company;
    }

    /**
     * Ubah file logo menjadi base64 lalu simpan pada model.
     */
    public function attachLogo(UploadedFile $file): void
    {
        $binary = (string) file_get_contents($file->getRealPath());

        $this->forceFill([
            'logo_base64' => base64_encode($binary),
            'logo_mime' => $file->getMimeType() ?: 'image/png',
            'logo_size' => strlen($binary),
        ])->save();

        static::forgetCurrent();
    }

    public function removeLogo(): void
    {
        $this->forceFill([
            'logo_base64' => null,
            'logo_mime' => null,
            'logo_size' => null,
        ])->save();

        static::forgetCurrent();
    }

    public function hasLogo(): bool
    {
        return ! empty($this->logo_base64);
    }

    /**
     * Logo dalam bentuk biner (hasil decode base64).
     */
    public function logoBinary(): ?string
    {
        if (! $this->hasLogo()) {
            return null;
        }

        $decoded = base64_decode((string) $this->logo_base64, true);

        return $decoded === false ? null : $decoded;
    }

    /**
     * Data URI untuk dipakai langsung pada atribut src / template PDF.
     */
    public function logoDataUri(): ?string
    {
        $binary = $this->logoBinary();

        if ($binary === null) {
            return null;
        }

        return 'data:'.($this->logo_mime ?: 'image/png').';base64,'.$this->logo_base64;
    }

    public function logoSizeLabel(): string
    {
        $bytes = (int) ($this->logo_size ?? 0);

        return match (true) {
            $bytes <= 0 => '-',
            $bytes >= 1024 * 1024 => number_format($bytes / 1024 / 1024, 2, ',', '.').' MB',
            $bytes >= 1024 => number_format($bytes / 1024, 1, ',', '.').' KB',
            default => $bytes.' B',
        };
    }

    public function getInitialsAttribute(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $initials = '';

        foreach (array_slice($words, 0, 2) as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return $initials !== '' ? $initials : 'CO';
    }
}
