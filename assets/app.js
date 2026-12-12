import './stimulus_bootstrap.js';
/*
 * Welcome to your app's main JavaScript file!
 *
 * This file will be included onto the page via the importmap() Twig function,
 * which should already be in your base.html.twig.
 */
import './styles/app.css';

const closeMobileMenu = () => {
    const mobileMenuButton = document.querySelector('.mobile-menu-button');
    const mobileSidebar = document.querySelector('#mobile-sidebar');

    mobileSidebar?.classList.remove('is-open');
    document.body.classList.remove('mobile-menu-open');
    mobileMenuButton?.setAttribute('aria-expanded', 'false');
    mobileMenuButton?.setAttribute('aria-label', 'Ouvrir le menu');
};

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) {
        return;
    }

    const mobileMenuButton = event.target.closest('.mobile-menu-button');
    if (mobileMenuButton) {
        const mobileSidebar = document.querySelector('#mobile-sidebar');
        const isOpen = mobileMenuButton.getAttribute('aria-expanded') !== 'true';

        mobileSidebar?.classList.toggle('is-open', isOpen);
        document.body.classList.toggle('mobile-menu-open', isOpen);
        mobileMenuButton.setAttribute('aria-expanded', String(isOpen));
        mobileMenuButton.setAttribute('aria-label', isOpen ? 'Fermer le menu' : 'Ouvrir le menu');
        return;
    }

    if (event.target.closest('#mobile-sidebar a')) {
        closeMobileMenu();
        return;
    }

    const mobileSidebar = document.querySelector('#mobile-sidebar');
    if (
        mobileSidebar?.classList.contains('is-open')
        && !mobileSidebar.contains(event.target)
    ) {
        closeMobileMenu();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        closeMobileMenu();
    }
});

window.addEventListener('resize', () => {
    if (window.innerWidth > 760) {
        closeMobileMenu();
    }
});

document.addEventListener('turbo:render', closeMobileMenu);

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

const passwordChangeForm = document.querySelector('[data-password-change-form]');

if (passwordChangeForm instanceof HTMLFormElement) {
    const newPasswordField = passwordChangeForm.querySelector('[name$="[newPassword][first]"]');
    const confirmationField = passwordChangeForm.querySelector('[name$="[newPassword][second]"]');
    const passwordStatus = passwordChangeForm.querySelector('[data-password-status]');
    const matchStatus = passwordChangeForm.querySelector('[data-password-match-status]');

    if (newPasswordField instanceof HTMLInputElement && confirmationField instanceof HTMLInputElement) {
        const rules = {
            length: (value) => Array.from(value).length >= 12,
            uppercase: (value) => /\p{Lu}/u.test(value),
            lowercase: (value) => /\p{Ll}/u.test(value),
            digit: (value) => /\p{Nd}/u.test(value),
            special: (value) => /[\p{P}\p{S}]/u.test(value),
        };

        const updatePasswordFeedback = () => {
            const password = newPasswordField.value;
            const confirmation = confirmationField.value;
            const ruleResults = Object.entries(rules).map(([rule, isValid]) => {
                const element = passwordChangeForm.querySelector(`[data-password-rule="${rule}"]`);
                const valid = isValid(password);
                element?.classList.toggle('is-valid', valid);
                element?.classList.toggle('is-invalid', password !== '' && !valid);

                return valid;
            });
            const passwordIsValid = ruleResults.every(Boolean);
            const confirmationMatches = password !== '' && confirmation !== '' && password === confirmation;

            if (passwordStatus) {
                passwordStatus.textContent = password === ''
                    ? ''
                    : passwordIsValid
                        ? 'Le nouveau mot de passe respecte toutes les conditions.'
                        : 'Le nouveau mot de passe ne respecte pas encore toutes les conditions.';
                passwordStatus.classList.toggle('is-success', passwordIsValid);
                passwordStatus.classList.toggle('is-error', password !== '' && !passwordIsValid);
            }

            if (matchStatus) {
                let matchMessage = '';
                if (password !== '' || confirmation !== '') {
                    if (confirmation === '') {
                        matchMessage = 'Saisissez la confirmation du mot de passe.';
                    } else if (password === '') {
                        matchMessage = 'Saisissez d’abord un nouveau mot de passe.';
                    } else {
                        matchMessage = confirmationMatches
                            ? 'La confirmation correspond.'
                            : 'La confirmation ne correspond pas.';
                    }
                }

                matchStatus.textContent = matchMessage;
                matchStatus.classList.toggle('is-success', confirmationMatches);
                matchStatus.classList.toggle(
                    'is-error',
                    (password !== '' || confirmation !== '') && !confirmationMatches,
                );
            }

            return passwordIsValid && confirmationMatches;
        };

        newPasswordField.addEventListener('input', updatePasswordFeedback);
        confirmationField.addEventListener('input', updatePasswordFeedback);
        passwordChangeForm.addEventListener('submit', (event) => {
            if (!updatePasswordFeedback()) {
                event.preventDefault();
                newPasswordField.focus();
            }
        });

        updatePasswordFeedback();
    }
}

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm-delete')) {
        return;
    }

    const message = form.dataset.confirmDelete || 'Voulez-vous vraiment supprimer cet élément ? Cette action est définitive.';
    if (!window.confirm(message)) {
        event.preventDefault();
    }
});
