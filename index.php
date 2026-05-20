<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Monitoreo de Temperatura</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen p-8">

<div class="max-w-5xl mx-auto space-y-8">

  <div>
    <h1 class="text-3xl font-bold text-gray-800">Monitoreo de Temperatura</h1>
    <p class="text-gray-400 text-sm mt-1" id="last-update">Cargando...</p>
  </div>

  <div id="cards" class="grid grid-cols-2 md:grid-cols-4 gap-4"></div>

  <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
    <h2 class="text-lg font-semibold text-gray-700 mb-3">Evolución por ubicación</h2>
    <div class="flex gap-5 mb-4 flex-wrap" id="legend"></div>
    <div class="relative" style="height: 280px;">
      <!-- SVG gráfica de línea -->
      <svg id="line-chart" width="100%" height="100%" class="overflow-visible"></svg>
    </div>
  </div>

</div>

<script>
// ==============================
// CONFIGURACIÓN
const INTERVALO_SEGUNDOS = 2;
const MAX_PUNTOS = 8; // Aquí controlas que sean máximo 5 registros en la gráfica
// ==============================

const COLORS = ['#3b82f6','#f97316','#10b981','#a855f7','#ef4444','#06b6d4'];
const NOMBRES = { 1: 'Sala A', 2: 'Sala B', 3: 'Pasillo', 4: 'Servidor' };

// Esta variable le dará "memoria" a tu gráfica
let historialGlobal = {};

function getTempColor(t) {
  if (t >= 34) return { bg:'bg-red-100', text:'text-red-600', border:'border-red-200' };
  if (t >= 32) return { bg:'bg-orange-100', text:'text-orange-600', border:'border-orange-200' };
  if (t >= 30) return { bg:'bg-yellow-100', text:'text-yellow-600', border:'border-yellow-200' };
  return { bg:'bg-green-100', text:'text-green-600', border:'border-green-200' };
}

// Actualicé el demo para que mande datos en tiempo real por si lo pruebas sin el PHP
function getDemoData() {
  const data = {};
  const now = new Date();
  for (let s = 1; s <= 4; s++) {
    const nombre = NOMBRES[s] || ('Sensor ' + s);
    // Genera una temperatura variando un poco
    const temp = Math.floor(Math.random() * 5) + 29; 
    data[nombre] = [{ fecha_hora: now.toISOString(), temperatura: temp }];
  }
  return data;
}

function fetchData() {
  fetch('datos.php')
    .then(r => r.json())
    .then(data => procesarHistorial(data))
    .catch(() => procesarHistorial(getDemoData()));
}

// Esta es la función clave que hace que la gráfica avance
function procesarHistorial(nuevosDatos) {
  const lugares = Object.keys(nuevosDatos);

  lugares.forEach(lugar => {
    if (!historialGlobal[lugar]) {
      historialGlobal[lugar] = [];
    }

    // Aseguramos que sea un arreglo por si tu PHP manda solo un objeto
    const registrosNuevos = Array.isArray(nuevosDatos[lugar]) ? nuevosDatos[lugar] : [nuevosDatos[lugar]];

    registrosNuevos.forEach(registro => {
      // Evitamos duplicar si el PHP manda exactamente la misma hora
      const yaExiste = historialGlobal[lugar].some(r => r.fecha_hora === registro.fecha_hora);
      if (!yaExiste) {
        historialGlobal[lugar].push(registro);
      }
    });

    // Mantenemos solo los últimos 5 registros (se va recorriendo la gráfica)
    if (historialGlobal[lugar].length > MAX_PUNTOS) {
      historialGlobal[lugar] = historialGlobal[lugar].slice(-MAX_PUNTOS);
    }
  });

  render(historialGlobal);
}

function render(data) {
  const lugares = Object.keys(data);
  const colores = {};
  lugares.forEach((l, i) => colores[l] = COLORS[i % COLORS.length]);

  const horasMap = {};
  lugares.forEach(lugar => {
    data[lugar].forEach(r => {
      const hora = new Date(r.fecha_hora).toLocaleTimeString([], { hour:'2-digit', minute:'2-digit', second:'2-digit' });
      if (!horasMap[hora]) horasMap[hora] = {};
      horasMap[hora][lugar] = parseFloat(r.temperatura);
    });
  });
  const horas = Object.keys(horasMap).sort((a,b) =>
    new Date('1970/01/01 ' + a) - new Date('1970/01/01 ' + b)
  );

  document.getElementById('last-update').textContent =
    'Última actualización: ' + new Date().toLocaleTimeString();

  const ultima = horas[horas.length - 1];
  
  // Cards
  document.getElementById('cards').innerHTML = lugares.map(l => {
    const temp = horasMap[ultima]?.[l] ?? null;
    if (temp === null) return '';
    const tc = getTempColor(temp);
    return '<div class="rounded-xl border ' + tc.border + ' ' + tc.bg + ' p-5"><p class="text-xs text-gray-500 mb-1">' + l + '</p><p class="text-4xl font-bold ' + tc.text + '">' + temp + '°</p><p class="text-xs text-gray-400 mt-1">' + ultima + '</p></div>';
  }).join('');

  // Leyenda
  document.getElementById('legend').innerHTML = lugares.map(l =>
    '<div class="flex items-center gap-2 text-xs text-gray-500"><span class="w-3 h-3 rounded-full inline-block" style="background:' + colores[l] + '"></span>' + l + '</div>'
  ).join('');

  // Gráfica SVG
  renderSVG(lugares, horasMap, horas, colores);
}

