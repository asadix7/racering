import './app.css';
import './competition-calendar.css';
import Alpine from 'alpinejs';
import { registerGlassSelect } from './glass-select.js';
import { mediaUpload } from './media-upload.js';
import { teamEditor } from './team-editor.js';
import { registerAsyncNavigation } from './async-navigation.js';
import { mountUiKit } from './ui-kit.js';
import { registerDataComponents } from './data-components.js';
import { registerMotionSystem } from './motion-system.js';

import { mountTeamLive } from './team-live.js';
import { patchReadOnlyChildren } from './fragment-patch.js';
import { sanitizeFragmentHtml } from './http.js';

import { mountUiInteractions } from './ui-interactions.js';

import { adminShell } from './admin-shell.js';

import { publicShell } from './public-shell.js';
import { publicNotifications } from './public-notifications.js';
import { registerAsyncInteraction } from './async-interactions.js';
import { registerTeamDirectory } from './team-directory.js';
import { registerTeamPicker } from './team-picker.js';
import { registerTeamComparison } from './team-comparison.js';
import { registerTeamProfile } from './team-profile.js';
import { registerFollowControl } from './follow-control.js';
import { registerPlayerFollow } from './player-follow.js';
import { registerShareControl } from './share-control.js';
import { mountConfirmForms } from './confirm-forms.js';

Alpine.data('mediaUpload', mediaUpload);
Alpine.data('teamEditor', teamEditor);
Alpine.data('publicShell', () => publicShell(Alpine));
Alpine.data('publicNotifications', publicNotifications);
Alpine.data('adminShell', adminShell);
registerAsyncInteraction(Alpine);
registerTeamDirectory(Alpine);
registerTeamComparison(Alpine);
registerTeamPicker(Alpine);
registerTeamProfile(Alpine);
registerFollowControl(Alpine);
registerPlayerFollow(Alpine);
registerShareControl(Alpine);
registerDataComponents(Alpine);
registerMotionSystem(Alpine);
registerAsyncNavigation(Alpine);
registerGlassSelect(Alpine);
Alpine.start();
mountUiInteractions();
mountUiKit();
mountConfirmForms();
let stopTeamLive;
const stopLive = () => { stopTeamLive?.(); stopTeamLive = undefined; };
const startLive = () => {
    stopLive();
    const dashboard = document.querySelector('[data-team-live]');
    if (dashboard) stopTeamLive = mountTeamLive(dashboard, {
        blocked:()=> {
            const shell = dashboard.closest('[data-async-content]') ?? dashboard.closest('.ui-team-panel') ?? dashboard;
            const dirty = dashboard.closest('[data-async-mutation-pending="true"], [data-async-dirty="true"]');
            return Boolean(dirty || shell.matches('[data-async-mutation-pending="true"], [data-async-dirty="true"]')
                || shell.querySelector('dialog[open], [data-ui-action-menu][open], [data-follow-pending="true"]')
                || dashboard.contains(document.activeElement) && document.activeElement?.matches('input,textarea,select'));
        },
        sanitize:html=>sanitizeFragmentHtml(html),
        patch:(container,fragment)=>patchReadOnlyChildren(container,fragment,Alpine),
    });
};
document.addEventListener('atorit:navigation:before', event=>{if(!event.detail?.background) stopLive();});
document.addEventListener('atorit:navigation:after', event=>{if(!event.detail?.background) startLive();});
startLive();
