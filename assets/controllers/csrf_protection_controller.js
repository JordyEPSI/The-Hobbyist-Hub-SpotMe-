// Formats attendus pour le nom du cookie et pour le jeton
const nameCheck = /^[-_a-zA-Z0-9]{4,22}$/;
const tokenCheck = /^[-_/+a-zA-Z0-9]{24,}$/;

// À chaque envoi de formulaire, génère un jeton CSRF placé à la fois dans le formulaire et dans un cookie
// Le serveur vérifie que les deux sont identiques (protection fournie par Symfony)
document.addEventListener('submit', function (event) {
    generateCsrfToken(event.target);
}, true);

// Quand Turbo envoie le formulaire, le jeton est aussi ajouté dans un en-tête HTTP
document.addEventListener('turbo:submit-start', function (event) {
    const h = generateCsrfHeaders(event.detail.formSubmission.formElement);
    Object.keys(h).map(function (k) {
        event.detail.formSubmission.fetchRequest.headers[k] = h[k];
    });
});

// Une fois le formulaire envoyé par Turbo, le cookie du jeton est supprimé
document.addEventListener('turbo:submit-end', function (event) {
    removeCsrfToken(event.detail.formSubmission.formElement);
});

// Crée le jeton et le cookie associé
export function generateCsrfToken (formElement) {
    const csrfField = getCsrfField(formElement);

    if (!csrfField) {
        return;
    }

    let csrfCookie = csrfField.getAttribute('data-csrf-protection-cookie-value');
    let csrfToken = csrfField.value;

    if (!csrfCookie && nameCheck.test(csrfToken)) {
        csrfField.setAttribute('data-csrf-protection-cookie-value', csrfCookie = csrfToken);
        csrfField.defaultValue = csrfToken = btoa(String.fromCharCode.apply(null, (window.crypto || window.msCrypto).getRandomValues(new Uint8Array(18))));
    }
    csrfField.dispatchEvent(new Event('change', { bubbles: true }));

    if (csrfCookie && tokenCheck.test(csrfToken)) {
        const cookie = csrfCookie + '_' + csrfToken + '=' + csrfCookie + '; path=/; samesite=strict';
        document.cookie = window.location.protocol === 'https:' ? '__Host-' + cookie + '; secure' : cookie;
    }
}

// Retourne l'en-tête HTTP qui contient le jeton
export function generateCsrfHeaders (formElement) {
    const headers = {};
    const csrfField = getCsrfField(formElement);

    if (!csrfField) {
        return headers;
    }

    const csrfCookie = csrfField.getAttribute('data-csrf-protection-cookie-value');

    if (tokenCheck.test(csrfField.value) && nameCheck.test(csrfCookie)) {
        headers[csrfCookie] = csrfField.value;
    }

    return headers;
}

// Supprime le cookie du jeton
export function removeCsrfToken (formElement) {
    const csrfField = getCsrfField(formElement);

    if (!csrfField) {
        return;
    }

    const csrfCookie = csrfField.getAttribute('data-csrf-protection-cookie-value');

    if (tokenCheck.test(csrfField.value) && nameCheck.test(csrfCookie)) {
        const cookie = csrfCookie + '_' + csrfField.value + '=0; path=/; samesite=strict; max-age=0';

        document.cookie = window.location.protocol === 'https:' ? '__Host-' + cookie + '; secure' : cookie;
    }
}

// Retourne le champ caché qui contient le jeton dans le formulaire
function getCsrfField (formElement) {
    return Array.from(formElement.elements).find((field) => field.matches('input[data-controller="csrf-protection"], input[name="_csrf_token"]'));
}

// Ce fichier n'est chargé que lorsqu'un formulaire en a besoin
/* stimulusFetch: 'lazy' */
export default 'csrf-protection-controller';
