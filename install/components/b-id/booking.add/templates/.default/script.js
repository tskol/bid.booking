(function () {
    var templatePath = '/bitrix/components/b-id/booking.add/templates/.default';

    function loadCssOnce(href) {
        if (document.querySelector('link[href="' + href + '"]')) {
            return;
        }

        var link = document.createElement('link');
        link.rel = 'stylesheet';
        link.href = href;
        document.head.appendChild(link);
    }

    function hasJqueryUi($) {
        return !!(
            $ &&
            $.fn &&
            typeof $.fn.dialog === 'function' &&
            typeof $.fn.datepicker === 'function'
        );
    }

    function waitStableUi(callback, tries) {
        tries = tries || 0;

        var $ = window.jQuery;

        if (hasJqueryUi($)) {
            callback($);
            return;
        }

        if (tries > 40) {
            console.error('jQuery UI not appeared');
            return;
        }

        setTimeout(function () {
            waitStableUi(callback, tries + 1);
        }, 50);
    }

    function loadOwnJqueryUi(callback) {
        var script = document.createElement('script');

        script.src = templatePath + '/js/jquery-ui.min.js?v=' + Date.now();

        script.onload = function () {
            waitStableUi(callback);
        };

        script.onerror = function () {
            console.error('Cant load jQuery UI:', script.src);
        };

        document.head.appendChild(script);
    }

    function waitJquery() {
        if (!window.jQuery) {
            setTimeout(waitJquery, 50);
            return;
        }

        var $ = window.jQuery;

        loadCssOnce(templatePath + '/css/jquery-ui.min.css');

        if (hasJqueryUi($)) {
            initBooking($);
            return;
        }

        loadOwnJqueryUi(function ($ready) {
            initBooking($ready);
        });
    }

    waitJquery();

    function formattedDate(timestampMs) {
        var date = new Date(timestampMs);
        var day = date.getDate() < 10 ? '0' + date.getDate() : date.getDate();
        var month = date.getMonth() + 1 < 10 ? '0' + (date.getMonth() + 1) : date.getMonth() + 1;
        var year = date.getFullYear();

        return day + '.' + month + '.' + year;
    }

    function formattedTime(timestampMs) {
        var date = new Date(timestampMs);
        var hours = date.getHours() < 10 ? '0' + date.getHours() : date.getHours();
        var minutes = date.getMinutes() < 10 ? '0' + date.getMinutes() : date.getMinutes();

        return hours + ':' + minutes;
    }

    function getParam(key, sourceURL) {
        var s = sourceURL.match(new RegExp(key + '=([^&=]+)'));
        return s ? s[1] : false;
    }

    function initBooking($) {
        if (window.BID_BOOKING_INITED) {
            return;
        }

        if (!hasJqueryUi($)) {
            console.error('jQuery UI unavailable in initBooking');
            return;
        }

        window.BID_BOOKING_INITED = true;

        $(function () {
            var $bookings = $('#booking-1');

            if (!$bookings.length) {
                return;
            }

            var Dialogs = {
                $make: $('#booking-make'),
                $pay: $('#booking-pay'),
                $paid: $('#booking-paid')
            };

            var $booking = null;

            var orderFields = {
                inputs: {
                    $full_name: $('#bi-full-name'),
                    $phone: $('#bi-phone'),
                    $email: $('#bi-email'),
                    $more_info: $('#bi-more-info')
                },
                timeDate: function () {
                    return formattedDate(this.timestamp * 1000);
                },
                timeFrom: function () {
                    return formattedTime(this.timestamp * 1000);
                },
                timeTo: function () {
                    return formattedTime((this.timestamp + 3600) * 1000);
                },
                timestamp: 0,
                price: 0,
                section_id: parseInt($bookings.attr('data-section-id'), 10) || parseInt($('#section_id').val(), 10) || 0,
                booking_id: 0,
                payment_html: ''
            };

            var $tips = $('.validateTips');

            function isAnyDialogOpen() {
                return Dialogs.$make.is(':visible') ||
                    Dialogs.$pay.is(':visible') ||
                    Dialogs.$paid.is(':visible');
            }

            setInterval(function () {
                var urlParams = new URLSearchParams(window.location.search);
                var isEditMode = urlParams.get('bitrix_include_areas') === 'Y';

                if (!isEditMode && !isAnyDialogOpen()) {
                    location.reload();
                }
            }, 60000);

            function updateTips(t) {
                $tips.text(t).addClass('ui-state-highlight');

                setTimeout(function () {
                    $tips.removeClass('ui-state-highlight', 1500);
                }, 500);
            }

            function checkLength(o, n, min, max) {
                if (o.val().length > max || o.val().length < min) {
                    o.addClass('ui-state-error');
                    updateTips('Length of ' + n + ' must be between ' + min + ' and ' + max + '.');
                    return false;
                }

                return true;
            }

            function checkRegexp(o, regexp, n) {
                if (!(regexp.test(o.val()))) {
                    o.addClass('ui-state-error');
                    updateTips(n);
                    return false;
                }

                return true;
            }

            function clearBooking() {
                orderFields.booking_id = 0;

                $('#bi-full-name').val('');
                $('#bi-phone').val('');
                $('#bi-more-info').val('');
                $('input#paid').prop('checked', false);

                Dialogs.$make.find('.color-box').css('backgroundColor', 'inherit');
                Dialogs.$make.dialog('option', 'title', 'Бронирование');
            }

            function saveButton() {
                var bValid = true;

                bValid = bValid && checkLength(orderFields.inputs.$full_name, 'username', 3, 50);
                bValid = bValid && checkLength(orderFields.inputs.$phone, 'phone', 4, 16);

                if (orderFields.inputs.$email.length && orderFields.inputs.$email.val().length > 0) {
                    bValid = bValid && checkRegexp(
                        orderFields.inputs.$email,
                        /^([a-z0-9_\.-])+@[a-z0-9-]+\.([a-z]{2,4}\.)?[a-z]{2,4}$/i,
                        ''
                    );
                }

                if (!bValid) {
                    return;
                }

                $.ajax({
                    type: 'POST',
                    url: '/bitrix/components/b-id/booking.add/ajax/ajax_booking.php',
                    dataType: 'json',
                    data: {
                        ajax: true,
                        action: 'add',
                        id: orderFields.booking_id,
                        full_name: orderFields.inputs.$full_name.val(),
                        phone: orderFields.inputs.$phone.val(),
                        email: orderFields.inputs.$email.length ? orderFields.inputs.$email.val() : '',
                        timestamp: orderFields.timestamp,
                        section: orderFields.section_id,
                        more_info: orderFields.inputs.$more_info.val(),
                        color: $('.color-box').css('backgroundColor'),
                        paid: $('#booking-make #paid').prop('checked') ? 'y' : 'n'
                    },
                    success: function (data) {
                        if (!data || data.status !== 'success') {
                            console.log(data);
                            alert('Бронь не сохранена');
                            return;
                        }

                        if (Dialogs.$make.data('mode') !== 'EDIT') {
                            $booking
                                .removeClass('free')
                                .addClass('mine')
                                .find('div')
                                .text('Моя бронь');
                        } else {
                            window.location.reload();
                            return;
                        }

                        orderFields.booking_id = data.data.order_id;
                        orderFields.payment_html = data.data.payment_html;

                        if ($booking) {
                            $booking.attr('data-id', orderFields.booking_id).data('id', orderFields.booking_id);
                        }

                        if ($.cookie) {
                            $.cookie('_booking_pos_y', $(window).scrollTop());
                        }

                        Dialogs.$make.dialog('close');
                        Dialogs.$pay.dialog('open');
                    },
                    error: function (xhr) {
                        console.error(xhr.responseText);
                        alert('Ошибка запроса бронирования');
                    }
                });
            }

            function deleteButton() {
                $.ajax({
                    type: 'POST',
                    url: document.location.href,
                    dataType: 'json',
                    data: {
                        ajax: true,
                        action: 'delete',
                        id: orderFields.booking_id
                    },
                    success: function (data) {
                        if (data.status === 'success') {
                            Dialogs.$make.dialog('close');
                            window.location.reload();
                        } else {
                            alert("Can't remove this");
                        }
                    }
                });
            }

            Dialogs.$make.dialog({
                autoOpen: false,
                width: 400,
                modal: true,
                closeOnEscape: true,
                open: function () {
                    $(this).find('.date .value').text(
                        '(' + orderFields.timeFrom() + ' - ' + orderFields.timeTo() + ') ' + orderFields.timeDate()
                    );

                    $(this).find('.price .value').text(orderFields.price);

                    $('.ui-widget-overlay').off('click.bidBookingOverlay').on('click.bidBookingOverlay', function () {
                        Dialogs.$make.dialog('close');
                    });

                    var buttonsConfig = {};

                    if (parseInt(orderFields.booking_id, 10) > 0) {
                        buttonsConfig['Сохранить'] = function () {
                            saveButton();
                        };

                        buttonsConfig['Удалить'] = function () {
                            if (confirm('Вы действительно хотите удалить запись?')) {
                                deleteButton();
                            }
                        };
                    } else {
                        buttonsConfig['Забронировать'] = function () {
                            saveButton();
                        };
                    }

                    buttonsConfig['Отмена'] = function () {
                        $(this).dialog('close');
                    };

                    Dialogs.$make.dialog('option', 'buttons', buttonsConfig);
                }
            });

            Dialogs.$pay.dialog({
                autoOpen: false,
                width: 350,
                modal: true,
                closeOnEscape: true,
                buttons: {
                    'Закрыть': function () {
                        $(this).dialog('close');
                    }
                },
                open: function () {
                    $(this).find('.booking-id').text(orderFields.booking_id);

                    $('.ui-widget-overlay').off('click.bidBookingOverlay').on('click.bidBookingOverlay', function () {
                        Dialogs.$pay.dialog('close');
                    });
                }
            });

            Dialogs.$paid.dialog({
                autoOpen: false,
                width: 350,
                modal: true,
                closeOnEscape: true,
                buttons: {
                    'Закрыть': function () {
                        $(this).dialog('close');
                    }
                },
                open: function () {
                    $(this).find('.booking-id').text(orderFields.booking_id);

                    $('.ui-widget-overlay').off('click.bidBookingOverlay').on('click.bidBookingOverlay', function () {
                        Dialogs.$paid.dialog('close');
                    });
                }
            });

            function BookingFreeClick($cell) {
                $booking = $cell;

                orderFields.booking_id = 0;
                orderFields.price = parseInt($cell.attr('data-price'), 10) || 0;
                orderFields.timestamp = parseInt($cell.attr('data-timestamp'), 10) || 0;
                orderFields.section_id = parseInt($('#booking-1').attr('data-section-id'), 10) ||
                    parseInt($('#section_id').val(), 10) ||
                    0;

                clearBooking();
                Dialogs.$make.dialog('open');
            }

            function BookingMineClick($cell) {
                $booking = $cell;
                orderFields.booking_id = parseInt($cell.attr('data-id'), 10) || 0;

                if ($cell.hasClass('paid')) {
                    Dialogs.$paid.dialog('open');
                    return;
                }

                $.ajax({
                    type: 'POST',
                    url: document.location.href,
                    dataType: 'json',
                    data: {
                        ajax: 1,
                        action: 'get_payment',
                        order_id: orderFields.booking_id
                    },
                    success: function (data) {
                        if (data.status === 'ok') {
                            orderFields.payment_html = data.data;
                        }
                    }
                });

                Dialogs.$pay.dialog('open');
            }

            function BookingBusyClick($cell) {
                if (Dialogs.$make.data('mode') !== 'EDIT') {
                    return;
                }

                $booking = $cell;

                orderFields.price = parseInt($cell.attr('data-price'), 10) || 0;
                orderFields.timestamp = parseInt($cell.attr('data-timestamp'), 10) || 0;
                orderFields.booking_id = parseInt($cell.attr('data-id'), 10) || 0;

                $('#bi-full-name').val($cell.attr('data-full_name') || '');
                $('#bi-phone').val($cell.attr('data-phone') || '');
                $('#bi-more-info').val($cell.attr('data-more_info') || '');

                $('input#paid').prop('checked', $cell.attr('data-paid') === 'Y');

                var color = $cell.attr('data-color') || '';
                Dialogs.$make.find('.color-box').css('backgroundColor', color || 'inherit');

                Dialogs.$make.dialog('option', 'title', 'Бронь №' + orderFields.booking_id);
                Dialogs.$make.dialog('open');

                if ($cell.attr('data-edit') === 'N') {
                    var pane = Dialogs.$make.parent().find('.ui-dialog-buttonpane');
                    pane.find("button:contains('Сохранить')").remove();
                    pane.find("button:contains('Удалить')").remove();
                }
            }

            $(document).off('click.bidBookingFree').on('click.bidBookingFree', '#booking-1 .free', function () {
                BookingFreeClick($(this));
            });

            $(document).off('click.bidBookingMine').on('click.bidBookingMine', '#booking-1 .mine', function () {
                BookingMineClick($(this));
            });

            $(document).off('click.bidBookingBusy').on('click.bidBookingBusy', '#booking-1 .busy', function () {
                BookingBusyClick($(this));
            });

            var bookingId = getParam('ORDER_ID', document.location.href);

            if (parseInt(bookingId, 10) > 0) {
                $bookings.find('.mine').each(function () {
                    if (parseInt($(this).attr('data-id'), 10) === parseInt(bookingId, 10)) {
                        if ($.cookie && $.cookie('_booking_pos_y')) {
                            window.scrollTo(0, $.cookie('_booking_pos_y'));
                        }

                        $(this).trigger('click');
                    }
                });
            }

            if ($.datepicker) {
                $.datepicker.regional.ru = {
                    closeText: 'Закрыть',
                    prevText: '&#x3c;Пред',
                    nextText: 'След&#x3e;',
                    currentText: 'Сегодня',
                    monthNames: [
                        'Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь',
                        'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'
                    ],
                    monthNamesShort: [
                        'Январь', 'Февраль', 'Март', 'Апрель', 'Май', 'Июнь',
                        'Июль', 'Август', 'Сентябрь', 'Октябрь', 'Ноябрь', 'Декабрь'
                    ],
                    dayNames: ['воскресенье', 'понедельник', 'вторник', 'среда', 'четверг', 'пятница', 'суббота'],
                    dayNamesShort: ['вск', 'пнд', 'втр', 'срд', 'чтв', 'птн', 'сбт'],
                    dayNamesMin: ['Вс', 'Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб'],
                    weekHeader: 'Не',
                    dateFormat: 'dd.mm.yy',
                    firstDay: 1,
                    isRTL: false,
                    showMonthAfterYear: false,
                    yearSuffix: ''
                };

                $.datepicker.setDefaults($.datepicker.regional.ru);

                $('#datepicker').datepicker({
                    showOtherMonths: true,
                    selectOtherMonths: true,
                    changeMonth: true,
                    changeYear: true
                });
            }

            $('#datepicker').off('change.bidBookingDate').on('change.bidBookingDate', function () {
                var arr = $(this).val().split('.');
                var date = new Date(arr[2], arr[1] - 1, arr[0]);
                var timestamp = date.valueOf() / 1000 - date.getTimezoneOffset() * 60;
                var section_id = parseInt($('#booking-1').attr('data-section-id'), 10) ||
                    parseInt($('#section_id').val(), 10) ||
                    0;

                window.location.replace(
                    window.location.pathname +
                    '?SECTION_ID=' + encodeURIComponent(section_id) +
                    '&start_time=' + encodeURIComponent(timestamp) +
                    '#page-title'
                );
            });

            var dialog = $('#booking-make');
            var colorBox = dialog.find('.color-box');
            var colors = dialog.find('.color-items');

            colorBox.off('click.bidBookingColor').on('click.bidBookingColor', function () {
                if (!colors.is(':visible')) {
                    colors.css('display', 'inline').animate(100);
                }

                colorBox.hide();
            });

            colors.parent().off('mouseleave.bidBookingColor').on('mouseleave.bidBookingColor', function () {
                if (colors.is(':visible')) {
                    colors.hide();
                    colorBox.css('display', 'inline');
                }
            });

            colors.find('.color').off('click.bidBookingColor').on('click.bidBookingColor', function () {
                colors.hide();
                colorBox.css('backgroundColor', $(this).css('backgroundColor'));
                colorBox.css('display', 'inline');
            });
        });
    }
})();