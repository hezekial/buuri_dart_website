const loginPanel = document.querySelector('#login-panel');
const captainPanel = document.querySelector('#captain-panel');
const backendStatus = document.querySelector('#backend-status');
let captainSession = null;

class DashboardRequestError extends Error {
  constructor(message, status) {
    super(message);
    this.status = status;
  }
}

async function dashboardRequest(url, options) {
  let response;
  try {
    response = await fetch(url, { credentials: 'same-origin', ...options });
  } catch {
    throw new DashboardRequestError('The dashboard API is unreachable. Deploy the PHP files to the configured Truehost cPanel account to enable captain accounts and uploads.');
  }

  let payload;
  try {
    payload = await response.json();
  } catch {
    throw new DashboardRequestError('The dashboard server returned an invalid response. Confirm PHP is enabled and the API files are deployed.', response.status);
  }

  if (!response.ok) {
    throw new DashboardRequestError(payload.error || 'The dashboard request failed.', response.status);
  }

  return payload;
}

function showMessage(element, message, kind) {
  if (!element) return;
  element.textContent = message;
  element.dataset.kind = kind || '';
}

function showLogin(message) {
  loginPanel.hidden = false;
  captainPanel.hidden = true;
  if (message) backendStatus.textContent = message;
}

async function loadSubmissions() {
  const body = document.querySelector('#submission-list');
  const items = await dashboardRequest('api/submissions.php');

  if (!items.length) {
    body.replaceChildren();
    const row = document.createElement('tr');
    const cell = document.createElement('td');
    cell.colSpan = 4;
    cell.textContent = 'No submissions yet.';
    row.append(cell);
    body.append(row);
    return;
  }

  body.replaceChildren(...items.map((item) => {
    const row = document.createElement('tr');
    const nameCell = document.createElement('td');
    const dateCell = document.createElement('td');
    const fileCell = document.createElement('td');
    const statusCell = document.createElement('td');
    const download = document.createElement('a');

    nameCell.textContent = item.tournament_name;
    dateCell.textContent = item.tournament_date;
    download.href = `api/download.php?id=${encodeURIComponent(item.id)}`;
    download.textContent = item.original_filename;
    download.setAttribute('download', '');
    fileCell.append(download);
    const statuses = {
      received: 'Received',
      under_review: 'Under review',
      accepted: 'Accepted',
      rejected: 'Changes requested'
    };
    statusCell.textContent = statuses[item.status] || 'Unknown';
    row.append(nameCell, dateCell, fileCell, statusCell);
    return row;
  }));
}

function showCaptain(data) {
  captainSession = data;
  loginPanel.hidden = true;
  captainPanel.hidden = false;
  backendStatus.textContent = 'Signed in. Submitted result files are private and visible to the association.';
  document.querySelector('#captain-name').textContent = data.full_name;
  document.querySelector('#captain-club').textContent = data.club_name;
  loadSubmissions().catch((error) => {
    showMessage(document.querySelector('#result-message'), error.message, 'error');
  });
}

const loginForm = document.querySelector('#login-form');
loginForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  const submitButton = loginForm.querySelector('button[type="submit"]');
  submitButton.disabled = true;
  showMessage(document.querySelector('#login-message'), '', '');

  try {
    const payload = {
      username: loginForm.elements.username.value.trim(),
      password: loginForm.elements.password.value
    };
    const data = await dashboardRequest('api/login.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    loginForm.reset();
    showCaptain(data);
  } catch (error) {
    showMessage(document.querySelector('#login-message'), error.message, 'error');
  } finally {
    submitButton.disabled = false;
  }
});

document.querySelector('#logout-button').addEventListener('click', async () => {
  const button = document.querySelector('#logout-button');
  button.disabled = true;
  try {
    await dashboardRequest('api/logout.php', {
      method: 'POST',
      headers: { 'X-CSRF-Token': captainSession.csrf_token }
    });
    captainSession = null;
    showLogin('You have signed out.');
  } catch (error) {
    showMessage(document.querySelector('#result-message'), error.message, 'error');
  } finally {
    button.disabled = false;
  }
});

const resultForm = document.querySelector('#result-form');
resultForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  const submitButton = resultForm.querySelector('button[type="submit"]');
  const file = resultForm.elements.result_file.files[0];
  if (!file) return;

  if (file.size > 10 * 1024 * 1024) {
    showMessage(document.querySelector('#result-message'), 'Choose a file no larger than 10 MB.', 'error');
    return;
  }

  submitButton.disabled = true;
  showMessage(document.querySelector('#result-message'), '', '');
  const formData = new FormData(resultForm);

  try {
    await dashboardRequest('api/submit-result.php', {
      method: 'POST',
      headers: { 'X-CSRF-Token': captainSession.csrf_token },
      body: formData
    });
    resultForm.reset();
    showMessage(document.querySelector('#result-message'), 'Results received. The association can now review your submission.', 'success');
    await loadSubmissions();
  } catch (error) {
    showMessage(document.querySelector('#result-message'), error.message, 'error');
  } finally {
    submitButton.disabled = false;
  }
});

if (window.location.protocol === 'file:') {
  backendStatus.textContent = 'Captain sign-in and uploads are unavailable when this page is opened from disk. Deploy the site and PHP API to the configured HTTPS host.';
  loginForm.querySelector('button[type="submit"]').disabled = true;
} else {
  dashboardRequest('api/session.php')
    .then(showCaptain)
    .catch((error) => {
      if (error.status === 401) {
        backendStatus.textContent = 'Sign in with the captain account assigned to your club.';
        return;
      }
      backendStatus.textContent = error.message;
    });
}
