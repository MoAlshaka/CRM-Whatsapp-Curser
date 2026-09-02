import './bootstrap';
import toastr from 'toastr';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

window.toastr = toastr;

toastr.options = {
    closeButton: true,
    progressBar: true,
    positionClass: document.documentElement.dir === 'rtl' ? 'toast-top-left' : 'toast-top-right',
    timeOut: 4000,
    newestOnTop: true,
};

window.Pusher = Pusher;

if (import.meta.env.VITE_REVERB_APP_KEY) {
    window.Echo = new Echo({
        broadcaster: 'reverb',
        key: import.meta.env.VITE_REVERB_APP_KEY,
        wsHost: import.meta.env.VITE_REVERB_HOST ?? window.location.hostname,
        wsPort: import.meta.env.VITE_REVERB_PORT ?? 8080,
        wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
        forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'http') === 'https',
        enabledTransports: ['ws', 'wss'],
        authEndpoint: '/broadcasting/auth',
        auth: {
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content'),
            },
        },
    });
}

document.addEventListener('livewire:init', () => {
    Livewire.on('notify', ({ type = 'info', message = '' }) => {
        if (!message) {
            return;
        }

        const fn = toastr[type] ?? toastr.info;
        fn.call(toastr, message);
    });
});
