const tabs = document.querySelectorAll('.auth-tab');
const modeInput = document.getElementById('accountMode');
const message = document.getElementById('loginMessage');
const forgotLink = document.getElementById('forgotLink');
let loginMode = 'user';

tabs.forEach(tab => {
  tab.addEventListener('click', () => {
    tabs.forEach(item => {
      item.classList.remove('active');
      item.setAttribute('aria-selected', 'false');
    });
    tab.classList.add('active');
    tab.setAttribute('aria-selected', 'true');
    loginMode = tab.dataset.mode;
    modeInput.value = loginMode;
    message.textContent = loginMode === 'admin'
      ? 'Mode admin dipilih. Masukkan akun admin.'
      : 'Mode pengguna dipilih.';
  });
});

forgotLink.addEventListener('click', event => {
  event.preventDefault();
  alert('Fitur lupa kata sandi belum tersedia.');
});
