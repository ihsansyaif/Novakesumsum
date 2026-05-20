<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WebGIS Desa Kalangan</title>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
        }
        h1 {
            text-align: center;
            padding: 15px;
            background: #1e3c72;
            color: white;
            font-size: 28px;
        }
        #map {
            width: 100%;
            height: 90vh;
        }
        .legend {
            background: white;
            padding: 12px 15px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            line-height: 25px;
        }
        .legend h4 {
            margin-bottom: 10px;
            color: #1e3c72;
        }
        .legend div {
            display: flex;
            align-items: center;
            margin-bottom: 5px;
            font-size: 14px;
        }
        .popup-table {
            border-collapse: collapse;
            width: 100%;
        }
        .popup-table td {
            padding: 6px;
            border-bottom: 1px solid #ddd;
            font-size: 13px;
        }
        .leaflet-popup-content-wrapper {
            border-radius: 12px;
        }
        .leaflet-popup-content {
            margin: 10px;
        }
        .leaflet-popup-tip {
            background: white;
        }
    </style>
</head>
<body>

<h1>WebGIS Desa Kalangan</h1>
<div id="map"></div>

<script>
    var map = L.map('map').setView([-7.6927013, 110.7196912], 16);

    var osm = L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap'
    }).addTo(map);

    var persil = L.tileLayer.wms("http://localhost:8080/geoserver/wms", {
        layers: "nurc:kalangan_persil_sip",
        format: "image/png",
        transparent: true,
        version: "1.1.1"
    }).addTo(map);

    L.control.scale().addTo(map);

    var baseMaps = {
        "OpenStreetMap": osm
    };

    var overlayMaps = {
        "Persil Tanah": persil
    };

    L.control.layers(baseMaps, overlayMaps).addTo(map);

    var legend = L.control({ position: 'bottomright' });
    
    legend.onAdd = function () {
        var div = L.DomUtil.create('div', 'legend');
        div.innerHTML = `
            <h4>Legenda</h4>
            <div><i style="background:#96cc61"></i> Hak Milik</div>
            <div><i style="background:#b57edc"></i> Hak Pakai</div>
            <div><i style="background:#4dd0e1"></i> Kosong</div>
        `;
        return div;
    };
    
    legend.addTo(map);

    map.on('click', function (e) {
        var url = getFeatureInfoUrl(e.latlng);
        console.log("Request URL:", url); // Debug URL
        fetch(url)
            .then(function (response) {
                if (!response.ok) {
                    throw new Error("Network response was not ok");
                }
                return response.json();
            })
            .then(function (data) {
                console.log(data); // Debug response
                if (data.features.length > 0) {
                    var props = data.features[0].properties;
                    var isi = `
                        <table class="popup-table">
                            <tr><td><b>NOP</b></td><td>${props.d_nop || '-'}</td></tr>
                            <tr><td><b>Status</b></td><td>${props.status || '-'}</td></tr>
                            <tr><td><b>Luas</b></td><td>${props.luas_m || '-'} m²</td></tr>
                            <tr><td><b>Blok</b></td><td>${props.blok || '-'}</td></tr>
                        </table>
                    `;
                    L.popup().setLatLng(e.latlng).setContent(isi).openOn(map);
                } else {
                    alert("Data tidak ditemukan");
                }
            })
            .catch(function (error) {
                console.error("Fetch error:", error);
                alert("GetFeatureInfo gagal: " + error.message);
            });
    });

    function getFeatureInfoUrl(latlng) {
        var point = map.latLngToContainerPoint(latlng, map.getZoom());
        var size = map.getSize();
        var params = {
            request: 'GetFeatureInfo',
            service: 'WMS',
            srs: 'EPSG:4326',
            styles: '',
            transparent: true,
            version: '1.1.1',
            format: 'image/png',
            bbox: map.getBounds().toBBoxString(),
            height: size.y,
            width: size.x,
            layers: 'nurc:kalangan_persil_sip',
            query_layers: 'nurc:kalangan_persil_sip',
            info_format: 'application/json',
            feature_count: 1,
            exceptions: 'application/vnd.ogc.se_inimage',
            x: parseInt(point.x),
            y: parseInt(point.y)
        };
        return "http://localhost:8080/geoserver/wms" + L.Util.getParamString(params, '', true);
    }
</script>

</body>
</html>