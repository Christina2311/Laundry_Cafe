import './bootstrap';

import Alpine from 'alpinejs';
import posPage from './pos';

window.Alpine = Alpine;

Alpine.data('posPage', posPage);

Alpine.start();