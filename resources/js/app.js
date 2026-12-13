// Livewire's ESM build ships Alpine, so Alpine is loaded exactly once.
// The layout uses @livewireScriptConfig instead of @livewireScripts.
import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import focus from '@alpinejs/focus';
import anchor from '@alpinejs/anchor';
import collapse from '@alpinejs/collapse';

Alpine.plugin(focus);
Alpine.plugin(anchor);
Alpine.plugin(collapse);

Livewire.start();
