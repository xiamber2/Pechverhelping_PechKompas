// "Gebruik mijn huidige locatie": vult de GPS-coördinaten in via de browser.
const locationButton = document.querySelector('#use-location');

if (locationButton) {
    const locationInput = document.querySelector('#location');
    const latitudeInput = document.querySelector('#latitude');
    const longitudeInput = document.querySelector('#longitude');
    const statusText = document.querySelector('#location-status');

    if (!('geolocation' in navigator)) {
        locationButton.hidden = true;
    }

    locationButton.addEventListener('click', function () {
        statusText.textContent = 'Locatie zoeken…';
        navigator.geolocation.getCurrentPosition(function (position) {
            const lat = position.coords.latitude.toFixed(6);
            const lng = position.coords.longitude.toFixed(6);
            latitudeInput.value = lat;
            longitudeInput.value = lng;
            if (locationInput.value.trim() === '') {
                locationInput.value = 'GPS-locatie (' + lat + ', ' + lng + ')';
            }
            statusText.textContent = '✓ Locatie gevonden. Vul gerust nog een straat of kilometerpaal aan.';
        }, function () {
            statusText.textContent = 'We konden je locatie niet vinden. Typ ze zelf in.';
        });
    });
}

const runningCall = document.querySelector('#running-call');

if (runningCall) {
    const feedback = document.querySelector('#call-update');
    const phone = document.querySelector('#helper-phone');
    const cancelControls = document.querySelector('#cancel-controls');
    const cancelButton = document.querySelector('#cancel-call');
    const confirmation = document.querySelector('#cancel-confirmation');
    const confirmButton = document.querySelector('#confirm-cancel');
    const keepButton = document.querySelector('#keep-call');

    cancelButton.addEventListener('click', function () {
        cancelButton.hidden = true;
        confirmation.hidden = false;
    });

    keepButton.addEventListener('click', function () {
        confirmation.hidden = true;
        cancelButton.hidden = false;
    });

    confirmButton.addEventListener('click', async function () {
        confirmButton.disabled = true;
        keepButton.disabled = true;
        const formData = new FormData();
        formData.append('breakdown_id', confirmButton.dataset.callId);

        try {
            const response = await fetch('ajax/cancelBreakdown.php', {
                method: 'POST',
                body: formData,
            });
            const result = await response.json();
            if (!response.ok || result.status !== 'success') {
                feedback.textContent = result.message || 'Annuleren is niet gelukt.';
                confirmation.hidden = true;
                cancelButton.hidden = false;
                return;
            }
            // Herlaad om ook het aantal gratis oproepen en de geschiedenis bij te werken.
            window.location.reload();
        } catch (error) {
            feedback.textContent = 'Er liep iets mis. Probeer opnieuw.';
        } finally {
            confirmButton.disabled = false;
            keepButton.disabled = false;
        }
    });
    const labels = {
        open: 'Ontvangen',
        assigned: 'Pechverhelper toegewezen',
        accepted: 'Pechverhelper onderweg',
        resolved: 'Opgelost',
        cancelled: 'Geannuleerd'
    };

    async function updateCall() {
        try {
            const response = await fetch('ajax/getMyBreakdown.php', { cache: 'no-store' });
            const result = await response.json();
            if (response.status === 403) {
                feedback.textContent = result.message;
                return;
            }
            if (!response.ok || result.status !== 'success') throw new Error();

            const call = result.data;
            const active = call && ['open', 'assigned', 'accepted'].includes(call.status);
            if (call) {
                const historyBadge = document.querySelector('[data-call-id="' + Number(call.id) + '"] .badge');
                if (historyBadge) {
                    historyBadge.textContent = labels[call.status];
                    historyBadge.className = 'badge ' + (active ? 'badge--yellow' : 'badge--green');
                }
            }
            if (!active) {
                runningCall.hidden = true;
                feedback.textContent = call && call.status === 'resolved' ? 'Je oproep is opgelost.' : 'Je hebt geen lopende oproep meer.';
                document.querySelector('#call-form')?.removeAttribute('hidden');
                document.querySelector('#call-sent')?.remove();
                return;
            }

            // 'onderweg' pas als de pechverhelper geaccepteerd heeft (issue #4)
            cancelControls.hidden = call.status !== 'open';
            if (cancelControls.hidden) {
                confirmation.hidden = true;
                cancelButton.hidden = false;
            }
            const onTheWay = call.status === 'accepted';
            const badge = runningCall.querySelector('.badge');
            badge.textContent = labels[call.status];
            badge.className = 'badge ' + (call.status === 'open' ? 'badge--red' : 'badge--yellow');
            const titles = {
                open: 'We hebben je oproep ontvangen',
                assigned: 'We verwittigen een pechverhelper',
                accepted: (call.helper_name || 'Je pechverhelper') + ' is onderweg naar je',
            };
            runningCall.querySelector('.panic__title').textContent = titles[call.status];
            runningCall.querySelector('.call-location').textContent = '📍 ' + call.location;
            phone.hidden = !(onTheWay && call.helper_phone);
            if (!phone.hidden) phone.href = 'tel:' + call.helper_phone;
            else phone.removeAttribute('href');
            feedback.textContent = '';
        } catch {
            feedback.textContent = 'De live status is tijdelijk niet beschikbaar. We proberen het opnieuw.';
        }
        window.setTimeout(updateCall, 4000);
    }

    updateCall();
}
