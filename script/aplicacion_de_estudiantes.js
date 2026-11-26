// ===== Mostrar / Ocultar secciones =====
function mostrarSubir() {
  document.getElementById('subir-cv').classList.remove('seccion-oculta');
  document.getElementById('ia-cv').classList.add('seccion-oculta');

  // Si el loader de IA estaba activo, lo ocultamos
  const loaderIA = document.getElementById("ia-loading");
  if (loaderIA) loaderIA.classList.remove("mostrar");
}

function mostrarIA() {
  document.getElementById('ia-cv').classList.remove('seccion-oculta');
  document.getElementById('subir-cv').classList.add('seccion-oculta');
}

// Helper: obtiene id_convocatoria desde la URL
function obtenerIdConvocatoria() {
  const urlParams = new URLSearchParams(window.location.search);
  const id = urlParams.get('id');
  return id ? String(id) : '0';
}

// ===== RESTRICCIÓN DE ENTRADA: SOLO NÚMEROS =====
document.addEventListener("DOMContentLoaded", () => {
  const telInput = document.getElementById("telefono");
  if (telInput) {
    telInput.addEventListener("input", () => {
      telInput.value = telInput.value.replace(/[^0-9]/g, ""); // elimina todo lo que no sea número
    });
  }
});


// ===== Generar CV con IA =====
async function generarCV() {
  const nombre = document.getElementById('nombre_ia').value.trim();
  const telefono = document.getElementById('telefono').value.trim();
  const programa = document.getElementById('programa').value.trim();  
  const habilidades = document.getElementById('habilidades').value.trim();
  const experiencia = document.getElementById('experiencia').value.trim();
  const logros = document.getElementById('logros').value.trim();
  const salida = document.getElementById('resultado-ia');

  if (!nombre || !programa) {
    salida.innerHTML = "⚠️ Por favor completa tu nombre y programa antes de generar.";
    return;
  }

  salida.innerHTML = "⏳ Generando hoja con IA...";

  const loader = document.getElementById("ia-loading");
  if (loader) loader.classList.add("mostrar");

  const id_convocatoria = obtenerIdConvocatoria();

  try {
    const resp = await fetch("../php/generar_cv_ia.php?id=" + encodeURIComponent(id_convocatoria), {
      method: "POST",
      headers: { "Content-Type": "application/json", "X-CSRF-Token": document.querySelector('meta[name="csrf-token"]')?.content || '' },
      body: JSON.stringify({ telefono, nombre, programa, habilidades, experiencia, logros, id_convocatoria })
    });

    if (!resp.ok) {
      const txt = await resp.text();
      console.error("generar_cv_ia.php HTTP error:", resp.status, txt);
      salida.innerHTML = "❌ Error del servidor al generar la hoja. Revisa la consola.";
      if (loader) loader.classList.remove("mostrar");
      return;
    }

    const contentType = resp.headers.get("content-type") || "";
    if (!contentType.includes("application/json")) {
      const txt = await resp.text();
      console.error("generar_cv_ia.php no devolvió JSON:", txt);
      salida.innerHTML = "❌ Respuesta inválida del servidor. Revisa la consola.";
      if (loader) loader.classList.remove("mostrar");
      return;
    }

    const data = await resp.json();

    if (loader) loader.classList.remove("mostrar");

    if (data.cv) {
      const safeCV = String(data.cv).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
      salida.innerHTML = `
        <div class="cv-generado">
          <h3>Hoja de vida generada:</h3>
          <h4>(Puedes editar)</h4>
          <textarea id="cv-editable" class="cv-editable">${safeCV}</textarea>
          <div class="botones-cv">
            <button class="btn-ia" onclick="guardarCV()">💾 Subir como mi hoja</button>
          </div>
        </div>
      `;
    } else {
      salida.innerHTML = "⚠️ No se pudo generar la hoja de vida.";
      console.error("generar_cv_ia.php devolvió:", data);
    }
  } catch (err) {
    if (loader) loader.classList.remove("mostrar");
    salida.innerHTML = "❌ Error al contactar la IA.";
    console.error("generarCV error:", err);
  }
}

