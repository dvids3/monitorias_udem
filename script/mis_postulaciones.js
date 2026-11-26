const carruseles = {};

// Inicializar un carrusel
function initCarrusel(id, autoplay = false, autoplayInterval = 5000) {
    const carrusel = document.getElementById(`carrusel-${id}`);
    const cards = Array.from(carrusel.querySelectorAll('.postulacion-card'));

    if(cards.length === 0) return; // No hay tarjetas

    carruseles[id] = { cards, current: 0 };

    // Mostrar primera tarjeta
    updateCarrusel(id);

    // Autoplay opcional
    if(autoplay && cards.length > 1){
        setInterval(() => {
            moverCarrusel(id, 1);
        }, autoplayInterval);
    }
}

// Actualizar clases para coverflow
function updateCarrusel(id) {
    const { cards, current } = carruseles[id];

    cards.forEach((card, i) => {
        card.classList.remove('active','prev','next');

        if(i === current){
            card.classList.add('active');
            card.style.opacity = 1;
            card.style.zIndex = 10;
        }
        else if(i === current -1 || (current === 0 && i === cards.length -1)){
            card.classList.add('prev');
            card.style.opacity = 0.5;
            card.style.zIndex = 5;
        }
        else if(i === current +1 || (current === cards.length -1 && i === 0)){
            card.classList.add('next');
            card.style.opacity = 0.5;
            card.style.zIndex = 5;
        }
        else{
            card.style.opacity = 0;
            card.style.zIndex = 1;
        }
    });
}

// Mover carrusel con loop infinito
function moverCarrusel(id, step) {
    const c = carruseles[id];
    c.current += step;

    if(c.current < 0) c.current = c.cards.length - 1; // Loop atrás
    if(c.current >= c.cards.length) c.current = 0;    // Loop adelante

    updateCarrusel(id);
}

// Inicializar todos los carruseles al cargar la página
document.addEventListener('DOMContentLoaded', () => {
    ['aprobadas','rechazadas','pendientes'].forEach(id => initCarrusel(id, false)); // cambiar a true para autoplay
});


function mostrarToast(mensaje, tipo = "ok") {
  const toast = document.getElementById("toast");
  if (!toast) return;

  toast.textContent = mensaje;
  toast.style.backgroundColor = tipo === "ok" ? "#28a745" : "#dc3545"; // verde o rojo
  toast.classList.add("mostrar");

  setTimeout(() => {
    toast.classList.remove("mostrar");
  }, 3500);
}

let formularioAEliminar = null;

function abrirConfirmacion(boton) {
  const modal = document.getElementById('modalConfirmacion');
  formularioAEliminar = boton.closest('form');
  modal.style.display = 'flex';
}

document.getElementById('cancelarEliminar').addEventListener('click', () => {
  document.getElementById('modalConfirmacion').style.display = 'none';
  formularioAEliminar = null;
});

document.getElementById('confirmarEliminar').addEventListener('click', () => {
  if (formularioAEliminar) {
    formularioAEliminar.submit();
  }
  document.getElementById('modalConfirmacion').style.display = 'none';
});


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