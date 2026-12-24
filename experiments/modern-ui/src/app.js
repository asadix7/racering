import './app.css';
import Alpine from 'alpinejs';

import { mountTeamLive } from './team-live.js';

import { mountUiInteractions } from './ui-interactions.js';

import { adminShell } from './admin-shell.js';

Alpine.data('adminShell', adminShell);
Alpine.start();
mountUiInteractions();
const teamDashboard = document.querySelector('[data-team-live]');
if (teamDashboard) mountTeamLive(teamDashboard);
