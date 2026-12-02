const apiUrl = '/backend/api.php';

const loginScreen = document.getElementById('loginScreen');
const appShell = document.getElementById('appShell');
const loginForm = document.getElementById('loginForm');
const loginEmail = document.getElementById('loginEmail');
const loginPassword = document.getElementById('loginPassword');
const loginError = document.getElementById('loginError');
const passwordToggle = document.getElementById('passwordToggle');
const rememberLogin = document.getElementById('rememberLogin');
const logoutButton = document.getElementById('logoutButton');

function isLoggedIn() {
  return sessionStorage.getItem('bakkaLoggedIn') === 'true' ||
    localStorage.getItem('bakkaLoggedIn') === 'true';
}

function showApp() {
  loginScreen.hidden = true;
  appShell.hidden = false;
  document.body.classList.add('app-active');
  loadOverview();
}

function clearLogin() {
  sessionStorage.removeItem('bakkaLoggedIn');
  localStorage.removeItem('bakkaLoggedIn');
  loginScreen.hidden = false;
  appShell.hidden = true;
  document.body.classList.remove('app-active');
}

if (new URLSearchParams(window.location.search).has('logout')) {
  clearLogin();
} else if (isLoggedIn()) {
  showApp();
}

logoutButton.addEventListener('click', () => {
  clearLogin();
  history.replaceState(null, '', window.location.pathname);
  loginEmail.focus();
});

passwordToggle.addEventListener('click', () => {
  const showPassword = loginPassword.type === 'password';
  loginPassword.type = showPassword ? 'text' : 'password';
  passwordToggle.textContent = showPassword ? 'Hide' : 'Show';
  passwordToggle.setAttribute('aria-pressed', String(showPassword));
});

loginForm.addEventListener('submit', (event) => {
  event.preventDefault();
  loginError.textContent = '';

  const email = loginEmail.value.trim().toLowerCase();
  if (email === 'admin@grandhotel.test' && loginPassword.value === 'password') {
    sessionStorage.setItem('bakkaLoggedIn', 'true');
    if (rememberLogin.checked) {
      localStorage.setItem('bakkaLoggedIn', 'true');
    } else {
      localStorage.removeItem('bakkaLoggedIn');
    }
    showApp();
    return;
  }

  loginError.textContent = 'Invalid email or password.';
});

async function loadOverview() {
  try {
    const response = await fetch(`${apiUrl}?action=overview`);
    if (!response.ok) throw new Error('Overview request failed');
    const data = await response.json();

    document.getElementById('totalRooms').textContent = data.totalRooms;
    document.getElementById('availableRooms').textContent = data.availableRooms;
    document.getElementById('occupiedRooms').textContent = data.occupiedRooms;
    document.getElementById('revenue').textContent = `USD ${Number(data.revenue).toFixed(2)}`;
    document.getElementById('ringOccupied').textContent = data.occupiedRooms;
    document.getElementById('ringAvailable').textContent = data.availableRooms;

    const body = document.getElementById('bookingsBody');
    if (!data.recentBookings.length) {
      body.innerHTML = '<tr><td colspan="7" class="empty">No records found</td></tr>';
      return;
    }

    body.innerHTML = data.recentBookings.map((booking) => `
      <tr>
        <td><b>#${booking.id}</b></td>
        <td><b>${escapeHtml(booking.guest)}</b></td>
        <td>${escapeHtml(booking.room)}</td>
        <td>${escapeHtml(booking.check_in)}</td>
        <td>${escapeHtml(booking.check_out)}</td>
        <td>USD ${Number(booking.amount).toFixed(2)}</td>
        <td><span class="pill ${escapeHtml(booking.status)}">${escapeHtml(formatStatus(booking.status))}</span></td>
      </tr>
    `).join('');
  } catch (error) {
    document.getElementById('bookingsBody').innerHTML =
      '<tr><td colspan="7" class="empty">Unable to load hotel data</td></tr>';
  }
}

function escapeHtml(value) {
  const element = document.createElement('span');
  element.textContent = String(value);
  return element.innerHTML;
}

function formatStatus(value) {
  return String(value).replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
}

document.querySelectorAll('.nav-item').forEach((item) => {
  item.addEventListener('click', () => {
    document.querySelectorAll('.nav-item').forEach((navItem) => navItem.classList.remove('active'));
    item.classList.add('active');
    const title = item.textContent.trim();
    document.getElementById('pageTitle').textContent =
      title === 'Dashboard' ? 'Hotel Command Center' : title;
  });
});

