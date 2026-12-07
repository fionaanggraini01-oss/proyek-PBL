/* Tumbuloka - logika halaman login */
(function () {
  'use strict';
  Store.init();

  // Sudah login -> langsung ke aplikasi
  if (Store.getSession()) { location.replace('app.html'); return; }

  var $ = function (s) { return document.querySelector(s); };
  var form = $('#loginForm');
  var alertBox = $('#loginAlert');
  var emailEl = $('#email');
  var passEl = $('#password');

  function showAlert(msg) {
    alertBox.textContent = msg;
    alertBox.classList.remove('d-none');
  }
  function hideAlert() { alertBox.classList.add('d-none'); }

  function renderDemo() {
    var d = { email: 'user@tumbuloka.com', pass: 'user123' };
    $('#demoText').innerHTML =
      '<code>' + d.email + '</code> / <code>' + d.pass + '</code> ' +
      '<button type="button" id="fillDemo">Isi otomatis</button>';
    $('#fillDemo').addEventListener('click', function () {
      emailEl.value = d.email;
      passEl.value = d.pass;
      form.classList.remove('was-validated');
      hideAlert();
    });
  }


  // Tampilkan / sembunyikan kata sandi
  $('#pwToggle').addEventListener('click', function () {
    var show = passEl.type === 'password';
    passEl.type = show ? 'text' : 'password';
    this.innerHTML = show ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
    this.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
  });

  // Submit login
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    hideAlert();
    form.classList.add('was-validated');
    if (!form.checkValidity()) return;

    var res = Store.login(emailEl.value, passEl.value);
    if (!res.ok) { showAlert(res.error); return; }

    var btn = $('#loginBtn');
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Masuk...';
    setTimeout(function () { location.href = 'app.html'; }, 350);
  });

  // Google OAuth memerlukan konfigurasi penyedia OAuth di server.
  $('#googleBtn').addEventListener('click', function () {
    showAlert('Login Google belum dikonfigurasi. Gunakan email dan kata sandi.');
  });

  renderDemo();
})();
