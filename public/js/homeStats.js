(() => {
  const section = document.getElementById('home-stats');
  if (!section) return;

  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const formatCount = value => Math.max(0, Math.round(Number(value) || 0)).toLocaleString('en-PH');

  function animateCount(element, target, from = Number(element.dataset.currentValue || 0)) {
    const safeTarget = Math.max(0, Math.round(Number(target) || 0));
    const safeStart = Math.max(0, Math.round(Number(from) || 0));
    element.dataset.homeStatValue = String(safeTarget);
    if (reducedMotion || safeStart === safeTarget) {
      element.textContent = formatCount(safeTarget);
      element.dataset.currentValue = String(safeTarget);
      return;
    }

    if (element._homeStatAnimation) cancelAnimationFrame(element._homeStatAnimation);
    const startedAt = performance.now();
    const duration = 750;
    const step = now => {
      const progress = Math.min(1, (now - startedAt) / duration);
      const eased = 1 - Math.pow(1 - progress, 3);
      const current = Math.round(safeStart + (safeTarget - safeStart) * eased);
      element.textContent = formatCount(current);
      element.dataset.currentValue = String(current);
      if (progress < 1) element._homeStatAnimation = requestAnimationFrame(step);
      else {
        element.textContent = formatCount(safeTarget);
        element.dataset.currentValue = String(safeTarget);
        element._homeStatAnimation = 0;
      }
    };
    element._homeStatAnimation = requestAnimationFrame(step);
  }

  function revealCard(card) {
    card.classList.add('is-visible');
    const counter = card.querySelector('[data-home-stat]');
    if (!counter || counter.dataset.homeCountStarted === 'true') return;
    counter.dataset.homeCountStarted = 'true';
    animateCount(counter, counter.dataset.homeStatValue, 0);
  }

  const cards = [...section.querySelectorAll('[data-home-stat-reveal]')];
  let userHasScrolledDown = window.scrollY > 0;
  let previousScrollY = window.scrollY;
  let observer = null;

  if (reducedMotion) {
    cards.forEach(revealCard);
  } else {
    document.documentElement.classList.add('home-stats-reveal-ready');
    if ('IntersectionObserver' in window) {
      observer = new IntersectionObserver(entries => {
        if (!userHasScrolledDown) return;
        entries.forEach(entry => {
          if (!entry.isIntersecting) return;
          revealCard(entry.target);
          observer.unobserve(entry.target);
        });
      }, { threshold: 0.18, rootMargin: '0px 0px -24px 0px' });
      cards.forEach(card => observer.observe(card));
    }

    const revealVisibleCards = () => {
      if (!userHasScrolledDown) return;
      cards.forEach(card => {
        if (card.classList.contains('is-visible')) return;
        const bounds = card.getBoundingClientRect();
        if (bounds.top < window.innerHeight * 0.9 && bounds.bottom > window.innerHeight * 0.1) {
          revealCard(card);
          observer?.unobserve(card);
        }
      });
    };
    window.addEventListener('scroll', () => {
      const currentScrollY = window.scrollY;
      if (currentScrollY > previousScrollY) userHasScrolledDown = true;
      previousScrollY = currentScrollY;
      revealVisibleCards();
    }, { passive: true });
    revealVisibleCards();
  }

  let requestInFlight = false;
  async function refreshHomepageStats() {
    if (requestInFlight || document.visibilityState !== 'visible') return;
    if (!document.querySelector('#home-page.page.active')) return;
    requestInFlight = true;
    try {
      const response = await fetch(window.homeStatsUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (!response.ok) return;
      const stats = await response.json();
      const values = {
        activeStaffCount: stats.activeStaffCount,
        riceProductCount: stats.riceProductCount
      };
      Object.entries(values).forEach(([key, value]) => {
        const element = section.querySelector(`[data-home-stat="${key}"]`);
        if (!element || !Number.isFinite(Number(value))) return;
        const nextValue = Math.max(0, Math.round(Number(value)));
        const currentValue = Number(element.dataset.currentValue ?? element.dataset.homeStatValue ?? element.textContent.replace(/,/g, '')) || 0;
        element.dataset.homeStatValue = String(nextValue);
        if (element.dataset.homeCountStarted === 'true') animateCount(element, nextValue, currentValue);
        else {
          element.textContent = formatCount(nextValue);
          element.dataset.currentValue = String(nextValue);
        }
      });
    } catch {
      // Keep the last server-rendered counts visible if a live update is unavailable.
    } finally {
      requestInFlight = false;
    }
  }

  window.refreshHomepageStats = refreshHomepageStats;
  refreshHomepageStats();
  window.setInterval(refreshHomepageStats, 10000);
  document.addEventListener('click', event => {
    if (event.target.closest('[data-page="home"], a[href="#home"]')) window.setTimeout(refreshHomepageStats, 0);
  });
  window.addEventListener('hashchange', refreshHomepageStats);
  window.addEventListener('pageshow', refreshHomepageStats);
  document.addEventListener('visibilitychange', refreshHomepageStats);
})();
