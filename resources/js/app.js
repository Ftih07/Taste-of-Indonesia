import './bootstrap';
import { registerCart } from './cart';

// Alpine is provided by Livewire (@livewireScripts); register our stores before it starts.
document.addEventListener('alpine:init', () => registerCart(window.Alpine));
