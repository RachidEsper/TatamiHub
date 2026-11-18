/*
 * JavaScript sencillo para las vistas Blade de TatamiHub.
 * Las reglas de negocio se validan en el servidor; esto solo mejora la interacción.
 */
document.addEventListener("DOMContentLoaded", () => {
  // 1. Pide confirmación antes de enviar formularios con data-confirm (eliminar, cancelar).
  document.querySelectorAll("form[data-confirm]").forEach((form) => {
    form.addEventListener("submit", (event) => {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });

  // 2. Evita el doble envío: desactiva el botón después del primer clic.
  document.querySelectorAll("form").forEach((form) => {
    form.addEventListener("submit", (event) => {
      if (event.defaultPrevented) return;
      form.querySelectorAll("button[type=submit]").forEach((button) => { button.disabled = true; });
    });
  });

  // 3. Filtra la tabla de clases por disciplina sin recargar la página
  //    y anuncia el resultado a los lectores de pantalla (región role="status").
  const filter = document.querySelector("[data-filter-target]");
  if (filter) {
    const table = document.querySelector(filter.dataset.filterTarget);
    const emptyMessage = table.parentElement.querySelector(".filter-empty");
    const status = document.getElementById("filter-status");
    const rows = table.querySelectorAll("tbody tr[data-discipline]");

    filter.addEventListener("change", () => {
      let visible = 0;
      rows.forEach((row) => {
        const show = filter.value === "" || row.dataset.discipline === filter.value;
        row.classList.toggle("hide", !show);
        if (show) visible += 1;
      });
      emptyMessage?.classList.toggle("hide", visible > 0);
      if (status) {
        status.textContent = visible === 0
          ? "No hay clases de esa disciplina."
          : `Mostrando ${visible} ${visible === 1 ? "clase" : "clases"}.`;
      }
    });
  }

  // 4. Si el servidor devolvió errores de validación, lleva el foco al primer campo con error.
  //    Si no, y hay un mensaje de resultado (reserva confirmada, error, etc.), lo enfoca:
  //    los lectores de pantalla no siempre anuncian un role="status" que ya estaba al cargar.
  const target = document.querySelector("[aria-invalid='true']") ?? document.querySelector("[data-flash]");
  target?.focus();
});
