/**
 * Scrollverhalten mit GSAP (https://gsap.com):
 *   - ScrollSmoother: weiches, leicht nachlaufendes Scrollen (nur Maus/Trackpad, Touch bleibt nativ)
 *   - ScrollTrigger: Überschriften, Texte, Bilder & Co. werden beim Hineinscrollen eingeblendet
 *
 * Bei „Bewegung reduzieren“ (prefers-reduced-motion) bleibt alles statisch.
 */
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import { ScrollSmoother } from 'gsap/ScrollSmoother';

gsap.registerPlugin(ScrollTrigger, ScrollSmoother);

const root = document.documentElement;
const reduceMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Platzhalter unter dem Header bekommt die tatsächliche Header-Höhe. */
function syncHeaderHeight() {
  const headers = document.querySelectorAll<HTMLElement>('.tm-page > header');
  const update = () => {
    const visible = [...headers].find((h) => h.offsetHeight > 0);
    if (visible) root.style.setProperty('--tm-header-height', `${visible.offsetHeight}px`);
  };
  new ResizeObserver(update).observe(document.body);
  update();
}

/**
 * Der Header liegt außerhalb des geglätteten Bereichs und würde sonst mit der „harten“
 * Browser-Scrollposition wandern. Solange er nicht fixiert ist, wird er daher um die
 * Differenz zur geglätteten Position verschoben und läuft so synchron mit dem Inhalt.
 */
function syncHeaderWithSmoother(content: HTMLElement) {
  const headers = [...document.querySelectorAll<HTMLElement>('.tm-page > header')];
  gsap.ticker.add(() => {
    const offset = window.scrollY + content.getBoundingClientRect().top;
    for (const header of headers) {
      const fixed = header.querySelector('.uk-sticky-fixed');
      header.style.transform = fixed || Math.abs(offset) < 0.5 ? '' : `translate3d(0, ${offset}px, 0)`;
    }
  });
}

const REVEAL_SELECTOR = [
  'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
  '.uk-h1', '.uk-h2', '.uk-h3', '.uk-h4', '.uk-h5', '.uk-h6',
  '[class*="uk-heading-"]',
  '.uk-panel > p', '.uk-list > li', '.uk-button', '.uk-text-lead',
  '.uk-slider-container', 'form .uk-margin', 'picture',
].map((s) => `main ${s}`).join(', ');

/** Elemente, die beim Hineinscrollen eingeblendet werden. */
function revealTargets(): HTMLElement[] {
  const candidates = document.querySelectorAll<HTMLElement>(`${REVEAL_SELECTOR}, main [data-reveal]`);
  return [...candidates].filter((el) =>
    // Bilder in Slideshows/Slidern bewegt UIkit selbst; verschachtelte Treffer nur einmal animieren
    !el.closest('.uk-slideshow-items, .uk-slider-items, .uk-hidden, [hidden]') &&
    !el.parentElement?.closest('[data-reveal], .js-reveal'),
  ).map((el) => {
    el.classList.add('js-reveal');
    return el;
  });
}

function initReveal() {
  const targets = revealTargets();
  const offsets: Record<string, gsap.TweenVars> = {
    left: { x: -60, y: 0 },
    right: { x: 60, y: 0 },
  };

  gsap.set(targets, { autoAlpha: 0 });
  ScrollTrigger.batch(targets, {
    start: 'top 92%',
    once: true,
    onEnter: (batch) =>
      gsap.fromTo(
        batch,
        { y: 40, x: 0, ...(offsets[(batch[0] as HTMLElement).dataset.reveal ?? ''] ?? {}) },
        { autoAlpha: 1, x: 0, y: 0, duration: 0.9, ease: 'power3.out', stagger: 0.1, clearProps: 'transform' },
      ),
  });
}

/** Feste Hintergrundbilder (uk-background-fixed) funktionieren im geglätteten Bereich nicht → Parallax. */
function initBackgroundParallax() {
  document.querySelectorAll<HTMLElement>('main .uk-background-fixed').forEach((el) => {
    el.classList.remove('uk-background-fixed');
    gsap.fromTo(
      el,
      { backgroundPositionY: '0%' },
      {
        backgroundPositionY: '100%',
        ease: 'none',
        scrollTrigger: { trigger: el, start: 'top top', end: 'bottom top', scrub: true },
      },
    );
  });
}

syncHeaderHeight();

if (!reduceMotion) {
  const smoother = ScrollSmoother.create({
    wrapper: '#smooth-wrapper',
    content: '#smooth-content',
    smooth: 1,
    effects: true,
  });
  syncHeaderWithSmoother(smoother.content() as HTMLElement);
  initBackgroundParallax();
  initReveal();

  // Sprungmarken (z. B. „Zum Hauptinhalt springen“) weich anfahren
  document.addEventListener('click', (event) => {
    const link = (event.target as Element).closest<HTMLAnchorElement>('a[href^="#"]');
    const id = link?.getAttribute('href')?.slice(1);
    const target = id ? document.getElementById(id) : null;
    if (!target || !smoother.content()?.contains(target)) return;
    event.preventDefault();
    smoother.scrollTo(target, true, 'top top');
    target.focus({ preventScroll: true });
  });

  // Bilder, die UIkit nachlädt, verändern die Seitenhöhe
  window.addEventListener('load', () => ScrollTrigger.refresh());
  root.classList.add('motion-ready');
}
