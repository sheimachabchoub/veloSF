import { Controller } from '@hotwired/stimulus';

/*
 * Demande une confirmation avant d'envoyer un formulaire (ex. suppression).
 * Usage : <form data-controller="confirmation" data-confirmation-message-value="..."
 *               data-action="submit->confirmation#confirmer">
 * La règle métier reste vérifiée côté serveur : ceci n'est qu'un confort.
 */
export default class extends Controller {
    static values = { message: { type: String, default: 'Confirmer cette action ?' } };

    confirmer(event) {
        if (!window.confirm(this.messageValue)) {
            event.preventDefault();
        }
    }
}
