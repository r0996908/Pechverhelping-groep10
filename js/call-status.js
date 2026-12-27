// Volgpagina van de klant: haalt de status op en past de pagina aan zonder te herladen.
const REFRESH_INTERVAL = 5000;
const REFRESH_TEXT = 'Deze pagina ververst vanzelf.';
const REFRESH_ERROR = 'De status kon niet worden vernieuwd. We proberen het opnieuw.';

const callStatus = document.querySelector('#call-status');
const refreshInfo = document.querySelector('#refresh-info');
const statusBadge = document.querySelector('#status-badge');
const cancelSection = document.querySelector('#cancel-call');
const statusMessage = document.querySelector('#status-message');

let shownStatus = '';
let timer = null;
let isRefreshing = false;

function showStep(step) {
    const item = callStatus.querySelector(`[data-status="${step.status}"]`);
    const time = item.querySelector('time');

    item.classList.toggle('is-done', step.state === 'done');
    if (step.state === 'current') {
        item.setAttribute('aria-current', 'step');
    } else {
        item.removeAttribute('aria-current');
    }

    time.textContent = step.time ?? '';
    if (step.dateTime !== null) {
        time.dateTime = step.dateTime;
    }
}

function showDetail(field, call) {
    const value = call[field.dataset.detail];

    field.textContent = value ?? '';
    field.parentElement.hidden = value === null;
}

function stopRefreshing() {
    clearInterval(timer);
    document.removeEventListener('visibilitychange', refreshWhenVisible);
    refreshInfo.hidden = true;
}

function showCall(call) {
    if (call.status === shownStatus) {
        return;
    }
    shownStatus = call.status;

    // Een geannuleerde oproep heeft een ander verloop: laat de server de pagina opnieuw maken.
    if (call.status === 'cancelled') {
        window.location.reload();
        return;
    }

    statusBadge.textContent = call.statusLabel;
    statusBadge.className = `badge badge--${call.status}`;
    if (statusMessage.textContent !== call.message) {
        statusMessage.textContent = call.message;
    }
    call.timeline.forEach(showStep);
    callStatus.querySelectorAll('[data-detail]').forEach((field) => showDetail(field, call));
    if (cancelSection) {
        cancelSection.hidden = !call.canBeCancelled;
    }
}

async function refreshStatus() {
    // Nooit twee aanvragen tegelijk: een traag antwoord kan zo geen nieuwer antwoord overschrijven.
    if (isRefreshing) {
        return;
    }
    isRefreshing = true;

    try {
        const response = await fetch(`call-status.php?id=${callStatus.dataset.callId}`);

        // Uitgelogd of geen toegang meer: na herladen toont de server de juiste pagina.
        if ([401, 403, 404].includes(response.status)) {
            stopRefreshing();
            window.location.reload();
            return;
        }

        if (!response.ok) {
            throw new Error(`Call status request failed with status ${response.status}`);
        }

        const call = await response.json();
        refreshInfo.textContent = REFRESH_TEXT;
        showCall(call);

        if (call.isClosed) {
            stopRefreshing();
        }
    } catch (error) {
        console.error(error);
        refreshInfo.textContent = REFRESH_ERROR;
    } finally {
        isRefreshing = false;
    }
}

// In een verborgen tabblad vragen we niets op: dat spaart de server.
function refreshWhenVisible() {
    if (!document.hidden) {
        refreshStatus();
    }
}

timer = setInterval(refreshWhenVisible, REFRESH_INTERVAL);
document.addEventListener('visibilitychange', refreshWhenVisible);
refreshStatus();
