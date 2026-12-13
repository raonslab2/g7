import { hydrateModuleImages } from './homePage';

// Native Page filters interactive media from stored HTML during rendering.
function hydrateShowroom(): void {
  const showroom = document.querySelector('.g7-showroom');
  showroom?.querySelectorAll<HTMLElement>('[data-showroom-details]').forEach((placeholder) => {
    const summary = placeholder.querySelector('summary');
    if (!summary) return;
    const details = document.createElement('details');
    details.className = placeholder.dataset.showroomDetails ?? '';
    details.append(...Array.from(placeholder.childNodes));
    if (details.classList.contains('hw-video') && !details.querySelector('video')) {
      const video = document.createElement('video');
      video.controls = true;
      video.playsInline = true;
      video.preload = 'none';
      video.width = 540;
      video.height = 960;
      video.src = '/media/raonslab-product/showroom-v06/review-ko.mp4';
      video.poster = '/media/raonslab-product/showroom-v06/review-poster.webp';
      video.setAttribute('aria-label', summary.textContent?.trim() || 'AI_HW');
      summary.after(video);
    }
    placeholder.replaceWith(details);
  });
}

/** Native Page 콘텐츠와 공식 레이아웃 확장으로 구성한 G7 홍보 화면의 공통 동작. */
export function syncMarketingSite(): void {
  const active = Boolean(document.querySelector('.g7-site')) &&
    (location.pathname === '/' || /^\/page\/g7-(home|product|solutions|start|developers|support|business|ai-hw|mobile-stock|ai-gcs)\/?$/.test(location.pathname));
  document.body.classList.toggle('g7-marketing', active);
  if (active) {
    hydrateShowroom();
    hydrateModuleImages();
    const heading = document.querySelector('.g7-site h1')?.textContent?.trim();
    if (heading && document.title !== `${heading} | G7`) document.title = `${heading} | G7`;
  }
  document.querySelectorAll<HTMLAnchorElement>('.g7-header a[href]').forEach((link) => {
    const destination = new URL(link.href);
    const current = destination.pathname === location.pathname && !destination.hash;
    if (current) link.setAttribute('aria-current', 'page');
    else link.removeAttribute('aria-current');
  });
}

export function installMarketingSite(): void {
  function closeMenu(restoreFocus = false): void {
    const trigger = document.querySelector<HTMLButtonElement>('[data-g7-menu-toggle]');
    const menu = document.getElementById('g7-mobile-menu');
    if (trigger) trigger.setAttribute('aria-expanded', 'false');
    if (menu) menu.hidden = true;
    if (restoreFocus) trigger?.focus();
  }
  // The page router remounts native Page content on fragment navigation.
  document.addEventListener('click', (event) => {
    if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
    const link = event.target instanceof Element ? event.target.closest<HTMLAnchorElement>('a[href]') : null;
    if (!link || !link.closest('.g7-showroom, .g7-header') || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
    const url = new URL(link.href);
    if (!url.hash || url.origin !== location.origin || url.pathname !== location.pathname || url.search !== location.search) return;
    const section = document.getElementById(url.hash.slice(1));
    if (!section?.closest('.g7-showroom')) return;

    event.preventDefault();
    event.stopPropagation();
    closeMenu();
    if (location.hash !== url.hash) history.pushState(history.state, '', url.href);
    section.scrollIntoView({ block: 'start', behavior: 'instant' });
    if (!section.hasAttribute('tabindex')) section.tabIndex = -1;
    section.focus({ preventScroll: true });
  }, true);

  document.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) return;
    const language = target.closest<HTMLElement>('[data-g7-locale]');
    if (language) {
      const core = (window as unknown as { G7Core?: { locale?: { change?: (locale: string) => Promise<void> } } }).G7Core;
      if (core?.locale?.change) {
        event.preventDefault();
        void core.locale.change(language.dataset.g7Locale ?? 'ko');
      }
      return;
    }
    const trigger = target.closest<HTMLElement>('[data-g7-menu-toggle]');
    if (trigger) {
      const open = trigger.getAttribute('aria-expanded') !== 'true';
      trigger.setAttribute('aria-expanded', String(open));
      const menu = document.getElementById('g7-mobile-menu');
      if (menu) menu.hidden = !open;
    } else if (!target.closest('.g7-header') || target.closest('a')) closeMenu();
  });
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeMenu(true);
  });
  window.addEventListener('popstate', () => closeMenu());
  window.matchMedia('(min-width: 1100px)').addEventListener('change', () => closeMenu());
  syncMarketingSite();
}
