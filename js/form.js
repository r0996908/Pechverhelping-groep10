// Toont fouten meteen bij het veld, in het Nederlands. De server controleert daarna alles opnieuw.
function getMessage(field) {
    const { validity } = field;

    if (validity.valueMissing) {
        return field.tagName === 'SELECT' ? 'Maak een keuze uit de lijst.' : 'Vul dit veld in.';
    }
    if (validity.typeMismatch) {
        return 'Vul een geldig e-mailadres in, zoals naam@voorbeeld.be.';
    }
    if (validity.tooShort) {
        return `Gebruik minimaal ${field.minLength} tekens.`;
    }

    return validity.valid ? '' : 'Dit veld is niet goed ingevuld.';
}

function showFieldError(field, message) {
    const error = document.getElementById(`${field.id}-error`);

    error.textContent = message;
    error.hidden = message === '';
    if (message === '') {
        field.removeAttribute('aria-invalid');
    } else {
        field.setAttribute('aria-invalid', 'true');
    }
}

document.querySelectorAll('.form').forEach((form) => {
    const fields = [...form.querySelectorAll('[aria-describedby$="-error"]')];
    // Zonder dit toont de browser zijn eigen melding, in de taal van de browser
    form.noValidate = true;

    form.addEventListener('submit', (event) => {
        fields.forEach((field) => showFieldError(field, getMessage(field)));
        const firstInvalid = fields.find((field) => !field.validity.valid);

        if (firstInvalid) {
            event.preventDefault();
            firstInvalid.focus();
        }
    });

    fields.forEach((field) => {
        field.addEventListener('input', () => showFieldError(field, ''));
    });
});

// Na een fout van de server: ga naar het eerste veld dat fout is
document.querySelector('.form [aria-invalid="true"]')?.focus();
