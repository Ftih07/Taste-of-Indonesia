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
        /** The line being edited: { item, name, basePrice, groups, picks, quantity, note, error, busy }. */
        editing: null,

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

        /** Open the edit dialog with the item's current options and note. */
        async edit(item) {
            this.error = null;
            try {
                const { data } = await window.axios.get(`/cart/item/${item.id}`);
                const chosen = new Set(
                    (data.cart_item.options ?? []).flatMap((group) => (group.selected ?? []).map((option) => Number(option.id))),
                );
                const groups = data.all_option_groups.map((group) => ({
                    id: group.group_id,
                    name: group.group_name,
                    required: group.is_required,
                    max: Number(group.max_selection ?? 0),
                    options: group.options.map((option) => ({ ...option, id: Number(option.id), price: Number(option.price) })),
                }));
                this.editing = {
                    item,
                    name: data.cart_item.product.name,
                    basePrice: Number(data.cart_item.product.price),
                    groups,
                    picks: Object.fromEntries(groups.map((group) => [group.id, group.options.filter((o) => chosen.has(o.id)).map((o) => o.id)])),
                    quantity: data.cart_item.quantity,
                    note: data.cart_item.note ?? '',
                    error: null,
                    busy: false,
                };
            } catch (e) {
                this.error = e.response?.data?.message ?? 'Could not open this item.';
            }
        },

        isPicked(group, option) {
            return this.editing.picks[group.id].includes(option.id);
        },

        toggle(group, option) {
            const picked = this.editing.picks[group.id];
            if (group.max === 1) {
                this.editing.picks[group.id] = picked.includes(option.id) && !group.required ? [] : [option.id];
            } else if (picked.includes(option.id)) {
                this.editing.picks[group.id] = picked.filter((id) => id !== option.id);
            } else if (group.max === 0 || picked.length < group.max) {
                picked.push(option.id);
            }
        },

        get editTotal() {
            if (!this.editing) return 0;
            const extras = this.editing.groups
                .flatMap((group) => group.options.filter((option) => this.editing.picks[group.id].includes(option.id)))
                .reduce((sum, option) => sum + option.price, 0);
            return (this.editing.basePrice + extras) * this.editing.quantity;
        },

        async saveEdit() {
            const editing = this.editing;
            const missing = editing.groups.find((group) => group.required && editing.picks[group.id].length === 0);
            if (missing) {
                editing.error = 'Please choose an option for "' + missing.name + '".';
                return;
            }
            editing.busy = true;
            editing.error = null;
            const options = editing.groups
                .filter((group) => editing.picks[group.id].length > 0)
                .map((group) => ({ group_id: group.id, selected: editing.picks[group.id].map((id) => ({ id })) }));
            try {
                // Prices are recomputed on the server from the option ids.
                await window.axios.post(`/cart/update/${editing.item.id}`, {
                    quantity: editing.quantity,
                    note: editing.note.trim() || null,
                    options: JSON.stringify(options),
                });
                this.editing = null;
                await this.load();
            } catch (e) {
                editing.error = e.response?.data?.message ?? 'Could not save your changes.';
            } finally {
                editing.busy = false;
            }
        },
    });

    Alpine.store('cart').load();
}
