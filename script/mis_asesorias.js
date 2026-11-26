let indice = 0;
let startX = 0;
let currentTranslate = 0;
let prevTranslate = 0;
let dragging = false;

const track = document.querySelector('.carrusel-track');
const tarjetas = document.querySelectorAll('.carrusel-track .tarjeta');

function mostrarTarjeta(n) {
    const total = tarjetas.length;
    if(total === 0) return;

    if(n >= total) indice = 0;
    else if(n < 0) indice = total - 1;
    else indice = n;

    const ancho = tarjetas[0].offsetWidth + 20; // 20px margin
    track.style.transition = 'transform 0.5s ease';
    track.style.transform = `translateX(${-indice * ancho}px)`;
    currentTranslate = -indice * ancho;
    prevTranslate = currentTranslate;
}

function moverCarrusel(n) {
    mostrarTarjeta(indice + n);
}

// ===== Swipe eventos =====
track.addEventListener('touchstart', touchStart);
track.addEventListener('touchmove', touchMove);
track.addEventListener('touchend', touchEnd);

function touchStart(e) {
    dragging = true;
    startX = e.touches[0].clientX;
    track.style.transition = 'none';
}

function touchMove(e) {
    if(!dragging) return;
    const currentX = e.touches[0].clientX;
    const diff = currentX - startX;
    track.style.transform = `translateX(${prevTranslate + diff}px)`;
}

function touchEnd(e) {
    dragging = false;
    const movedBy = currentTranslate - prevTranslate;

    if(movedBy < -50) moverCarrusel(indice + 1);
    else if(movedBy > 50) moverCarrusel(indice - 1);
    else track.style.transform = `translateX(${prevTranslate}px)`;
}

// ===== Resize =====
window.addEventListener('resize', () => mostrarTarjeta(indice));
window.addEventListener('DOMContentLoaded', () => mostrarTarjeta(indice));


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