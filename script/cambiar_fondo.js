document.addEventListener("DOMContentLoaded", () => {
  const fondoImagen = document.getElementById("bg-image");
  const fondoVideo = document.getElementById("bg-video");
  const fondoLive = document.getElementById("bg-live");

  const radios = document.querySelectorAll('input[name="fondo"]');

  function cambiarFondo(opcion) {
    // Ocultar todos
    fondoImagen.classList.remove("active");
    fondoVideo.classList.remove("active");
    fondoLive.classList.remove("active");

    // Mostrar el correspondiente
    if (opcion === "fondo1") {
      fondoImagen.classList.add("active");
      fondoVideo.pause();
    } else if (opcion === "fondo2") {
      fondoVideo.classList.add("active");
      fondoVideo.play();
    } else if (opcion === "fondo3") {
      fondoLive.classList.add("active");
      fondoVideo.pause();
    }

    // 💾 Guardar la elección en localStorage
    localStorage.setItem("fondoSeleccionado", opcion);
  }

  // Detectar cambios en los radios
  radios.forEach((radio) => {
    radio.addEventListener("change", (e) => cambiarFondo(e.target.id));
  });

  // 🔄 Al cargar la página, aplicar el fondo guardado
  const fondoGuardado = localStorage.getItem("fondoSeleccionado");

  if (fondoGuardado) {
    cambiarFondo(fondoGuardado);
    const radioSeleccionado = document.getElementById(fondoGuardado);
    if (radioSeleccionado) radioSeleccionado.checked = true; // mantiene el radio activo
  } else {
    cambiarFondo("fondo1"); // si no hay guardado, usa el primero
  }
});
