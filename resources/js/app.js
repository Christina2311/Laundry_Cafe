import './bootstrap';

import Alpine from 'alpinejs';
import posPage from './pos';
import laundryPage from './laundry';
import dashboardCharts from './dashboardCharts';
import dashboardRange from './dashboardRange';
import searchableSelect from './searchable-select';
import idleSignOut from './idle-sign-out';

window.Alpine = Alpine;

Alpine.plugin(searchableSelect);
Alpine.data('posPage', posPage);
Alpine.data('laundryPage', laundryPage);
Alpine.data('dashboardCharts', dashboardCharts);
Alpine.data('dashboardRange', dashboardRange);
Alpine.data('idleSignOut', idleSignOut);

Alpine.start();

// Prevent scientific notation letters (e/E) and invalid signs inside numeric inputs.
document.addEventListener('keydown', (event) => {
    const target = event.target;
    if (!(target instanceof HTMLInputElement) || target.type !== 'number') {
        return;
    }

    if (event.key === 'e' || event.key === 'E' || event.key === '+') {
        event.preventDefault();
        return;
    }

    if (event.key === '-' && target.min !== '' && Number(target.min) >= 0) {
        event.preventDefault();
    }
});