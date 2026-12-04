<?php
/**
 * Formulaire de contact (composant reutilisable).
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

if (!defined('TT_SC_ROOT')) {
    require_once dirname(__DIR__) . '/bootstrap.php';
}
?>
<form class="contact-form" data-contact-form novalidate>
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="rendered_at" value="<?= e((string) time()) ?>">

    <?php /* Piege a robots : invisible pour l'utilisateur, visible pour les bots. */ ?>
    <div class="honeypot" aria-hidden="true">
        <label for="contact-website">Ne pas remplir ce champ</label>
        <input type="text" id="contact-website" name="website" tabindex="-1" autocomplete="off">
    </div>

    <div class="form-row">
        <div class="form-field">
            <label for="contact-name">Nom et prénom <span class="req" aria-hidden="true">*</span></label>
            <input type="text" id="contact-name" name="name" required minlength="2" maxlength="120"
                   autocomplete="name" placeholder="Ex. Amel Trabelsi" aria-describedby="contact-name-error">
            <p class="form-error" id="contact-name-error" data-error-for="name" role="alert"></p>
        </div>

        <div class="form-field">
            <label for="contact-email">Adresse e-mail <span class="req" aria-hidden="true">*</span></label>
            <input type="email" id="contact-email" name="email" required maxlength="190"
                   autocomplete="email" placeholder="exemple@domaine.tn" aria-describedby="contact-email-error">
            <p class="form-error" id="contact-email-error" data-error-for="email" role="alert"></p>
        </div>
    </div>

    <div class="form-row">
        <div class="form-field">
            <label for="contact-phone">Téléphone <span class="form-field__optional">(facultatif)</span></label>
            <input type="tel" id="contact-phone" name="phone" maxlength="30"
                   autocomplete="tel" placeholder="+216 00 000 000" aria-describedby="contact-phone-error">
            <p class="form-error" id="contact-phone-error" data-error-for="phone" role="alert"></p>
        </div>

        <div class="form-field">
            <label for="contact-subject">Objet de la demande</label>
            <input type="text" id="contact-subject" name="subject" maxlength="120"
                   placeholder="Ex. Choix d’une offre fibre" aria-describedby="contact-subject-error">
            <p class="form-error" id="contact-subject-error" data-error-for="subject" role="alert"></p>
        </div>
    </div>

    <div class="form-field">
        <label for="contact-message">Message <span class="req" aria-hidden="true">*</span></label>
        <textarea id="contact-message" name="message" rows="5" required minlength="10" maxlength="2000"
                  placeholder="Décrivez votre situation (surface, nombre d’appareils, usages…)"
                  aria-describedby="contact-message-error contact-message-help"></textarea>
        <p class="form-help" id="contact-message-help">Entre 10 et 2000 caractères. Aucune donnée bancaire n’est attendue.</p>
        <p class="form-error" id="contact-message-error" data-error-for="message" role="alert"></p>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn btn--primary" data-submit>
            <span class="btn__label">Envoyer ma demande</span>
            <span class="btn__spinner" aria-hidden="true"></span>
        </button>
        <p class="form-note">
            Les informations transmises servent uniquement à traiter votre demande et ne sont
            pas transmises à des tiers.
        </p>
    </div>

    <div class="form-status" data-form-status role="status" aria-live="polite"></div>
</form>
