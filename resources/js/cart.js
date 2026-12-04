/**
 * Shared cart state for the drawer and "add to cart" buttons.
 * Talks to the existing JSON endpoints in CartController; prices always
 * come back from the server.
 */
export function registerCart(Alpine) {
    Alpine.store('cart', {
        open: false,
        loading: false,
        items: [],
        error: null,

        get count() {
            return this.items.reduce((sum, item) => sum + item.quantity, 0);
        },

        /** Items grouped per business: each business checks out separately. */
        get groups() {
            const groups = {};
            for (const item of this.items) {
                groups[item.business.id] ??= { business: item.business, items: [], total: 0 };
                groups[item.business.id].items.push(item);
                groups[item.business.id].total += Number(item.total_price);
            }
            return Object.values(groups);
        },

        async load() {
            if (!window.TOI?.authenticated) return;
            this.loading = true;
            try {
                const { data } = await window.axios.get('/cart');
                this.items = data.cart;
            } catch {
                // Session expired or network error: show an empty cart rather than an unhandled rejection.
                this.items = [];
            } finally {
                this.loading = false;
            }
        },

        async add(payload) {
            if (!window.TOI?.authenticated) {
                window.location.href = window.TOI.loginUrl;
                return false;
            }
            this.error = null;
            try {
                await window.axios.post('/cart/add', payload);
                await this.load();
                this.open = true;
                return true;
            } catch (e) {
                this.error = e.response?.data?.message ?? 'Could not add this item.';
                return false;
            }
        },

        async setQuantity(item, quantity) {
            if (quantity < 1) return this.remove(item);
            this.error = null;
            try {
                await window.axios.post(`/cart/update/${item.id}`, { quantity });
                await this.load();
            } catch (e) {
                this.error = e.response?.data?.message ?? 'Could not update the quantity.';
            }
        },

        async remove(item) {
            await window.axios.delete(`/cart/remove/${item.id}`);
            await this.load();
        },
    });

    Alpine.store('cart').load();
}
