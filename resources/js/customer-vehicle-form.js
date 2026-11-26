document.addEventListener('DOMContentLoaded', function () {
    const modeSelect = document.getElementById('vehicle_mode');
    const existingFields = document.getElementById('existing-vehicle-fields');
    const newFields = document.getElementById('new-vehicle-fields');

    // Jei puslapyje nėra automobilio formos, nieko nedarome.
    if (!modeSelect || !existingFields || !newFields) {
        return;
    }

    const vehicleSelect = document.getElementById('vehicle_id');
    const makeInput = document.getElementById('make');
    const modelInput = document.getElementById('model');
    const newInputs = newFields.querySelectorAll('input, select');

    function updateVehicleFields() {
        const isNew = modeSelect.value === 'new';

        existingFields.classList.toggle('hidden', isNew);
        newFields.classList.toggle('hidden', !isNew);

        if (vehicleSelect) {
            vehicleSelect.disabled = isNew;
            vehicleSelect.required = !isNew;
        }

        newInputs.forEach(function (input) {
            input.disabled = !isNew;
        });

        if (makeInput) {
            makeInput.required = isNew;
        }

        if (modelInput) {
            modelInput.required = isNew;
        }
    }

    modeSelect.addEventListener('change', updateVehicleFields);

    updateVehicleFields();
});
