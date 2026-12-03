'use strict';

// Every database action still works as a normal PHP form submission.
document.querySelectorAll('[data-dismiss-alert]').forEach((button) => {
  button.addEventListener('click', () => button.closest('.alert')?.remove());
});

document.querySelectorAll('[data-toggle-password]').forEach((button) => {
  button.addEventListener('click', () => {
    const field = document.getElementById(button.dataset.togglePassword);
    if (!field) return;
    const reveal = field.type === 'password';
    field.type = reveal ? 'text' : 'password';
    button.textContent = reveal ? 'Hide' : 'Show';
    button.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
    button.setAttribute('aria-pressed', String(reveal));
  });
});

document.querySelectorAll('[data-today]').forEach((label) => {
  label.textContent = new Intl.DateTimeFormat('en-IE', {
    weekday: 'short', day: 'numeric', month: 'short'
  }).format(new Date());
});

// Keyboard-accessible mobile navigation, including Escape and focus return.
(() => {
  const toggle = document.querySelector('[data-toggle-nav]');
  const sidebar = document.querySelector('#sidebar');
  const workspace = document.querySelector('.app-workspace');
  if (!toggle || !sidebar) return;
  const closeNav = () => {
    const wasOpen = document.body.classList.contains('nav-open');
    document.body.classList.remove('nav-open');
    toggle.setAttribute('aria-expanded', 'false');
    if (workspace) workspace.inert = false;
    if (wasOpen) toggle.focus();
  };
  toggle.addEventListener('click', () => {
    if (document.body.classList.contains('nav-open')) return closeNav();
    document.body.classList.add('nav-open');
    toggle.setAttribute('aria-expanded', 'true');
    if (workspace) workspace.inert = true;
    sidebar.querySelector('[data-close-nav]')?.focus();
  });
  document.querySelectorAll('[data-close-nav]').forEach((button) => button.addEventListener('click', closeNav));
  document.addEventListener('keydown', (event) => {
    if (!document.body.classList.contains('nav-open')) return;
    if (event.key === 'Escape') closeNav();
    if (event.key !== 'Tab') return;
    const nodes = [...sidebar.querySelectorAll('a,button')].filter((node) => node.offsetParent !== null);
    const first = nodes[0], last = nodes[nodes.length - 1];
    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
    if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
  });
  window.matchMedia('(min-width: 761px)').addEventListener('change', (event) => { if (event.matches) closeNav(); });
})();

document.querySelectorAll('.search-form .filter-row select, .search-form .filter-row input[type="checkbox"]').forEach((field) => {
  field.addEventListener('change', () => field.form.requestSubmit());
});

// Confirm cancellation without losing keyboard focus or making accidental changes.
(() => {
  const dialog = document.querySelector('#cancel-dialog');
  let pendingForm = null;
  document.querySelectorAll('[data-confirm-cancel]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (form.dataset.confirmed === 'true') return;
      const title = form.dataset.confirmCancel;
      if (!dialog || typeof dialog.showModal !== 'function') {
        if (!window.confirm(`Cancel your reservation for “${title}”?`)) event.preventDefault();
        return;
      }
      event.preventDefault();
      pendingForm = form;
      dialog.querySelector('#cancel-description').textContent = `Cancel your reservation for “${title}” and make it available to another reader?`;
      dialog.showModal();
      dialog.querySelector('[data-cancel-close]').focus();
    });
  });
  dialog?.querySelector('[data-cancel-close]')?.addEventListener('click', () => dialog.close());
  dialog?.querySelector('[data-cancel-confirm]')?.addEventListener('click', () => {
    if (!pendingForm) return;
    const form = pendingForm;
    form.dataset.confirmed = 'true';
    dialog.close();
    form.requestSubmit();
  });
  dialog?.addEventListener('close', () => {
    pendingForm?.querySelector('button')?.focus();
    pendingForm = null;
  });
})();

