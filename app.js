/* ==========================================================================
   TT Smart Choice — JavaScript principal
   --------------------------------------------------------------------------
   Sommaire
     1. Utilitaires purs (testables sans DOM)
     2. Navigation & en-tête
     3. Accordéon FAQ
     4. Filtres du catalogue
     5. Comparateur (sélection, maximum 3)
     6. Questionnaire (wizard 6 étapes)
     7. Formulaire de contact
     8. Initialisation
   ========================================================================== */

(function (global) {
    'use strict';

    /* ====================================================================== */
    /* 1. Utilitaires purs                                                   */
    /* ====================================================================== */

    var TECHNOLOGIES = ['', 'ADSL', 'VDSL', 'FIBRE'];
    var PRIORITIES = ['price', 'speed', 'stability', 'unlimited'];
    var USAGES = ['browsing', 'streaming', 'gaming', 'video_calls', 'remote_work', 'downloads'];
    var STEP_NAMES = [
        'Budget mensuel',
        'Technologie préférée',
        'Composition du foyer',
        'Usages principaux',
        'Appareils connectés',
        'Priorité'
    ];
    var MAX_COMPARE = 3;

    /**
     * Normalise une valeur en nombre ou renvoie null.
     */
    function toNumber(value) {
        if (value === null || value === undefined || value === '') {
            return null;
        }
        var number = typeof value === 'number' ? value : parseFloat(String(value).replace(',', '.'));
        return isNaN(number) || !isFinite(number) ? null : number;
    }

    /**
     * Valide les réponses de l'étape demandée.
     *
     * @param {number} step  Numéro d'étape (1 à 6).
     * @param {Object} values Réponses normalisées.
     * @returns {Array} Liste d'erreurs {field, message}.
     */
    function validateStep(step, values) {
        var errors = [];
        var data = values || {};

        if (step === 1) {
            var budget = toNumber(data.budget);
            if (budget === null) {
                errors.push({ field: 'budget', message: 'Indiquez votre budget mensuel en TND.' });
            } else if (budget <= 0) {
                errors.push({ field: 'budget', message: 'Le budget doit être supérieur à 0 TND.' });
            } else if (budget > 1000) {
                errors.push({ field: 'budget', message: 'Le budget maximal accepté est de 1 000 TND.' });
            }
        }

        if (step === 2) {
            var technology = String(data.technology || '').toUpperCase();
            if (TECHNOLOGIES.indexOf(technology) === -1) {
                errors.push({ field: 'technology', message: 'Technologie non reconnue.' });
            }
        }

        if (step === 3) {
            var household = toNumber(data.household_size);
            if (household === null) {
                errors.push({ field: 'household_size', message: 'Indiquez le nombre de personnes dans le foyer.' });
            } else if (household < 1 || household > 20) {
                errors.push({ field: 'household_size', message: 'Le foyer doit compter entre 1 et 20 personnes.' });
            }
        }

        if (step === 4) {
            var uses = Array.isArray(data.uses) ? data.uses : [];
            var validUses = uses.filter(function (use) {
                return USAGES.indexOf(use) !== -1;
            });
            if (validUses.length === 0) {
                errors.push({ field: 'uses', message: 'Sélectionnez au moins un usage principal.' });
            }
        }

        if (step === 5) {
            var devices = toNumber(data.devices);
            if (devices === null) {
                errors.push({ field: 'devices', message: "Indiquez le nombre d'appareils connectés simultanément." });
            } else if (devices < 1 || devices > 100) {
                errors.push({ field: 'devices', message: 'Le nombre d\'appareils doit être compris entre 1 et 100.' });
            }
        }

        if (step === 6) {
            var priority = String(data.priority || '').toLowerCase();
            if (PRIORITIES.indexOf(priority) === -1) {
                errors.push({ field: 'priority', message: 'Sélectionnez votre priorité principale.' });
            }
        }

        return errors;
    }

    /**
     * Valide l'ensemble des étapes et renvoie la liste plate des erreurs.
     */
    function validateAll(values) {
        var errors = [];
        for (var step = 1; step <= 6; step += 1) {
            errors = errors.concat(validateStep(step, values));
        }
        return errors;
    }

    /**
     * Extrait les réponses du formulaire.
     */
    function collectAnswers(form) {
        var data = new FormData(form);
        var uses = data.getAll ? data.getAll('uses[]') : [];
        return {
            budget: data.get('budget'),
            technology: data.get('technology') || '',
            household_size: data.get('household_size'),
            uses: Array.isArray(uses) ? uses.filter(function (u) { return u !== null && u !== ''; }) : [],
            devices: data.get('devices'),
            priority: data.get('priority') || ''
        };
    }

    /**
     * Ajoute une offre à une sélection en respectant la limite.
     *
     * @param {Array} selection Références déjà sélectionnées.
     * @param {string} ref        Référence de l'offre à ajouter.
     * @param {number} max        Maximum d'offres.
     * @returns {Object} {selection, added, rejected, message}
     */
    function toggleSelection(selection, ref, max) {
        var limit = max || MAX_COMPARE;
        var current = Array.isArray(selection) ? selection.slice() : [];

        if (current.indexOf(ref) !== -1) {
            return {
                selection: current.filter(function (item) { return item !== ref; }),
                added: false,
                rejected: false,
                message: ''
            };
        }

        if (current.length >= limit) {
            return {
                selection: current,
                added: false,
                rejected: true,
                message: 'Vous pouvez comparer ' + limit + ' offres au maximum. Décochez-en une pour en ajouter une autre.'
            };
        }

        current.push(ref);

        return { selection: current, added: true, rejected: false, message: '' };
    }

    /**
     * Construit l'URL de comparaison.
     */
    function buildCompareUrl(refs, base) {
        var path = base || 'comparaison.php';
        return path + '?offres=' + encodeURIComponent((refs || []).join(','));
    }

    /**
     * Lit le jeton CSRF depuis la balise meta.
     */
    function csrfToken() {
        if (typeof document === 'undefined') {
            return '';
        }
        var meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    /* ====================================================================== */
    /* 2. Navigation & en-tête                                                */
    /* ====================================================================== */

    function initHeader() {
        var header = document.querySelector('[data-header]');
        var toggle = document.querySelector('[data-nav-toggle]');
        var nav = document.querySelector('[data-nav]');

        if (header) {
            var onScroll = function () {
                header.classList.toggle('is-scrolled', (global.pageYOffset || 0) > 8);
            };
            global.addEventListener('scroll', onScroll, { passive: true });
            onScroll();
        }

        if (!toggle || !nav) {
            return;
        }

        var setOpen = function (open) {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            nav.classList.toggle('is-open', open);
        };

        toggle.addEventListener('click', function () {
            setOpen(toggle.getAttribute('aria-expanded') !== 'true');
        });

        nav.addEventListener('click', function (event) {
            if (event.target.closest('a')) {
                setOpen(false);
            }
        });

        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && toggle.getAttribute('aria-expanded') === 'true') {
                setOpen(false);
                toggle.focus();
            }
        });

        global.addEventListener('resize', function () {
            if (global.innerWidth > 860) {
                setOpen(false);
            }
        });
    }

    /* ====================================================================== */
    /* 3. Accordéon FAQ                                                       */
    /* ====================================================================== */

    function initAccordions() {
        var groups = document.querySelectorAll('[data-accordion]');

        Array.prototype.forEach.call(groups, function (group) {
            var triggers = group.querySelectorAll('.accordion__trigger');

            Array.prototype.forEach.call(triggers, function (trigger) {
                trigger.addEventListener('click', function () {
                    var item = trigger.closest('.accordion__item');
                    var isOpen = trigger.getAttribute('aria-expanded') === 'true';

                    // Comportement d'accordéon : une seule réponse ouverte à la fois.
                    Array.prototype.forEach.call(triggers, function (other) {
                        if (other !== trigger) {
                            other.setAttribute('aria-expanded', 'false');
                            var otherItem = other.closest('.accordion__item');
                            if (otherItem) {
                                otherItem.classList.remove('is-open');
                            }
                        }
                    });

                    trigger.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
                    if (item) {
                        item.classList.toggle('is-open', !isOpen);
                    }
                });
            });
        });
    }

    /* ====================================================================== */
    /* 4. Filtres du catalogue                                                */
    /* ====================================================================== */

    function initFilters() {
        var form = document.querySelector('[data-filter-form]');
        if (!form) {
            return;
        }

        // Soumission automatique pour un usage fluide (le bouton reste dispo
        // pour une navigation sans JavaScript).
        var timer = null;
        var schedule = function () {
            if (timer) {
                global.clearTimeout(timer);
            }
            timer = global.setTimeout(function () {
                form.submit();
            }, 250);
        };

        Array.prototype.forEach.call(form.querySelectorAll('input[type="radio"], select'), function (control) {
            control.addEventListener('change', schedule);
        });

        var maxPrice = form.querySelector('#max-price');
        if (maxPrice) {
            maxPrice.addEventListener('change', schedule);
        }
    }

    /* ====================================================================== */
    /* 5. Comparateur                                                        */
    /* ====================================================================== */

    function initCompare() {
        var checkboxes = document.querySelectorAll('[data-compare-checkbox]');
        if (!checkboxes.length) {
            return;
        }

        var selection = [];
        var bar = null;
        var listEl = null;
        var messageEl = null;

        var createBar = function () {
            bar = document.createElement('div');
            bar.className = 'compare-bar';
            bar.setAttribute('role', 'region');
            bar.setAttribute('aria-label', 'Sélection du comparateur');
            bar.innerHTML =
                '<p class="compare-bar__label"><strong data-compare-count>0</strong> offre(s) sélectionnée(s) — maximum 3.</p>' +
                '<div class="compare-bar__actions">' +
                '<button type="button" class="btn btn--ghost btn--sm" data-compare-clear>Tout effacer</button>' +
                '<a class="btn btn--accent btn--sm" data-compare-link href="comparaison.php">Comparer</a>' +
                '</div>';

            listEl = document.createElement('div');
            listEl.className = 'compare-bar__actions';
            listEl.style.width = '100%';
            listEl.style.marginTop = '8px';

            messageEl = document.createElement('p');
            messageEl.className = 'form-error';
            messageEl.setAttribute('role', 'status');
            messageEl.style.width = '100%';

            bar.appendChild(listEl);
            bar.appendChild(messageEl);
            document.body.appendChild(bar);

            bar.querySelector('[data-compare-clear]').addEventListener('click', function () {
                selection = [];
                Array.prototype.forEach.call(checkboxes, function (checkbox) {
                    checkbox.checked = false;
                    var card = checkbox.closest('[data-offer-card]');
                    if (card) {
                        card.classList.remove('is-selected');
                    }
                });
                render();
            });
        };

        var render = function () {
            if (!bar) {
                if (selection.length === 0) {
                    return;
                }
                createBar();
            }

            bar.querySelector('[data-compare-count]').textContent = String(selection.length);
            bar.querySelector('[data-compare-link]').setAttribute('href', buildCompareUrl(selection));

            listEl.innerHTML = '';
            selection.forEach(function (ref) {
                var chip = document.createElement('span');
                chip.className = 'chip';
                chip.textContent = ref;
                listEl.appendChild(chip);
            });

            Array.prototype.forEach.call(checkboxes, function (checkbox) {
                var card = checkbox.closest('[data-offer-card]');
                if (card) {
                    card.classList.toggle('is-selected', selection.indexOf(checkbox.value) !== -1);
                }
            });

            if (messageEl) {
                messageEl.textContent = '';
                messageEl.classList.remove('is-visible');
            }
        };

        Array.prototype.forEach.call(checkboxes, function (checkbox) {
            checkbox.addEventListener('change', function () {
                var result = toggleSelection(selection, checkbox.value, MAX_COMPARE);

                if (result.rejected) {
                    checkbox.checked = false;
                    selection = result.selection;
                    render();
                    if (messageEl) {
                        messageEl.textContent = result.message;
                        messageEl.classList.add('is-visible');
                    }
                    return;
                }

                selection = result.selection;
                render();
            });
        });
    }

    /* ====================================================================== */
    /* 6. Questionnaire (wizard)                                             */
    /* ====================================================================== */

    function initWizard() {
        var form = document.querySelector('[data-wizard]');
        if (!form) {
            return;
        }

        var steps = Array.prototype.slice.call(form.querySelectorAll('.wizard__step'));
        var prevBtn = form.querySelector('[data-prev]');
        var nextBtn = form.querySelector('[data-next]');
        var submitBtn = form.querySelector('[data-submit]');
        var loading = form.querySelector('[data-loading]');
        var statusBox = form.querySelector('[data-form-status]');
        var progressFill = document.querySelector('[data-progress-fill]');
        var currentLabel = document.querySelector('[data-step-current]');
        var nameLabel = document.querySelector('[data-step-name]');
        var announce = document.querySelector('[data-step-announce]');
        var dots = Array.prototype.slice.call(document.querySelectorAll('.wizard__step-dot'));
        var summary = document.querySelector('[data-summary]');

        var current = 0;

        var clearErrors = function () {
            Array.prototype.forEach.call(form.querySelectorAll('.form-error'), function (error) {
                error.textContent = '';
                error.classList.remove('is-visible');
            });
            Array.prototype.forEach.call(form.querySelectorAll('[aria-invalid="true"]'), function (field) {
                field.removeAttribute('aria-invalid');
            });
        };

        var showErrors = function (errors) {
            errors.forEach(function (error) {
                var target = form.querySelector('[data-error-for="' + error.field + '"]');
                if (target) {
                    target.textContent = error.message;
                    target.classList.add('is-visible');
                }
                var input = form.querySelector('[name="' + error.field + '"]');
                if (input) {
                    input.setAttribute('aria-invalid', 'true');
                }
            });

            var first = form.querySelector('[aria-invalid="true"]');
            if (first && typeof first.focus === 'function') {
                first.focus();
            }
        };

        var updateSummary = function () {
            if (!summary) {
                return;
            }
            var values = collectAnswers(form);
            var usageLabels = {
                browsing: 'Navigation web',
                streaming: 'Streaming vidéo',
                gaming: 'Jeux en ligne',
                video_calls: 'Appels vidéo',
                remote_work: 'Télétravail',
                downloads: 'Téléchargements'
            };

            var rows = [
                ['Budget mensuel', values.budget ? values.budget + ' TND' : '—'],
                ['Technologie', values.technology ? values.technology : 'Aucune préférence'],
                ['Personnes', values.household_size ? values.household_size : '—'],
                ['Usages', values.uses.length
                    ? values.uses.map(function (u) { return usageLabels[u] || u; }).join(', ')
                    : '—'],
                ['Appareils', values.devices ? values.devices : '—'],
                ['Priorité', values.priority ? values.priority : '—']
            ];

            summary.innerHTML = rows.map(function (row) {
                return '<div class="wizard__summary-row"><dt>' + row[0] + '</dt><dd>' + row[1] + '</dd></div>';
            }).join('');
        };

        var render = function () {
            steps.forEach(function (step, index) {
                step.classList.toggle('is-active', index === current);
            });

            if (prevBtn) {
                prevBtn.hidden = current === 0;
            }
            if (nextBtn) {
                nextBtn.hidden = current === steps.length - 1;
            }
            if (submitBtn) {
                submitBtn.hidden = current !== steps.length - 1;
            }

            var percent = steps.length > 1 ? (current / (steps.length - 1)) * 100 : 100;
            if (progressFill) {
                progressFill.style.width = percent + '%';
            }
            if (currentLabel) {
                currentLabel.textContent = String(current + 1);
            }
            if (nameLabel) {
                nameLabel.textContent = STEP_NAMES[current] || '';
            }
            if (announce) {
                announce.textContent = 'Étape ' + (current + 1) + ' sur ' + steps.length + ' : ' + (STEP_NAMES[current] || '');
            }

            dots.forEach(function (dot, index) {
                dot.classList.toggle('is-done', index < current);
                dot.classList.toggle('is-current', index === current);
            });

            if (current === steps.length - 1) {
                updateSummary();
            }

            var active = steps[current];
            if (active) {
                var focusable = active.querySelector('input, select, textarea');
                if (focusable && typeof focusable.focus === 'function') {
                    focusable.focus({ preventScroll: true });
                }
            }
        };

        var validateCurrent = function () {
            var values = collectAnswers(form);
            return validateStep(current + 1, values);
        };

        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                clearErrors();
                var errors = validateCurrent();
                if (errors.length) {
                    showErrors(errors);
                    return;
                }
                if (current < steps.length - 1) {
                    current += 1;
                    render();
                }
            });
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                clearErrors();
                if (current > 0) {
                    current -= 1;
                    render();
                }
            });
        }

        // Navigation au clavier entre les champs d'une même étape.
        form.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter') {
                return;
            }
            var tag = event.target.tagName;
            if (tag !== 'INPUT' || event.target.type === 'submit') {
                return;
            }
            var active = steps[current];
            if (!active || !active.contains(event.target)) {
                return;
            }
            if (event.target.type === 'number') {
                event.preventDefault();
                if (current < steps.length - 1) {
                    current += 1;
                    render();
                }
            }
        });

        form.addEventListener('input', function () {
            if (current === steps.length - 1) {
                updateSummary();
            }
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            var values = collectAnswers(form);
            var errors = validateAll(values);

            clearErrors();
            if (errors.length) {
                showErrors(errors);
                var stepIndex = 0;
                for (var i = 1; i <= steps.length; i += 1) {
                    if (validateStep(i, values).length) {
                        stepIndex = i - 1;
                        break;
                    }
                }
                current = stepIndex;
                render();
                return;
            }

            if (loading) {
                loading.classList.add('is-visible');
            }
            if (submitBtn) {
                submitBtn.classList.add('is-loading');
            }
            if (statusBox) {
                statusBox.innerHTML = '';
            }

            fetch('recommend.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-Token': csrfToken()
                },
                body: JSON.stringify({
                    budget: values.budget,
                    technology: values.technology,
                    household_size: values.household_size,
                    uses: values.uses,
                    devices: values.devices,
                    priority: values.priority
                })
            })
                .then(function (response) {
                    return response.json().then(function (payload) {
                        return { ok: response.ok, status: response.status, payload: payload };
                    }).catch(function () {
                        return { ok: false, status: response.status, payload: null };
                    });
                })
                .then(function (result) {
                    if (result.payload && result.payload.success) {
                        global.location.href = 'resultats.php';
                        return;
                    }

                    var message = 'La recommandation n\'a pas pu être calculée. Merci de réessayer dans un instant.';
                    if (result.payload && result.payload.error && result.payload.error.message) {
                        message = result.payload.error.message;
                    } else if (result.status === 0) {
                        message = 'Connexion impossible : vérifiez votre connexion réseau puis réessayez.';
                    }

                    if (statusBox) {
                        statusBox.innerHTML = '<div class="alert alert--error"><p>' + message + '</p></div>';
                    }
                    if (loading) {
                        loading.classList.remove('is-visible');
                    }
                    if (submitBtn) {
                        submitBtn.classList.remove('is-loading');
                    }
                })
                .catch(function () {
                    if (statusBox) {
                        statusBox.innerHTML =
                            '<div class="alert alert--error"><p>Connexion impossible : vérifiez votre connexion réseau puis réessayez.</p></div>';
                    }
                    if (loading) {
                        loading.classList.remove('is-visible');
                    }
                    if (submitBtn) {
                        submitBtn.classList.remove('is-loading');
                    }
                });
        });

        render();
    }

    /* ====================================================================== */
    /* 7. Formulaire de contact                                               */
    /* ====================================================================== */

    function initContactForm() {
        var form = document.querySelector('[data-contact-form]');
        if (!form) {
            return;
        }

        var statusBox = form.querySelector('[data-form-status]');
        var submitBtn = form.querySelector('[data-submit]');

        var clearErrors = function () {
            Array.prototype.forEach.call(form.querySelectorAll('.form-error'), function (error) {
                error.textContent = '';
                error.classList.remove('is-visible');
            });
            Array.prototype.forEach.call(form.querySelectorAll('[aria-invalid="true"]'), function (field) {
                field.removeAttribute('aria-invalid');
            });
        };

        var showFieldErrors = function (fields) {
            Object.keys(fields || {}).forEach(function (field) {
                var target = form.querySelector('[data-error-for="' + field + '"]');
                if (target) {
                    target.textContent = fields[field];
                    target.classList.add('is-visible');
                }
                var input = form.querySelector('[name="' + field + '"]');
                if (input) {
                    input.setAttribute('aria-invalid', 'true');
                }
            });
        };

        var validate = function () {
            var data = new FormData(form);
            var errors = {};

            var name = String(data.get('name') || '').trim();
            var email = String(data.get('email') || '').trim();
            var phone = String(data.get('phone') || '').trim();
            var message = String(data.get('message') || '').trim();

            if (name.length < 2) {
                errors.name = 'Indiquez votre nom (2 caractères minimum).';
            } else if (name.length > 120) {
                errors.name = 'Le nom ne doit pas dépasser 120 caractères.';
            }

            if (!email) {
                errors.email = 'Indiquez votre adresse e-mail.';
            } else if (email.length > 190) {
                errors.email = 'L\'adresse e-mail est trop longue (190 caractères maximum).';
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(email)) {
                errors.email = 'L\'adresse e-mail n\'est pas valide.';
            }

            if (phone && !/^[0-9+().\-\s]{6,30}$/.test(phone)) {
                errors.phone = 'Le numéro de téléphone contient des caractères non autorisés.';
            }

            if (message.length < 10) {
                errors.message = 'Votre message doit contenir au moins 10 caractères.';
            } else if (message.length > 2000) {
                errors.message = 'Votre message ne doit pas dépasser 2000 caractères.';
            }

            return errors;
        };

        form.addEventListener('submit', function (event) {
            event.preventDefault();

            clearErrors();
            var errors = validate();
            if (Object.keys(errors).length) {
                showFieldErrors(errors);
                if (statusBox) {
                    statusBox.innerHTML =
                        '<div class="alert alert--error"><p>Merci de corriger les champs signalés avant d\'envoyer votre demande.</p></div>';
                }
                var first = form.querySelector('[aria-invalid="true"]');
                if (first && typeof first.focus === 'function') {
                    first.focus();
                }
                return;
            }

            var data = new FormData(form);
            var payload = {
                name: data.get('name'),
                email: data.get('email'),
                phone: data.get('phone'),
                subject: data.get('subject'),
                message: data.get('message'),
                website: data.get('website'),
                rendered_at: data.get('rendered_at')
            };

            if (submitBtn) {
                submitBtn.classList.add('is-loading');
                submitBtn.disabled = true;
            }
            if (statusBox) {
                statusBox.innerHTML = '';
            }

            fetch('contact.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-Token': csrfToken()
                },
                body: JSON.stringify(payload)
            })
                .then(function (response) {
                    return response.json().then(function (body) {
                        return { ok: response.ok, status: response.status, body: body };
                    }).catch(function () {
                        return { ok: false, status: response.status, body: null };
                    });
                })
                .then(function (result) {
                    if (result.body && result.body.success) {
                        form.reset();
                        if (statusBox) {
                            statusBox.innerHTML =
                                '<div class="alert alert--success"><p><span class="alert__title">Demande envoyée</span>' +
                                (result.body.data.message || 'Votre demande a bien été enregistrée.') +
                                '</p></div>';
                        }
                        if (submitBtn) {
                            submitBtn.classList.remove('is-loading');
                            submitBtn.disabled = false;
                        }
                        return;
                    }

                    var error = result.body && result.body.error ? result.body.error : null;
                    if (error && error.fields) {
                        showFieldErrors(error.fields);
                    }
                    if (statusBox) {
                        statusBox.innerHTML =
                            '<div class="alert alert--error"><p>' +
                            (error && error.message ? error.message : 'Votre demande n\'a pas pu être envoyée. Merci de réessayer.') +
                            '</p></div>';
                    }
                    if (submitBtn) {
                        submitBtn.classList.remove('is-loading');
                        submitBtn.disabled = false;
                    }
                })
                .catch(function () {
                    if (statusBox) {
                        statusBox.innerHTML =
                            '<div class="alert alert--error"><p>Connexion impossible : votre demande n\'a pas été transmise. Merci de réessayer.</p></div>';
                    }
                    if (submitBtn) {
                        submitBtn.classList.remove('is-loading');
                        submitBtn.disabled = false;
                    }
                });
        });
    }

    /* ====================================================================== */
    /* 8. Initialisation                                                     */
    /* ====================================================================== */

    function init() {
        initHeader();
        initAccordions();
        initFilters();
        initCompare();
        initWizard();
        initContactForm();
    }

    /* Export pour les tests automatises (Node) ---------------------------- */
    var api = {
        validateStep: validateStep,
        validateAll: validateAll,
        collectAnswers: collectAnswers,
        toggleSelection: toggleSelection,
        buildCompareUrl: buildCompareUrl,
        toNumber: toNumber,
        MAX_COMPARE: MAX_COMPARE,
        USAGES: USAGES,
        PRIORITIES: PRIORITIES,
        TECHNOLOGIES: TECHNOLOGIES
    };

    if (typeof module !== 'undefined' && module.exports) {
        module.exports = api;
    }

    if (typeof global.TTSmartChoice === 'undefined') {
        global.TTSmartChoice = api;
    }

    if (typeof document !== 'undefined') {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }
    }
}(typeof window !== 'undefined' ? window : (typeof globalThis !== 'undefined' ? globalThis : this)));
