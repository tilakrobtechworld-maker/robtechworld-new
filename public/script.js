/**
 * Rob Tech World — Scroll Animations, Client Spotlight Switcher, Service Filtering & Lead Forms
 */
(() => {
  'use strict';

  const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // 1. Dynamic Year
  const yearEl = document.getElementById('currentYear');
  if (yearEl) yearEl.textContent = new Date().getFullYear();

  // 2. Scroll Progress + Sticky Header + Subtle Parallax + Back-to-Top
  const scrollProgress = document.getElementById('scrollProgress');
  const siteHeader = document.getElementById('siteHeader');
  const backToTop = document.getElementById('backToTop');
  const parallaxItems = Array.from(document.querySelectorAll('[data-parallax]'));

  let ticking = false;

  function updateOnScroll() {
    const scrollY = window.scrollY;
    const docHeight = document.documentElement.scrollHeight - window.innerHeight;
    const progress = docHeight > 0 ? Math.min(100, Math.max(0, (scrollY / docHeight) * 100)) : 0;

    if (scrollProgress) scrollProgress.style.width = `${progress.toFixed(2)}%`;
    if (siteHeader) siteHeader.classList.toggle('scrolled', scrollY > 20);
    if (backToTop) backToTop.classList.toggle('visible', scrollY > 520);

    if (!prefersReducedMotion) {
      parallaxItems.forEach((el) => {
        const speed = parseFloat(el.dataset.parallax || '0');
        const offset = Math.max(-40, Math.min(40, scrollY * speed));
        el.style.transform = `translate3d(0, ${offset.toFixed(1)}px, 0)`;
      });
    }

    ticking = false;
  }

  window.addEventListener('scroll', () => {
    if (!ticking) {
      window.requestAnimationFrame(updateOnScroll);
      ticking = true;
    }
  }, { passive: true });
  updateOnScroll();

  if (backToTop) {
    backToTop.addEventListener('click', () => {
      window.scrollTo({ top: 0, behavior: prefersReducedMotion ? 'auto' : 'smooth' });
    });
  }

  // 3. Scroll-Reveal Choreography
  const revealEls = document.querySelectorAll('[data-reveal]');
  if ('IntersectionObserver' in window && !prefersReducedMotion) {
    const revealObs = new IntersectionObserver((entries, observer) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        const delay = parseInt(entry.target.dataset.delay || '0', 10);
        setTimeout(() => entry.target.classList.add('revealed'), delay);
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -36px 0px' });
    revealEls.forEach((el) => revealObs.observe(el));
  } else {
    revealEls.forEach((el) => el.classList.add('revealed'));
  }

  // 5. Animated Impact Counters
  const counters = document.querySelectorAll('.counter');
  function animateCounter(el) {
    const target = parseInt(el.dataset.target || '0', 10);
    if (prefersReducedMotion) {
      el.textContent = target;
      return;
    }
    const duration = 1250;
    const start = performance.now();
    function tick(now) {
      const t = Math.min(1, (now - start) / duration);
      const eased = 1 - Math.pow(1 - t, 3);
      el.textContent = Math.round(eased * target);
      if (t < 1) requestAnimationFrame(tick);
    }
    requestAnimationFrame(tick);
  }

  if ('IntersectionObserver' in window) {
    const counterObs = new IntersectionObserver((entries, observer) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          animateCounter(entry.target);
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.45 });
    counters.forEach((c) => counterObs.observe(c));
  } else {
    counters.forEach((c) => { c.textContent = c.dataset.target || '0'; });
  }

  // 6. Sticky Process Progression
  const stepCards = Array.from(document.querySelectorAll('.step-card'));
  const slpBadge = document.getElementById('slpBadge');
  const slpTitle = document.getElementById('slpTitle');
  const slpDesc = document.getElementById('slpDesc');
  const slpDots = Array.from(document.querySelectorAll('.slp-progress-dots .dot'));

  function setActiveStep(idx) {
    stepCards.forEach((card, i) => card.classList.toggle('active', i === idx));
    slpDots.forEach((dot, i) => dot.classList.toggle('active', i === idx));
    const active = stepCards[idx];
    if (active && slpBadge && slpTitle && slpDesc) {
      slpBadge.textContent = `STAGE 0${idx + 1} OF 05`;
      slpTitle.textContent = active.dataset.title || '';
      slpDesc.textContent = active.dataset.desc || '';
    }
  }

  if ('IntersectionObserver' in window && stepCards.length) {
    const stepObs = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          const idx = parseInt(entry.target.dataset.step || '0', 10);
          setActiveStep(idx);
        }
      });
    }, { rootMargin: '-38% 0px -42% 0px', threshold: 0.1 });
    stepCards.forEach((card) => stepObs.observe(card));
  }

  // 7. Service Filter Tabs
  const tabBtns = Array.from(document.querySelectorAll('.tab-btn'));
  const serviceCards = Array.from(document.querySelectorAll('.service-card'));

  function filterServices(category) {
    tabBtns.forEach((b) => b.classList.toggle('active', b.dataset.filter === category));
    serviceCards.forEach((card) => {
      const cats = (card.dataset.category || '').split(' ');
      const show = category === 'all' || cats.includes(category);
      card.classList.toggle('hidden-card', !show);
      if (show) card.classList.add('revealed');
    });
  }

  tabBtns.forEach((btn) => btn.addEventListener('click', () => filterServices(btn.dataset.filter)));
  document.querySelectorAll('[data-service-jump]').forEach((link) => {
    link.addEventListener('click', () => filterServices(link.dataset.serviceJump));
  });

  // 7b. Interactive Split-Rail Mega Menu Hover Switching
  document.querySelectorAll('.mega-bento').forEach((menu) => {
    const railItems = Array.from(menu.querySelectorAll('.mb-rail-item'));
    const panes = Array.from(menu.querySelectorAll('.mb-pane'));

    function activatePane(targetId) {
      railItems.forEach((item) => item.classList.toggle('active', item.dataset.megaTarget === targetId));
      panes.forEach((pane) => pane.classList.toggle('active', pane.id === targetId));
    }

    railItems.forEach((item) => {
      item.addEventListener('mouseenter', () => activatePane(item.dataset.megaTarget));
      item.addEventListener('focus', () => activatePane(item.dataset.megaTarget));
    });
  });

  // 8. FAQ Accordion
  const faqItems = Array.from(document.querySelectorAll('.faq-item'));
  faqItems.forEach((item) => {
    const btn = item.querySelector('.faq-question');
    btn.addEventListener('click', () => {
      const isOpen = item.classList.contains('active');
      faqItems.forEach((other) => {
        other.classList.remove('active');
        other.querySelector('.faq-question').setAttribute('aria-expanded', 'false');
      });
      if (!isOpen) {
        item.classList.add('active');
        btn.setAttribute('aria-expanded', 'true');
      }
    });
  });

  // 9. Mobile Navigation Drawer
  const mobileMenuBtn = document.getElementById('mobileMenuBtn');
  const mobileDrawer = document.getElementById('mobileDrawer');
  const drawerBackdrop = document.getElementById('drawerBackdrop');
  const mobileCloseBtn = document.getElementById('mobileCloseBtn');

  function toggleMobileDrawer(open) {
    if (!mobileDrawer || !drawerBackdrop) return;
    mobileDrawer.classList.toggle('open', open);
    drawerBackdrop.classList.toggle('open', open);
    mobileDrawer.setAttribute('aria-hidden', String(!open));
    if (mobileMenuBtn) mobileMenuBtn.setAttribute('aria-expanded', String(open));
  }

  if (mobileMenuBtn) mobileMenuBtn.addEventListener('click', () => toggleMobileDrawer(true));
  if (mobileCloseBtn) mobileCloseBtn.addEventListener('click', () => toggleMobileDrawer(false));
  if (drawerBackdrop) drawerBackdrop.addEventListener('click', () => toggleMobileDrawer(false));
  document.querySelectorAll('.mobile-link').forEach((l) => l.addEventListener('click', () => toggleMobileDrawer(false)));

  // 10. Quote Modal & Inquiry Forms
  const quoteModalBackdrop = document.getElementById('quoteModalBackdrop');
  const quoteModalClose = document.getElementById('quoteModalClose');
  const mServiceSelect = document.getElementById('mService');

  function openQuoteModal(preselectedService) {
    toggleMobileDrawer(false);
    if (preselectedService && mServiceSelect) {
      const opt = Array.from(mServiceSelect.options).find((o) => o.value === preselectedService);
      if (opt) mServiceSelect.value = preselectedService;
    }
    if (quoteModalBackdrop) {
      quoteModalBackdrop.classList.add('open');
      quoteModalBackdrop.setAttribute('aria-hidden', 'false');
    }
  }

  function closeQuoteModal() {
    if (quoteModalBackdrop) {
      quoteModalBackdrop.classList.remove('open');
      quoteModalBackdrop.setAttribute('aria-hidden', 'true');
    }
  }

  document.querySelectorAll('.open-quote-modal').forEach((btn) => {
    btn.addEventListener('click', () => openQuoteModal(btn.dataset.service || ''));
  });
  if (quoteModalClose) quoteModalClose.addEventListener('click', closeQuoteModal);
  if (quoteModalBackdrop) {
    quoteModalBackdrop.addEventListener('click', (e) => {
      if (e.target === quoteModalBackdrop) closeQuoteModal();
    });
  }
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      closeQuoteModal();
      toggleMobileDrawer(false);
    }
  });

  function wireForm(formId, feedbackId, onDone) {
    const form = document.getElementById(formId);
    const feedback = document.getElementById(feedbackId);
    if (!form || !feedback) return;

    form.addEventListener('submit', (e) => {
      e.preventDefault();
      feedback.textContent = 'Thank you. Your inquiry has been received — our team will reply within 24 hours.';
      form.reset();
      if (onDone) setTimeout(onDone, 2200);
    });
  }

  wireForm('contactForm', 'contactFeedback');
  wireForm('modalQuoteForm', 'modalFeedback', closeQuoteModal);

  /* ---------- REUSABLE CARD SLIDER ---------- */
  function initCardSlider({ viewportId, trackId, prevId, nextId, dotsId, counterId, slideSelector, gap = 24, intervalMs = 5000 }) {
    const viewport = document.getElementById(viewportId);
    const track = document.getElementById(trackId);
    const prevBtn = document.getElementById(prevId);
    const nextBtn = document.getElementById(nextId);
    const dotsWrap = document.getElementById(dotsId);
    const counter = document.getElementById(counterId);
    if (!viewport || !track) return;

    const slides = Array.from(track.querySelectorAll(slideSelector));
    let currentIndex = 0;
    let autoplayTimer = null;

    function getVisibleCount() {
      if (window.innerWidth <= 680) return 1;
      if (window.innerWidth <= 1024) return 2;
      return 3;
    }

    function getMaxIndex() {
      return Math.max(0, slides.length - getVisibleCount());
    }

    function buildDots() {
      if (!dotsWrap) return;
      const totalStops = getMaxIndex() + 1;
      dotsWrap.innerHTML = '';
      for (let i = 0; i < totalStops; i++) {
        const dot = document.createElement('button');
        dot.type = 'button';
        dot.className = 'cases-dot' + (i === currentIndex ? ' active' : '');
        dot.setAttribute('aria-label', `Go to slide ${i + 1}`);
        dot.addEventListener('click', () => {
          goToSlide(i);
          startAutoplay();
        });
        dotsWrap.appendChild(dot);
      }
    }

    function updateSlider() {
      const maxIndex = getMaxIndex();
      if (currentIndex > maxIndex) currentIndex = maxIndex;
      if (currentIndex < 0) currentIndex = 0;

      const slideWidth = slides[0] ? slides[0].getBoundingClientRect().width : 0;
      const offset = currentIndex * (slideWidth + gap);
      track.style.transform = `translate3d(-${offset}px, 0, 0)`;

      if (counter) {
        const cur = String(currentIndex + 1).padStart(2, '0');
        const tot = String(maxIndex + 1).padStart(2, '0');
        counter.textContent = `${cur} / ${tot}`;
      }

      if (dotsWrap) {
        const dots = dotsWrap.querySelectorAll('.cases-dot');
        dots.forEach((d, idx) => d.classList.toggle('active', idx === currentIndex));
      }
    }

    function goToSlide(index) {
      const maxIndex = getMaxIndex();
      if (index > maxIndex) currentIndex = 0;
      else if (index < 0) currentIndex = maxIndex;
      else currentIndex = index;
      updateSlider();
    }

    function stopAutoplay() {
      if (autoplayTimer) {
        clearInterval(autoplayTimer);
        autoplayTimer = null;
      }
    }

    function startAutoplay() {
      stopAutoplay();
      autoplayTimer = setInterval(() => goToSlide(currentIndex + 1), intervalMs);
    }

    if (prevBtn) prevBtn.addEventListener('click', () => { goToSlide(currentIndex - 1); startAutoplay(); });
    if (nextBtn) nextBtn.addEventListener('click', () => { goToSlide(currentIndex + 1); startAutoplay(); });

    let touchStartX = 0;
    viewport.addEventListener('touchstart', (e) => {
      touchStartX = e.touches[0].clientX;
      stopAutoplay();
    }, { passive: true });

    viewport.addEventListener('touchend', (e) => {
      const diff = touchStartX - e.changedTouches[0].clientX;
      if (Math.abs(diff) > 45) goToSlide(diff > 0 ? currentIndex + 1 : currentIndex - 1);
      startAutoplay();
    }, { passive: true });

    viewport.addEventListener('mouseenter', stopAutoplay);
    viewport.addEventListener('mouseleave', startAutoplay);

    let lastVisible = getVisibleCount();
    window.addEventListener('resize', () => {
      const nowVisible = getVisibleCount();
      if (nowVisible !== lastVisible) {
        lastVisible = nowVisible;
        buildDots();
      }
      updateSlider();
    });

    buildDots();
    updateSlider();
    startAutoplay();
  }

  initCardSlider({
    viewportId: 'casesViewport',
    trackId: 'casesTrack',
    prevId: 'casesPrev',
    nextId: 'casesNext',
    dotsId: 'casesDots',
    counterId: 'casesCounter',
    slideSelector: '.case-card',
    gap: 24,
    intervalMs: 5000
  });

  initCardSlider({
    viewportId: 'reviewsViewport',
    trackId: 'reviewsTrack',
    prevId: 'reviewsPrev',
    nextId: 'reviewsNext',
    dotsId: 'reviewsDots',
    counterId: 'reviewsCounter',
    slideSelector: '.review-card',
    gap: 20,
    intervalMs: 5500
  });

  /* ---------- TEAM DEPARTMENT FILTER ---------- */
  const teamTabs = Array.from(document.querySelectorAll('.team-tab'));
  const teamCards = Array.from(document.querySelectorAll('.team-card'));
  if (teamTabs.length && teamCards.length) {
    teamTabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const dept = tab.dataset.dept;
        teamTabs.forEach((t) => t.classList.remove('active'));
        tab.classList.add('active');
        teamCards.forEach((card) => {
          const depts = (card.dataset.dept || '').split(' ');
          const show = dept === 'all' || depts.includes(dept);
          card.classList.toggle('hidden-card', !show);
        });
      });
    });
  }

  /* ---------- FAQ CATEGORY FILTER ---------- */
  const faqTabs = Array.from(document.querySelectorAll('.faq-tab'));
  if (faqTabs.length && faqItems.length) {
    faqTabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const filter = tab.dataset.faqFilter;
        faqTabs.forEach((t) => t.classList.remove('active'));
        tab.classList.add('active');
        faqItems.forEach((item) => {
          const cats = (item.dataset.faqCat || '').split(' ');
          const show = filter === 'all' || cats.includes(filter);
          item.classList.toggle('hidden-card', !show);
        });
      });
    });
  }

  /* ---------- BLOG CATEGORY FILTER & LOAD MORE ---------- */
  const blogTabs = Array.from(document.querySelectorAll('.blog-tab'));
  const blogCards = Array.from(document.querySelectorAll('#blogsPageGrid .blog-card'));
  const loadMoreBtn = document.getElementById('loadMoreBlogsBtn');
  const loadWrap = document.getElementById('blogsLoadWrap');

  if (blogTabs.length && blogCards.length) {
    blogTabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const filter = tab.dataset.blogFilter;
        blogTabs.forEach((t) => t.classList.remove('active'));
        tab.classList.add('active');
        blogCards.forEach((card, idx) => {
          const cats = (card.dataset.blogCat || '').split(' ');
          if (filter === 'all') {
            card.classList.remove('hidden-card');
            if (loadWrap) card.classList.toggle('blog-paged-hidden', idx >= 9);
            else card.classList.remove('blog-paged-hidden');
          } else {
            card.classList.remove('blog-paged-hidden');
            card.classList.toggle('hidden-card', !cats.includes(filter));
          }
        });
        if (loadWrap) {
          const hasHidden = blogCards.some((c) => c.classList.contains('blog-paged-hidden'));
          loadWrap.style.display = filter === 'all' && hasHidden ? 'flex' : 'none';
        }
      });
    });
  }

  if (loadMoreBtn && blogCards.length) {
    loadMoreBtn.addEventListener('click', () => {
      const hidden = blogCards.filter((c) => c.classList.contains('blog-paged-hidden'));
      hidden.slice(0, 9).forEach((c) => c.classList.remove('blog-paged-hidden'));
      if (loadWrap && blogCards.filter((c) => c.classList.contains('blog-paged-hidden')).length === 0) {
        loadWrap.style.display = 'none';
      }
    });
  }

  /* ---------- PORTFOLIO CATEGORY FILTER ---------- */
  const portTabs = Array.from(document.querySelectorAll('.port-tab'));
  const portCards = Array.from(document.querySelectorAll('.port-card'));
  if (portTabs.length && portCards.length) {
    portTabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const filter = tab.dataset.portFilter;
        portTabs.forEach((t) => t.classList.remove('active'));
        tab.classList.add('active');
        portCards.forEach((card) => {
          const cats = (card.dataset.portCat || '').split(' ');
          const show = filter === 'all' || cats.includes(filter);
          card.classList.toggle('hidden-card', !show);
        });
      });
    });
  }

  /* ---------- SERVICES PAGE CATEGORY FILTER ---------- */
  const srvTabs = Array.from(document.querySelectorAll('.srv-tab'));
  const srvBlocks = Array.from(document.querySelectorAll('.srv-cat-block'));
  if (srvTabs.length && srvBlocks.length) {
    srvTabs.forEach((tab) => {
      tab.addEventListener('click', () => {
        const cat = tab.dataset.srvCat;
        srvTabs.forEach((t) => t.classList.remove('active'));
        tab.classList.add('active');
        srvBlocks.forEach((blk) => {
          const show = cat === 'all' || blk.dataset.srvBlock === cat;
          blk.classList.toggle('hidden-card', !show);
        });
      });
    });
  }
})();
