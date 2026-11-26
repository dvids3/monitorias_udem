// ==============================
// Analizar CV con IA (según la materia de la postulación)
// ==============================
async function analizarCVIA(id_postulacion) {
  const escapeHTML = value => String(value ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  const contenedor = document.getElementById(`resultado-ia-${id_postulacion}`);
  contenedor.innerHTML = "⏳ Analizando hoja de vida con IA...";

  try {
    const resp = await fetch("../php/analizar_cv_ia.php", {
      method: "POST",
      headers: { "Content-Type": "application/json", "X-CSRF-Token": document.querySelector('meta[name="csrf-token"]')?.content || '' },
      body: JSON.stringify({
        id_postulacion: id_postulacion
      })
    });

    const data = await resp.json();

    if (data.ok) {
      contenedor.innerHTML = `
        <div class="resultado-card">
          <p><strong>Compatibilidad:</strong> ${Number(data.compatibilidad) || 0}%</p>
          <p><strong>Nivel:</strong> ${escapeHTML(data.nivel || "Sin nivel")}</p>
          <p><strong>Fortalezas:</strong> ${escapeHTML(data.fortalezas || "No detectadas")}</p>
          <p><strong>Debilidades:</strong> ${escapeHTML(data.debilidades || "No se encontraron debilidades")}</p>
          <p><strong>Recomendación:</strong> ${escapeHTML(data.recomendacion || "No disponible")}</p>
        </div>
      `;
    } else {
      contenedor.innerHTML = `⚠️ ${data.error || "No se pudo analizar el documento."}`;
    }
  } catch (err) {
    contenedor.innerHTML = "❌ Error al contactar la IA.";
    console.error(err);
  }
}

// ==============================
// Aprobar monitor y crear asesoría
// ==============================
async function aprobarMonitor(id_postulacion) {
  const datos = new FormData();
  datos.append("id_postulacion", id_postulacion);
  datos.append("_csrf", document.querySelector('meta[name="csrf-token"]')?.content || '');

  try {
    const res = await fetch("../php/aprobar_monitor.php", {
      method: "POST",
      body: datos
    });
    const data = await res.json();

    if (data.success) {
      alert("✅ " + data.message);
      location.reload();
    } else {
      alert("❌ " + data.message);
    }
  } catch (error) {
    console.error(error);
    alert("❌ Error al aprobar el monitor");
  }
} 


async function actualizarEstado(event, id) {
  event.preventDefault();

  const select = document.getElementById("estado_" + id);
  const nuevoEstado = select.value;
  const mensaje = document.getElementById("mensaje-" + id);

  const datos = new FormData(event.currentTarget);
  datos.append("id", id);
  datos.append("estado", nuevoEstado);

  const res = await fetch("../php/evaluacion_y_asignacion.php", {
    method: "POST",
    body: datos
  });

  if (res.ok) {
    mensaje.textContent = "✅ Estado actualizado";
    mensaje.style.color = "#2e7d32";
  } else {
    mensaje.textContent = "❌ Error al actualizar";
    mensaje.style.color = "#c62828";
  }

  setTimeout(() => mensaje.textContent = "", 2000);
}

const btnArriba = document.getElementById("btn-arriba");

  window.addEventListener("scroll", () => {
    if (window.scrollY > 250) {
      btnArriba.classList.add("mostrar");
    } else {
      btnArriba.classList.remove("mostrar");
    }
  });

  btnArriba.addEventListener("click", () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
  });
