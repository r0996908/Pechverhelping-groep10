document.querySelectorAll('.delete-vehicle').forEach((button) => {
    button.addEventListener('click', async () => {
        const row = button.closest('[data-vehicle-id]');
        const vehicleId = row?.dataset.vehicleId;
        const message = document.getElementById('vehicle-message');

        if (!vehicleId || !window.confirm('Weet je zeker dat je dit voertuig wilt verwijderen?')) {
            return;
        }

        button.disabled = true;

        const body = new URLSearchParams({
            id: vehicleId,
            csrf_token: window.vehicleDeleteConfig.csrfToken,
        });

        try {
            const response = await fetch('ajax/delete_vehicle.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body,
            });
            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Het voertuig kon niet worden verwijderd.');
            }

            row.remove();
            message.textContent = result.message;

            if (document.querySelectorAll('[data-vehicle-id]').length === 0) {
                window.location.reload();
            }
        } catch (error) {
            message.textContent = error.message;
            button.disabled = false;
        }
    });
});
