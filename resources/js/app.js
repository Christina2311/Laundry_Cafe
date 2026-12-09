import './bootstrap';

import Alpine from 'alpinejs';
import posPage from './pos';
import laundryPage from './laundry';
import searchableSelect from './searchable-select';

window.Alpine = Alpine;

Alpine.plugin(searchableSelect);
Alpine.data('posPage', posPage);
Alpine.data('laundryPage', laundryPage);

Alpine.start();
