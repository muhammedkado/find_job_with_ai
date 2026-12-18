/**
 * We'll load the axios HTTP library which allows us to easily issue requests
 * to our Laravel back-end.
 */

import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

/**
 * CSRF: send the token from the <meta name="csrf-token"> tag as X-CSRF-TOKEN,
 * and never read the XSRF-TOKEN cookie.
 *
 * Other *.mkado.dev apps set their own XSRF-TOKEN cookie with domain=.mkado.dev.
 * The browser then sends two cookies with the same name, axios' default cookie
 * lookup picks the foreign one first, and every POST fails with 419. The meta
 * tag is rendered by this app for this session, so it is always the right one.
 * Laravel's VerifyCsrfToken still checks every POST; only the transport changes.
 */
const csrfMeta = document.head.querySelector('meta[name="csrf-token"]');

if (csrfMeta) {
    window.axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfMeta.content;
}

window.axios.defaults.withXSRFToken = false;
window.axios.defaults.xsrfCookieName = undefined;

/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events that are broadcast by Laravel. Echo and event broadcasting
 * allows your team to easily build robust real-time web applications.
 */

// import Echo from 'laravel-echo';

// import Pusher from 'pusher-js';
// window.Pusher = Pusher;

// window.Echo = new Echo({
//     broadcaster: 'pusher',
//     key: import.meta.env.VITE_PUSHER_APP_KEY,
//     cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER ?? 'mt1',
//     wsHost: import.meta.env.VITE_PUSHER_HOST ? import.meta.env.VITE_PUSHER_HOST : `ws-${import.meta.env.VITE_PUSHER_APP_CLUSTER}.pusher.com`,
//     wsPort: import.meta.env.VITE_PUSHER_PORT ?? 80,
//     wssPort: import.meta.env.VITE_PUSHER_PORT ?? 443,
//     forceTLS: (import.meta.env.VITE_PUSHER_SCHEME ?? 'https') === 'https',
//     enabledTransports: ['ws', 'wss'],
// });
