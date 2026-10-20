document.addEventListener('DOMContentLoaded', function () {
  const toggle = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('sidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
    document.addEventListener('click', (event) => {
      if (window.innerWidth <= 850 && sidebar.classList.contains('open') &&
          !sidebar.contains(event.target) && !toggle.contains(event.target)) sidebar.classList.remove('open');
    });
  }
  const show = document.getElementById('togglePassword');
  const password = document.getElementById('password');
  if (show && password) show.addEventListener('click', () => {
    const hidden = password.type === 'password';
    password.type = hidden ? 'text' : 'password';
    show.textContent = hidden ? 'Sembunyikan' : 'Lihat';
  });
  const newPassword = document.getElementById('newPassword');
  const strength = document.getElementById('passwordStrength');
  if (newPassword && strength) newPassword.addEventListener('input', () => {
    const value = newPassword.value;
    if (!value) { strength.textContent = 'Minimal 8 karakter.'; strength.style.color = '#9297a0'; return; }
    let score = 0;
    if (value.length >= 8) score++;
    if (/[A-Z]/.test(value) && /[a-z]/.test(value)) score++;
    if (/\d/.test(value)) score++;
    if (/[^A-Za-z0-9]/.test(value)) score++;
    const labels = ['Kata sandi lemah', 'Kata sandi cukup', 'Kata sandi cukup kuat', 'Kata sandi kuat'];
    strength.textContent = labels[Math.max(0, score - 1)];
    strength.style.color = score <= 1 ? '#c64d4d' : score === 2 ? '#c77917' : '#21865b';
  });
  const form = document.getElementById('passwordForm');
  if (form) form.addEventListener('submit', function (event) {
    const fields = form.querySelectorAll('input[name="new_password"], input[name="confirm_password"]');
    if (fields[0].value !== fields[1].value) {
      event.preventDefault(); fields[1].setCustomValidity('Konfirmasi kata sandi tidak sama.'); fields[1].reportValidity();
    } else fields[1].setCustomValidity('');
  });
});
