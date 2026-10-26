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

document.addEventListener('alpine:init', () => {
    Alpine.data('crmSelect', () => ({
        open: false,
        label: '',
        options: [],
        menuStyle: '',
        select: null,
        init() {
            this.select = this.$root.querySelector('select');

            if (! this.select) {
                return;
            }

            const classes = this.select.className;
            const compact = /\bw-auto\b/.test(classes) || /max-w-/.test(classes);
            this.$root.classList.add(compact ? 'w-fit' : 'w-full');

            this.select.classList.forEach((className) => {
                if (className !== 'w-full' && className !== 'crm-input') {
                    this.$refs.trigger.classList.add(className);
                }
            });

            this.sync();

            this.select.addEventListener('change', () => this.sync());
            this.observer = new MutationObserver(() => this.sync());
            this.observer.observe(this.select, { childList: true, subtree: true });
        },
        sync() {
            if (! this.select) {
                return;
            }

            this.options = [...this.select.options].map((option, index) => ({
                index,
                value: option.value,
                text: option.text,
                selected: option.selected,
                disabled: option.disabled,
            }));
            this.label = this.select.selectedOptions[0]?.text?.trim() ?? '';
        },
        positionMenu() {
            const rect = this.$refs.trigger.getBoundingClientRect();
            const width = Math.max(rect.width, 176);
            const left = Math.min(Math.max(8, rect.left), window.innerWidth - width - 8);
            this.menuStyle = `position:fixed;top:${rect.bottom + 4}px;left:${left}px;width:${width}px;z-index:60;`;
        },
        toggle() {
            this.sync();

            if (this.open) {
                this.open = false;

                return;
            }

            this.positionMenu();
            this.open = true;
        },
        choose(index) {
            const option = this.select?.options[index];

            if (! option || option.disabled) {
                return;
            }

            const previous = this.select.value;
            this.select.value = option.value;
            this.sync();
            this.open = false;

            if (this.select.value === previous) {
                return;
            }

            this.select.dispatchEvent(new Event('input', { bubbles: true }));
            this.select.dispatchEvent(new Event('change', { bubbles: true }));
        },
    }));
});

document.addEventListener('livewire:init', () => {
    Livewire.on('notify', ({ type = 'info', message = '' }) => {
        if (!message) {
            return;
        }

        const fn = toastr[type] ?? toastr.info;
        fn.call(toastr, message);
    });
});
