// Winstpagina: toont een ander jaar zonder de pagina te herladen.
const LOAD_ERROR = 'De cijfers konden niet worden geladen. Probeer het opnieuw.';

const yearFilter = document.querySelector('#year-filter');
const report = document.querySelector('#profit-report');
const message = document.querySelector('#profit-message');

let latestRequest = 0;

function showSelectedYear(selectedLink) {
    yearFilter.querySelectorAll('a').forEach((link) => link.removeAttribute('aria-current'));
    selectedLink.setAttribute('aria-current', 'true');
}

function showError(text) {
    message.textContent = text;
    message.className = text === '' ? '' : 'alert alert--error';
}

async function loadYear(link) {
    latestRequest += 1;
    const request = latestRequest;

    try {
        const response = await fetch(`profit-report.php?year=${link.dataset.year}`);
        if (response.status === 401 || response.status === 403) {
            window.location.reload();
            return;
        }
        if (!response.ok) {
            throw new Error(`Profit request failed with status ${response.status}`);
        }

        const html = await response.text();
        // Er is intussen op een ander jaar geklikt: dit antwoord is verouderd.
        if (request !== latestRequest) {
            return;
        }

        // De server maakt deze HTML met htmlspecialchars, net als bij het laden van de pagina.
        report.innerHTML = html;
        showSelectedYear(link);
        showError('');
        // Zo toont vernieuwen hetzelfde jaar.
        window.history.replaceState(null, '', link.href);
    } catch (error) {
        console.error(error);
        if (request === latestRequest) {
            showError(LOAD_ERROR);
        }
    }
}

yearFilter?.addEventListener('click', (event) => {
    const link = event.target.closest('a');
    // Met Ctrl of Cmd opent de link gewoon in een nieuw tabblad.
    if (link && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
        event.preventDefault();
        loadYear(link);
    }
});