function renderSVG(lugares, horasMap, horas, colores) {
  const svg = document.getElementById('line-chart');
  const W = svg.parentElement.clientWidth;
  const H = 280;
  svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);

  const todas = horas.flatMap(h => lugares.map(l => horasMap[h]?.[l]).filter(v => v !== undefined));
  const minT = Math.floor(Math.min(...todas)) - 1;
  const maxT = Math.ceil(Math.max(...todas)) + 1;
  const range = (maxT - minT) || 1; // Prevenir división por cero si todas son iguales

  const PAD_L = 38, PAD_R = 16, PAD_T = 14, PAD_B = 28;
  const chartW = W - PAD_L - PAD_R;
  const chartH = H - PAD_T - PAD_B;

  // Ya no usamos slice fijo a 12, usamos todas las que trae el historial (que ya son 5)
  const horasGraf = horas;
  const xStep = chartW / Math.max(horasGraf.length - 1, 1);

  function xPos(i) { return PAD_L + i * xStep; }
  function yPos(t) { return PAD_T + chartH - ((t - minT) / range) * chartH; }

  let html = '';

  // Grid horizontal
  for (let i = 0; i <= 5; i++) {
    const val = minT + (range * i / 5);
    const y = yPos(val);
    html += '<line x1="' + PAD_L + '" y1="' + y + '" x2="' + (W - PAD_R) + '" y2="' + y + '" stroke="#f3f4f6" stroke-width="1"/>';
    html += '<text x="' + (PAD_L - 6) + '" y="' + (y + 4) + '" text-anchor="end" font-size="10" fill="#9ca3af">' + Math.round(val) + '°</text>';
  }

  // Líneas X
  horasGraf.forEach((hora, i) => {
    const x = xPos(i);
    html += '<line x1="' + x + '" y1="' + PAD_T + '" x2="' + x + '" y2="' + (PAD_T + chartH) + '" stroke="#f9fafb" stroke-width="1"/>';
    html += '<text x="' + x + '" y="' + (H - 6) + '" text-anchor="middle" font-size="10" fill="#9ca3af">' + hora + '</text>';
  });

  // Por cada lugar: línea + puntos
  lugares.forEach(l => {
    const color = colores[l];
    const puntos = horasGraf.map((hora, i) => {
      const temp = horasMap[hora]?.[l];
      if (temp === undefined) return null;
      return { x: xPos(i), y: yPos(temp), temp, hora };
    });

    const valid = puntos.filter(p => p !== null);
    if (valid.length > 1) {
      let areaPath = 'M ' + valid[0].x + ' ' + (PAD_T + chartH);
      valid.forEach(p => areaPath += ' L ' + p.x + ' ' + p.y);
      areaPath += ' L ' + valid[valid.length-1].x + ' ' + (PAD_T + chartH) + ' Z';
      html += '<path d="' + areaPath + '" fill="' + color + '" opacity="0.07"/>';
    }

    let d = '';
    puntos.forEach((p, i) => {
      if (!p) return;
      d += (d === '' ? 'M' : 'L') + ' ' + p.x + ' ' + p.y + ' ';
    });
    if (d) html += '<path d="' + d + '" fill="none" stroke="' + color + '" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>';

    puntos.forEach(p => {
      if (!p) return;
      html += '<circle cx="' + p.x + '" cy="' + p.y + '" r="4.5" fill="white" stroke="' + color + '" stroke-width="2.5"/>';
      html += '<circle cx="' + p.x + '" cy="' + p.y + '" r="8" fill="transparent" stroke="none"><title>' + l + ': ' + p.temp + '° (' + p.hora + ')</title></circle>';
    });

    const last = valid[valid.length - 1];
    if (last) {
      html += '<text x="' + (last.x + 8) + '" y="' + (last.y + 4) + '" font-size="11" font-weight="bold" fill="' + color + '">' + last.temp + '°</text>';
    }
  });

  svg.innerHTML = html;
}

fetchData();
setInterval(fetchData, INTERVALO_SEGUNDOS * 1000);
</script>
</body>
</html>