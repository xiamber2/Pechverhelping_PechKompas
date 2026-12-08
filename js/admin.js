// AJAX-feature: live lijst met inkomende pechoproepen voor de medewerker.
// Elke 5 seconden vragen we ajax/getBreakdowns.php om de lopende oproepen (JSON).
// Een pechverhelper sturen gebeurt ook via AJAX (ajax/assignHelper.php), zonder de pagina te herladen.

const list = document.querySelector('#breakdowns');
const liveStatus = document.querySelector('#live-status');
const REFRESH_MS = 5000;

let lastData = '';
let knownIds = new Set();
let firstLoad = true;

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

async function loadBreakdowns() {
    // Niet hertekenen terwijl de medewerker een pechverhelper aan het kiezen is.
    if (list.contains(document.activeElement) && document.activeElement.tagName === 'SELECT') {
        return;
    }

    try {
        const response = await fetch('ajax/getBreakdowns.php');
        const json = await response.json();
        if (json.status !== 'success') {
            throw new Error(json.message);
        }

        liveStatus.textContent = 'Live · bijgewerkt om ' + new Date().toLocaleTimeString('nl-BE');
        liveStatus.classList.remove('live--error');

        const data = JSON.stringify(json.data);
        if (data !== lastData) {
            lastData = data;
            render(json.data.breakdowns, json.data.helpers);
        }
    } catch (error) {
        liveStatus.textContent = 'Verbinding verloren, we proberen opnieuw…';
        liveStatus.classList.add('live--error');
    }
}

function render(breakdowns, helpers) {
    list.innerHTML = '';

    const openCount = breakdowns.filter(b => b.status === 'open').length;
    document.title = (openCount > 0 ? '(' + openCount + ') ' : '') + 'Oproepen – PechKompas';

    if (breakdowns.length === 0) {
        list.appendChild(el('p', 'calls__empty', 'Geen lopende oproepen. Alles rustig op de baan.'));
    }

    breakdowns.forEach(function (breakdown) {
        const isNew = !firstLoad && !knownIds.has(breakdown.id);
        list.appendChild(renderCard(breakdown, helpers, isNew));
    });

    knownIds = new Set(breakdowns.map(b => b.id));
    firstLoad = false;
}

function renderCard(b, helpers, isNew) {
    const card = el('article', 'call call--' + b.status + (isNew ? ' call--new' : ''));

    const head = el('div', 'call__head');
    const badges = {
        open: ['badge--red', 'Nieuw'],
        assigned: ['badge--yellow', 'Wacht op bevestiging'],
        accepted: ['badge--green', 'Onderweg'],
    };
    const [badgeClass, badgeText] = badges[b.status] || badges.open;
    head.appendChild(el('span', 'badge ' + badgeClass, badgeText));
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

    if (b.status === 'open') {
        card.appendChild(renderAssignForm(b, helpers));
    } else if (b.status === 'assigned') {
        // Toegewezen, maar de pechverhelper heeft nog niet geaccepteerd (js/helper.js).
        // Weigert hij, dan komt de oproep vanzelf terug als 'open'.
        card.appendChild(el('p', 'call__helper', '⏳ ' + b.helper_name + ' moet nog bevestigen'));
    } else {
        card.appendChild(el('p', 'call__helper', '🚚 ' + b.helper_name + ' is onderweg'));
    }

    return card;
}

function renderAssignForm(b, helpers) {
    const form = el('form', 'call__assign');
    const id = 'helper-' + b.id;

    const label = el('label', 'visually-hidden', 'Kies een pechverhelper');
    label.htmlFor = id;

    const select = el('select');
    select.id = id;
    select.required = true;
    select.appendChild(new Option('Kies een pechverhelper', ''));
    helpers.forEach(function (helper) {
        const busy = Number(helper.busy) > 0 ? ' (bezig)' : ' (vrij)';
        select.appendChild(new Option(helper.firstname + ' ' + helper.lastname + busy, helper.id));
    });

    const button = el('button', 'btn btn--primary btn--small', 'Stuur pechverhelper');
    button.type = 'submit';

    const message = el('p', 'call__message');
    message.setAttribute('role', 'status');

    form.append(label, select, button, message);

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        button.disabled = true;
        button.textContent = 'Bezig…';

        const formData = new FormData();
        formData.append('breakdown_id', b.id);
        formData.append('helper_id', select.value);

        try {
            const response = await fetch('ajax/assignHelper.php', {
                method: 'POST',
                body: formData,
            });
            const json = await response.json();

            if (json.status === 'success') {
                select.blur();
                lastData = '';      // forceer hertekenen
                loadBreakdowns();
            } else {
                message.textContent = json.message;
                button.disabled = false;
                button.textContent = 'Stuur pechverhelper';
            }
        } catch (error) {
            message.textContent = 'Er liep iets mis. Probeer opnieuw.';
            button.disabled = false;
            button.textContent = 'Stuur pechverhelper';
        }
    });

    return form;
}

loadBreakdowns();
setInterval(loadBreakdowns, REFRESH_MS);
