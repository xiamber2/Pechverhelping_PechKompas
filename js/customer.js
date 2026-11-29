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
