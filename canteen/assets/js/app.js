// Dark mode, saved in the browser so it stays after refresh.
(function () {
  var toggle = document.getElementById('themeToggle');
  if (!toggle) {
    return;
  }

  function applyTheme(theme) {
    if (theme === 'dark') {
      document.documentElement.setAttribute('data-theme', 'dark');
      toggle.textContent = 'Light mode';
    } else {
      document.documentElement.removeAttribute('data-theme');
      toggle.textContent = 'Dark mode';
    }
  }

  applyTheme(localStorage.getItem('canteen_theme') === 'dark' ? 'dark' : 'light');

  toggle.addEventListener('click', function () {
    var next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    localStorage.setItem('canteen_theme', next);
    applyTheme(next);
  });
})();

function showFormError(form, message) {
  var box = form.querySelector('.js-error');
  if (!box) {
    return;
  }
  box.hidden = false;
  box.textContent = message;
}

function isLoginId(value) {
  return /^[A-Za-z0-9_-]{2,30}$/.test(value);
}

function checkNameAndId(form) {
  var name = form.name.value.trim();
  var loginId = form.login_id.value.trim();
  if (name.length < 2) {
    showFormError(form, 'Name must be at least 2 characters.');
    return false;
  }
  if (!isLoginId(loginId)) {
    showFormError(form, 'ID must be 2 to 30 letters, numbers, - or _.');
    return false;
  }
  return true;
}

var loginForm = document.getElementById('loginForm');
if (loginForm) {
  loginForm.addEventListener('submit', function (event) {
    if (!checkNameAndId(loginForm)) {
      event.preventDefault();
    }
  });
}

var registerForm = document.getElementById('registerForm');
if (registerForm) {
  registerForm.addEventListener('submit', function (event) {
    if (!checkNameAndId(registerForm)) {
      event.preventDefault();
    }
  });
}
