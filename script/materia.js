document.addEventListener("DOMContentLoaded", () => {
  const formInforme = document.getElementById("form-informe");
  const previewSection = document.getElementById("vista-previa");
  const previewFrame = document.getElementById("preview-pdf");

  /* === SISTEMA DE NOTIFICACIÓN GLASS === */
  function mostrarNotificacion(mensaje, tipo = "exito") {
    let noti = document.getElementById("notificacion");

    if (!noti) {
      noti = document.createElement("div");
      noti.id = "notificacion";
      noti.className = "notificacion";
      document.body.appendChild(noti);
    }

    noti.textContent = mensaje;
    noti.className = `notificacion ${tipo} mostrar`;

    setTimeout(() => {
      noti.classList.remove("mostrar");
    }, 4000);
  }

  /* === VISTA PREVIA PDF === */
  function actualizarPreview() {
    const tituloElem = document.getElementById("titulo");
    const contenidoElem = document.getElementById("contenido");

    if (!tituloElem || !contenidoElem || !previewSection || !previewFrame) return;

    const titulo = tituloElem.value.trim();
    const contenido = contenidoElem.value.trim();

    if (titulo || contenido) {
      const blob = new Blob(
        [`<h1>${titulo}</h1><p>${contenido.replace(/\n/g, "<br>")}</p>`],
        { type: "application/pdf" }
      );
      previewFrame.src = URL.createObjectURL(blob);
      previewSection.style.display = "block";
    } else {
      previewSection.style.display = "none";
    }
  }

  formInforme?.addEventListener("input", actualizarPreview);

  /* === ENVÍO DE INFORME === */
  formInforme?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const datos = new FormData(formInforme);

    try {
      const res = await fetch("../php/procesar_informe.php", { method: "POST", body: datos });
      const texto = await res.text();

      if (res.ok) {
        mostrarNotificacion("✅ Informe guardado correctamente", "exito");
      } else {
        mostrarNotificacion("❌ Error al guardar el informe", "error");
      }

      formInforme.reset();
      if (previewSection) previewSection.style.display = "none";
      cargarDatos(); // actualizar resumen e informes
    } catch (err) {
      console.error("Error al enviar el informe:", err);
      mostrarNotificacion("⚠️ Ocurrió un error al enviar el informe.", "error");
    }
  });

  /* === ACTUALIZAR DATOS === */
  async function cargarDatos() {
    try {
      const res = await fetch(`../php/obtener_datos.php?id=${idConvocatoria}`);
      const data = await res.json();

      const horasElem = document.getElementById("horas-cumplidas");
      const informesElem = document.getElementById("informes-entregados");
      const alertasDiv = document.getElementById("lista-alertas");

      if (horasElem) horasElem.textContent = (data.horas || 0) + "h";
      if (informesElem) informesElem.textContent = data.informes || 0;

      if (!alertasDiv) return;
      alertasDiv.innerHTML = "";

      if (!data.alertas || data.alertas.length === 0) {
        alertasDiv.innerHTML = "<p>No tienes alertas.</p>";
      } else {
        data.alertas.forEach(a => {
          const div = document.createElement("div");
          div.classList.add("alerta-item");
          const date = document.createElement('strong');
          date.textContent = String(a.fecha ?? '');
          div.append(date, document.createElement('br'), document.createTextNode(String(a.mensaje ?? '')));
          alertasDiv.appendChild(div);
        });
      }
    } catch (err) {
      console.error("Error al cargar datos:", err);
    }
  }

  cargarDatos();

  /* === BOTÓN SUBIR === */
  const btnArriba = document.getElementById("btn-arriba");
  window.addEventListener("scroll", () => {
    if (!btnArriba) return;
    if (window.scrollY > 250) {
      btnArriba.classList.add("mostrar");
    } else {
      btnArriba.classList.remove("mostrar");
    }
  });

  btnArriba?.addEventListener("click", () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
  });

  /* === SCROLL SUAVE DESDE LAS TARJETAS === */
  document.querySelectorAll('.resumen .card').forEach(card => {
    card.addEventListener('click', () => {
      const target = document.querySelector(card.dataset.target);
      if (target) {
        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });
});
