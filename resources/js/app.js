import 'preline'
import '../../vendor/masmerise/livewire-toaster/resources/js';
import Chart from 'chart.js/auto';


window.Chart = Chart;


// Fresh page load (hard refresh / direct URL)
document.addEventListener('DOMContentLoaded', () => {
    window.HSStaticMethods?.autoInit();
});

// After any Livewire DOM update (upload, import, preview)
document.addEventListener('livewire:init', () => {
    Livewire.hook('morph.updated', () => {
        window.HSStaticMethods?.autoInit();
    });
});

// After wire:navigate page loads
document.addEventListener('livewire:navigated', () => {
    window.HSStaticMethods?.autoInit();
});
