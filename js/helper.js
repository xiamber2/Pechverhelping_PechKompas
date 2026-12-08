// AJAX-feature: het dashboard van de pechverhelper.
// Elke 5 seconden vragen we ajax/getMyAssignments.php om de oproepen die aan mij toegewezen zijn (JSON).
// Accepteren, weigeren en afsluiten gaan via ajax/updateBreakdownStatus.php, zonder de pagina te herladen.
// Hetzelfde patroon als js/admin.js.

const list = document.querySelector('#assignments');
const liveStatus = document.querySelector('#live-status');
const message = document.querySelector('#helper-message');
const REFRESH_MS = 5000;

let lastData = '';
let knownIds = new Set();
let firstLoad = true;
let busy = false; // niet hertekenen terwijl er een knop bezig is

// Klein hulpje om veilig elementen te maken: tekst gaat altijd via textContent (geen XSS).
function el(tag, className, text) {
    const element = document.createElement(tag);
    if (className) element.className = className;
    if (text !== undefined && text !== null) element.textContent = text;
    return element;
}

function timeAgo(minutes) {
    minutes = Number(minutes);
    if (minutes < 1) return 'zonet';
    if (minutes < 60) return minutes + ' min geleden';
    const hours = Math.floor(minutes / 60);
    return hours + ' u ' + (minutes % 60) + ' min geleden';
}

async function loadAssignments() {
    if (busy) return;

    try {
        const response = await fetch('ajax/getMyAssignments.php', { cache: 'no-store' });
        const json = await response.json();
        if (json.status !== 'success') {
            throw new Error(json.message);
        }

        liveStatus.textContent = 'Live · bijgewerkt om ' + new Date().toLocaleTimeString('nl-BE');
        liveStatus.classList.remove('live--error');

        const data = JSON.stringify(json.data);
        if (data !== lastData) {
            lastData = data;
            render(json.data);
        }
    } catch (error) {
        liveStatus.textContent = 'Verbinding verloren, we proberen opnieuw…';
        liveStatus.classList.add('live--error');
    }
}

function render(assignments) {
    list.innerHTML = '';

    const newCount = assignments.filter(b => b.status === 'assigned').length;
    document.title = (newCount > 0 ? '(' + newCount + ') ' : '') + 'Mijn oproepen – PechKompas';

    if (assignments.length === 0) {
        list.appendChild(el('p', 'calls__empty', 'Geen oproepen voor jou. Even pauze!'));
    }

    assignments.forEach(function (assignment) {
        const isNew = !firstLoad && !knownIds.has(assignment.id);
        if (isNew) {
            message.textContent = 'Nieuwe oproep voor jou!';
            message.classList.remove('customers__message--error');
        }
        list.appendChild(renderCard(assignment, isNew));
    });

    knownIds = new Set(assignments.map(b => b.id));
    firstLoad = false;
}

function renderCard(b, isNew) {
    const accepted = b.status === 'accepted';
    const card = el('article', 'call ' + (accepted ? 'call--accepted' : 'call--open') + (isNew ? ' call--new' : ''));

    const head = el('div', 'call__head');
    head.appendChild(el('span', 'badge ' + (accepted ? 'badge--green' : 'badge--red'), accepted ? 'Onderweg' : 'Nieuw voor jou'));
    head.appendChild(el('span', 'call__time', timeAgo(b.minutes_ago)));
    card.appendChild(head);

    card.appendChild(el('h2', 'call__name', b.firstname + ' ' + b.lastname));

    if (b.phone) {
        const phone = el('a', 'call__phone', '📞 ' + b.phone);
        phone.href = 'tel:' + b.phone.replace(/[^0-9+]/g, '');
        card.appendChild(phone);
    }

    const info = el('dl', 'call__info');
    info.appendChild(el('dt', null, 'Locatie'));
    const location = el('dd', null, b.location);
    if (b.latitude && b.longitude) {
        const map = el('a', 'call__map', 'Toon op kaart');
        map.href = 'https://www.google.com/maps?q=' + encodeURIComponent(b.latitude + ',' + b.longitude);
        map.target = '_blank';
        map.rel = 'noopener';
        location.append(' · ', map);
    }
    info.appendChild(location);

    if (b.license_plate) {
        info.appendChild(el('dt', null, 'Voertuig'));
        info.appendChild(el('dd', null, b.brand + ' ' + b.model + ' · ' + b.license_plate));
    }
    if (b.description) {
        info.appendChild(el('dt', null, 'Probleem'));
        info.appendChild(el('dd', null, b.description));
    }
    card.appendChild(info);

    const actions = el('div', 'call__actions');
    if (accepted) {
        actions.appendChild(actionButton(b, 'resolve', 'Pech verholpen · dossier afsluiten', 'btn btn--primary btn--small'));
    } else {
        actions.appendChild(actionButton(b, 'accept', 'Accepteren', 'btn btn--primary btn--small'));
        actions.appendChild(actionButton(b, 'decline', 'Weigeren', 'btn btn--outline btn--small'));
    }
    card.appendChild(actions);

    return card;
}

function actionButton(b, action, label, className) {
    const button = el('button', className, label);
    button.type = 'button';

    button.addEventListener('click', async function () {
        const buttons = button.parentElement.querySelectorAll('button');
        buttons.forEach(btn => btn.disabled = true);
        button.textContent = 'Bezig…';
        busy = true;

        const formData = new FormData();
        formData.append('breakdown_id', b.id);
        formData.append('action', action);

        try {
            const response = await fetch('ajax/updateBreakdownStatus.php', {
                method: 'POST',
                body: formData,
            });
            const json = await response.json();

            message.textContent = json.message;
            message.classList.toggle('customers__message--error', json.status !== 'success');
        } catch (error) {
            message.textContent = 'Er liep iets mis. Probeer opnieuw.';
            message.classList.add('customers__message--error');
        }

        // Altijd opnieuw ophalen: zo toont de pagina wat er echt in de databank staat.
        busy = false;
        lastData = '';
        loadAssignments();
    });

    return button;
}

loadAssignments();
setInterval(loadAssignments, REFRESH_MS);
