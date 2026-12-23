import Alpine from 'alpinejs';

// Tema terang atau gelap, diingat per perangkat.
const tema = () => {
    try { return localStorage.getItem('theme') === 'dark'; } catch { return false; }
};

document.addEventListener('alpine:init', () => {
    Alpine.data('globalApp', () => ({
        darkMode: tema(),
        menuOpen: false,
        lebar: (() => { try { return localStorage.getItem('menu') === 'lebar'; } catch { return false; } })(),
        toasts: [],
        init() {
            document.documentElement.classList.toggle('dark', this.darkMode);
            this.$watch('darkMode', (val) => {
                document.documentElement.classList.toggle('dark', val);
                try { localStorage.setItem('theme', val ? 'dark' : 'light'); } catch { /* abaikan */ }
            });
            this.$watch('lebar', (val) => {
                try { localStorage.setItem('menu', val ? 'lebar' : 'ramping'); } catch { /* abaikan */ }
            });
            window.addEventListener('toast', (e) => this.addToast(e.detail.msg, e.detail.type));
        },
        addToast(msg, type = 'success') {
            const id = Date.now() + Math.random();
            this.toasts.push({ id, msg, type });
            setTimeout(() => { this.toasts = this.toasts.filter((t) => t.id !== id); }, 3500);
        },
    }));
});

window.Alpine = Alpine;
Alpine.start();
