/**
 * @file carte.js
 * @brief Cartes Leaflet avec les tuiles OpenStreetMap : carte des signalements (liste)
 * et choix de la position au clic (formulaire). À charger après leaflet.js.
 */

// Centre de Bayonne
const BAYONNE = [43.4929, -1.4748];

/** Crée une carte centrée sur Bayonne dans l'élément el, avec l'attribution exigée par OpenStreetMap. */
function creerCarte(el) {
    const carte = L.map(el).setView(BAYONNE, 13);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">Contributeurs OpenStreetMap</a>'
    }).addTo(carte);
    return carte;
}

// Liste : un marqueur par signalement visible (la liste est déjà filtrée par le serveur selon les droits)
document.querySelectorAll('.carte-signalements').forEach(function (el) {
    const carte = creerCarte(el);
    JSON.parse(el.dataset.points).forEach(function (p) {
        // popup construite avec textContent : un titre contenant du HTML reste du texte (anti-XSS)
        const lien = document.createElement('a');
        lien.href = 'index.php?controleur=signalement&methode=afficher&id=' + encodeURIComponent(p.id);
        lien.textContent = p.titre;
        const popup = document.createElement('div');
        popup.append(lien, document.createElement('br'), p.categorie);
        L.marker([p.lat, p.lon]).bindPopup(popup).addTo(carte);
    });
});

// Formulaire : un clic sur la carte remplit latitude et longitude ; une saisie à la main déplace le marqueur
document.querySelectorAll('.carte-position').forEach(function (el) {
    const lat = document.getElementById('latitude');
    const lon = document.getElementById('longitude');
    const carte = creerCarte(el);
    let marqueur = null;

    function placer() {
        if (lat.value === '' || lon.value === '' || !lat.checkValidity() || !lon.checkValidity()) {
            return;
        }
        const pos = [lat.value, lon.value];
        marqueur ? marqueur.setLatLng(pos) : marqueur = L.marker(pos).addTo(carte);
    }

    carte.on('click', function (e) {
        const pos = e.latlng.wrap(); // longitude ramenée entre -180 et 180
        lat.value = pos.lat.toFixed(6);
        lon.value = pos.lng.toFixed(6);
        placer();
    });
    lat.addEventListener('change', placer);
    lon.addEventListener('change', placer);
    placer();
    if (marqueur) {
        carte.setView(marqueur.getLatLng(), 16);
    }
});
