(() => {
  const group = document.querySelector('[data-recovery-otp]');
  if (!group) return;
  const input = group.querySelector('input');
  const form = input.form;
  const submit = form.querySelector('button[type="submit"]');
  const error = document.querySelector('#otp-error');
  const reduce = matchMedia('(prefers-reduced-motion: reduce)');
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
      const response = await fetch(form.action || location.href, {
        method: 'POST',
        body,
        credentials: 'same-origin'
      });
      const page = new DOMParser().parseFromString(await response.text(), 'text/html');
      if (response.redirected) {
        if (response.ok && page.querySelector('input[name="action"][value="set-password"]')) {
          group.classList.add('is-verified');
          const stamp = document.createElement('span');
          stamp.textContent = 'CODE VERIFIED ✓';
          submit.replaceChildren(stamp);
          submit.classList.add('otp-verified', 'recovery-success-stamp');
          error.textContent = '';
          setTimeout(() => location.assign(response.url), reduce.matches ? 850 : 1200);
        } else {
          location.assign(response.url);
        }
        return;
      }
      error.textContent = page.querySelector('#otp-error')?.textContent.trim()
        || 'Unable to verify the code. Please try again.';
      group.classList.add('is-error', 'is-clearing');
      setTimeout(() => {
        input.value = '';
        group.classList.remove('is-clearing', 'is-error');
        update();
        unlock();
      }, reduce.matches ? 1100 : 1600);
    } catch {
      error.textContent = 'Unable to connect. Please try again.';
      input.value = '';
      update();
      unlock();
    }
  });
})();
