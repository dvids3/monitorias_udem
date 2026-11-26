document.addEventListener("DOMContentLoaded", () => {
  fetch("../php/sidebar.php")
    .then(response => response.text())
    .then(data => {
      document.body.insertAdjacentHTML("afterbegin", data);

      const sidebar = document.getElementById("sidebar");
      const toggleBtn = document.getElementById("toggle-sidebar");
      const logoutBtn = document.getElementById("logout-btn");

      // Abrir/cerrar sidebar
      toggleBtn.addEventListener("click", (e) => {
        e.stopPropagation();
        sidebar.classList.toggle("visible");
        document.body.classList.toggle("sidebar-abierta");
      });

      // Cerrar al hacer clic fuera
      document.addEventListener("click", (e) => {
        if (
          sidebar.classList.contains("visible") &&
          !sidebar.contains(e.target) &&
          e.target !== toggleBtn
        ) {
          sidebar.classList.remove("visible");
          document.body.classList.remove("sidebar-abierta");
        }
      });

      // Activar enlace actual
      const currentPage = window.location.pathname.split("/").pop();
      document.querySelectorAll(".sidebar-nav a").forEach(link => {
        if (link.getAttribute("href") === currentPage) {
          link.classList.add("active");
        }
      });

      // Logout
      if (logoutBtn) {
        logoutBtn.addEventListener("click", async () => {
          try {
            await fetch("../php/logout.php", { method: "POST", credentials: "same-origin" });
          } finally {
            window.location.href = "../php/login.php";
          }
        });
      }

    })
    .catch(error => console.error("Error al cargar la sidebar:", error));
});
