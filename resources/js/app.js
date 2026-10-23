import { initSubmitStates } from './portal/submit-state';
import { initCounters } from './site/counters';
import { loadDeferredImages } from './site/deferred-images';
import { initExpertise } from './site/expertise';
import { initHeader } from './site/header';
import { initHeroSlider } from './site/hero-slider';
import { initParallax } from './site/parallax';
import { initReveal } from './site/reveal';

// Each module is a no-op on pages that do not contain its markup.
initHeader();
initReveal();
initCounters();
initParallax();
initHeroSlider();
initExpertise();
initSubmitStates();
loadDeferredImages();
