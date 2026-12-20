(() => {
  const group = document.querySelector('[data-recovery-otp]');
  if (!group) return;
  const input = group.querySelector('input');
  const form = input.form;
  const submit = form.querySelector('button[type="submit"]');
  const error = document.querySelector('#otp-error');
  const reduce = matchMedia('(prefers-reduced-motion: reduce)');
  const expiry = document.querySelector('[data-otp-timer]');
  const resend = document.querySelector('[data-resend-seconds]');
  if (expiry && resend) {
    const now = Date.now();
    const expiresAt = now + Number(expiry.dataset.seconds) * 1000;
    const resendAt = now + Number(resend.dataset.resendSeconds) * 1000;
    function updateTimers() {
      const remaining = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
      const cooldown = Math.max(0, Math.ceil((resendAt - Date.now()) / 1000));
      expiry.textContent = String(Math.floor(remaining / 60)) + ':' + String(remaining % 60).padStart(2, '0');
      resend.disabled = cooldown > 0;
      resend.textContent = cooldown ? 'Resend code in ' + cooldown + 's' : 'Send code again';
    }
    updateTimers();
    setInterval(updateTimers, 1000);
  }
  const cells = Array.from({length: 6}, (_, index) => {
    const cell = document.createElement('span');
    cell.setAttribute('aria-hidden', 'true');
    cell.style.setProperty('--i', index);
    cell.append(document.createElement('b'));
    group.append(cell);
    return cell;
  });
  group.classList.add('is-enhanced');
  function update() {
    input.value = input.value.replace(/[^0-9]/g, '').slice(0, 6);
    cells.forEach((cell, index) => {
      const digit = input.value[index] || '';
      cell.firstElementChild.textContent = digit;
      cell.classList.toggle('has-digit', Boolean(digit));
      cell.classList.toggle('active', index === Math.min(input.value.length, 5));
    });
  }
  input.addEventListener('input', () => {
    group.classList.remove('is-error');
    error.textContent = '';
    update();
  });
  update();

  function unlock() {
    input.readOnly = false;
    submit.disabled = false;
    input.focus();
  }

  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (submit.disabled) return;
    group.classList.remove('is-error');
    error.textContent = '';
    const body = new FormData(form);
    input.readOnly = true;
    submit.disabled = true;
    try {
      const response = await fetch(form.getAttribute('action') || location.href, {
        method: 'POST',
        body: new URLSearchParams(body),
        headers: { Accept: 'application/json' },
        credentials: 'same-origin'
      });
      if (response.redirected) {
        location.assign(response.url);
        return;
      }
      const result = await response.json();
      if (response.ok && result.verified && result.next) {
        group.classList.add('is-verified');
        const stamp = document.createElement('span');
        stamp.textContent = 'CODE VERIFIED ✓';
        submit.replaceChildren(stamp);
        submit.classList.add('otp-verified', 'recovery-success-stamp');
        submit.setAttribute('aria-label', 'Code verified');
        setTimeout(() => location.assign(result.next), reduce.matches ? 850 : 1200);
        return;
      }
      error.textContent = result.error || 'Unable to verify the code. Please try again.';
      group.classList.add('is-error', 'is-clearing');
      setTimeout(() => {
        input.value = '';
        group.classList.remove('is-clearing', 'is-error');
        update();
        unlock();
      }, 1850);
    } catch {
      error.textContent = 'Unable to connect. Please try again.';
      input.value = '';
      update();
      unlock();
    }
  });
})();
