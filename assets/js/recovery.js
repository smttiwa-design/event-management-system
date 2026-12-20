(() => {
  const group = document.querySelector('[data-recovery-otp]');
  if (!group) return;
  const input = group.querySelector('input');
  const cells = Array.from({length: 6}, (_, index) => {
    const cell = document.createElement('span');
    cell.setAttribute('aria-hidden', 'true');
    cell.style.setProperty('--i', index);
    group.append(cell);
    return cell;
  });
  group.classList.add('is-enhanced');
  function update() {
    input.value = input.value.replace(/[^0-9]/g, '').slice(0, 6);
    cells.forEach((cell, index) => {
      const digit = input.value[index] || (group.classList.contains('is-error') ? '•' : '');
      if (cell.textContent !== digit) cell.textContent = digit;
      cell.classList.toggle('active', index === Math.min(input.value.length, 5));
    });
  }
  input.addEventListener('focus', () => {
    if (group.classList.contains('is-error')) {
      group.classList.remove('is-error');
      update();
    }
  });
  input.addEventListener('input', () => {
    group.classList.remove('is-error');
    update();
  });
  update();
})();