// Reduce duplicate submissions. Normal navigation replaces the busy button.
document.addEventListener('submit', (event) => {
  const form = event.target;
  if (event.defaultPrevented || form.method.toLowerCase() !== 'post') return;
  const button = event.submitter || form.querySelector('button[type="submit"]');
  if (!button) return;
  window.setTimeout(() => { button.disabled = true; button.setAttribute('aria-busy', 'true'); }, 0);
});
window.addEventListener('pageshow', () => {
  document.querySelectorAll('[aria-busy="true"]').forEach((button) => {
    button.disabled = false;
    button.removeAttribute('aria-busy');
  });
});

// The deadline, rather than interval ticks, keeps the timer accurate in background tabs.
(() => {
  const timer = document.querySelector('[data-focus-timer]');
  if (!timer) return;
  const key = 'student-library-focus-v1';
  const display = timer.querySelector('[data-timer-display]');
  const status = timer.querySelector('[data-timer-status]');
  const toggle = timer.querySelector('[data-timer-toggle]');
  let state = { duration: 25, remaining: 1500, endAt: null };
  try {
    const stored = JSON.parse(localStorage.getItem(key));
    if (stored && [25, 45].includes(stored.duration) && Number.isFinite(stored.remaining) && stored.remaining >= 0 && (stored.endAt === null || Number.isFinite(stored.endAt))) {
      state = { duration: stored.duration, remaining: Math.min(stored.remaining, stored.duration * 60), endAt: stored.endAt };
    }
  } catch (_) { /* A timer also works when storage is disabled. */ }
  const save = () => { try { localStorage.setItem(key, JSON.stringify(state)); } catch (_) {} };
  const paint = () => {
    if (state.endAt !== null) {
      state.remaining = Math.max(0, Math.ceil((state.endAt - Date.now()) / 1000));
      if (!state.remaining) { state.endAt = null; save(); }
    }
    const mins = String(Math.floor(state.remaining / 60)).padStart(2, '0');
    const secs = String(state.remaining % 60).padStart(2, '0');
    display.textContent = `${mins}:${secs}`;
    const message = state.endAt ? 'A little space for your next chapter.' : state.remaining === 0 ? 'Nicely done. Take a little break.' : state.remaining < state.duration * 60 ? 'Paused. Pick up when you are ready.' : 'A little progress feels good.';
    if (status.textContent !== message) status.textContent = message;
    toggle.textContent = state.endAt ? 'Pause focus' : state.remaining === 0 ? 'Start again' : state.remaining < state.duration * 60 ? 'Resume focus' : 'Start focus';
    timer.querySelectorAll('[data-duration]').forEach((button) => {
      const selected = Number(button.dataset.duration) === state.duration;
      button.classList.toggle('is-active', selected);
      button.setAttribute('aria-pressed', String(selected));
    });
  };
  toggle.addEventListener('click', () => {
    if (state.endAt) { state.remaining = Math.max(0, Math.ceil((state.endAt - Date.now()) / 1000)); state.endAt = null; }
    else { if (!state.remaining) state.remaining = state.duration * 60; state.endAt = Date.now() + state.remaining * 1000; }
    save(); paint();
  });
  timer.querySelector('[data-timer-reset]').addEventListener('click', () => { state.remaining = state.duration * 60; state.endAt = null; save(); paint(); });
  timer.querySelectorAll('[data-duration]').forEach((button) => {
    button.addEventListener('click', () => { state.duration = Number(button.dataset.duration); state.remaining = state.duration * 60; state.endAt = null; save(); paint(); });
  });
  window.addEventListener('storage', (event) => {
    if (event.key !== key || !event.newValue) return;
    try { const next = JSON.parse(event.newValue); if ([25,45].includes(next.duration) && Number.isFinite(next.remaining) && (next.endAt === null || Number.isFinite(next.endAt))) { state = next; paint(); } } catch (_) {}
  });
  document.addEventListener('visibilitychange', paint);
  paint();
  window.setInterval(paint, 1000);
})();
