async function aprobarMonitor(id_postulacion) {
    const datos = new FormData();
    datos.append("id_postulacion", id_postulacion);
    datos.append("estado", "Aprobado");
    datos.append("_csrf", document.querySelector('meta[name="csrf-token"]')?.content || '');

    try {
        const res = await fetch("../php/aprobar_monitor.php", {
            method: "POST",
            body: datos
        });

        const data = await res.json();
        alert(data.message);
        if(data.success) location.reload();
    } catch (error) {
        console.error(error);
        alert("❌ Error al aprobar el monitor");
    }
}
