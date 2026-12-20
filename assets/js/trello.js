$( function() {
    const board = $('.task-board');
    const lists = board.find('ul[id^="sort"]');
    lists.sortable({
        connectWith: ".sortable",
        receive: function (e, ui) {
            const statusId = $(this).data('status-id');
            const itemId = ui.item.data('item-id');
            lists.sortable('disable');
            $.ajax({
                url: 'trellostatus.php',
                method: 'POST',
                dataType: 'json',
                data: { statusId, itemId, XOOPS_TOKEN_REQUEST: board.attr('data-token') }
            }).done(function (response) {
                board.attr('data-token', response.token);
                lists.sortable('enable');
            }).fail(function () {
                window.location.reload();
            });
        }
    }).disableSelection();
} );
