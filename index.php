<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Monitoreo de Temperatura</title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
  @import url('https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=DM+Sans:wght@400;500;600;700&display=swap');
  * { font-family: 'DM Sans', sans-serif; }
  .mono { font-family: 'DM Mono', monospace; }

  .card-temp { transition: transform 0.2s, box-shadow 0.2s; }
  .card-temp:hover { transform: translateY(-2px); box-shadow: 0 8px 24px rgba(0,0,0,0.08); }

  .badge-sin-datos {
    display: flex; align-items: center; justify-content: center;
    height: 280px; color: #9ca3af; flex-direction: column; gap: 8px;
  }

  .pulse-dot {
    display: inline-block; width: 8px; height: 8px;
    border-radius: 50%; background: #10b981; margin-right: 6px;
    animation: pulse 2s infinite;
  }
  .pulse-dot.paused { background: #f59e0b; animation: none; }
  .pulse-dot.error  { background: #ef4444; animation: none; }

  @keyframes pulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.5; transform: scale(0.8); }
  }

  .stat-row { border-bottom: 1px solid #f3f4f6; }
  .stat-row:last-child { border-bottom: none; }

  tr.even { background: #fafafa; }

  thead th { position: sticky; top: 0; background: white; z-index: 1; }
</style>
</head>
<body class="bg-gray-50 min-h-screen p-4 md:p-8">

<div class="max-w-6xl mx-auto space-y-6">

  <!-- Header -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
    <div>
      <h1 class="text-2xl font-bold text-gray-800 tracking-tight">Monitoreo de Temperatura</h1>
      <p class="text-gray-400 text-xs mt-0.5 mono" id="last-update">Cargando...</p>
    </div>
    <div class="flex items-center gap-2 text-sm text-gray-500">
      <span class="pulse-dot" id="status-dot"></span>
      <span id="status-text">Conectando...</span>
    </div>
  </div>

  <!-- Cards temperatura actual -->
  <div id="cards" class="grid grid-cols-2 md:grid-cols-4 gap-3"></div>

  <!-- Stats globales -->
  <div id="stats-global" class="grid grid-cols-2 md:grid-cols-4 gap-3"></div>

  <!-- Gráfica -->
  <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
      <h2 class="text-base font-semibold text-gray-700">Evolución por ubicación</h2>
      <div class="flex gap-4 flex-wrap" id="legend"></div>
    </div>
    <div class="relative" style="height: 280px;">
      <svg id="line-chart" width="100%" height="100%" class="overflow-visible"></svg>
      <div id="no-data-chart" class="badge-sin-datos absolute inset-0 hidden">
        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#d1d5db" stroke-width="1.5"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
        <span class="text-sm">Sin datos disponibles</span>
      </div>
    </div>
  </div>

  <!-- Tabla últimos registros -->
  <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-base font-semibold text-gray-700">Últimos registros</h2>
      <span class="text-xs text-gray-400 mono" id="tabla-count"></span>
    </div>
    <div class="overflow-x-auto rounded-xl border border-gray-100">
      <table class="w-full text-sm text-left border-collapse">
        <thead>
          <tr class="border-b border-gray-100">
            <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Ubicación</th>
            <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Temperatura</th>
            <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Fecha y hora</th>
            <th class="px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wider">Estado</th>
          </tr>
        </thead>
        <tbody id="tabla-body">
          <tr><td colspan="4" class="px-4 py-6 text-center text-gray-400 text-sm">Cargando registros...</td></tr>
        </tbody>
      </table>
    </div>
  </div>

</div>

<script>
// ==============================
// CONFIGURACIÓN
const INTERVALO_SEGUNDOS = 2;
const MAX_PUNTOS = 8;
const MAX_TABLA = 20;  // Últimos N registros en la tabla
// ==============================

const COLORS = ['#3b82f6','#f97316','#10b981','#a855f7','#ef4444','#06b6d4'];

let historialGlobal = {};
let ultimoTimestampPorLugar = {}; // Clave para detectar si hay datos nuevos
let hayDatosAlgunVez = false;

// -------- Color por temperatura --------
function getTempColor(t) {
  if (t >= 34) return { bg:'bg-red-50', text:'text-red-600', border:'border-red-200', badge:'bg-red-100 text-red-700', label:'Crítico' };
  if (t >= 32) return { bg:'bg-orange-50', text:'text-orange-600', border:'border-orange-200', badge:'bg-orange-100 text-orange-700', label:'Caliente' };
  if (t >= 30) return { bg:'bg-yellow-50', text:'text-yellow-600', border:'border-yellow-200', badge:'bg-yellow-100 text-yellow-700', label:'Elevado' };
  return { bg:'bg-green-50', text:'text-green-600', border:'border-green-200', badge:'bg-green-100 text-green-700', label:'Normal' };
}

// -------- Demo data --------
function getDemoData() {
  const now = new Date();
  const data = {};
  const nombres = ['Sala A', 'Sala B', 'Pasillo', 'Servidor'];
  nombres.forEach(n => {
    const temp = +(Math.random() * 5 + 29).toFixed(1);
    data[n] = [{ nombre: n, fecha_hora: now.toISOString(), temperatura: temp }];
  });
  return data;
}

// -------- Fetch --------
function fetchData() {
  fetch('datos.php')
    .then(r => {
      if (!r.ok) throw new Error('HTTP ' + r.status);
      return r.json();
    })
    .then(data => {
      setStatus('live');
      procesarHistorial(data);
    })
    .catch(() => {
      if (!hayDatosAlgunVez) {
        // Solo usa demo si nunca hubo datos reales
        setStatus('demo');
        procesarHistorial(getDemoData());
      } else {
        setStatus('error');
        // No toca los datos existentes — la gráfica queda estática
      }
    });
}

function setStatus(estado) {
  const dot = document.getElementById('status-dot');
  const txt = document.getElementById('status-text');
  if (estado === 'live')  { dot.className = 'pulse-dot'; txt.textContent = 'En vivo'; }
  if (estado === 'demo')  { dot.className = 'pulse-dot paused'; txt.textContent = 'Modo demo'; }
  if (estado === 'error') { dot.className = 'pulse-dot error'; txt.textContent = 'Sin conexión'; }
}

// -------- Procesar historial (FIX principal: no mover si no hay datos nuevos) --------
function procesarHistorial(nuevosDatos) {
  const lugares = Object.keys(nuevosDatos);
  let huboCambio = false;

  lugares.forEach(lugar => {
    if (!historialGlobal[lugar]) historialGlobal[lugar] = [];

    const registrosNuevos = Array.isArray(nuevosDatos[lugar]) ? nuevosDatos[lugar] : [nuevosDatos[lugar]];

    registrosNuevos.forEach(registro => {
      const ts = registro.fecha_hora;
      // Solo agrega si el timestamp es diferente al último conocido para este lugar
      if (ts !== ultimoTimestampPorLugar[lugar]) {
        const yaExiste = historialGlobal[lugar].some(r => r.fecha_hora === ts);
        if (!yaExiste) {
          historialGlobal[lugar].push(registro);
          ultimoTimestampPorLugar[lugar] = ts;
          huboCambio = true;
        }
      }
    });

    if (historialGlobal[lugar].length > MAX_PUNTOS) {
      historialGlobal[lugar] = historialGlobal[lugar].slice(-MAX_PUNTOS);
    }
  });

  if (huboCambio || !hayDatosAlgunVez) {
    hayDatosAlgunVez = true;
    render(historialGlobal);
  }
  // Si no hubo cambio: NO se llama render → gráfica estática
}

// -------- Render --------
function render(data) {
  const lugares = Object.keys(data);
  const colores = {};
  lugares.forEach((l, i) => colores[l] = COLORS[i % COLORS.length]);

  // Construir mapa de horas → valores
  const horasMap = {};
  lugares.forEach(lugar => {
    data[lugar].forEach(r => {
      const hora = new Date(r.fecha_hora).toLocaleTimeString('es-MX', { hour:'2-digit', minute:'2-digit', second:'2-digit' });
      if (!horasMap[hora]) horasMap[hora] = {};
      horasMap[hora][lugar] = parseFloat(r.temperatura);
    });
  });
  const horas = Object.keys(horasMap).sort((a,b) =>
    new Date('1970/01/01 ' + a) - new Date('1970/01/01 ' + b)
  );

  document.getElementById('last-update').textContent =
    'Última actualización: ' + new Date().toLocaleString('es-MX');

  const ultima = horas[horas.length - 1];

  // ---- Cards actuales ----
  document.getElementById('cards').innerHTML = lugares.map(l => {
    const temp = horasMap[ultima]?.[l] ?? null;
    if (temp === null) return '';
    const tc = getTempColor(temp);
    return `
      <div class="card-temp rounded-xl border ${tc.border} ${tc.bg} p-4">
        <p class="text-xs text-gray-400 font-medium mb-1">${l}</p>
        <p class="text-4xl font-bold mono ${tc.text}">${temp}°</p>
        <div class="mt-2 flex items-center justify-between">
          <span class="text-xs mono text-gray-400">${ultima ?? ''}</span>
          <span class="text-xs px-2 py-0.5 rounded-full font-medium ${tc.badge}">${tc.label}</span>
        </div>
      </div>`;
  }).join('');

  // ---- Stats globales ----
  const todasTemps = [];
  const tempsPorLugar = {};
  lugares.forEach(l => {
    const vals = data[l].map(r => parseFloat(r.temperatura));
    tempsPorLugar[l] = vals;
    todasTemps.push(...vals);
  });

  const maxGlobal = todasTemps.length ? Math.max(...todasTemps) : null;
  const minGlobal = todasTemps.length ? Math.min(...todasTemps) : null;
  const promedioGlobal = todasTemps.length ? (todasTemps.reduce((a,b)=>a+b,0)/todasTemps.length).toFixed(1) : null;
  const totalRegistros = Object.values(data).reduce((s,arr)=>s+arr.length, 0);

  const lugarMasCal = lugares.length ? lugares.reduce((a,b) => {
    const pa = tempsPorLugar[a].reduce((s,v)=>s+v,0)/tempsPorLugar[a].length;
    const pb = tempsPorLugar[b].reduce((s,v)=>s+v,0)/tempsPorLugar[b].length;
    return pa > pb ? a : b;
  }) : null;

  document.getElementById('stats-global').innerHTML = [
    { label: 'Temp. máxima', value: maxGlobal !== null ? maxGlobal + '°' : '—', icon: '▲', color: 'text-red-500' },
    { label: 'Temp. mínima', value: minGlobal !== null ? minGlobal + '°' : '—', icon: '▼', color: 'text-blue-500' },
    { label: 'Promedio global', value: promedioGlobal !== null ? promedioGlobal + '°' : '—', icon: '≈', color: 'text-indigo-500' },
    { label: 'Registros totales', value: totalRegistros, icon: '#', color: 'text-gray-500' },
  ].map(s => `
    <div class="bg-white rounded-xl border border-gray-100 p-4 flex items-center gap-3">
      <span class="text-xl ${s.color} mono font-bold w-6 text-center">${s.icon}</span>
      <div>
        <p class="text-xs text-gray-400">${s.label}</p>
        <p class="text-xl font-bold text-gray-700 mono">${s.value}</p>
      </div>
    </div>`
  ).join('');

  // ---- Leyenda ----
  document.getElementById('legend').innerHTML = lugares.map(l => {
    const vals = tempsPorLugar[l];
    const avg = vals.length ? (vals.reduce((a,b)=>a+b,0)/vals.length).toFixed(1) : '—';
    return `<div class="flex items-center gap-2 text-xs text-gray-500">
      <span class="w-2.5 h-2.5 rounded-full" style="background:${colores[l]}"></span>
      <span>${l}</span>
      <span class="mono text-gray-400">avg ${avg}°</span>
    </div>`;
  }).join('');

  // ---- Gráfica ----
  if (horas.length === 0) {
    document.getElementById('no-data-chart').classList.remove('hidden');
    document.getElementById('line-chart').innerHTML = '';
  } else {
    document.getElementById('no-data-chart').classList.add('hidden');
    renderSVG(lugares, horasMap, horas, colores);
  }

  // ---- Tabla últimos registros ----
  // Aplana todos los registros y toma los últimos MAX_TABLA
  const todosRegistros = [];
  lugares.forEach(l => {
    data[l].forEach(r => todosRegistros.push({ lugar: l, ...r }));
  });
  todosRegistros.sort((a,b) => new Date(b.fecha_hora) - new Date(a.fecha_hora));
  const recientes = todosRegistros.slice(0, MAX_TABLA);

  document.getElementById('tabla-count').textContent = `Mostrando ${recientes.length} de ${todosRegistros.length} registros`;
  document.getElementById('tabla-body').innerHTML = recientes.length === 0
    ? '<tr><td colspan="4" class="px-4 py-6 text-center text-gray-400 text-sm">Sin registros</td></tr>'
    : recientes.map((r, i) => {
        const temp = parseFloat(r.temperatura);
        const tc = getTempColor(temp);
        const dt = new Date(r.fecha_hora);
        const fecha = dt.toLocaleDateString('es-MX', { day:'2-digit', month:'short', year:'numeric' });
        const hora  = dt.toLocaleTimeString('es-MX', { hour:'2-digit', minute:'2-digit', second:'2-digit' });
        return `<tr class="${i % 2 === 1 ? 'bg-gray-50/60' : ''}">
          <td class="px-4 py-2.5 font-medium text-gray-700">${r.lugar}</td>
          <td class="px-4 py-2.5 mono font-bold ${tc.text}">${temp}°C</td>
          <td class="px-4 py-2.5 mono text-gray-500 text-xs">${fecha} ${hora}</td>
          <td class="px-4 py-2.5">
            <span class="text-xs px-2 py-0.5 rounded-full font-medium ${tc.badge}">${tc.label}</span>
          </td>
        </tr>`;
      }).join('');
}

// -------- SVG Chart --------
function renderSVG(lugares, horasMap, horas, colores) {
  const svg = document.getElementById('line-chart');
  const W = svg.parentElement.clientWidth || 600;
  const H = 280;
  svg.setAttribute('viewBox', '0 0 ' + W + ' ' + H);

  const todas = horas.flatMap(h => lugares.map(l => horasMap[h]?.[l]).filter(v => v !== undefined));
  if (!todas.length) return;
  const minT = Math.floor(Math.min(...todas)) - 1;
  const maxT = Math.ceil(Math.max(...todas)) + 1;
  const range = (maxT - minT) || 1;

  const PAD_L = 40, PAD_R = 20, PAD_T = 16, PAD_B = 30;
  const chartW = W - PAD_L - PAD_R;
  const chartH = H - PAD_T - PAD_B;
  const xStep = chartW / Math.max(horas.length - 1, 1);

  const xPos = i => PAD_L + i * xStep;
  const yPos = t => PAD_T + chartH - ((t - minT) / range) * chartH;

  let html = '';

  // Grid
  for (let i = 0; i <= 5; i++) {
    const val = minT + (range * i / 5);
    const y = yPos(val);
    html += `<line x1="${PAD_L}" y1="${y}" x2="${W-PAD_R}" y2="${y}" stroke="#f3f4f6" stroke-width="1"/>`;
    html += `<text x="${PAD_L-6}" y="${y+4}" text-anchor="end" font-size="10" fill="#9ca3af">${Math.round(val)}°</text>`;
  }

  horas.forEach((hora, i) => {
    const x = xPos(i);
    html += `<line x1="${x}" y1="${PAD_T}" x2="${x}" y2="${PAD_T+chartH}" stroke="#f9fafb" stroke-width="1"/>`;
    // Labels de hora — solo cada 2 si hay muchos
    if (horas.length <= 5 || i % 2 === 0) {
      html += `<text x="${x}" y="${H-6}" text-anchor="middle" font-size="9" fill="#9ca3af">${hora}</text>`;
    }
  });

  lugares.forEach(l => {
    const color = colores[l];
    const puntos = horas.map((hora, i) => {
      const temp = horasMap[hora]?.[l];
      if (temp === undefined) return null;
      return { x: xPos(i), y: yPos(temp), temp, hora };
    });
    const valid = puntos.filter(p => p !== null);

    // Área rellena
    if (valid.length > 1) {
      let area = `M ${valid[0].x} ${PAD_T + chartH}`;
      valid.forEach(p => area += ` L ${p.x} ${p.y}`);
      area += ` L ${valid[valid.length-1].x} ${PAD_T+chartH} Z`;
      html += `<path d="${area}" fill="${color}" opacity="0.07"/>`;
    }

    // Línea
    let d = '';
    puntos.forEach(p => { if (!p) return; d += (d==='' ? 'M' : 'L') + ` ${p.x} ${p.y} `; });
    if (d) html += `<path d="${d}" fill="none" stroke="${color}" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/>`;

    // Puntos
    puntos.forEach(p => {
      if (!p) return;
      html += `<circle cx="${p.x}" cy="${p.y}" r="4" fill="white" stroke="${color}" stroke-width="2.5"/>`;
      html += `<circle cx="${p.x}" cy="${p.y}" r="9" fill="transparent"><title>${l}: ${p.temp}° (${p.hora})</title></circle>`;
    });

    // Último valor
    const last = valid[valid.length-1];
    if (last) {
      html += `<text x="${last.x+7}" y="${last.y+4}" font-size="11" font-weight="700" fill="${color}">${last.temp}°</text>`;
    }
  });

  svg.innerHTML = html;
}

// -------- Arranque --------
fetchData();
setInterval(fetchData, INTERVALO_SEGUNDOS * 1000);
</script>
</body>
</html>