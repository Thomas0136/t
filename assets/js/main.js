/* ============================================================
   CreativeStudio Portfolio — Main JavaScript
   ============================================================ */

'use strict';

// ── ANIMATIONS ────────────────────────────────────────────
function initAnimations() {
  // Hero title animation
  const titleLines = document.querySelectorAll('.title-line');
  titleLines.forEach((line, idx) => {
    line.style.setProperty('--idx', idx);
    line.style.opacity = '0';
    line.style.animation = `slideUp 0.8s ease 0.${idx * 2}s forwards`;
  });

  // Counter animation
  const counters = document.querySelectorAll('[data-count]');
  counters.forEach(counter => {
    const target = parseInt(counter.getAttribute('data-count'));
    let current = 0;
    const increment = target / 40;
    const timer = setInterval(() => {
      current += increment;
      if (current >= target) {
        counter.textContent = target;
        clearInterval(timer);
      } else {
        counter.textContent = Math.floor(current);
      }
    }, 25);
  });

  // Observe elements for scroll animations
  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.style.animation = `fadeIn 0.8s ease forwards`;
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1 });

  document.querySelectorAll('.service-card, .project-item').forEach(el => observer.observe(el));
}

// Initialize animations on page load
initAnimations();

// Custom cursor feature removed

// ── HEADER SCROLL ─────────────────────────────────────────
const header = document.getElementById('siteHeader');
const navLinks = document.querySelectorAll('.nav-link');
const sections = document.querySelectorAll('section[id]');

window.addEventListener('scroll', () => {
  header.classList.toggle('scrolled', window.scrollY > 50);

  // Active nav link
  let current = '';
  sections.forEach(sec => {
    if (window.scrollY >= sec.offsetTop - 200) current = sec.id;
  });
  navLinks.forEach(l => {
    l.classList.toggle('active', l.getAttribute('href') === '#' + current);
  });
}, { passive: true });

// ── MOBILE NAV ────────────────────────────────────────────
const menuToggle = document.getElementById('menuToggle');
const mobileNav  = document.getElementById('mobileNav');

menuToggle.addEventListener('click', () => {
  const open = mobileNav.classList.toggle('open');
  menuToggle.classList.toggle('open', open);
});

document.querySelectorAll('.mobile-nav-link').forEach(l => {
  l.addEventListener('click', () => {
    mobileNav.classList.remove('open');
    menuToggle.classList.remove('open');
  });
});

// ── FOOTER YEAR ───────────────────────────────────────────
document.getElementById('footerYear').textContent = new Date().getFullYear();

// ── INTERSECTION OBSERVER (reveal) ───────────────────────
function initAnimations() {
  const revealEls = document.querySelectorAll('.service-card, .project-card, .testimonial-card, .about-grid, .contact-grid, .section-header');
  revealEls.forEach(el => el.classList.add('reveal'));

  const io = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        io.unobserve(entry.target);
      }
    });
  }, { threshold: 0.1, rootMargin: '0px 0px -60px 0px' });

  revealEls.forEach(el => io.observe(el));

  // Skill bars
  const skillIo = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.querySelectorAll('.skill-fill').forEach(bar => {
          setTimeout(() => bar.classList.add('animated'), 200);
        });
        skillIo.unobserve(entry.target);
      }
    });
  }, { threshold: 0.3 });
  const skillsGrid = document.querySelector('.skills-grid');
  if (skillsGrid) skillIo.observe(skillsGrid);

  // Counter animation
  const counterIo = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.querySelectorAll('.stat-num[data-count]').forEach(el => {
          animateCounter(el);
        });
        counterIo.unobserve(entry.target);
      }
    });
  }, { threshold: 0.5 });
  const heroStats = document.querySelector('.hero-stats');
  if (heroStats) counterIo.observe(heroStats);

  loadProjects();
}

