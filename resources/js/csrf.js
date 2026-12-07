/**
 * Penjaga sesi & token CSRF.
 *
 * Tujuan: meminimalkan (bahkan menghilangkan) halaman "419 Page Expired".
 *
 * Strategi:
 * 1. Keep-alive — memanggil /csrf-token secara berkala agar sesi tidak kedaluwarsa
 *    selama halaman masih terbuka.
 * 2. Sinkronisasi token — token pada <meta> dan seluruh input hidden _token
 *    diperbarui setiap kali token baru diterima.
 * 3. Refresh saat tab kembali aktif — pengguna yang meninggalkan tab lama lalu
 *    kembali akan langsung mendapat token segar.
 * 4. Retry otomatis — bila sebuah request fetch dijawab 419, token disegarkan
 *    lalu request dikirim ulang sekali (transparan bagi pengguna).
 */

const REFRESH_INTERVAL_MS = 4 * 60 * 1000; // 4 menit (lebih pendek dari masa sesi)
const RETRY_STATUS = 419;

let lastRefresh = 0;
let inFlight = null;

function endpoint() {
    return document.querySelector('meta[name="csrf-token-endpoint"]')?.content || '/csrf-token';
}

function currentToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

/**
 * Terapkan token baru ke meta tag dan semua input hidden _token.
 */
export function applyCsrfToken(token) {
    if (!token) {
        return;
    }

    document.querySelectorAll('meta[name="csrf-token"]').forEach((meta) => meta.setAttribute('content', token));

    document.querySelectorAll('input[name="_token"]').forEach((input) => {
        input.value = token;
    });
}

/**
 * Ambil token terbaru dari server (sekaligus memperpanjang umur sesi).
 */
export function refreshCsrfToken({ force = false } = {}) {
    const now = Date.now();

    if (!force && now - lastRefresh < 15_000) {
        return Promise.resolve(currentToken());
    }

    if (inFlight) {
        return inFlight;
    }

    inFlight = fetch(endpoint(), {
        method: 'GET',
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
            'X-Requested-With': 'XMLHttpRequest',
            Accept: 'application/json',
        },
    })
        .then((response) => (response.ok ? response.json() : null))
        .then((data) => {
            const token = data?.token ?? null;
            applyCsrfToken(token);
            lastRefresh = Date.now();

            return token;
        })
        .catch(() => null)
        .finally(() => {
            inFlight = null;
        });

    return inFlight;
}

/**
 * Bungkus window.fetch agar request yang kena 419 diulang otomatis
 * setelah token disegarkan. Hanya berlaku untuk request same-origin.
 */
function installFetchInterceptor() {
    if (window.__simkeuFetchPatched) {
        return;
    }

    window.__simkeuFetchPatched = true;

    const nativeFetch = window.fetch.bind(window);

    window.fetch = async (input, init = {}) => {
        const response = await nativeFetch(input, init);

        if (response.status !== RETRY_STATUS) {
            return response;
        }

        const token = await refreshCsrfToken({ force: true });

        if (!token) {
            return response;
        }

        const retryInit = { ...init };
        const headers = new Headers(init.headers || {});
        headers.set('X-CSRF-TOKEN', token);
        retryInit.headers = headers;

        if (retryInit.body instanceof FormData && retryInit.body.has('_token')) {
            retryInit.body.set('_token', token);
        }

        return nativeFetch(input, retryInit);
    };
}

/**
 * Cegah pengiriman form dengan token basi: sebelum submit, token disegarkan
 * bila halaman sudah lama terbuka. Bila sesi benar-benar habis, server akan
 * menjawab 419 dan halaman pemulihan akan muncul.
 */
function installSubmitGuard() {
    document.addEventListener(
        'submit',
        (event) => {
            const form = event.target;

            if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() === 'get') {
                return;
            }

            // Selalu pakai token terbaru yang diketahui.
            const token = currentToken();

            if (token) {
                form.querySelectorAll('input[name="_token"]').forEach((input) => {
                    input.value = token;
                });
            }
        },
        true,
    );
}

export function initCsrfGuard() {
    installFetchInterceptor();
    installSubmitGuard();

    // Segarkan token saat halaman dimuat.
    refreshCsrfToken({ force: true });

    // Keep-alive berkala.
    setInterval(() => {
        if (!document.hidden) {
            refreshCsrfToken({ force: true });
        }
    }, REFRESH_INTERVAL_MS);

    // Segarkan saat tab kembali aktif / jendela difokuskan.
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            refreshCsrfToken({ force: true });
        }
    });

    window.addEventListener('focus', () => refreshCsrfToken());

    // Segarkan sebelum halaman ditinggalkan (bfcache) agar kembali ke halaman
    // ini tetap memakai token yang valid.
    window.addEventListener('pageshow', (event) => {
        if (event.persisted) {
            refreshCsrfToken({ force: true });
        }
    });
}
