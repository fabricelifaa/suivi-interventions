/**
 * Scripts JavaScript pour l'administration du plugin Fab2dev Intervention Tracker
 *
 * @package SuiviInterventions
 * @since 1.0.0
 */

(function ($) {
  "use strict";

  const { __, _n, sprintf } = wp.i18n;

  // Objet principal du plugin
  const SuiviInterventions = {
    /**
     * Initialisation
     */
    init: function () {
      this.bindEvents();
      this.initProgressBars();
      this.initFilters();
      this.initValidation();
      this.initTooltips();
    },

    /**
     * Lier les événements
     */
    bindEvents: function () {
      // Filtres en temps réel
      $("#the-list").on(
        "click",
        ".quota-progress-container",
        this.showQuotaDetails
      );

      // Validation des formulaires
      $("form").on("submit", this.validateForms);

      // Auto-refresh des barres de progression
      setInterval(this.updateProgressBars, 30000); // Toutes les 30 secondes

      // Gestion des filtres de date
      $('input[name="suivdein_date_from"], input[name="suivdein_date_to"]').on(
        "change",
        this.validateDateRange
      );

      // Recherche en temps réel
      let searchTimeout;
      $("#post-search-input").on("input", function () {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(SuiviInterventions.performSearch, 500);
      });
    },

    /**
     * Initialiser les barres de progression
     */
    initProgressBars: function () {
      $(".quota-progress-fill").each(function () {
        const $fill = $(this);
        const width = $fill.data("width") || $fill.css("width");

        // Animation d'apparition
        $fill.css("width", "0%");
        setTimeout(function () {
          $fill.css("width", width);
        }, 100);
      });

      // Ajouter des tooltips
      $(".quota-progress-container").each(function () {
        const $container = $(this);
        const $text = $container.find(".quota-text");

        if ($text.length) {
          $container.attr("title", $text.text());
        }
      });
    },

    /**
     * Initialiser les filtres
     */
    initFilters: function () {
      // Sauvegarder les filtres dans le localStorage (si disponible et autorisé)
      const savedFilters = this.getSavedFilters();

      if (savedFilters) {
        $('select[name="suivdein_status"]').val(savedFilters.status);
        $('select[name="suivdein_projet_filter"]').val(savedFilters.projet);
        $('input[name="suivdein_date_from"]').val(savedFilters.dateFrom);
        $('input[name="suivdein_date_to"]').val(savedFilters.dateTo);
      }

      // Sauvegarder les filtres lors des changements
      $(
        'select[name="suivdein_status"], select[name="suivdein_projet_filter"], input[name="suivdein_date_from"], input[name="suivdein_date_to"]'
      ).on("change", function () {
        SuiviInterventions.saveFilters();
      });

      // Bouton pour réinitialiser les filtres
      this.addResetFiltersButton();
    },

    /**
     * Initialiser la validation
     */
    initValidation: function () {
      // Validation des dates d'intervention
      $('input[name="suivdein_date_intervention"]').on("change", function () {
        const selectedDate = new Date($(this).val());
        const today = new Date();
        const $warning = $("#date-warning");

        // Supprimer l'ancien avertissement
        $warning.remove();

        if (selectedDate > today) {
          $(this).after(
            $('<p id="date-warning" style="color: #856404; font-size: 12px; margin-top: 5px;"></p>').text('⚠ ' + suivdeinAdminError.futureDateMsg)
          );
        }
      });

      // Validation des quotas
      $('input[name="suivdein_quota"]').on("input", function () {
        const value = parseInt($(this).val());
        const $feedback = $("#quota-feedback");

        $feedback.remove();

        if (value < 0) {
          $(this).val(0);
        } else if (value > 1000) {
          $(this).after(
            $('<p id="quota-feedback" style="color: #d63384; font-size: 12px; margin-top: 5px;"></p>').text('⚠ ' + __('This quota seems very high. Are you sure?', 'fab2dev-intervention-tracker'))
          );
        }
      });
    },

    /**
     * Initialiser les tooltips
     */
    initTooltips: function () {
      // Créer des tooltips personnalisés
      $("[title]").each(function () {
        const $element = $(this);
        const title = $element.attr("title");

        $element
          .removeAttr("title")
          .on("mouseenter", function () {
            SuiviInterventions.showTooltip($(this), title);
          })
          .on("mouseleave", function () {
            SuiviInterventions.hideTooltip();
          });
      });
    },

    /**
     * Afficher les détails du quota
     */
    showQuotaDetails: function (e) {
      e.preventDefault();

      const $container = $(this);
      const $details = $container.find(".quota-details");

      if ($details.length) {
        $details.slideToggle(200);
      } else {
        // Créer et afficher les détails
        const quotaText = $container.find(".quota-text").text();
        // Extraire les nombres (restant/quota, pourcentage) sans dépendre de la langue.
        const numbers = quotaText.match(/((\d+)\/\d+)\D+([\d.,]+)\s*%/);
        const detailsHtml =
          '<div class="quota-details" style="margin-top: 8px; padding: 8px; background: #f8f9fa; border-radius: 4px; font-size: 11px; border-left: 3px solid #0073aa;">' +
          "<strong>" + __('Details:', 'fab2dev-intervention-tracker') + "</strong><br>" +
          (numbers
            ? numbers[1] +
              "<br>• " + __('Remaining:', 'fab2dev-intervention-tracker') + " " + numbers[2] +
              "<br>• " + __('Percentage used:', 'fab2dev-intervention-tracker') + " " + numbers[3] + "%"
            : "") +
          "</div>";

        $container.append(detailsHtml);
        $container.find(".quota-details").slideDown(200);
      }
    },

    /**
     * Mettre à jour les barres de progression
     */
    updateProgressBars: function () {
      // Ne pas actualiser si l'utilisateur interagit avec la page
      if (
        document.hidden ||
        $(document.activeElement).is("input, select, textarea")
      ) {
        return;
      }

      $(".quota-progress-container").each(function () {
        const $container = $(this);
        // Ajouter une classe pour indiquer la mise à jour
        $container.addClass("updating");

        setTimeout(function () {
          $container.removeClass("updating");
        }, 1000);
      });
    },

    /**
     * Valider la plage de dates
     */
    validateDateRange: function () {
      const dateFrom = $('input[name="suivdein_date_from"]').val();
      const dateTo = $('input[name="suivdein_date_to"]').val();
      const $error = $("#date-range-error");

      $error.remove();

      if (dateFrom && dateTo && new Date(dateFrom) > new Date(dateTo)) {
        $('input[name="suivdein_date_to"]').after(
          $('<p id="date-range-error" style="color: #d63384; font-size: 12px; margin-top: 5px;"></p>').text('⚠ ' + __('The end date must be after the start date.', 'fab2dev-intervention-tracker'))
        );
      }
    },

    /**
     * Effectuer une recherche
     */
    performSearch: function () {
      const searchTerm = $("#post-search-input").val().toLowerCase();

      if (!searchTerm) {
        $("#the-list tr").show();
        return;
      }

      $("#the-list tr").each(function () {
        const $row = $(this);
        const text = $row.text().toLowerCase();

        if (text.includes(searchTerm)) {
          $row.show();
        } else {
          $row.hide();
        }
      });

      // Mettre à jour le compteur de résultats
      const visibleRows = $("#the-list tr:visible").length;
      $("#search-results-count").remove();
      $(".tablenav-pages").after(
        $('<span id="search-results-count" style="margin-left: 10px; color: #666;"></span>').text(
          "(" +
            /* translators: %d: number of results */
            sprintf(_n('%d result found', '%d results found', visibleRows, 'fab2dev-intervention-tracker'), visibleRows) +
            ")"
        )
      );
    },

    /**
     * Valider les formulaires
     */
    validateForms: function (e) {
      const $form = $(this);
      let isValid = true;

      // Validation des champs requis
      $form.find("[required]").each(function () {
        if (!$(this).val()) {
          $(this).addClass("error");
          isValid = false;
        } else {
          $(this).removeClass("error");
        }
      });

      if (!isValid) {
        e.preventDefault();
        SuiviInterventions.showNotification(
          __('Please fill in all required fields.', 'fab2dev-intervention-tracker'),
          "error"
        );
        return false;
      }

      // Ajouter un indicateur de chargement
      $form
        .find('input[type="submit"]')
        .prop("disabled", true)
        .after('<span class="loading-spinner"></span>');
    },

    /**
     * Ajouter le bouton de réinitialisation des filtres
     */
    addResetFiltersButton: function () {
      if ($(".reset-filters-btn").length) return;

      const resetButton =
        $('<button type="button" class="button reset-filters-btn" style="margin-left: 5px;"></button>').text(__('Reset', 'fab2dev-intervention-tracker'));
      // Uniquement dans la zone des filtres (pas à côté des actions groupées).
      $(".tablenav.top .actions").not(".bulkactions").first().append(resetButton);

      $(".reset-filters-btn").on("click", function () {
        $('select[name="suivdein_status"]').val("");
        $('select[name="suivdein_projet_filter"]').val("");
        $('input[name="suivdein_date_from"]').val("");
        $('input[name="suivdein_date_to"]').val("");
        $("#search-results-count").remove();
        $("#the-list tr").show();

        // Soumettre le formulaire pour appliquer les changements
        $("#posts-filter").submit();
      });
    },

    /**
     * Afficher une notification
     */
    showNotification: function (message, type = "info") {
      const $notification = $(
        '<div class="notice notice-' +
          type +
          ' is-dismissible si-notification"><p>' +
          message +
          "</p></div>"
      );
      $(".wrap h1").after($notification);

      // Auto-suppression après 5 secondes
      setTimeout(function () {
        $notification.fadeOut(300, function () {
          $(this).remove();
        });
      }, 5000);
    },

    /**
     * Afficher un tooltip
     */
    showTooltip: function ($element, text) {
      const $tooltip = $('<div class="si-tooltip"></div>').text(text);
      $("body").append($tooltip);

      const offset = $element.offset();
      const tooltipWidth = $tooltip.outerWidth();
      const left = offset.left + $element.outerWidth() / 2 - tooltipWidth / 2;
      const top = offset.top - $tooltip.outerHeight() - 10;

      $tooltip
        .css({
          position: "absolute",
          left: left + "px",
          top: top + "px",
          background: "#333",
          color: "white",
          padding: "8px 12px",
          borderRadius: "4px",
          fontSize: "12px",
          zIndex: 999999,
          whiteSpace: "nowrap",
        })
        .fadeIn(200);
    },

    /**
     * Masquer le tooltip
     */
    hideTooltip: function () {
      $(".si-tooltip").fadeOut(200, function () {
        $(this).remove();
      });
    },

    /**
     * Sauvegarder les filtres (en mémoire uniquement)
     */
    saveFilters: function () {
      // Stocker en mémoire pour la session en cours
      this.currentFilters = {
        status: $('select[name="suivdein_status"]').val(),
        projet: $('select[name="suivdein_projet_filter"]').val(),
        dateFrom: $('input[name="suivdein_date_from"]').val(),
        dateTo: $('input[name="suivdein_date_to"]').val(),
      };
    },

    /**
     * Récupérer les filtres sauvegardés
     */
    getSavedFilters: function () {
      return this.currentFilters || null;
    },

    /**
     * Utilitaires
     */
    utils: {
      /**
       * Debounce function
       */
      debounce: function (func, wait, immediate) {
        let timeout;
        return function () {
          const context = this;
          const args = arguments;
          const later = function () {
            timeout = null;
            if (!immediate) func.apply(context, args);
          };
          const callNow = immediate && !timeout;
          clearTimeout(timeout);
          timeout = setTimeout(later, wait);
          if (callNow) func.apply(context, args);
        };
      },

      /**
       * Formater une date
       */
      formatDate: function (date) {
        return new Intl.DateTimeFormat("fr-FR", {
          year: "numeric",
          month: "2-digit",
          day: "2-digit",
        }).format(new Date(date));
      },
    },
  };

  // Initialiser lors du chargement du DOM
  $(document).ready(function () {
    SuiviInterventions.init();

    // Validation côté client
    $("#post").submit(function (e) {
      var dateIntervention = $("#date_intervention").val();
      if (!dateIntervention) {
        e.preventDefault();
        if (suivdeinAdminError) {
          alert(suivdeinAdminError.msg);
        }
        $("#date_intervention").focus();
        return false;
      }
    });

    // Mettre à jour l'aperçu du statut
    $("#intervention_terminee")
      .change(function () {
        var $status = $(".intervention-status-preview");
        if (!$status.length) {
          $("#intervention_terminee")
            .parent()
            .append('<p class="intervention-status-preview"></p>');
          $status = $(".intervention-status-preview");
        }

        if ($(this).is(":checked")) {
          $status.html(
            `<strong style="color: green;">✓ ${suivdeinAdminError.quotaMsg}</strong>`
          );
        } else {
          $status.html(
            `<strong style="color: orange;">⏳ ${suivdeinAdminError.quotaPendingMsg}</strong>`
          );
        }
      })
      .trigger("change");

    //
    // Validation du quota
    $("#quota").on("input", function () {
      var value = parseInt($(this).val());
      if (value < 0) {
        $(this).val(0);
      }
    });

    // Validation de l'URL
    $("#projet_url").on("blur", function () {
      var url = $(this).val();
      if (url && !url.match(/^https?:\/\//)) {
        $(this).val("https://" + url);
      }
    });

    // Prévisualisation de l'expiration
    $("#date_expiration").on("change", function () {
      var selectedDate = new Date($(this).val());
      var today = new Date();
      var $preview = $("#expiration-preview");

      if (!$preview.length) {
        $(this).after(
          '<p id="expiration-preview" style="margin-top: 5px; font-size: 12px;"></p>'
        );
        $preview = $("#expiration-preview");
      }

      if (selectedDate && selectedDate > today) {
        var diffTime = Math.abs(selectedDate - today);
        var diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
        $preview.html(
          $('<strong style="color: green;"></strong>').text(
            "✓ " +
              /* translators: %d: number of days */
              sprintf(_n('Expires in %d day', 'Expires in %d days', diffDays, 'fab2dev-intervention-tracker'), diffDays)
          )
        );
      } else if (selectedDate && selectedDate <= today) {
        $preview.html(
          $('<strong style="color: red;"></strong>').text('⚠ ' + __('This date is already in the past', 'fab2dev-intervention-tracker'))
        );
      } else {
        $preview.html("");
      }
    });

    // Page profil utilisateur : projets autorisés du client.
    if (!$(".client-projets-list").length) {
      return;
    }

    $("#select-all-projets").on("click", function () {
      $(".projet-checkbox").prop("checked", true).trigger("change");
    });

    $("#deselect-all-projets").on("click", function () {
      $(".projet-checkbox").prop("checked", false).trigger("change");
    });

    $("#your-profile").on("submit", function (e) {
      if (
        $(".projet-checkbox:checked").length === 0 &&
        !window.confirm(suivdeinAdminError.noProjectConfirm)
      ) {
        e.preventDefault();
      }
    });

    $(".projet-checkbox").on("change", function () {
      updateClientProjectPreview();
    });

    function updateClientProjectPreview() {
      var selectedProjects = [];
      $(".projet-checkbox:checked").each(function () {
        var projectName = $(this).closest(".projet-item").find("strong").text();
        selectedProjects.push(projectName);
      });

      // console.log("Projets sélectionnés:", selectedProjects);

      var $preview = $("#client-project-preview");
      if (!$preview.length) {
        $(".client-projets-list").after(
          '<div id="client-project-preview" class="project-preview"></div>'
        );
        $preview = $("#client-project-preview");
      }

      if (selectedProjects.length > 0) {
        var $list = $("<ul></ul>");
        $.each(selectedProjects, function (i, name) {
          $("<li></li>").text(name).appendTo($list);
        });
        $preview
          .empty()
          .append(
            $("<h4></h4>").text(
              /* translators: %d: number of selected projects */
              sprintf(__('Selected projects (%d):', 'fab2dev-intervention-tracker'), selectedProjects.length)
            )
          )
          .append($list);
        $preview.addClass("has-projects");
      } else {
        $preview.html(
          $('<h4 style="color: #d63384;"></h4>').text('⚠ ' + __('No project selected - This client will not be able to see any interventions', 'fab2dev-intervention-tracker'))
        );
        $preview.removeClass("has-projects");
      }
    }

    // Initialiser la prévisualisation
    updateClientProjectPreview();
  });

  // Exposer l'objet globalement si nécessaire
  window.SuiviInterventions = SuiviInterventions;
})(jQuery);
