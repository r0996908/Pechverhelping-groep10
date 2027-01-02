const form = document.getElementById('new-call-form');
const errorBox = document.getElementById('call-error');
const successBox = document.getElementById('call-success');
const submitButton = document.getElementById('submit-call');
const locationButton = document.getElementById('use-location');
const locationStatus = document.getElementById('location-status');
const extraCallWarning = document.getElementById('extra-call-warning');
const extraCallWarningText = document.getElementById('extra-call-warning-text');
const warningAcknowledged = document.getElementById('warning_acknowledged');

document.getElementById('vehicle_id').addEventListener('change', () => {
    warningAcknowledged.checked = false;
    extraCallWarning.hidden = true;
    submitButton.textContent = 'Oproep versturen';
});

function clearFieldErrors() {
    form.querySelectorAll('[aria-invalid="true"]').forEach((field) => field.removeAttribute('aria-invalid'));
    form.querySelectorAll('.form__error').forEach((error) => {
        error.hidden = true;
        error.textContent = '';
    });
}

locationButton.addEventListener('click', () => {
    if (!navigator.geolocation) {
        locationStatus.textContent = 'Je locatie kan niet worden gebruikt. Vul het adres zelf in.';
        return;
    }

    locationStatus.textContent = 'Je locatie wordt opgezocht...';
    navigator.geolocation.getCurrentPosition(
        ({ coords }) => {
            document.getElementById('location_lat').value = String(coords.latitude);
            document.getElementById('location_lng').value = String(coords.longitude);
            locationStatus.textContent = 'Je GPS-coördinaten zijn ingevuld.';
        },
        () => {
            document.getElementById('location_lat').value = '';
            document.getElementById('location_lng').value = '';
            locationStatus.textContent = 'Locatie geweigerd. Vul het adres en de postcode zelf in.';
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
    );
});

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    clearFieldErrors();
    errorBox.hidden = true;
    successBox.hidden = true;
    submitButton.disabled = true;

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: new URLSearchParams(new FormData(form)),
        });
        const result = await response.json();

        if (!response.ok || !result.success) {
            if (result.code === 'confirmation_required') {
                extraCallWarningText.textContent =
                    `Dit is je ${result.call_number}e oproep, die kost €80. Bevestig hieronder om door te gaan.`;
                extraCallWarning.hidden = false;
                warningAcknowledged.checked = false;
                submitButton.textContent = 'Bevestigen en oproep versturen';
                errorBox.hidden = true;
                return;
            }

            errorBox.textContent = result.message || 'De oproep kon niet worden verstuurd.';
            errorBox.hidden = false;

            if (result.errors) {
                Object.entries(result.errors).forEach(([fieldName, message]) => {
                    const field = document.querySelector(`[name="${fieldName}"]`);
                    const error = document.getElementById(`${fieldName}-error`);
                    if (field) field.setAttribute('aria-invalid', 'true');
                    if (error) {
                        error.textContent = message;
                        error.hidden = false;
                    }
                });
            }
            return;
        }

        const followLink = document.createElement('a');
        followLink.href = `../../customer/call.php?id=${result.call_id}`;
        followLink.textContent = 'Volg je oproep';
        successBox.replaceChildren(`Je oproep is verstuurd. Dossiernummer: ${result.dossier_number}. `, followLink);
        successBox.hidden = false;
        form.reset();
        extraCallWarning.hidden = true;
        submitButton.textContent = 'Oproep versturen';
    } catch (error) {
        errorBox.textContent = 'Er is een netwerkfout opgetreden. Probeer het opnieuw.';
        errorBox.hidden = false;
    } finally {
        submitButton.disabled = false;
    }
});
