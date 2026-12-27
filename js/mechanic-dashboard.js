// Dashboard van de dépanneur: haalt de oproepen op en laat er één aanvaarden zonder de pagina te herladen.
const REFRESH_INTERVAL = 5000;
const LOAD_ERROR = 'De oproepen konden niet worden vernieuwd. We proberen het opnieuw.';
const CONNECTION_ERROR = 'Geen verbinding. Probeer het opnieuw.';

const dashboard = document.querySelector('#mechanic-dashboard');
const message = document.querySelector('#dashboard-message');
const myCallsList = document.querySelector('#my-calls');
const openCallsTitle = document.querySelector('#open-calls-title');
const openCallsTable = document.querySelector('#open-calls-table');
const openCallsBody = document.querySelector('#open-calls');
const openCallsEmpty = document.querySelector('#open-calls-empty');

let shownData = '';
let latestRequest = 0;
let isAccepting = false;

function showMessage(text, type) {
    message.textContent = text;
    message.className = text === '' ? '' : `alert alert--${type}`;
}

// textContent toont gegevens van klanten altijd als tekst en nooit als HTML.
function createFromTemplate(templateId, call) {
    const element = document.querySelector(templateId).content.cloneNode(true).firstElementChild;

    element.querySelectorAll('[data-field]').forEach((field) => {
        field.textContent = call[field.dataset.field];
    });
    element.querySelector('[data-field="phone"]').href = `tel:${call.phone.replace(/[^\d+]/g, '')}`;

    return element;
}

function createOpenCall(call) {
    const row = createFromTemplate('#open-call-template', call);
    const button = row.querySelector('button');
    button.dataset.callId = call.id;
    button.setAttribute('aria-label', `Aanvaarden: ${call.dossierNumber}`);
    button.disabled = isAccepting;

    return row;
}

function createMyCall(call) {
    const panel = createFromTemplate('#my-call-template', call);
    panel.querySelector('.badge').classList.add(`badge--${call.status}`);
    panel.querySelectorAll('[data-call-link]').forEach((link) => {
        link.href = `call.php?id=${call.id}`;
    });
    panel.querySelector('[name="call_id"]').value = call.id;
    // Na aanvaarden is de volgende stap één klik; daarna gaat het verder op de pagina van de oproep.
    panel.querySelector('form').hidden = call.status !== 'accepted';
    panel.querySelector('.btn[data-call-link]').hidden = call.status === 'accepted';

    return panel;
}

function showCalls({ openCalls, myCalls }) {
    // Zonder wijziging blijft de lijst staan, zodat een knop niet verdwijnt terwijl je erop klikt.
    const newData = JSON.stringify({ openCalls, myCalls });
    if (newData === shownData) {
        return;
    }
    shownData = newData;

    const focusedCallId = openCallsBody.contains(document.activeElement)
        ? document.activeElement.dataset.callId
        : undefined;

    myCallsList.replaceChildren(...myCalls.map(createMyCall));
    myCallsList.hidden = myCalls.length === 0;

    openCallsBody.replaceChildren(...openCalls.map(createOpenCall));
    openCallsTable.hidden = openCalls.length === 0;
    openCallsEmpty.hidden = openCalls.length > 0;
    openCallsEmpty.textContent = 'Er zijn nu geen open oproepen in jouw regio.';

    if (focusedCallId !== undefined) {
        const button = openCallsBody.querySelector(`[data-call-id="${focusedCallId}"]`);
        (button ?? openCallsTitle).focus();
    }
}

async function refreshCalls() {
    latestRequest += 1;
    const request = latestRequest;

    try {
        const response = await fetch('open-calls.php');
        // Een nieuwere aanvraag is al vertrokken: dit antwoord is verouderd.
        if (request !== latestRequest) {
            return;
        }

        if (response.status === 401 || response.status === 403) {
            window.location.reload();
            return;
        }

        if (!response.ok) {
            throw new Error(`Open calls request failed with status ${response.status}`);
        }

        const calls = await response.json();
        if (request !== latestRequest) {
            return;
        }

        showCalls(calls);
        if (message.textContent === LOAD_ERROR) {
            showMessage('', '');
        }
    } catch (error) {
        console.error(error);
        if (request === latestRequest) {
            showMessage(LOAD_ERROR, 'error');
        }
    }
}

function setAccepting(value) {
    isAccepting = value;
    openCallsBody.querySelectorAll('button').forEach((button) => {
        button.disabled = value;
    });
}

async function acceptCall(callId) {
    setAccepting(true);

    try {
        const response = await fetch('accept-call.php', {
            method: 'POST',
            body: new URLSearchParams({ call_id: callId, csrf_token: dashboard.dataset.csrfToken }),
        });
        const result = await response.json();
        showMessage(response.ok ? result.message : result.error, response.ok ? 'success' : 'error');
    } catch (error) {
        console.error(error);
        showMessage(CONNECTION_ERROR, 'error');
    }

    await refreshCalls();
    setAccepting(false);

    // De knop waarop geklikt werd is weg: zet de focus terug bij de lijst.
    if (document.activeElement === document.body) {
        openCallsTitle.focus();
    }
}

openCallsBody.addEventListener('click', (event) => {
    const button = event.target.closest('button');
    if (button) {
        acceptCall(button.dataset.callId);
    }
});

refreshCalls();
setInterval(() => {
    // Niet vernieuwen in een verborgen tabblad of terwijl er een oproep aanvaard wordt.
    if (!document.hidden && !isAccepting) {
        refreshCalls();
    }
}, REFRESH_INTERVAL);
document.addEventListener('visibilitychange', () => {
    if (!document.hidden && !isAccepting) {
        refreshCalls();
    }
});
