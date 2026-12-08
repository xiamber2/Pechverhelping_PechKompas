// AJAX-feature: een klantaccount activeren of deactiveren met een schakelaar, zonder de pagina te herladen.
// De schakelaar is een <button role="switch">: hij werkt met muis, Tab + Spatie/Enter en een schermlezer.
// aria-checked="true" betekent: account is actief. De CSS kijkt naar dat attribuut om de schakelaar te tekenen.

const message = document.querySelector('#customers-message');
const waitingCount = document.querySelector('#waiting-count');

document.querySelectorAll('.switch').forEach(function (button) {
    button.addEventListener('click', function () {
        toggleCustomer(button);
    });
});

async function toggleCustomer(button) {
    const wasActive = button.getAttribute('aria-checked') === 'true';
    const nowActive = !wasActive;
    const name = button.dataset.name;

    // Meteen omzetten, zodat de medewerker niet moet wachten.
    // Mislukt de aanvraag, dan zetten we hem hieronder terug.
    setSwitch(button, nowActive);
    button.disabled = true;

    const formData = new FormData();
    formData.append('customer_id', button.dataset.id);
    formData.append('active', nowActive ? '1' : '0');

    try {
        const response = await fetch('ajax/toggleCustomer.php', {
            method: 'POST',
            body: formData,
        });
        const json = await response.json();

        if (json.status !== 'success') {
            throw new Error(json.message);
        }

        message.textContent = nowActive
            ? 'Het account van ' + name + ' is geactiveerd. Deze klant kan nu inloggen.'
            : 'Het account van ' + name + ' is gedeactiveerd. Deze klant kan niet meer inloggen.';
        message.classList.remove('customers__message--error');
    } catch (error) {
        // Terugzetten: de databank is niet aangepast, dus de schakelaar moet weer tonen wat echt klopt.
        setSwitch(button, wasActive);
        message.textContent = 'Het account van ' + name + ' kon niet aangepast worden. Probeer opnieuw.';
        message.classList.add('customers__message--error');
    } finally {
        button.disabled = false;
    }
}

// Schakelaar, rij en statuslabel in één keer goed zetten.
function setSwitch(button, active) {
    button.setAttribute('aria-checked', active ? 'true' : 'false');

    const row = button.closest('tr');
    row.classList.toggle('customers__row--waiting', !active);

    const status = row.querySelector('[data-status]');
    status.textContent = active ? 'Actief' : 'Wacht op activatie';
    status.classList.toggle('badge--green', active);
    status.classList.toggle('badge--yellow', !active);

    updateWaitingCount();
}

// Teller rechtsboven: hoeveel klanten wachten nog op activatie?
function updateWaitingCount() {
    const count = document.querySelectorAll('.customers__row--waiting').length;
    waitingCount.textContent = count + (count === 1 ? ' wacht' : ' wachten') + ' op activatie';
    waitingCount.hidden = count === 0;
}
