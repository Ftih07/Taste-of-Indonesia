import './bootstrap';
import { registerBusinessMap } from './business-map';
import { registerCart } from './cart';
import { registerNotifications } from './notifications';

// Alpine is provided by Livewire (@livewireScripts); register our stores before it starts.
document.addEventListener('alpine:init', () => {
    registerCart(window.Alpine);
    registerNotifications(window.Alpine);
    registerBusinessMap(window.Alpine);
});
