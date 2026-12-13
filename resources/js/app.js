import './bootstrap';

import Alpine from 'alpinejs';
import posPage from './pos';
import laundryPage from './laundry';
import dashboardCharts from './dashboardCharts';

window.Alpine = Alpine;

Alpine.data('posPage', posPage);
Alpine.data('laundryPage', laundryPage);
Alpine.data('dashboardCharts', dashboardCharts);

Alpine.start();