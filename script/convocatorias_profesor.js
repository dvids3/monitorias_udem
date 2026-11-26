// ===== CREAR NUEVA CONVOCATORIA =====
document.addEventListener("DOMContentLoaded", () => {
  const form = document.getElementById("form-convocatoria");

  form.addEventListener("submit", async (e) => {
    e.preventDefault();
    const datos = new FormData(form);

    const res = await fetch("../php/guardar_convocatoria.php", {
      method: "POST",
      headers: { "X-CSRF-Token": document.querySelector('meta[name="csrf-token"]')?.content || "" },
      body: datos,
    });
    const texto = await res.text();
    alert(texto);
    location.reload();
  });
});

// ===== ELIMINAR CONVOCATORIA =====
async function eliminarConvocatoria(id) {
  if (!confirm("¿Seguro que deseas eliminar esta convocatoria?")) return;
  const datos = new FormData();
  datos.append("id", id);
  const res = await fetch("eliminar_convocatoria.php", {
    method: "POST",
    headers: { "X-CSRF-Token": document.querySelector('meta[name="csrf-token"]')?.content || "" },
    body: datos
  });
  const texto = await res.text();
  alert(texto);
  location.reload();
}

// ===== EDITAR CONVOCATORIA =====
async function editarConvocatoria(id) {
  const nuevoTitulo = prompt("Nuevo título:");
  const nuevaDescripcion = prompt("Nueva descripción:");
  const nuevaFecha = prompt("Nueva fecha (YYYY-MM-DD):");

  if (!nuevoTitulo || !nuevaDescripcion || !nuevaFecha) return;

  const datos = new FormData();
  datos.append("id", id);
  datos.append("titulo", nuevoTitulo);
  datos.append("descripcion", nuevaDescripcion);
  datos.append("fecha", nuevaFecha);
  datos.append("_csrf", document.querySelector('meta[name="csrf-token"]')?.content || "");

  const res = await fetch("editar_convocatoria.php", {
    method: "POST",
    body: datos,
  });
  const texto = await res.text();
  alert(texto);
  location.reload();
}

// ===== BOTÓN VOLVER ARRIBA =====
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

// ===================================================================
// 🎙️ ASISTENTE DE VOZ + IA
// ===================================================================
const btnAsistente = document.getElementById("btn-asistente");
const estadoVoz = document.getElementById("voz-estado");

if (btnAsistente && estadoVoz) {
  const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;

  if (!SpeechRecognition) {
    estadoVoz.textContent = "⚠️ Tu navegador no soporta reconocimiento de voz.";
  } else {
    const reconocimiento = new SpeechRecognition();
    reconocimiento.lang = "es-ES";
    reconocimiento.interimResults = false;
    reconocimiento.maxAlternatives = 1;

    btnAsistente.addEventListener("click", () => {
      reconocimiento.start();
      estadoVoz.textContent = "🎙️ Escuchando...";
      btnAsistente.classList.add("escuchando"); // 💡 activa animación
      btnAsistente.disabled = true;
    });

    reconocimiento.onresult = async (event) => {
      const texto = event.results[0][0].transcript;
      estadoVoz.textContent = "🧠 Procesando voz...";

      try {
        const resp = await fetch("procesar_convocatoria_ia.php", {
          method: "POST",
          headers: { "Content-Type": "application/json", "X-CSRF-Token": document.querySelector('meta[name="csrf-token"]')?.content || "" },
          body: JSON.stringify({ texto })
        });

        const data = await resp.json();

        if (data.ok) {
          document.getElementById("titulo").value = data.nombre || "";
          document.getElementById("descripcion").value = data.descripcion || "";
          document.getElementById("fecha").value = data.fecha_limite || "";

          estadoVoz.textContent = "✅ Campos completados correctamente.";
        } else {
          estadoVoz.textContent = "❌ Error: " + (data.error || "Fallo en IA");
        }
      } catch (err) {
        console.error(err);
        estadoVoz.textContent = "❌ Error al conectar con el servidor.";
      } finally {
        btnAsistente.disabled = false;
      }
    };

    reconocimiento.onerror = (e) => {
      estadoVoz.textContent = "❌ Error de voz: " + e.error;
      btnAsistente.disabled = false;
    };

    reconocimiento.onend = () => {
       btnAsistente.classList.remove("escuchando"); // 💡 desactiva animación
      if (estadoVoz.textContent === "🎙️ Escuchando...") {
        estadoVoz.textContent = "⚠️ No se detectó voz.";
        btnAsistente.disabled = false;
      }
    };
  }
}


// === FONDO DE PUNTOS INTERACTIVO ===
document.addEventListener("DOMContentLoaded", () => {
  const canvas = document.getElementById("bg-puntos");
  if (!canvas) return;

  const ctx = canvas.getContext("2d");
  let puntos = [];
  let mouse = { x: null, y: null };
  const numPuntos = 999;
  const maxDist = 1000;

  function resize() {
    canvas.width = canvas.offsetWidth;
    canvas.height = canvas.offsetHeight;
    puntos = [];
    for (let i = 0; i < numPuntos; i++) {
      puntos.push({
        x: Math.random() * canvas.width,
        y: Math.random() * canvas.height,
        r: Math.random() * 2 + 1,
        dx: (Math.random() - 0.5) * 0.8,
        dy: (Math.random() - 0.5) * 0.8,
      });
    }
  }

  window.addEventListener("resize", resize);
  resize();

  canvas.addEventListener("mousemove", (e) => {
    const rect = canvas.getBoundingClientRect();
    mouse.x = e.clientX - rect.left;
    mouse.y = e.clientY - rect.top;
  });

  canvas.addEventListener("mouseleave", () => {
    mouse.x = null;
    mouse.y = null;
  });

  function draw() {
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    for (let p of puntos) {
      // movimiento base
      p.x += p.dx;
      p.y += p.dy;

      if (p.x < 0 || p.x > canvas.width) p.dx *= -1;
      if (p.y < 0 || p.y > canvas.height) p.dy *= -1;

      // interacción con mouse
      if (mouse.x && mouse.y) {
        const dx = p.x - mouse.x;
        const dy = p.y - mouse.y;
        const dist = Math.sqrt(dx * dx + dy * dy);
        if (dist < maxDist) {
          p.x += dx / dist * 1.5;
          p.y += dy / dist * 1.5;
        }
      }

      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
      ctx.fillStyle = "rgba(200, 16, 47, 0.46)";
      ctx.fill();
    }
    requestAnimationFrame(draw);
  }

  draw();
});