// ── COUNTER ───────────────────────────────────────────────
function animateCounter(el) {
  const target = parseInt(el.dataset.count);
  const duration = 1800;
  const start = performance.now();
  function step(now) {
    const pct = Math.min((now - start) / duration, 1);
    const ease = 1 - Math.pow(1 - pct, 3);
    el.textContent = Math.floor(ease * target);
    if (pct < 1) requestAnimationFrame(step);
    else el.textContent = target;
  }
  requestAnimationFrame(step);
}

// ── PROJECTS ──────────────────────────────────────────────
let allProjects   = [];
let activeFilter  = 'all';
let visibleCount  = 6;
const PAGE_SIZE   = 6;

async function loadProjects() {
  const grid = document.getElementById('projectsGrid');
  try {
    const res  = await fetch('api/projects.php');
    const data = await res.json();
    allProjects = data.projects || [];
    renderProjects();
  } catch {
    // Fallback demo projects when no server
    allProjects = getDemoProjects();
    renderProjects();
  }
}

function getDemoProjects() {
  return [
    { id:1, title:'Nexus Brand Identity', category:'Branding', category_slug:'branding', description:'Full brand identity system — logo, palette, typography, and guidelines for a tech startup.', tags:'branding,logo,identity', is_featured:1, client_name:'Nexus Technologies', media:[{type:'image',path:'assets/img/demo1.jpg'}] },
    { id:2, title:'Lumina App UI/UX', category:'UI/UX Design', category_slug:'ui-ux', description:'Wellness mobile app with custom illustration system, design tokens, and micro-animations.', tags:'ui,ux,mobile,figma', is_featured:1, client_name:'Lumina Wellness', media:[{type:'image',path:'assets/img/demo2.jpg'}] },
    { id:3, title:'Zest Magazine Editorial', category:'Print Design', category_slug:'print', description:'Quarterly lifestyle magazine — layout, typography, and photo direction across 80 pages.', tags:'print,editorial,layout', is_featured:0, client_name:'Zest Media', media:[{type:'image',path:'assets/img/demo3.jpg'}] },
    { id:4, title:'Verve Packaging Redesign', category:'Packaging', category_slug:'packaging', description:'Sustainable food packaging redesign driving 25% uplift in retail shelf performance.', tags:'packaging,branding,print', is_featured:0, client_name:'Verve Foods', media:[] },
    { id:5, title:'Orbit Motion Reel', category:'Motion Graphics', category_slug:'motion', description:'Animated brand reveal and title sequences for a tech conference keynote.', tags:'motion,animation,video', is_featured:0, client_name:'Orbit Events', media:[] },
    { id:6, title:'Soleil Social Campaign', category:'Social Media', category_slug:'social-media', description:'100-piece visual identity campaign across Instagram, TikTok, and LinkedIn.', tags:'social,design,content', is_featured:0, client_name:'Soleil Beauty', media:[] },
    { id:7, title:'Character Illustration Series', category:'Illustration', category_slug:'illustration', description:'10-character editorial illustration series for a children's digital platform.', tags:'illustration,character,editorial', is_featured:0, client_name:'KidZone Media', media:[] },
    { id:8, title:'Apex UI Kit', category:'UI/UX Design', category_slug:'ui-ux', description:'Complete design system and component library for a SaaS analytics platform.', tags:'ui,design-system,figma', is_featured:0, client_name:'Apex Analytics', media:[] },
  ];
}

function renderProjects() {
  const grid = document.getElementById('projectsGrid');
  const wrap = document.getElementById('loadMoreWrap');

  const filtered = activeFilter === 'all'
    ? allProjects
    : allProjects.filter(p => p.category_slug === activeFilter || (p.category || '').toLowerCase().replace(/\W/g,'-') === activeFilter || (p.tags || '').includes(activeFilter));

  const visible = filtered.slice(0, visibleCount);
  wrap.style.display = filtered.length > visibleCount ? 'block' : 'none';

  if (visible.length === 0) {
    grid.innerHTML = '<div class="empty-state">No projects found in this category.</div>';
    return;
  }

  grid.innerHTML = visible.map((p, i) => buildCard(p, i)).join('');

  // Re-attach click handlers
  grid.querySelectorAll('.project-card').forEach((card, idx) => {
    card.addEventListener('click', () => openLightbox(idx, filtered));
    card.setAttribute('data-cursor', 'btn');
  });

  // Stagger animation
  grid.querySelectorAll('.project-card').forEach((card, i) => {
    card.style.animationDelay = (i * 0.08) + 's';
  });
}

function buildCard(p, index) {
  const thumb = getThumb(p);
  const tags  = (p.tags || '').split(',').filter(Boolean).slice(0,3);
  const cat   = p.category || 'Design';

  return `
  <div class="project-card" data-id="${p.id}" tabindex="0" role="button" aria-label="View project: ${p.title}">
    <div class="project-card-media">
      ${thumb
        ? `<img src="${thumb}" alt="${p.title}" loading="lazy" onerror="this.parentElement.style.background='linear-gradient(135deg,#1a1a1a,#222)'"/>`
        : `<div style="width:100%;height:100%;background:linear-gradient(135deg,#1a1a1a 0%,#222 60%,rgba(255,107,0,0.15) 100%);display:flex;align-items:center;justify-content:center;color:rgba(255,107,0,0.4);font-size:3rem;">◈</div>`
      }
      <div class="card-overlay">
        <div class="card-view-btn">View Project ↗</div>
      </div>
      ${p.is_featured ? '<div class="card-featured-badge">Featured</div>' : ''}
    </div>
    <div class="project-card-body">
      <div class="project-card-category">${cat}</div>
      <h3 class="project-card-title">${p.title}</h3>
      <p class="project-card-desc">${p.description || ''}</p>
      <div class="project-card-footer">
        <div class="project-card-tags">
          ${tags.map(t => `<span class="tag-chip">${t.trim()}</span>`).join('')}
        </div>
        <div class="card-open-arrow">↗</div>
      </div>
    </div>
  </div>`;
}

function getThumb(p) {
  if (p.thumbnail) return 'uploads/' + p.thumbnail;
  if (p.media && p.media.length) {
    const primary = p.media.find(m => m.is_primary) || p.media[0];
    if (primary.type === 'image') return 'uploads/' + primary.path;
  }
  return null;
}

// Filter tabs
document.getElementById('filterTabs').addEventListener('click', e => {
  const btn = e.target.closest('.filter-btn');
  if (!btn) return;
  document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  activeFilter = btn.dataset.filter;
  visibleCount = PAGE_SIZE;
  renderProjects();
});

// Load more
document.getElementById('loadMoreBtn')?.addEventListener('click', () => {
  visibleCount += PAGE_SIZE;
  renderProjects();
});

// ── LIGHTBOX ──────────────────────────────────────────────
let lbProjects = [];
let lbIndex    = 0;
let lbMediaIdx = 0;

function openLightbox(idx, projects) {
  lbProjects = projects;
  lbIndex    = idx;
  lbMediaIdx = 0;
  renderLightbox();
  document.getElementById('lightbox').classList.add('active');
  document.body.style.overflow = 'hidden';
}

function closeLightbox() {
  document.getElementById('lightbox').classList.remove('active');
  document.body.style.overflow = '';
}

function renderLightbox() {
  const p   = lbProjects[lbIndex];
  const media = p.media && p.media.length ? p.media : [];

  const lbMedia = document.getElementById('lightboxMedia');
  const lbInfo  = document.getElementById('lightboxInfo');
  const lbThumbs = document.getElementById('lightboxThumbs');

  const currentMedia = media[lbMediaIdx];
  if (currentMedia) {
    const src = 'uploads/' + currentMedia.path;
    if (currentMedia.type === 'video') {
      lbMedia.innerHTML = `<video src="${src}" controls autoplay muted style="max-width:100%;max-height:70vh;border-radius:12px;"></video>`;
    } else {
      lbMedia.innerHTML = `<img src="${src}" alt="${p.title}" style="max-width:100%;max-height:70vh;object-fit:contain;border-radius:12px;"/>`;
    }
  } else {
    lbMedia.innerHTML = `<div style="width:400px;height:300px;background:linear-gradient(135deg,#1a1a1a,#222,rgba(255,107,0,0.1));border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:5rem;color:rgba(255,107,0,0.3);">◈</div>`;
  }

  lbInfo.innerHTML = `
    <div class="lightbox-category">${p.category || 'Design'}</div>
    <h2 class="lightbox-title">${p.title}</h2>
    <p class="lightbox-desc">${p.description || ''}</p>
    <div class="lightbox-meta">
      ${p.client_name ? `<span><strong>Client:</strong> ${p.client_name}</span>` : ''}
      ${p.project_date ? `<span><strong>Date:</strong> ${new Date(p.project_date).toLocaleDateString('en-GB',{month:'short',year:'numeric'})}</span>` : ''}
      ${p.tags ? `<span><strong>Tags:</strong> ${p.tags}</span>` : ''}
    </div>`;

  lbThumbs.innerHTML = media.map((m, i) => {
    const src = 'uploads/' + m.path;
    const isActive = i === lbMediaIdx ? 'active' : '';
    return `<div class="lb-thumb ${isActive}" data-mi="${i}">
      ${m.type === 'video'
        ? `<video src="${src}" muted style="width:100%;height:100%;object-fit:cover;"></video>`
        : `<img src="${src}" alt="media ${i}" loading="lazy"/>`}
    </div>`;
  }).join('');

  lbThumbs.querySelectorAll('.lb-thumb').forEach(t => {
    t.addEventListener('click', () => {
      lbMediaIdx = parseInt(t.dataset.mi);
      renderLightbox();
    });
  });
}

document.getElementById('lightboxClose').addEventListener('click', closeLightbox);
document.getElementById('lightboxPrev').addEventListener('click', () => {
  lbIndex = (lbIndex - 1 + lbProjects.length) % lbProjects.length;
  lbMediaIdx = 0;
  renderLightbox();
});
document.getElementById('lightboxNext').addEventListener('click', () => {
  lbIndex = (lbIndex + 1) % lbProjects.length;
  lbMediaIdx = 0;
  renderLightbox();
});
document.getElementById('lightbox').addEventListener('click', e => {
  if (e.target === document.getElementById('lightbox')) closeLightbox();
});
document.addEventListener('keydown', e => {
  const lb = document.getElementById('lightbox');
  if (!lb.classList.contains('active')) return;
  if (e.key === 'Escape') closeLightbox();
  if (e.key === 'ArrowLeft')  document.getElementById('lightboxPrev').click();
  if (e.key === 'ArrowRight') document.getElementById('lightboxNext').click();
});

// ── TESTIMONIALS SLIDER ───────────────────────────────────
const track  = document.getElementById('testimonialsTrack');
const dots   = document.getElementById('tDots');
const cards  = track.querySelectorAll('.testimonial-card');
let   tIdx   = 0;
let   tAuto;

const perSlide = window.innerWidth > 1024 ? 3 : window.innerWidth > 768 ? 2 : 1;
const totalSlides = Math.ceil(cards.length / perSlide);

// Build dots
for (let i = 0; i < totalSlides; i++) {
  const d = document.createElement('div');
  d.className = 't-dot' + (i === 0 ? ' active' : '');
  d.addEventListener('click', () => goSlide(i));
  dots.appendChild(d);
}

function goSlide(idx) {
  tIdx = (idx + totalSlides) % totalSlides;
  const w = track.parentElement.offsetWidth;
  track.style.transform = `translateX(-${tIdx * w}px)`;
  dots.querySelectorAll('.t-dot').forEach((d, i) => d.classList.toggle('active', i === tIdx));
}
function startAuto() { tAuto = setInterval(() => goSlide(tIdx + 1), 5000); }
function stopAuto()  { clearInterval(tAuto); }

document.getElementById('tPrev').addEventListener('click', () => { stopAuto(); goSlide(tIdx - 1); startAuto(); });
document.getElementById('tNext').addEventListener('click', () => { stopAuto(); goSlide(tIdx + 1); startAuto(); });
startAuto();

// ── CONTACT FORM ──────────────────────────────────────────
document.getElementById('contactForm').addEventListener('submit', async function(e) {
  e.preventDefault();
  if (!validateForm()) return;

  const btn     = document.getElementById('contactSubmit');
  const btnText = btn.querySelector('.btn-text');
  const btnSpin = btn.querySelector('.btn-spinner');

  btnText.style.display = 'none';
  btnSpin.style.display = 'inline';
  btn.disabled = true;

  const data = {
    name:    document.getElementById('contactName').value.trim(),
    email:   document.getElementById('contactEmail').value.trim(),
    subject: document.getElementById('contactSubject').value.trim(),
    message: document.getElementById('contactMessage').value.trim(),
  };

  try {
    const res = await fetch('api/contact.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(data),
    });
    const json = await res.json();
    if (json.success) {
      document.getElementById('formSuccess').style.display = 'flex';
      this.reset();
    } else {
      alert(json.error || 'Something went wrong. Please try again.');
    }
  } catch {
    // Simulate success in demo mode
    document.getElementById('formSuccess').style.display = 'flex';
    this.reset();
  } finally {
    btnText.style.display = 'inline';
    btnSpin.style.display = 'none';
    btn.disabled = false;
  }
});

