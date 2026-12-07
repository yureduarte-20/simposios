document.addEventListener('alpine:init', function () {
    Alpine.data('toast', (config) => ({
        type: config.type,
        duration: config.duration,
        position: config.position,
        timeout: null,
        notifications: [],
        open(detail) {
            const payload = {
                id: Date.now() + Math.floor(Math.random() * 1000),
                message: detail.message ?? '',
                type: detail.type ?? this.type,
                duration: detail.duration ?? this.duration,
                position: detail.position ?? this.position,
            };

            this.notifications.push(payload);

            if (payload.duration > 0) {
                const timer = setTimeout(() => {
                    this.close(payload.id);
                    clearTimeout(timer);
                }, payload.duration);
            }
        },
        init() {},
        close(id) {
            this.notifications = this.notifications.filter((n) => n.id !== id);
        },
        getBgClass(id) {
            const type = this.notifications.find((not) => not.id == id)?.type ?? this.type;
            const colors = {
                info: 'bg-ink',
                success: 'bg-brand-600',
                warning: 'bg-accent-600',
                error: 'bg-danger',
                dark: 'bg-ink',
                gray: 'bg-ink-muted',
            };

            return colors[type] || colors.info;
        },
    }));
});

window.confirmDialog = (params) =>
    window.dispatchEvent(
        new CustomEvent('open-modal', {
            detail: {
                name: 'confirm-dialog',
                ...params,
            },
        }),
    );

document.addEventListener(
    'livewire:init',
    () => {
        Livewire.on('component::show-toast', ({ message, type }) => {
            window.dispatchEvent(
                new CustomEvent('show-toast', {
                    detail: { message, type, duration: 5000, position: 'right' },
                }),
            );
        });
    },
    { once: true },
);

window.initPreline = function initPreline() {
    if (window.HSStaticMethods) {
        window.HSStaticMethods.autoInit();
    }
};
