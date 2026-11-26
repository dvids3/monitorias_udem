// Abrir y cerrar modal de alerta
function obtenerTokenCSRF() {
  return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

function escapeHTML(value) {
  return String(value ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}

function abrirModalAlerta(email, nombre) {
  document.getElementById("correo-monitor").value = email;
  document.getElementById("nombre-monitor-display").textContent = nombre;
  document.getElementById("modal-alerta").style.display = "flex";
}
function cerrarModalAlerta() {
  document.getElementById("modal-alerta").style.display = "none";
}

// Enviar alerta al servidor
document.addEventListener("DOMContentLoaded", () => {
  document.querySelectorAll('[data-alert-email]').forEach(button => button.addEventListener('click', () => abrirModalAlerta(button.dataset.alertEmail, button.dataset.monitorName)));
  document.querySelectorAll('[data-profile-email]').forEach(button => button.addEventListener('click', () => verPerfil(button.dataset.profileEmail)));
  document.getElementById("form-alerta").addEventListener("submit", async e => {
    e.preventDefault();
    const datos = new FormData(e.target);
    const res = await fetch("enviar_alerta.php", {method: "POST", body: datos});
    const txt = await res.text();
    alert(txt);
    location.reload();
  });
});


// ========== ABRIR PANEL DE PERFIL ==========
function verPerfil(email) {
  const panel = document.getElementById("panel-perfil");
  const body = document.getElementById("detalle-perfil-body");

  // Mostrar panel con animación
  panel.style.display = "block";
  setTimeout(() => panel.classList.add("activo"), 10);

  body.innerHTML = "<p>Cargando datos...</p>";

  fetch("../php/obtener_perfil_monitor.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/x-www-form-urlencoded",
      "X-CSRF-Token": obtenerTokenCSRF()
    },
    body: "email=" + encodeURIComponent(email)
  })
  .then(res => res.json())
  .then(data => {
    if (data.ok) {
      document.getElementById("nombre-estudiante").textContent = data.nombre;
      body.innerHTML = `
        <p><strong>Email:</strong> ${escapeHTML(data.email)}</p>
        <p><strong>Horas:</strong> ${escapeHTML(data.horas)} h</p>
        <p><strong>Informes:</strong> ${escapeHTML(data.informes)}</p>
        <p><strong>Última alerta:</strong> ${escapeHTML(data.ultima_alerta ?? "Sin alertas")}</p>
      `;
    } else {
      body.innerHTML = "<p>No se pudieron cargar los datos.</p>";
    }
  })
  .catch(() => {
    body.innerHTML = "<p>Error de conexión.</p>";
  });
}

// ========== CERRAR PANEL ==========
function cerrarPerfil() {
  const panel = document.getElementById("panel-perfil");
  panel.classList.remove("activo");
  setTimeout(() => (panel.style.display = "none"), 300);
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
