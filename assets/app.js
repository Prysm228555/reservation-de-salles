import './stimulus_bootstrap.js';
/*
 * Welcome to your app's main JavaScript file!
 *
 * This file will be included onto the page via the importmap() Twig function,
 * which should already be in your base.html.twig.
 */
import './styles/app.css';

console.log('This log comes from assets/app.js - welcome to AssetMapper! 🎉');

const reservationForm = document.querySelector('[data-reservation-availability-url]');

if (reservationForm instanceof HTMLFormElement) {
    const dateField = reservationForm.querySelector('[name$="[date_reservation]"]');
    const slotField = reservationForm.querySelector('[name$="[creneau]"]');
    const roomField = reservationForm.querySelector('[name$="[salle_id]"]');
    const employeeField = reservationForm.querySelector('[name$="[salarie_id]"]');
    const statusField = reservationForm.querySelector('[name$="[statut]"]');
    const submitButton = reservationForm.querySelector('button[type="submit"]');
    const message = reservationForm.querySelector('[data-reservation-availability-message]');
    let activeRequest;
    let latestRequest = 0;
    let checkedValues = '';
    let isAvailable = false;

    const getValues = () => ({
        date: dateField?.value ?? '',
        slot: slotField?.value ?? '',
        room: roomField?.value ?? '',
        employee: employeeField?.value ?? '',
        status: statusField?.value ?? '',
    });

    const getValuesKey = (values) => JSON.stringify(values);

    const checkAvailability = async () => {
        const values = getValues();
        const valuesKey = getValuesKey(values);
        const requestId = ++latestRequest;
        activeRequest?.abort();

        if (!values.date || !values.slot || !values.room || (employeeField && !values.employee)) {
            checkedValues = '';
            isAvailable = false;
            if (submitButton instanceof HTMLButtonElement) {
                submitButton.disabled = false;
            }
            if (message) {
                message.textContent = '';
                message.classList.remove('is-error', 'is-success');
            }
            return;
        }

        activeRequest = new AbortController();
        if (submitButton instanceof HTMLButtonElement) {
            submitButton.disabled = true;
        }
        if (message) {
            message.textContent = 'Vérification de la disponibilité…';
            message.classList.remove('is-error', 'is-success');
        }

        const availabilityUrl = new URL(
            reservationForm.dataset.reservationAvailabilityUrl,
            window.location.href,
        );
        const query = new URLSearchParams(availabilityUrl.searchParams);
        for (const [name, value] of Object.entries(values)) {
            query.set(name, value);
        }

        try {
            const response = await fetch(`${availabilityUrl.pathname}?${query}`, {
                headers: { Accept: 'application/json' },
                signal: activeRequest.signal,
            });
            if (!response.ok) {
                throw new Error(`Availability check failed with HTTP ${response.status}`);
            }

            const result = await response.json();
            if (requestId !== latestRequest) {
                return;
            }

            checkedValues = valuesKey;
            isAvailable = result.valid === true;
            if (message) {
                message.textContent = isAvailable
                    ? 'Ce créneau est disponible.'
                    : result.errors.join(' ');
                message.classList.toggle('is-error', !isAvailable);
                message.classList.toggle('is-success', isAvailable);
            }
            if (submitButton instanceof HTMLButtonElement) {
                submitButton.disabled = !isAvailable;
            }
        } catch (error) {
            if (error.name === 'AbortError' || requestId !== latestRequest) {
                return;
            }

            checkedValues = '';
            isAvailable = false;
            if (message) {
                message.textContent = 'La disponibilité n’a pas pu être vérifiée. Modifiez un champ pour réessayer.';
                message.classList.add('is-error');
            }
            if (submitButton instanceof HTMLButtonElement) {
                submitButton.disabled = false;
            }
        }
    };

    reservationForm.addEventListener('change', checkAvailability);
    reservationForm.addEventListener('input', checkAvailability);
    reservationForm.addEventListener('submit', (event) => {
        if (checkedValues !== getValuesKey(getValues()) || !isAvailable) {
            event.preventDefault();
            checkAvailability();
        }
    });

    checkAvailability();
}
