/**
 * JavaScript pour la page de gestion des clients
 * 
 * @package SuiviInterventions
 * @since 1.0.0
 */

(function($) {
    'use strict';

    const { __, _n, sprintf } = wp.i18n;

    /**
     * Échapper une chaîne avant insertion dans du HTML.
     */
    function escapeHtml(value) {
        return $('<div>').text(String(value)).html();
    }

    const ClientManagement = {
        
        /**
         * Initialisation
         */
        init: function() {
            this.bindEvents();
            this.initSearch();
            this.initFilters();
        },
        
        /**
         * Lier les événements
         */
        bindEvents: function() {
            // Sélection/Désélection rapide des clients
            $('#select-all-clients').on('click', this.selectAllClients);
            $('#deselect-all-clients').on('click', this.deselectAllClients);
            
            // Validation du formulaire d'assignation en lot
            $('#bulk-assignment-form').on('submit', this.validateBulkAssignment);
            
            // Mise à jour en temps réel
            $('input[name="suivdein_bulk_clients[]"]').on('change', this.updateBulkPreview);
            $('#bulk_project').on('change', this.updateBulkPreview);
            
            // Actions sur les cartes client
            $('.client-project-card').on('click', '.toggle-details', this.toggleClientDetails);
            
            // Recherche en temps réel
            let searchTimeout;
            $('#client-search').on('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(ClientManagement.performSearch, 300);
            });
        },
        
        /**
         * Sélectionner tous les clients
         */
        selectAllClients: function(e) {
            e.preventDefault();
            $('input[name="suivdein_bulk_clients[]"]').prop('checked', true);
            ClientManagement.updateBulkPreview();
        },
        
        /**
         * Désélectionner tous les clients
         */
        deselectAllClients: function(e) {
            e.preventDefault();
            $('input[name="suivdein_bulk_clients[]"]').prop('checked', false);
            ClientManagement.updateBulkPreview();
        },
        
        /**
         * Valider le formulaire d'assignation en lot
         */
        validateBulkAssignment: function(e) {
            const projectSelected = $('#bulk_project').val();
            const clientsSelected = $('input[name="suivdein_bulk_clients[]"]:checked').length;
            
            if (!projectSelected) {
                e.preventDefault();
                ClientManagement.showNotification(__('Veuillez sélectionner un projet.', 'suivi-des-interventions'), 'error');
                $('#bulk_project').focus();
                return false;
            }
            
            if (clientsSelected === 0) {
                e.preventDefault();
                ClientManagement.showNotification(__('Veuillez sélectionner au moins un client.', 'suivi-des-interventions'), 'error');
                return false;
            }
            
            // Confirmation
            const projectName = $('#bulk_project option:selected').text();
            const confirmMessage = sprintf(
                /* translators: %1$s: project name, %2$d: number of clients */
                _n('Êtes-vous sûr d\'assigner le projet "%1$s" à %2$d client ?', 'Êtes-vous sûr d\'assigner le projet "%1$s" à %2$d clients ?', clientsSelected, 'suivi-des-interventions'),
                projectName,
                clientsSelected
            );
            
            if (!confirm(confirmMessage)) {
                e.preventDefault();
                return false;
            }
            
            // Ajouter un loader
            const $submit = $(this).find('input[type="submit"]');
            $submit.prop('disabled', true).val(__('Assignation en cours...', 'suivi-des-interventions'));
            
            return true;
        },
        
        /**
         * Mettre à jour l'aperçu d'assignation en lot
         */
        updateBulkPreview: function() {
            const projectSelected = $('#bulk_project').val();
            const projectName = $('#bulk_project option:selected').text();
            const clientsSelected = $('input[name="suivdein_bulk_clients[]"]:checked');
            const clientCount = clientsSelected.length;
            
            let $preview = $('#bulk-assignment-preview');
            if (!$preview.length) {
                $('#bulk-assignment-form').append('<div id="bulk-assignment-preview" class="bulk-preview"></div>');
                $preview = $('#bulk-assignment-preview');
            }
            
            if (projectSelected && clientCount > 0) {
                let clientNames = [];
                clientsSelected.each(function() {
                    const label = $(this).closest('label').text().trim();
                    clientNames.push(label);
                });
                
                const previewHtml = `
                    <div class="preview-content">
                        <h4>${escapeHtml(__("Aperçu de l'assignation :", 'suivi-des-interventions'))}</h4>
                        <p><strong>${escapeHtml(__('Projet :', 'suivi-des-interventions'))}</strong> ${escapeHtml(projectName)}</p>
                        <p><strong>${escapeHtml(sprintf(__('Clients (%d) :', 'suivi-des-interventions'), clientCount))}</strong></p>
                        <ul class="preview-clients">
                            ${clientNames.map(name => `<li>${escapeHtml(name)}</li>`).join('')}
                        </ul>
                    </div>
                `;
                
                $preview.html(previewHtml).addClass('has-content');
            } else {
                $preview.html('').removeClass('has-content');
            }
        },
        
        /**
         * Basculer les détails d'un client
         */
        toggleClientDetails: function(e) {
            e.preventDefault();
            const $card = $(this).closest('.client-project-card');
            const $details = $card.find('.client-details');
            
            $details.slideToggle(200);
            $(this).text($details.is(':visible') ? __('Masquer détails', 'suivi-des-interventions') : __('Voir détails', 'suivi-des-interventions'));
        },
        
        /**
         * Initialiser la recherche
         */
        initSearch: function() {
            // Ajouter un champ de recherche si il n'existe pas
            if (!$('#client-search').length) {
                $('.si-client-projects-grid').before(`
                    <div class="search-filter-bar">
                        <input type="search" id="client-search" placeholder="${escapeHtml(__('Rechercher un client...', 'suivi-des-interventions'))}" />
                        <select id="project-filter">
                            <option value="">${escapeHtml(__('Tous les projets', 'suivi-des-interventions'))}</option>
                        </select>
                        <button type="button" id="reset-filters" class="button">${escapeHtml(__('Réinitialiser', 'suivi-des-interventions'))}</button>
                    </div>
                `);
                
                // Remplir le filtre des projets
                this.populateProjectFilter();
            }
        },
        
        /**
         * Remplir le filtre des projets
         */
        populateProjectFilter: function() {
            const projects = new Set();
            $('.project-name').each(function() {
                projects.add($(this).text());
            });
            
            const $filter = $('#project-filter');
            projects.forEach(project => {
                $filter.append($("<option>").val(project).text(project));
            });
        },
        
        /**
         * Initialiser les filtres
         */
        initFilters: function() {
            $('#project-filter').on('change', this.applyFilters);
            $('#reset-filters').on('click', this.resetFilters);
        },
        
        /**
         * Effectuer une recherche
         */
        performSearch: function() {
            const searchTerm = $('#client-search').val().toLowerCase();
            const projectFilter = $('#project-filter').val();
            
            $('.client-project-card').each(function() {
                const $card = $(this);
                const clientName = $card.find('h3').text().toLowerCase();
                const clientEmail = $card.find('.client-email').text().toLowerCase();
                const projects = $card.find('.project-name').map(function() {
                    return $(this).text();
                }).get();
                
                let showCard = true;
                
                // Filtre de recherche textuelle
                if (searchTerm) {
                    showCard = clientName.includes(searchTerm) || clientEmail.includes(searchTerm);
                }
                
                // Filtre par projet
                if (showCard && projectFilter) {
                    showCard = projects.includes(projectFilter);
                }
                
                $card.toggle(showCard);
            });
            
            // Mettre à jour le compteur
            ClientManagement.updateResultCount();
        },
        
        /**
         * Appliquer les filtres
         */
        applyFilters: function() {
            ClientManagement.performSearch();
        },
        
        /**
         * Réinitialiser les filtres
         */
        resetFilters: function() {
            $('#client-search').val('');
            $('#project-filter').val('');
            $('.client-project-card').show();
            ClientManagement.updateResultCount();
        },
        
        /**
         * Mettre à jour le compteur de résultats
         */
        updateResultCount: function() {
            const total = $('.client-project-card').length;
            const visible = $('.client-project-card:visible').length;
            
            let $counter = $('#results-counter');
            if (!$counter.length) {
                $('.si-client-projects-grid').before('<div id="results-counter"></div>');
                $counter = $('#results-counter');
            }
            
            if (visible === total) {
                /* translators: %d: number of clients */
                $counter.html($('<p></p>').text(sprintf(_n('%d client affiché', '%d clients affichés', total, 'suivi-des-interventions'), total)));
            } else {
                /* translators: %1$d: visible clients, %2$d: total clients */
                $counter.html($('<p></p>').text(sprintf(_n('%1$d client affiché sur %2$d', '%1$d clients affichés sur %2$d', visible, 'suivi-des-interventions'), visible, total)));
            }
        },
        
        /**
         * Afficher une notification
         */
        showNotification: function(message, type = 'info') {
            const $notification = $(`
                <div class="notice notice-${type} is-dismissible si-notification">
                    <p>${escapeHtml(message)}</p>
                </div>
            `);
            
            $('.wrap h1').after($notification);
            
            // Auto-suppression après 5 secondes
            setTimeout(function() {
                $notification.fadeOut(300, function() {
                    $(this).remove();
                });
            }, 5000);
        },
        
        /**
         * Mise à jour AJAX des projets client
         */
        updateClientProjects: function(clientId, projectIds) {
            $.post(suivdeinClientManagement.ajaxurl, {
                action: 'suivdein_update_client_projects',
                nonce: suivdeinClientManagement.nonce,
                client_id: clientId,
                project_ids: projectIds
            })
            .done(function(response) {
                if (response.success) {
                    ClientManagement.showNotification(suivdeinClientManagement.strings.success_update, 'success');
                } else {
                    ClientManagement.showNotification(suivdeinClientManagement.strings.error_update, 'error');
                }
            })
            .fail(function() {
                ClientManagement.showNotification(suivdeinClientManagement.strings.error_update, 'error');
            });
        }
    };
    
    // Initialiser au chargement du DOM
    $(document).ready(function() {
        ClientManagement.init();
    });
    
    // Exposer globalement si nécessaire
    window.SIClientManagement = ClientManagement;
    
})(jQuery);