// ===== GUARDAR CV EDITADO COMO PDF =====
async function guardarCV() {
  const textarea = document.getElementById('cv-editable');
  if (!textarea) {
    mostrarToast("❌ No hay CV para guardar.", "error");
    return;
  }

  const texto = textarea.value.trim();
  const nombre = document.getElementById('nombre_ia').value.trim();
  const telefono = document.getElementById('telefono').value.trim();
  const programa = document.getElementById('programa').value.trim();

  if (!texto) {
    mostrarToast("⚠️ El contenido está vacío.", "error");
    return;
  }

  // Mostrar modal en lugar de confirm()
  const modal = document.getElementById("confirm-modal");
  modal.classList.add("mostrar");

  // Esperar elección del usuario
  const decision = await new Promise((resolve) => {
    document.getElementById("confirm-subir").onclick = () => resolve("subir");
    document.getElementById("confirm-editar").onclick = () => resolve("editar");
  });

  modal.classList.remove("mostrar");

  if (decision === "editar") {
    mostrarToast("✏️ Puedes editar tu hoja antes de enviarla.", "ok");
    return;
  }

  // Si elige "subir", mostrar animación y continuar
  const loader = document.getElementById("upload-loading");
  if (loader) loader.classList.add("mostrar");

  const id_convocatoria = obtenerIdConvocatoria();

  try {
    const resp = await fetch("../php/guardar_cv_ia.php?id=" + encodeURIComponent(id_convocatoria), {
      method: "POST",
      headers: { "Content-Type": "application/json", "X-CSRF-Token": document.querySelector('meta[name="csrf-token"]')?.content || '' },
      body: JSON.stringify({ telefono, nombre, programa, texto, id_convocatoria })
    });

    const data = await resp.json();
    if (data.ok) {
      mostrarToast("✅ Hoja de vida enviada correctamente.", "ok");
      const btn = document.querySelector(".btn-ia");
      if (btn) {
        btn.disabled = true;
        btn.innerText = "✅ Enviada correctamente";
      }
    } else {
      mostrarToast("❌ Error al guardar la hoja de vida.", "error");
    }
  } catch (err) {
    console.error("guardarCV error:", err);
    mostrarToast("❌ Error de conexión.", "error");
  } finally {
    if (loader) loader.classList.remove("mostrar");
  }
}


// ===== TOAST =====
function mostrarToast(mensaje, tipo = "ok") {
  const toast = document.getElementById("toast");
  if (!toast) return;

  toast.textContent = mensaje;
  toast.style.backgroundColor = tipo === "ok" ? "#4CAF50" : "#f44336";
  toast.style.opacity = "1";
  toast.style.transform = "translateX(0)";

  setTimeout(() => {
    toast.style.opacity = "0";
  }, 3500);
}

// ===== ANIMACIÓN Y CONFIRMACIÓN AL SUBIR PDF =====
// ===== ANIMACIÓN Y CONFIRMACIÓN AL SUBIR PDF (usando el mismo modal) =====
document.addEventListener("DOMContentLoaded", () => {
  const formSubir = document.getElementById("form-subir");
  const uploadLoader = document.getElementById("upload-loading");
  const modal = document.getElementById("confirm-modal");
  const btnSubir = document.getElementById("confirm-subir");
  const btnEditar = document.getElementById("confirm-editar");

  if (!formSubir || !modal || !btnSubir || !btnEditar) return;

  formSubir.addEventListener("submit", async (e) => {
    e.preventDefault();

    // Mostrar el mismo modal de confirmación
    modal.classList.add("mostrar");

    // Esperar respuesta del usuario
    const decision = await new Promise((resolve) => {
      btnSubir.onclick = () => resolve("subir");
      btnEditar.onclick = () => resolve("editar");
    });

    // Cerrar modal
    modal.classList.remove("mostrar");

    if (decision === "editar") {
      mostrarToast("✏️ Puedes editar los datos antes de enviarla.", "ok");
      return;
    }

    // Si elige "subir", mostrar animación de carga
    if (uploadLoader) uploadLoader.classList.add("mostrar");

    try {
      await new Promise(resolve => setTimeout(resolve, 2500)); // Simula subida
      formSubir.submit(); // Envío real
    } catch (err) {
      console.error("Error al subir hoja:", err);
      mostrarToast("❌ Ocurrió un error al subir tu hoja.", "error");
    } finally {
      if (uploadLoader) uploadLoader.classList.remove("mostrar");
    }
  });
});


// ===== BOTÓN ARRIBA =====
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
