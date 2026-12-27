import './app.css';
import Alpine from 'alpinejs';
import { registerAsyncNavigation } from './async-navigation.js';
import { mountUiKit } from './ui-kit.js';
import { registerDataComponents } from './data-components.js';
import { registerMotionSystem } from './motion-system.js';

import { mountTeamLive } from './team-live.js';

import { mountUiInteractions } from './ui-interactions.js';

import { adminShell } from './admin-shell.js';

import { publicShell } from './public-shell.js';
import { registerAsyncInteraction } from './async-interactions.js';
import { registerTeamDirectory } from './team-directory.js';
import { registerTeamProfile } from './team-profile.js';

Alpine.data('publicShell', publicShell);
Alpine.data('adminShell', adminShell);
registerAsyncInteraction(Alpine);
registerTeamDirectory(Alpine);
registerTeamProfile(Alpine);
registerDataComponents(Alpine);
registerMotionSystem(Alpine);
registerAsyncNavigation(Alpine);
Alpine.start();
mountUiInteractions();
mountUiKit();
let stopTeamLive;
const stopLive = () => { stopTeamLive?.(); stopTeamLive = undefined; };
const startLive = () => {
    stopLive();
    const dashboard = document.querySelector('[data-team-live]');
    if (dashboard) stopTeamLive = mountTeamLive(dashboard);
};
document.addEventListener('atorit:navigation:before', stopLive);
document.addEventListener('atorit:navigation:after', startLive);
startLive();
