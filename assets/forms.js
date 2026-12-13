/* Optimize Master - sends the audit/contact forms to /send.php */
document.querySelectorAll('form[data-om-form]').forEach(function (f) {
  f.addEventListener('submit', function (e) {
    e.preventDefault();
    var st = f.querySelector('.om-status'), btn = f.querySelector('button[type=submit]'), fd = new FormData(f);
    fd.append('form', f.getAttribute('data-om-form'));
    fd.append('page', location.pathname);
    var pills = [].slice.call(f.querySelectorAll('button[data-pill]'));
    var on = pills.filter(function (b) { return getComputedStyle(b).backgroundColor === 'rgb(29, 78, 216)'; })[0];
    if (on) fd.append('need', on.getAttribute('data-pill'));
    if (btn) btn.disabled = true;
    if (st) { st.style.color = '#1D4ED8'; st.textContent = 'Sending...'; }
    fetch('/send.php', { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) throw new Error(d.error || 'Something went wrong. Please email us directly.');
        var m = document.createElement('p');
        m.style.cssText = 'background:#DCFCE7;color:#14532D;border-radius:14px;padding:16px;font-weight:700;margin:0';
        m.textContent = f.getAttribute('data-om-form') === 'audit'
          ? "Thanks! We'll send your free audit within 24 hours."
          : 'Thanks! We got your message and will reply within a few hours.';
        f.replaceChildren(m);
      })
      .catch(function (err) {
        if (st) { st.style.color = '#B91C1C'; st.textContent = err.message || 'Network error. Please try again.'; }
        if (btn) btn.disabled = false;
      });
  });
});