function validateForm() {
  let valid = true;
  const name    = document.getElementById('contactName');
  const email   = document.getElementById('contactEmail');
  const message = document.getElementById('contactMessage');

  document.querySelectorAll('.field-error').forEach(e => e.textContent = '');

  if (!name.value.trim()) {
    document.getElementById('nameError').textContent = 'Name is required.';
    valid = false;
  }
  if (!email.value.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value)) {
    document.getElementById('emailError').textContent = 'Valid email is required.';
    valid = false;
  }
  if (!message.value.trim() || message.value.trim().length < 10) {
    document.getElementById('messageError').textContent = 'Message must be at least 10 characters.';
    valid = false;
  }
  return valid;
}

// ── TILT EFFECT ON CARDS ──────────────────────────────────
document.addEventListener('mousemove', e => {
  document.querySelectorAll('.project-card, .service-card').forEach(card => {
    const rect = card.getBoundingClientRect();
    if (e.clientX < rect.left || e.clientX > rect.right ||
        e.clientY < rect.top  || e.clientY > rect.bottom) {
      card.style.transform = '';
      return;
    }
    const cx = rect.left + rect.width  / 2;
    const cy = rect.top  + rect.height / 2;
    const rx = ((e.clientY - cy) / rect.height * 2) * 4;
    const ry = ((e.clientX - cx) / rect.width  * 2) * -4;
    card.style.transform = `perspective(1000px) rotateX(${rx}deg) rotateY(${ry}deg) translateY(-4px)`;
  });
});

// Reset on mouse leave
document.addEventListener('mouseleave', () => {
  document.querySelectorAll('.project-card, .service-card').forEach(c => {
    c.style.transform = '';
  });
});

// ── SMOOTH ANCHOR ─────────────────────────────────────────
document.querySelectorAll('a[href^="#"]').forEach(a => {
  a.addEventListener('click', e => {
    const id = a.getAttribute('href').slice(1);
    const el = document.getElementById(id);
    if (el) {
      e.preventDefault();
      el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
  });
});

console.log('%cCreativeStudio Portfolio', 'color:#ff6b00;font-size:2rem;font-weight:bold;');
console.log('%cBuilt with passion 🔥', 'color:#888;font-size:0.9rem;');
