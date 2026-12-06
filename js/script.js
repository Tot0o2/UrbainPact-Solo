// Active DataTables (en français) sur tout tableau portant la classe .datatable
$(function () {
    $('table.datatable').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/2.1.8/i18n/fr-FR.json' }
    });
});
