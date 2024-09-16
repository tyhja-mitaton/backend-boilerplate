$(document).ready(function () {
    //  gridviewPagination
    $('.gridviewPagination').click(function () {
        $.cookie('pagination_' + $(this).closest('.dropdown-menu').data('id'), $(this).attr('data-size'), {
            path: '/',
            expires: 30
        });
        $('#pagination_count').html($(this).attr('data-size'));
        $(this).parent().click();
        $('#crud_overlay').show();
        $.pjax.reload({container: '#crud-pjax', timeout: 50000});
        $(document).on("pjax:beforeSend", "#crud-pjax", function (event) {
            $('#crud_overlay').show();
        });
        $(document).on("pjax:success", "#crud-pjax", function (event) {
            $('#crud_overlay').hide();
        });
        return false;
    });

    //  pjax-gridview
    if ($('.pjax-gridview').length) {
        updateGrid('.pjax-gridview');
        $('.pjax-gridview').on('pjax:end', function (e) {
            updateGrid(e.target);
        });
    }
    //  detail-view
    if ($('.pjax-detailview').length) {
        updateGrid('.pjax-detailview');
        $('.pjax-detailview').on('pjax:end', function (e) {
            updateGrid(e.target);
        });
    }
});

function updateGrid(target) {
    $('.editable').editable({
        emptytext: 'Не указано',
        //disabled: $.cookie('name')===null,
        /*source: [
            {value: '-1', text: 'Нет статуса'},
            {value: '0', text: 'Отказ'},
            {value: '1', text: 'Перезвонить в ближайшее время'},
            {value: '2', text: 'Перезвонить в течение месяца'},
            {value: '3', text: 'Перезвонить не раньше, чем через месяц'},
            {value: '5', text: 'Отправлено КП'},
            {value: '4', text: 'Заказ принят'}
        ],*/
        success: function () {
            $.pjax.reload({container: '#' + $(target).attr('id')});
        }
    });
    $('.editable2').editable({
        emptytext: 'Добавить паттерн',
        //disabled: $.cookie('name')===null,
        /*source: [
            {value: '-1', text: 'Нет статуса'},
            {value: '0', text: 'Отказ'},
            {value: '1', text: 'Перезвонить в ближайшее время'},
            {value: '2', text: 'Перезвонить в течение месяца'},
            {value: '3', text: 'Перезвонить не раньше, чем через месяц'},
            {value: '5', text: 'Отправлено КП'},
            {value: '4', text: 'Заказ принят'}
        ],*/
        success: function () {
            $.pjax.reload({container: '#' + $(target).attr('id')});
        }
    });

    $('.editable3').editable({
        emptytext: 'Указать причину отклонения',
        //disabled: $.cookie('name')===null,
        /*source: [
            {value: '-1', text: 'Нет статуса'},
            {value: '0', text: 'Отказ'},
            {value: '1', text: 'Перезвонить в ближайшее время'},
            {value: '2', text: 'Перезвонить в течение месяца'},
            {value: '3', text: 'Перезвонить не раньше, чем через месяц'},
            {value: '5', text: 'Отправлено КП'},
            {value: '4', text: 'Заказ принят'}
        ],*/
        success: function () {
            $.pjax.reload({container: '#' + $(target).attr('id')});
        }
    });
    if ($('.pjax-gridview').length) {
        //Holder.run();
        setTimeout(function () {
            var data = $('.grid-view').yiiGridView('getSelectedRows');
            if (data.length) {
                $('.gridviewActions').removeClass('disabled');
            } else {
                $('.gridviewActions').addClass('disabled');
            }
        });
    }
    $('input[type="checkbox"]').change(function () {
        var data = $('.grid-view').yiiGridView('getSelectedRows');
        if (data.length) {
            $('.gridviewActions').removeClass('disabled');
        } else {
            $('.gridviewActions').addClass('disabled');
        }
    });

    window.canClick = true;
    $('.cbColumn').click(function () {
        if (!$(this).find('input').is(':hover')) {
            if (!$(this).find('input').prop('checked')) {
                $(this).find('input').prop('checked', true);
            } else {
                $(this).find('input').prop('checked', false);
            }
            $(this).find('input').change();
            if ($(this).find('input').hasClass('select-on-check-all')) {
                if (canClick) {
                    canClick = false;
                    $(this).find('input').click();
                    canClick = true;
                }
            }
        }
    });

    $('.fancybox').fancybox({
        touch: false
    });

    $('.fancybox-iframe').fancybox({
        'type': 'iframe',
        'width': 400,
    });

    $('.kind').each(function () {
        if ($(this).data('kind')) {
            $(this).closest('tr').addClass('success');
        } else {
            $(this).closest('tr').addClass('danger');
        }
    });

    if (true || $.cookie('asJson') == 1) {
        $('.json-renderer').each(function () {
            if ($(this).text()) {
                var json = eval('(' + $(this).text() + ')');
                $(this).html('');
                $(this).jsonViewer(json, {
                    collapsed: $(this).data('big'),
                    rootCollapsable: $(this).hasClass('json-rootCollapsable') || ($(this).hasClass('json-rootCollapsableIfBig') && $(this).data('big')),
                    withQuotes: false,
                    withLinks: true
                });
            }
        });
    }
}
