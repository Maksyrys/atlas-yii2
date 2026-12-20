'use strict';
for (const form of document.querySelectorAll('form[data-confirm]')) {
  form.addEventListener('submit', event => { if (!confirm(form.dataset.confirm)) event.preventDefault(); });
}
for (const field of document.querySelectorAll('input[type=file]')) {
  field.addEventListener('change', () => {
    const preview = field.nextElementSibling;
    preview.replaceChildren();
    field.setCustomValidity(field.files.length>10 ? 'Выберите до десяти фотографий.' : '');
    for (const file of field.files) {
      if (file.size>5242880) { field.setCustomValidity('Максимальный размер файла — 5 МБ.'); break; }
      const img = new Image();
      img.src = URL.createObjectURL(file);
      img.onload = () => URL.revokeObjectURL(img.src);
      img.alt = file.name;
      img.className = 'thumb';
      preview.append(img);
    }
  });
}
for (const node of document.querySelectorAll('.atlas-map')) {
  const edit = node.dataset.edit === '1', points = JSON.parse(node.dataset.markers);
  const map = L.map(node, {scrollWheelZoom:false,maxZoom:19}).setView([44,39],6);
const osm=L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom:19, attribution:'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
  });
  const boundsNE=L.latLngBounds([32,20],[56,58]);
  const pane=map.createPane('hillshade');
  pane.style.zIndex=410;
  pane.style.pointerEvents='none';
  pane.style.mixBlendMode='multiply';
  const base=L.layerGroup([
    L.geoJSON(relief.land,{interactive:false,style:{stroke:true,color:'#8caea7',weight:1,fillColor:'#f6f7e8',fillOpacity:1}}),
    L.geoJSON(relief.lake,{interactive:false,style:{stroke:false,fillColor:'#bddfea',fillOpacity:1}}),
    L.geoJSON(relief.rivers,{interactive:false,style:{weight:1.4,color:'#a2cee3'}}),
    L.imageOverlay('/img/relief.jpg',boundsNE,{pane:'hillshade',opacity:.83,className:'shade',attribution:'Natural Earth'}),
  ]);
  const labels=L.layerGroup();
  const towns=[
    [45.04,38.98,'Краснодар'],[47.22,39.72,'Ростов-на-Дону'],[43.59,39.72,'Сочи'],[44.95,34.1,'Симферополь'],
    [45.36,36.47,'Керчь'],[43.49,43.61,'Нальчик'],[41.72,44.78,'Тбилиси'],[42.26,42.71,'Кутаиси'],
    [44.61,33.52,'Севастополь'],[45.04,41.97,'Ставрополь'],[43.02,44.68,'Владикавказ'],[43.0,41.02,'Сухум'],
    [44.5,34.16,'Ялта'],[44.67,34.41,'Алушта'],[43.26,42.5,'Терскол'],[43.76,42.69,'Кисловодск'],
    [43.04,42.72,'Местиа'],[44.04,43.06,'Пятигорск'],[42.66,44.64,'Степанцминда']
  ];
  function places(){
    labels.clearLayers();
    if (!map.hasLayer(base)) return;
    towns.forEach(([a,b,t],i)=>{
      if (map.getZoom()<(i>=12?9:i>=8?7:5)) return;
      L.marker([a,b],{icon:L.divIcon({html:t,className:'town',iconSize:[120,20]}),interactive:false,keyboard:false,zIndexOffset:-1100}).addTo(labels);
    });
  }
  if (points.some(p=>!boundsNE.contains([p[0],p[1]]))) osm.addTo(map);
  else base.addTo(map);
  labels.addTo(map);
  L.control.layers({'Обзорная карта':base,'OpenStreetMap (онлайн)':osm},null,{collapsed:true}).addTo(map);
  map.on('zoomend baselayerchange',places);
  places();
  if (edit) {
    const lat = document.querySelector('#latitude'), lon = document.querySelector('#longitude');
    let marker;
    function put(pos, write) {
      const p = L.latLng(pos).wrap();
      if (!marker) {
        marker = L.marker(p,{draggable:true}).addTo(map);
        marker.on('dragend', () => put(marker.getLatLng(),true));
      }
      marker.setLatLng(p);
      if (write) { lat.value=p.lat.toFixed(6);lon.value=p.lng.toFixed(6); }
    }
    function sync(){
      const a=Number(lat.value.replace(',', '.')), b=Number(lon.value.replace(',', '.'));
      if (lat.value && lon.value && Math.abs(a)<=90 && Math.abs(b)<=180) {
        put([a,b],false); map.setView([a,b],8);
      }
    }
    sync();
    lat.onchange=lon.onchange=sync;
    map.on('click', event => put(event.latlng,true));
  } else {
    const bounds=L.latLngBounds([]);
    const group=L.markerClusterGroup({maxClusterRadius:50,animate:false,showCoverageOnHover:false}).addTo(map);
    points.forEach(([lat,lon,name,url])=>{
      const a=document.createElement('a');a.textContent=name;a.href=url;
      const marker=L.marker([lat,lon],{title:name}).addTo(group).bindPopup(a);
      bounds.extend(marker.getLatLng());
    });
    if (bounds.isValid()) map.fitBounds(bounds,{padding:[35,35],maxZoom:8});
  }
}
const viewer=document.querySelector('#viewer');
if (viewer) {
  const list=[...document.querySelectorAll('.zoom img')];
  let index=0;
  function show(n){
    index=(n+list.length)%list.length;
    const im=viewer.querySelector('img');
    im.src=list[index].src; im.alt=list[index].alt;
    viewer.querySelector('figcaption').textContent=(index+1)+' / '+list.length+' — '+im.alt;
  }
  list.forEach((im,i)=>im.parentElement.addEventListener('click',()=>{show(i);viewer.showModal();}));
  viewer.querySelector('.close-gallery').onclick=()=>viewer.close();
  viewer.querySelectorAll('[data-shift]').forEach(btn=>btn.onclick=()=>show(index+Number(btn.dataset.shift)));
  viewer.onkeydown=e=>{if(e.key==='ArrowRight') show(index+1); if(e.key==='ArrowLeft') show(index-1);};
  viewer.onclick=e=>{if(e.target===viewer) viewer.close();};
}
