import './app.css';
import Alpine from 'alpinejs';

import { mountTeamLive } from './team-live.js';

Alpine.start();
const teamDashboard = document.querySelector('[data-team-live]');
if (teamDashboard) mountTeamLive(teamDashboard);
