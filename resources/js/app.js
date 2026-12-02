import './bootstrap';

import Alpine from 'alpinejs';
import posPage from './pos';
import laundryPage from './laundry';

window.Alpine = Alpine;

Alpine.data('posPage', posPage);
Alpine.data('laundryPage', laundryPage);

Alpine.start();