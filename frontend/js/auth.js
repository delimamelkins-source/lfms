/**
 * Login & Registration Page Controller
 * Calls POST /api/auth/login and POST /api/users/register
 */

document.addEventListener('DOMContentLoaded', async () => {
  const existingToken = AuthStore.getToken();
  const existingUser = AuthStore.getUser();

  // If already logged in, verify token via GET /api/users/me and redirect
  if (existingToken && existingUser) {
    try {
      const me = await apiRequest('/users/me');
      window.location.href = me.role === 'admin' ? 'admin.html' : 'items.html';
      return;
    } catch {
      AuthStore.clear();
    }
  }

  const tabLogin = document.getElementById('tabLogin');
  const tabRegister = document.getElementById('tabRegister');
  const loginForm = document.getElementById('loginForm');
  const registerForm = document.getElementById('registerForm');
  const alertBox = document.getElementById('authAlert');

  const params = new URLSearchParams(window.location.search);
  if (params.get('expired') === '1') {
    showAlert('Your session expired. Please sign in again.', 'error');
  }

  function showAlert(msg, type = 'error') {
    alertBox.textContent = msg;
    alertBox.className = `alert ${type === 'success' ? 'alert-success' : 'alert-error'}`;
    alertBox.style.display = 'block';
  }

  function hideAlert() {
    alertBox.style.display = 'none';
  }

  tabLogin.addEventListener('click', () => {
    hideAlert();
    tabLogin.classList.add('active');
    tabRegister.classList.remove('active');
    loginForm.style.display = 'block';
    registerForm.style.display = 'none';
  });

  tabRegister.addEventListener('click', () => {
    hideAlert();
    tabRegister.classList.add('active');
    tabLogin.classList.remove('active');
    registerForm.style.display = 'block';
    loginForm.style.display = 'none';
  });

  document.getElementById('fillStudentBtn').addEventListener('click', () => {
    document.getElementById('loginEmail').value = 'meljane@dorsu.edu.ph';
    document.getElementById('loginPassword').value = 'student123';
    hideAlert();
  });

  document.getElementById('fillAdminBtn').addEventListener('click', () => {
    document.getElementById('loginEmail').value = 'admin@dorsu.edu.ph';
    document.getElementById('loginPassword').value = 'admin123';
    hideAlert();
  });

  // Handle Login -> POST /api/auth/login
  loginForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideAlert();
    const btn = document.getElementById('loginSubmitBtn');
    btn.disabled = true;
    btn.textContent = 'Signing in...';

    try {
      const data = await apiRequest('/auth/login', {
        method: 'POST',
        auth: false,
        body: {
          email: document.getElementById('loginEmail').value.trim(),
          password: document.getElementById('loginPassword').value
        }
      });

      AuthStore.setSession(data.token, data.user);
      window.location.href = data.user.role === 'admin' ? 'admin.html' : 'items.html';
    } catch (err) {
      showAlert(formatApiError(err), 'error');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Sign In';
    }
  });

  // Handle Registration -> POST /api/users/register
  registerForm.addEventListener('submit', async (e) => {
    e.preventDefault();
    hideAlert();
    const btn = document.getElementById('regSubmitBtn');
    btn.disabled = true;
    btn.textContent = 'Creating account...';

    const email = document.getElementById('regEmail').value.trim();

    try {
      await apiRequest('/users/register', {
        method: 'POST',
        auth: false,
        body: {
          full_name: document.getElementById('regFullName').value.trim(),
          school_id: document.getElementById('regSchoolId').value.trim(),
          email,
          password: document.getElementById('regPassword').value
        }
      });

      registerForm.reset();
      tabLogin.click();
      document.getElementById('loginEmail').value = email;
      showAlert('Account created successfully! Please sign in with your password.', 'success');
    } catch (err) {
      showAlert(formatApiError(err), 'error');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Create Student Account';
    }
  });
});
