// Admin-dashboard: wijst een pechverhelper toe aan een open oproep zonder de pagina te herladen.
const CONNECTION_ERROR = 'Geen verbinding. Probeer het opnieuw.';

const message = document.querySelector('#assign-message');
const openCalls = document.querySelector('#open-calls');
const openCallsTitle = document.querySelector('#open-calls-title');
const openCallsEmpty = document.querySelector('#open-calls-empty');

function showMessage(text, type) {
    message.textContent = text;
    message.className = `alert alert--${type}`;
}

function removeCall(row) {
    row.remove();

    const isEmpty = openCalls.querySelector('tbody tr') === null;
    openCalls.hidden = isEmpty;
    openCallsEmpty.hidden = !isEmpty;
    // De knop waarop geklikt werd is weg: zet de focus terug bij de lijst.
    openCallsTitle.focus();
}

async function assignTechnician(form) {
    const button = form.querySelector('button');
    const body = new URLSearchParams(new FormData(form));
    button.disabled = true;

    try {
        const response = await fetch(form.action, { method: 'POST', body });
        const result = await response.json();
        showMessage(result.message, result.success ? 'success' : 'error');

        // 409: een andere admin of een pechverhelper was sneller, dus de oproep is niet meer open.
        if (result.success || response.status === 409) {
            removeCall(form.closest('tr'));
        }
    } catch (error) {
        console.error(error);
        showMessage(CONNECTION_ERROR, 'error');
    }

    button.disabled = false;
}

openCalls?.addEventListener('submit', (event) => {
    event.preventDefault();
    assignTechnician(event.target);
});
