// Oogje in het wachtwoordveld: wachtwoord tonen of verbergen
document.querySelectorAll('.form__toggle').forEach(function (button) {
    button.addEventListener('click', function () {
        const input = button.parentElement.querySelector('input');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        button.setAttribute('aria-pressed', show);
        button.setAttribute('aria-label', show ? 'Verberg wachtwoord' : 'Toon wachtwoord');
    });
});
