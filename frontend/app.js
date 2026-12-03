const apiUrl = new URL(
  document.currentScript.dataset.apiUrl || '../backend/api.php',
  document.currentScript.src
).toString();

const loginScreen = document.getElementById('loginScreen');
const appShell = document.getElementById('appShell');
const loginForm = document.getElementById('loginForm');
const loginEmail = document.getElementById('loginEmail');
const loginPassword = document.getElementById('loginPassword');
const loginError = document.getElementById('loginError');
const passwordToggle = document.getElementById('passwordToggle');
const rememberLogin = document.getElementById('rememberLogin');
const logoutButton = document.getElementById('logoutButton');
const bookingPanel = document.getElementById('bookingPanel');
const bookingForm = document.getElementById('bookingForm');
const bookingMessage = document.getElementById('bookingMessage');
const bookingRoom = bookingForm.elements.room_id;
const bookingSubmit = bookingForm.querySelector('[type="submit"]');
const paymentPanel = document.getElementById('paymentPanel');
const paymentForm = document.getElementById('paymentForm');
const paymentBooking = paymentForm.elements.booking_id;
const paymentAmount = paymentForm.elements.amount;
const paymentBalance = document.getElementById('paymentBalance');
const paymentMessage = document.getElementById('paymentMessage');
const paymentSubmit = paymentForm.querySelector('[type="submit"]');
const dashboardSection = document.getElementById('dashboardSection');
const recordsSection = document.getElementById('recordsSection');
const recordsTitle = document.getElementById('recordsTitle');
const recordsDescription = document.getElementById('recordsDescription');
const recordsNewBooking = document.getElementById('recordsNewBooking');
const recordsNewPayment = document.getElementById('recordsNewPayment');
const recordsHead = document.getElementById('recordsHead');
const recordsBody = document.getElementById('recordsBody');
let currentSection = 'dashboard';
const today = new Date();
today.setMinutes(today.getMinutes() - today.getTimezoneOffset());
const todayString = today.toISOString().slice(0, 10);
bookingForm.elements.check_in.min = todayString;
bookingForm.elements.check_out.min = todayString;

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
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || `Overview request failed (${response.status})`);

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
      `<tr><td colspan="7" class="empty">${escapeHtml(error.message || 'Unable to load hotel data')}</td></tr>`;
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

const sectionViews = {
  rooms: {
    title: 'Rooms',
    description: 'Room inventory, capacity, rates and current status.',
    action: 'rooms',
    columns: [
      { title: 'Room', value: (row) => escapeHtml(row.room_number) },
      { title: 'Type', value: (row) => escapeHtml(row.room_type) },
      { title: 'Floor', value: (row) => escapeHtml(row.floor) },
      { title: 'Capacity', value: (row) => escapeHtml(row.capacity) },
      { title: 'Rate / night', value: (row) => `USD ${Number(row.price_per_night).toFixed(2)}` },
      { title: 'Status', value: (row) => `<span class="pill ${escapeHtml(row.status)}">${escapeHtml(formatStatus(row.status))}</span>` }
    ]
  },
  guests: {
    title: 'Guests',
    description: 'Guest directory and contact details.',
    action: 'guests',
    columns: [
      { title: 'Guest', value: (row) => `<b>${escapeHtml(row.full_name)}</b>` },
      { title: 'Phone', value: (row) => escapeHtml(row.phone) },
      { title: 'Email', value: (row) => escapeHtml(row.email || '—') },
      { title: 'Nationality', value: (row) => escapeHtml(row.nationality || '—') },
      { title: 'Registered', value: (row) => escapeHtml(row.created_at) }
    ]
  },
  bookings: {
    title: 'Bookings',
    description: 'Reservations, guest stays and booking status.',
    action: 'bookings',
    columns: [
      { title: 'Booking', value: (row) => `#${escapeHtml(row.id)}` },
      { title: 'Guest', value: (row) => escapeHtml(row.guest) },
      { title: 'Room', value: (row) => escapeHtml(row.room) },
      { title: 'Check-in', value: (row) => escapeHtml(row.check_in) },
      { title: 'Check-out', value: (row) => escapeHtml(row.check_out) },
      { title: 'Guests', value: (row) => escapeHtml(row.number_of_guests) },
      { title: 'Amount', value: (row) => `USD ${Number(row.amount).toFixed(2)}` },
      { title: 'Status', value: (row) => `<span class="pill ${escapeHtml(row.status)}">${escapeHtml(formatStatus(row.status))}</span>` }
    ]
  },
  payments: {
    title: 'Payments',
    description: 'Payment history recorded against bookings.',
    action: 'payments',
    columns: [
      { title: 'Receipt', value: (row) => `#${escapeHtml(row.id)}` },
      { title: 'Booking', value: (row) => `#${escapeHtml(row.booking_id)}` },
      { title: 'Guest', value: (row) => escapeHtml(row.guest) },
      { title: 'Room', value: (row) => escapeHtml(row.room) },
      { title: 'Amount', value: (row) => `USD ${Number(row.amount).toFixed(2)}` },
      { title: 'Method', value: (row) => escapeHtml(row.method) },
      { title: 'Date', value: (row) => escapeHtml(row.created_at) }
    ]
  }
};

