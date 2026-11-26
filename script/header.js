window.addEventListener('scroll', () => {
  const header = document.querySelector('.header');
  if (!header) return; // evita errores si la página no tiene encabezado
  if (window.scrollY > 50) header.classList.add('scrolled');
  else header.classList.remove('scrolled');
});



