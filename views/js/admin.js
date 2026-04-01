/**
 * CustomerPaymentMethod - Admin JS v1.0.1
 * Compatible PS 1.7 / 8 / 9
 */
(function ($) {
    'use strict';

    /* ------------------------------------------------------------------ */
    /* Helpers                                                              */
    /* ------------------------------------------------------------------ */
    function showModalMsg($el, type, msg) {
        $el.removeClass('alert-success alert-danger alert-info alert-warning')
           .addClass('alert-' + type)
           .html(msg)
           .show();
    }

    /* ------------------------------------------------------------------ */
    /* Checkbox: seleccionar todos                                          */
    /* ------------------------------------------------------------------ */
    $(document).on('change', '#cpm-check-all', function () {
        $('.cpm-check-row').prop('checked', $(this).is(':checked'));
    });

    /* ------------------------------------------------------------------ */
    /* Abrir modal "Nueva asignación"                                       */
    /* ------------------------------------------------------------------ */
    function openModalNew() {
        resetAssignModal(true);
        $('#cpm-modal-title').html('<i class="icon-plus"></i> Nueva asignación');
        $('#cpm-modal-assign').modal('show');
    }

    $(document).on('click', '#cpm-btn-new, .cpm-btn-new-alt', openModalNew);

    /* ------------------------------------------------------------------ */
    /* Abrir modal "Editar"                                                 */
    /* ------------------------------------------------------------------ */
    $(document).on('click', '.cpm-btn-edit', function () {
        var $btn      = $(this);
        var idCustomer = $btn.data('id-customer');
        var firstname  = $btn.data('firstname');
        var lastname   = $btn.data('lastname');

        resetAssignModal(false);

        $('#cpm-modal-title').html('<i class="icon-pencil"></i> Editar asignación');
        $('#cpm-modal-id-customer').val(idCustomer);

        // Oculta buscador, muestra cliente ya seleccionado
        $('#cpm-customer-search-group').hide();
        $('#cpm-customer-selected-text').text(lastname + ', ' + firstname + ' (ID #' + idCustomer + ')');
        $('#cpm-customer-selected').show();

        $('#cpm-modal-payment-module').val($btn.data('module'));
        $('#cpm-modal-payment-id').val($btn.data('erp'));

        $('#cpm-modal-assign').modal('show');
    });

    /* ---- Botón "Cambiar" cliente dentro del modal ---- */
    $(document).on('click', '#cpm-customer-clear', function () {
        $('#cpm-modal-id-customer').val('');
        $('#cpm-customer-selected').hide();
        $('#cpm-customer-search-group').show();
        $('#cpm-customer-search').val('').focus();
    });

    function resetAssignModal(showSearch) {
        $('#cpm-modal-id-customer').val('');
        $('#cpm-modal-payment-module').val('');
        $('#cpm-modal-payment-id').val('');
        $('#cpm-customer-search').val('');
        $('#cpm-customer-results').hide().empty();
        $('#cpm-modal-message').hide();
        $('#cpm-customer-selected').hide();
        $('#cpm-customer-selected-text').text('');
        if (showSearch) {
            $('#cpm-customer-search-group').show();
        }
    }

    /* ------------------------------------------------------------------ */
    /* Búsqueda de cliente en tiempo real                                   */
    /* ------------------------------------------------------------------ */
    var searchTimer;

    $(document).on('input', '#cpm-customer-search', function () {
        clearTimeout(searchTimer);
        var q = $(this).val().trim();

        if (q.length < 2) {
            $('#cpm-customer-results').hide().empty();
            return;
        }

        searchTimer = setTimeout(function () {
            $.ajax({
                url     : CPM_AJAX_URL,
                method  : 'GET',
                data    : { action: 'searchCustomers', q: q, token: CPM_TOKEN },
                dataType: 'json',
                success : function (data) {
                    var $ul = $('#cpm-customer-results').empty();

                    if (!data || data.length === 0) {
                        $ul.append(
                            '<li class="list-group-item text-muted" style="padding:8px 12px;">' +
                            '<i class="icon-warning-sign"></i> Sin resultados para "' + $('<span>').text(q).html() + '"' +
                            '</li>'
                        ).show();
                        return;
                    }

                    $.each(data, function (i, c) {
                        var name  = c.lastname + ', ' + c.firstname;
                        var badge = c.payment_module
                            ? ' &nbsp;<span class="label label-info" style="font-size:10px;">' + $('<span>').text(c.payment_module).html() + '</span>'
                            : ' &nbsp;<span class="label label-default" style="font-size:10px;">Sin asignar</span>';

                        $ul.append(
                            $('<li>')
                                .addClass('list-group-item')
                                .css({ cursor: 'pointer', padding: '7px 12px' })
                                .html(
                                    '<strong>' + $('<span>').text(name).html() + '</strong>' +
                                    ' <small class="text-muted">— ' + $('<span>').text(c.email).html() + '</small>' +
                                    badge
                                )
                                .data('customer', c)
                        );
                    });

                    $ul.show();
                },
                error: function () {
                    $('#cpm-customer-results')
                        .html('<li class="list-group-item text-danger">Error al buscar. Inténtalo de nuevo.</li>')
                        .show();
                }
            });
        }, 300);
    });

    /* ---- Seleccionar cliente del dropdown ---- */
    $(document).on('click', '#cpm-customer-results li', function () {
        var c = $(this).data('customer');
        if (!c) return;

        $('#cpm-modal-id-customer').val(c.id_customer);
        $('#cpm-customer-results').hide().empty();
        $('#cpm-customer-search').val('');
        $('#cpm-customer-search-group').hide();

        var text = c.lastname + ', ' + c.firstname + ' — ' + c.email + ' (ID #' + c.id_customer + ')';
        $('#cpm-customer-selected-text').text(text);
        $('#cpm-customer-selected').show();

        // Pre-rellena si ya tenía método asignado
        if (c.payment_module) {
            $('#cpm-modal-payment-module').val(c.payment_module);
        }
        if (c.payment_id) {
            $('#cpm-modal-payment-id').val(c.payment_id);
        }
    });

    /* ---- Cerrar dropdown al click fuera ---- */
    $(document).on('click', function (e) {
        if (!$(e.target).closest('#cpm-customer-search, #cpm-customer-results').length) {
            $('#cpm-customer-results').hide();
        }
    });

    /* ------------------------------------------------------------------ */
    /* Auto-relleno de payment_id con id_module al cambiar el select       */
    /* El admin puede sobreescribir el valor en cualquier momento           */
    /* ------------------------------------------------------------------ */
    $(document).on('change', '#cpm-modal-payment-module', function () {
        var idModule = $(this).find(':selected').data('id-module');
        $('#cpm-modal-payment-id').val(idModule ? idModule : '');
    });

    $(document).on('change', '#cpm-bulk-module', function () {
        var idModule = $(this).find(':selected').data('id-module');
        $('#cpm-bulk-payment-id').val(idModule ? idModule : '');
    });

    /* ------------------------------------------------------------------ */
    /* Guardar desde modal (AJAX)                                           */
    /* ------------------------------------------------------------------ */
    $(document).on('click', '#cpm-modal-save', function () {
        var idCustomer    = $('#cpm-modal-id-customer').val();
        var paymentModule = $('#cpm-modal-payment-module').val();
        var erpId         = $('#cpm-modal-payment-id').val();
        var $msg          = $('#cpm-modal-message');

        if (!idCustomer) {
            showModalMsg($msg, 'danger', '<i class="icon-warning-sign"></i> Debes seleccionar un cliente.');
            return;
        }
        if (!paymentModule) {
            showModalMsg($msg, 'danger', '<i class="icon-warning-sign"></i> Debes seleccionar un método de pago.');
            return;
        }

        var $btn = $(this).prop('disabled', true).html('<i class="icon-spinner icon-spin"></i> Guardando...');

        $.ajax({
            url     : CPM_AJAX_URL,
            method  : 'POST',
            data    : {
                action         : 'saveAssignment',
                id_customer    : idCustomer,
                payment_module : paymentModule,
                payment_id : erpId,
                token          : CPM_TOKEN
            },
            dataType: 'json',
            success : function (resp) {
                if (resp.success) {
                    showModalMsg($msg, 'success', '<i class="icon-ok"></i> ' + resp.message);
                    setTimeout(function () { location.reload(); }, 700);
                } else {
                    showModalMsg($msg, 'danger', '<i class="icon-warning-sign"></i> ' + resp.message);
                    $btn.prop('disabled', false).html('<i class="icon-save"></i> Guardar');
                }
            },
            error: function () {
                showModalMsg($msg, 'danger', 'Error de conexión.');
                $btn.prop('disabled', false).html('<i class="icon-save"></i> Guardar');
            }
        });
    });

    /* ------------------------------------------------------------------ */
    /* Eliminar asignación                                                  */
    /* ------------------------------------------------------------------ */
    $(document).on('click', '.cpm-btn-delete', function () {
        var $btn = $(this);
        var name = $btn.data('name') || 'este cliente';

        if (!confirm('¿Eliminar la asignación de ' + name + '?\nEl cliente podrá ver todos los métodos o ninguno según la configuración.')) {
            return;
        }

        $.ajax({
            url     : CPM_AJAX_URL,
            method  : 'POST',
            data    : { action: 'deleteAssignment', id_customer: $btn.data('id-customer'), token: CPM_TOKEN },
            dataType: 'json',
            success : function (resp) {
                if (resp.success) {
                    $btn.closest('tr').fadeOut(300, function () {
                        $(this).remove();
                        // Actualiza badge de total
                        var $badge = $('.panel-heading .badge');
                        var n = parseInt($badge.text(), 10) - 1;
                        $badge.text(Math.max(0, n));
                    });
                } else {
                    alert('Error al eliminar la asignación.');
                }
            },
            error: function () { alert('Error de conexión.'); }
        });
    });

    /* ------------------------------------------------------------------ */
    /* Asignación masiva                                                    */
    /* ------------------------------------------------------------------ */
    $(document).on('click', '#cpm-btn-bulk', function () {
        var selected = getSelectedIds();
        var $msg     = $('#cpm-bulk-count');
        $('#cpm-bulk-module').val('');
        $('#cpm-bulk-payment-id').val('');
        $('#cpm-bulk-message').hide();

        if (selected.length === 0) {
            $msg.removeClass('alert-info').addClass('alert-warning')
                .html('<i class="icon-warning-sign"></i> No hay filas seleccionadas. Marca clientes en la tabla primero.');
        } else {
            $msg.removeClass('alert-warning').addClass('alert-info')
                .html('<i class="icon-info-sign"></i> Se actualizarán <strong>' + selected.length + '</strong> cliente(s).');
        }
        $('#cpm-modal-bulk').modal('show');
    });

    $(document).on('click', '#cpm-bulk-save', function () {
        var selected = getSelectedIds();
        var module   = $('#cpm-bulk-module').val();
        var erpId    = $('#cpm-bulk-payment-id').val();
        var $msg     = $('#cpm-bulk-message');

        if (selected.length === 0) {
            showModalMsg($msg, 'danger', 'No hay clientes seleccionados. Cierra y marca filas en la tabla.');
            return;
        }
        if (!module) {
            showModalMsg($msg, 'danger', 'Selecciona un método de pago.');
            return;
        }

        // Enviamos por formulario POST para aprovechar el postProcess del controller
        var $form = $('<form method="POST" action="' + CPM_AJAX_URL + '" style="display:none;"></form>');
        $form.append('<input type="hidden" name="token" value="' + CPM_TOKEN + '">');
        $form.append('<input type="hidden" name="submitBulkAssign" value="1">');
        $form.append('<input type="hidden" name="bulk_customers" value="' + selected.join(',') + '">');
        $form.append('<input type="hidden" name="bulk_payment_module" value="' + module + '">');
        $form.append('<input type="hidden" name="bulk_payment_id" value="' + erpId + '">');
        $('body').append($form);
        $form.submit();
    });

    function getSelectedIds() {
        var ids = [];
        $('.cpm-check-row:checked').each(function () { ids.push($(this).val()); });
        return ids;
    }

})(jQuery);