async function showSection(section) {
  currentSection = section;
  document.querySelectorAll('.nav-item').forEach((item) => {
    item.classList.toggle('active', item.dataset.section === section);
  });
  bookingPanel.hidden = true;
  paymentPanel.hidden = true;

  if (section === 'dashboard') {
    dashboardSection.hidden = false;
    recordsSection.hidden = true;
    document.getElementById('pageTitle').textContent = 'Hotel Command Center';
    loadOverview();
    return;
  }

  const view = sectionViews[section];
  if (!view) return;
  dashboardSection.hidden = true;
  recordsSection.hidden = false;
  recordsTitle.textContent = view.title;
  recordsDescription.textContent = view.description;
  recordsNewBooking.hidden = section !== 'bookings';
  recordsNewPayment.hidden = section !== 'payments';
  document.getElementById('pageTitle').textContent = view.title;
  await loadSectionRecords(view);
}

async function loadSectionRecords(view) {
  recordsHead.innerHTML = `<tr>${view.columns.map((column) => `<th>${escapeHtml(column.title)}</th>`).join('')}</tr>`;
  recordsBody.innerHTML = `<tr><td colspan="${view.columns.length}" class="empty">Loading ${escapeHtml(view.title.toLowerCase())}...</td></tr>`;

  try {
    const response = await fetch(`${apiUrl}?action=${encodeURIComponent(view.action)}`);
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || `Unable to load ${view.title.toLowerCase()}`);
    if (!Array.isArray(data)) throw new Error(`Invalid ${view.title.toLowerCase()} response`);
    recordsBody.innerHTML = data.length
      ? data.map((row) => `<tr>${view.columns.map((column) => `<td>${column.value(row)}</td>`).join('')}</tr>`).join('')
      : `<tr><td colspan="${view.columns.length}" class="empty">No ${escapeHtml(view.title.toLowerCase())} found</td></tr>`;
  } catch (error) {
    recordsBody.innerHTML = `<tr><td colspan="${view.columns.length}" class="empty">${escapeHtml(error.message)}</td></tr>`;
  }
}

document.querySelectorAll('.nav-item').forEach((item) => {
  item.addEventListener('click', () => showSection(item.dataset.section));
});

document.querySelectorAll('[data-open-booking]').forEach((button) => {
  button.addEventListener('click', () => {
    bookingPanel.hidden = false;
    bookingPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
    loadBookingOptions();
  });
});

document.querySelectorAll('[data-open-payment]').forEach((button) => {
  button.addEventListener('click', () => {
    paymentPanel.hidden = false;
    paymentPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
    loadPaymentOptions();
  });
});

document.querySelector('[data-close-booking]').addEventListener('click', () => {
  bookingPanel.hidden = true;
  bookingMessage.textContent = '';
});

document.querySelector('[data-close-payment]').addEventListener('click', () => {
  paymentPanel.hidden = true;
  paymentMessage.textContent = '';
  paymentBalance.textContent = '';
});

bookingForm.elements.check_in.addEventListener('change', () => {
  const checkIn = bookingForm.elements.check_in.value;
  const checkOut = bookingForm.elements.check_out;
  checkOut.min = checkIn;
  if (checkOut.value && checkOut.value <= checkIn) checkOut.value = '';
});

