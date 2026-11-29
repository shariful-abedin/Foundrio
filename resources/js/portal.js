import { initChartTooltips } from './portal/chart-tooltips';
import { initMenus } from './portal/menu';
import { initPasswordToggles } from './portal/password-toggle';
import { initSubmitStates } from './portal/submit-state';
import { initWorkspaceNav } from './portal/workspace-nav';

// Sign-in screens and the signed-in areas. Each module is a no-op on pages
// that do not contain its markup.
initPasswordToggles();
initSubmitStates();
initChartTooltips();
initMenus();
initWorkspaceNav();
