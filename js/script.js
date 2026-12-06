// Active DataTables (en français) sur tout tableau portant la classe .datatable
$(function () {
    $('table.datatable').DataTable({
        language: { url: 'https://cdn.datatables.net/plug-ins/2.1.8/i18n/fr-FR.json' }
    });
});

// Taille maximale d'un fichier (HTML5 n'a pas d'attribut pour ça) : message avant l'envoi, le serveur revérifie
$(document).on('change', 'input[type=file][data-taille-max]', function () {
    const trop = this.files[0] && this.files[0].size > this.dataset.tailleMax;
    this.setCustomValidity(trop ? 'Fichier trop lourd : ' + Math.floor(this.dataset.tailleMax / 1048576) + ' Mo au maximum.' : '');
    this.reportValidity();
});
