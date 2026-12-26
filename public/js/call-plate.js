(function () {
    'use strict';

    const plateInput = document.querySelector('#license_plate');
    const statusElement = document.querySelector('#plate_status');
    const continueButton = document.querySelector('#continue_call');

    if (!plateInput || !statusElement || !continueButton) {
        return;
    }

    let requestNumber = 0;
    let timeoutId = null;

    function setStatus(message) {
        statusElement.textContent = message;
    }

    function checkPlate() {
        const plate = plateInput.value.trim();
        continueButton.disabled = true;

        if (plate.length < 2) {
            setStatus('');
            return;
        }

        const currentRequest = ++requestNumber;

        fetch('../ajax/check_plate.php?plate=' + encodeURIComponent(plate), {
            headers: {
                'Accept': 'application/json'
            }
        })
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('Controle mislukt');
                }
                return response.json();
            })
            .then(function (result) {
                if (currentRequest !== requestNumber) {
                    return;
                }

                if (!result.found) {
                    setStatus('Dit voertuig hoort niet bij jouw account.');
                    return;
                }

                if (result.hasActiveMembership) {
                    setStatus('Actief lidmaatschap. Je kunt doorgaan.');
                    continueButton.disabled = false;
                    return;
                }

                const link = document.createElement('a');
                link.href = 'become-member.php?plate=' + encodeURIComponent(plate) +
                    '&return_to=customer/new-call.php';
                link.textContent = 'Lid worden';
                setStatus('Geen actief lidmaatschap. ');
                statusElement.appendChild(link);
            })
            .catch(function () {
                if (currentRequest === requestNumber) {
                    setStatus('De nummerplaat kon niet worden gecontroleerd.');
                }
            });
    }

    plateInput.addEventListener('input', function () {
        window.clearTimeout(timeoutId);
        timeoutId = window.setTimeout(checkPlate, 300);
    });

    if (plateInput.value.trim().length >= 2) {
        window.setTimeout(checkPlate, 100);
    }
})();
