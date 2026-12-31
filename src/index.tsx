import './styles.css';
import { definePterodactylExtension } from '@pterodactyl/sdk';
import { Here, Near } from './Near';
import { named } from './named';

export default definePterodactylExtension({
    setup({ screens, slots }) {
        screens.register('admin', named(() => import('./Admin')));
        slots.register('dashboard.before', Near);
        slots.register('server.console.before', Here);
    },
});