async function loadBookingOptions() {
  bookingRoom.innerHTML = '<option value="">Loading rooms...</option>';
  try {
    const response = await fetch(`${apiUrl}?action=booking_options`);
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || 'Unable to load rooms');
    bookingRoom.innerHTML = data.rooms.length
      ? '<option value="">Select a room</option>' + data.rooms.map((room) =>
        `<option value="${escapeHtml(room.id)}" data-capacity="${escapeHtml(room.capacity)}">${escapeHtml(room.room_number)} · ${escapeHtml(room.room_type)} · USD ${Number(room.price_per_night).toFixed(2)} / night</option>`
      ).join('')
      : '<option value="">No rooms available</option>';
  } catch (error) {
    bookingRoom.innerHTML = '<option value="">Rooms could not be loaded</option>';
    bookingMessage.textContent = error.message;
  }
}

async function loadPaymentOptions() {
  paymentBooking.innerHTML = '<option value="">Loading bookings...</option>';
  paymentBalance.textContent = '';
  try {
    const response = await fetch(`${apiUrl}?action=payment_options`);
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || 'Unable to load payment bookings');
    paymentBooking.innerHTML = data.length
      ? '<option value="">Select a booking</option>' + data.map((booking) =>
        `<option value="${escapeHtml(booking.id)}" data-balance="${escapeHtml(booking.balance)}">#${escapeHtml(booking.id)} · ${escapeHtml(booking.guest)} · Room ${escapeHtml(booking.room)} · Balance USD ${Number(booking.balance).toFixed(2)}</option>`
      ).join('')
      : '<option value="">No outstanding balances</option>';
  } catch (error) {
    paymentBooking.innerHTML = '<option value="">Bookings could not be loaded</option>';
    paymentMessage.textContent = error.message;
  }
}

paymentBooking.addEventListener('change', () => {
  const selected = paymentBooking.selectedOptions[0];
  if (!selected || !selected.dataset.balance) {
    paymentAmount.removeAttribute('max');
    paymentBalance.textContent = '';
    return;
  }
  const balance = Number(selected.dataset.balance);
  paymentAmount.max = balance.toFixed(2);
  paymentBalance.textContent = `Remaining balance: USD ${balance.toFixed(2)}`;
});

bookingRoom.addEventListener('change', () => {
  const selected = bookingRoom.selectedOptions[0];
  if (selected && selected.dataset.capacity) {
    bookingForm.elements.number_of_guests.max = selected.dataset.capacity;
  }
});

paymentForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  paymentMessage.textContent = 'Saving payment...';
  paymentSubmit.disabled = true;
  const payload = Object.fromEntries(new FormData(paymentForm).entries());
  payload.booking_id = Number(payload.booking_id);
  payload.amount = Number(payload.amount);

  try {
    const response = await fetch(`${apiUrl}?action=create_payment`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || 'Payment could not be saved');
    paymentMessage.textContent = `Payment #${data.paymentId} saved. Balance: USD ${Number(data.remainingBalance).toFixed(2)}`;
    paymentForm.reset();
    paymentBalance.textContent = '';
    await loadOverview();
    if (currentSection === 'payments') await loadSectionRecords(sectionViews.payments);
    await loadPaymentOptions();
  } catch (error) {
    paymentMessage.textContent = error.message;
  } finally {
    paymentSubmit.disabled = false;
  }
});

bookingForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  bookingMessage.textContent = 'Saving reservation...';
  bookingSubmit.disabled = true;
  const payload = Object.fromEntries(new FormData(bookingForm).entries());
  payload.room_id = Number(payload.room_id);
  payload.number_of_guests = Number(payload.number_of_guests);

  try {
    const response = await fetch(`${apiUrl}?action=create_booking`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const data = await response.json();
    if (!response.ok) throw new Error(data.error || 'Booking could not be saved');
    bookingMessage.textContent = `Booking #${data.bookingId} saved successfully.`;
    bookingForm.reset();
    await loadOverview();
    if (currentSection === 'bookings') await loadSectionRecords(sectionViews.bookings);
    await loadBookingOptions();
  } catch (error) {
    bookingMessage.textContent = error.message;
  } finally {
    bookingSubmit.disabled = false;
  }
});

