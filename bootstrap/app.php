<?php

use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Respons untuk kondisi "419 Page Expired".
 *
 * - Request AJAX/JSON : 419 + token baru → JavaScript otomatis mengulang request.
 * - Request form biasa: input disimpan, lalu diarahkan kembali ke halaman asal
 *   dengan token baru sehingga pengguna cukup menekan kirim sekali lagi.
 */
$expiredSessionResponse = function (Request $request, string $message): Response {
    if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
        return response()->json([
            'message' => $message,
            'expired' => true,
            'token' => csrf_token(),
        ], 419);
    }

    // Hanya gunakan Referer eksplisit agar perilakunya dapat diprediksi.
    // Browser modern selalu mengirim Referer untuk form POST same-origin.
    $appRoot = rtrim(url('/'), '/');
    $previous = (string) $request->headers->get('referer', '');

    // Normalisasi referer relatif (mis. "/login") menjadi URL absolut.
    if ($previous !== '' && ! preg_match('#^https?://#i', $previous)) {
        $previous = $appRoot.'/'.ltrim($previous, '/');
    }

    // Simpan isian (tanpa data sensitif) agar pengguna tidak perlu mengetik ulang.
    $input = collect($request->except([
        'password',
        'password_confirmation',
        '_token',
        '_method',
        'logo',
        'proof',
    ]))->filter(fn ($value) => is_scalar($value) || is_array($value))->all();

    // Redirect (GET) ke halaman asal aman: redirect selalu menjadi GET sehingga
    // form dirender ulang dengan token baru — tidak mungkin memicu loop.
    $isSameApp = $previous !== ''
        && str_starts_with($previous, $appRoot)
        && ! str_contains($previous, '/csrf-token');

    // Pastikan tujuan redirect dapat diakses dengan GET. Bila tidak (mis. rute
    // hanya menerima POST), tampilkan halaman 419 agar tidak berakhir 405.
    if ($isSameApp) {
        try {
            app('router')->getRoutes()->match(Request::create($previous, 'GET'));
        } catch (Throwable) {
            $isSameApp = false;
        }
    }

    if ($isSameApp) {
        return redirect()
            ->to($previous)
            ->withInput($input)
            ->with('error', $message);
    }

    return response()
        ->view('errors.419', ['message' => $message], 419)
        ->header('Cache-Control', 'no-store');
};

$expiredMessage = 'Sesi Anda telah berakhir. Silakan kirim ulang — isian Anda sudah kami simpan.';

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) use ($expiredSessionResponse, $expiredMessage) {
        /*
        |------------------------------------------------------------------
        | 419 Page Expired
        |------------------------------------------------------------------
        | Laravel mengubah TokenMismatchException menjadi HttpException(419)
        | sebelum callback dijalankan, sehingga keduanya ditangani di sini.
        */
        $exceptions->render(function (HttpException $e, Request $request) use ($expiredSessionResponse, $expiredMessage) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            return $expiredSessionResponse($request, $expiredMessage);
        });

        $exceptions->render(function (TokenMismatchException $e, Request $request) use ($expiredSessionResponse, $expiredMessage) {
            return $expiredSessionResponse($request, $expiredMessage);
        });

        /*
        |------------------------------------------------------------------
        | Tabel sessions / cache tidak ada
        |------------------------------------------------------------------
        | Penyebab paling umum 419 massal. Beri panduan perbaikan yang jelas
        | alih-alih halaman error 500 yang membingungkan.
        */
        $exceptions->render(function (QueryException $e, Request $request) {
            $sql = strtolower($e->getMessage());

            $sessionProblem = str_contains($sql, 'sessions')
                || str_contains($sql, 'no such table: sessions')
                || (str_contains($sql, 'cache') && str_contains($sql, 'not found'));

            if (! $sessionProblem) {
                return null;
            }

            $message = 'Tabel sesi/cache tidak ditemukan. Jalankan: php artisan migrate --force';

            if ($request->expectsJson() || $request->ajax() || $request->wantsJson()) {
                return response()->json(['message' => $message, 'expired' => true], 419);
            }

            return response()->view('errors.session', ['message' => $message], 500);
        });
    })->create();
