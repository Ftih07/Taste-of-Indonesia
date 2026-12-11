/**
 * Slide-over notifications panel (components/notifications/drawer.blade.php),
 * opened from the site navbar or the dashboard sidebar without leaving the page.
 */
export function registerNotifications(Alpine) {
    Alpine.store('notifications', {
        open: false,
        loading: false,
        loaded: false,
        items: [],
        unread: 0,
        error: null,

        async show() {
            this.open = true;
            await this.load();
        },

        async load() {
            this.loading = true;
            this.error = null;
            try {
                const { data } = await window.axios.get('/notifications/latest');
                this.items = data.items;
                this.unread = data.unread;
                this.loaded = true;
            } catch {
                this.error = 'Could not load your notifications.';
            } finally {
                this.loading = false;
            }
        },

        /** Mark read, then follow the link unless it is the page we're already on. */
        async openItem(item) {
            let url = item.url;
            if (!item.read) {
                try {
                    ({ data: { url } } = await window.axios.post(`/notifications/${item.id}/read`));
                    item.read = true;
                    this.unread = Math.max(0, this.unread - 1);
                } catch {
                    // Still follow the link; it will show as unread next time.
                }
            }
            if (url && url !== window.location.pathname + window.location.search) {
                window.location.href = url;
            } else {
                this.open = false;
            }
        },

        async readAll() {
            await window.axios.post('/notifications/read-all');
            this.items.forEach((item) => (item.read = true));
            this.unread = 0;
        },
    });
}
