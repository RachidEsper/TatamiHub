/**
 * Punto de entrada de la aplicación.
 * Conecta las rutas y eventos del navegador con las pantallas (src/pages/) y
 * las operaciones de la demo (src/services/api.js). No guarda datos por sí mismo.
 */
import * as api from "./services/api.js";
import { ACADEMY } from "./services/mockData.js";
import { appShell, disciplineOf, esc, sessionOf } from "./components/ui.js";
import { landing, authPage } from "./pages/public.js";
import { studentHome, studentClasses, studentBookings, studentProfile } from "./pages/student.js";
import { instructorHome, instructorClasses, instructorHistory, instructorDetail, attendancePage } from "./pages/instructor.js";
import { adminHome, adminDisciplines, adminInstructors, adminStudents, adminClasses, adminBookings, disciplineForm, instructorForm, classForm } from "./pages/admin.js";
import { formatDate, formatTime } from "./utils/date.js";

const app = document.getElementById("app");
const modalRoot = document.getElementById("modal-root");
const toastRegion = document.getElementById("toast-region");
// Filtros temporales de la interfaz: se pierden al recargar, a diferencia de los datos de la demo.
const ui = {
  publicDiscipline: "", publicDate: "", studentDiscipline: "", studentDate: "",
  studentSearch: "", bookingClass: "", bookingDate: "", bookingDiscipline: "",
};
let confirmHandler = null;
let lastRoute = null;
let focusBeforeModal = null;

// Las rutas con hash funcionan con un servidor estático, sin configuración de rutas en backend.
const route = () => (window.location.hash.slice(1) || "/").split("?")[0];
// Navega a otra pantalla. Si ya estamos allí, fuerza un render para actualizar datos.
const go = (path) => {
  if (route() === path) render();
  else window.location.hash = `#${path}`;
};

/** Lee el estado actual, elige la pantalla según el hash y reemplaza su HTML. */
function render() {
  // Cada render toma un snapshot nuevo para reflejar cambios de reservas, cupos y asistencia.
  const state = api.snapshot();
  const path = route();
  document.title = `${path === "/" ? ACADEMY.name : "TatamiHub"} · TatamiHub`;
  if (path === "/") app.innerHTML = landing(state, ui);
  else if (["/login", "/register", "/forgot"].includes(path)) app.innerHTML = authPage(path.slice(1));
  else {
    // Ejemplo: /instructor/attendance/c9 → rol, página e identificador de clase.
    const [, role, page = "home", id] = path.split("/");
    if (!["student", "instructor", "admin"].includes(role) || state.currentUser?.role !== role) {
      go("/login");
      return;
    }
    let content;
    if (role === "student") {
      content = ({ home: () => studentHome(state), classes: () => studentClasses(state, ui),
        bookings: () => studentBookings(state), profile: () => studentProfile(state) }[page] || (() => studentHome(state)))();
    } else if (role === "instructor") {
      content = ({ home: () => instructorHome(state), classes: () => instructorClasses(state),
        history: () => instructorHistory(state), detail: () => instructorDetail(state, id),
        attendance: () => attendancePage(state, id) }[page] || (() => instructorHome(state)))();
    } else {
      content = ({ home: () => adminHome(state), disciplines: () => adminDisciplines(state),
        instructors: () => adminInstructors(state), students: () => adminStudents(state, ui),
        classes: () => adminClasses(state), bookings: () => adminBookings(state, ui) }[page] || (() => adminHome(state)))();
    }
    app.innerHTML = appShell(state, role, page, content);
  }
  if (path !== lastRoute) {
    window.scrollTo(0, 0);
    lastRoute = path;
  }
}

/** Muestra un aviso temporal; textContent evita interpretar el mensaje como HTML. */
function toast(message, kind = "success") {
  const element = document.createElement("div");
  element.className = `toast ${kind}`;
  element.setAttribute("role", "status");
  element.textContent = message;
  toastRegion.append(element);
  window.setTimeout(() => element.remove(), 3800);
}

/** Cierra el diálogo y devuelve el foco al elemento desde el que se abrió. */
function closeModal() {
  modalRoot.innerHTML = "";
  confirmHandler = null;
  if (focusBeforeModal?.isConnected) focusBeforeModal.focus();
  focusBeforeModal = null;
}

/** Crea un diálogo accesible; body es HTML generado por nuestros componentes. */
function modal(title, body) {
  focusBeforeModal = document.activeElement;
  modalRoot.innerHTML = `<div class="modal-backdrop" data-action="backdrop"><section class="modal" role="dialog" aria-modal="true" aria-labelledby="modal-title">
    <div class="spread"><h2 id="modal-title">${esc(title)}</h2><button class="btn btn-ghost btn-small" data-action="close-modal" aria-label="Cerrar">✕</button></div>
    ${body}</section></div>`;
  modalRoot.querySelector(".modal button, .modal input, .modal select")?.focus();
}

/** Guarda una función para ejecutarla solo si el usuario confirma la acción. */
function confirm(title, detail, label, action, danger = false) {
  confirmHandler = action;
  modal(title, `<p>${esc(detail)}</p><div class="modal-actions">
    <button class="btn btn-outline" data-action="close-modal">Volver</button>
    <button class="btn ${danger ? "btn-danger" : "btn-primary"}" data-action="confirm-modal">${esc(label)}</button></div>`);
}

/** Ejecuta una operación del servicio, actualiza la vista y muestra éxito o error. */
function perform(action, success, next) {
  try {
    action();
    closeModal();
    if (next) go(next);
    else render();
    toast(success);
  } catch (error) {
    toast(error.message || "No se pudo completar la acción.", "error");
  }
}

document.addEventListener("click", (event) => {
  // Delegación de eventos: los botones se recrean al renderizar, pero este listener permanece.
  // data-scroll mueve a secciones de la landing; data-action identifica operaciones.
  const scroll = event.target.closest("[data-scroll]");
  if (scroll) {
    event.preventDefault();
    const id = scroll.dataset.scroll;
    if (route() !== "/") go("/");
    window.setTimeout(() => document.getElementById(id)?.scrollIntoView({ behavior: "smooth" }), 20);
    document.getElementById("site-header")?.classList.remove("open");
    return;
  }
  const target = event.target.closest("[data-action]");
  if (!target) return;
  const { action, id, role } = target.dataset;
  const state = api.snapshot();
  // Los modales y menús son estado visual. Las operaciones persistentes llaman a api.*.
  if (action === "backdrop" && event.target === target) closeModal();
  else if (action === "close-modal") closeModal();
  else if (action === "confirm-modal" && confirmHandler) {
    const handler = confirmHandler;
    confirmHandler = null;
    handler();
  }
  else if (action === "nav-toggle") {
    const header = document.getElementById("site-header");
    header?.classList.toggle("open");
    target.setAttribute("aria-expanded", String(header?.classList.contains("open")));
  }
  else if (action === "side-toggle") {
    const shell = document.getElementById("app-shell");
    shell?.classList.toggle("menu-open");
    target.setAttribute("aria-expanded", String(shell?.classList.contains("menu-open")));
  }
  else if (action === "close-menu") {
    document.getElementById("app-shell")?.classList.remove("menu-open");
    document.querySelector('[data-action="side-toggle"]')?.setAttribute("aria-expanded", "false");
  }
  else if (action === "demo-login") perform(() => api.selectDemo(role), `Ingresaste como ${{ student: "alumno", instructor: "instructor", admin: "administrador" }[role]} demo.`, `/${role}/home`);
  else if (action === "logout") perform(api.signOut, "Sesión demo cerrada.", "/");
  else if (action === "reset-demo") confirm("Restablecer demostración", "Se perderán los cambios simulados guardados en este navegador.", "Restablecer",
    () => perform(api.resetDemo, "Datos de demostración restablecidos.", "/"), true);
  else if (action === "landing-discipline") {
    ui.publicDiscipline = id;
    render();
    document.getElementById("horarios")?.scrollIntoView({ behavior: "smooth" });
  }
  else if (action === "clear-public-filters") {
    ui.publicDiscipline = ""; ui.publicDate = ""; render();
    document.getElementById("horarios")?.scrollIntoView();
  }
  else if (action === "clear-student-filters") { ui.studentDiscipline = ""; ui.studentDate = ""; render(); }
  else if (action === "clear-booking-filters") { ui.bookingClass = ""; ui.bookingDate = ""; ui.bookingDiscipline = ""; render(); }
  else if (action === "book") {
    const session = sessionOf(state, id);
    if (!session) return toast("Clase no encontrada.", "error");
    confirm("Confirmar reserva", `${disciplineOf(state, session.disciplineId)?.name} · ${formatDate(session.date)} · ${formatTime(session)}. ¿Querés reservar un lugar?`,
      "Confirmar reserva", () => perform(() => api.bookClass(id), "Reserva confirmada. ¡Nos vemos en clase!", "/student/bookings"));
  }
  else if (action === "cancel-booking") confirm("Cancelar reserva", "Esta acción liberará tu cupo y conservará la reserva en el historial.",
    "Cancelar reserva", () => perform(() => api.cancelBooking(id), "Reserva cancelada. El cupo volvió a estar disponible."), true);
  else if (action === "discipline-form") modal(id ? "Editar disciplina" : "Nueva disciplina", disciplineForm(state, id));
  else if (action === "instructor-form") modal(id ? "Editar instructor" : "Nuevo instructor", instructorForm(state, id));
  else if (action === "class-form") modal(id ? "Editar clase" : "Nueva clase", classForm(state, id));
  else if (action === "toggle-discipline") {
    const item = state.disciplines.find((entry) => entry.id === id);
    confirm(`${item?.active ? "Desactivar" : "Activar"} disciplina`, `Se actualizará el estado de ${item?.name}. Las clases existentes conservarán su historial.`,
      item?.active ? "Desactivar" : "Activar", () => perform(() => api.toggleDiscipline(id), "Disciplina actualizada."), item?.active);
  }
  else if (action === "toggle-instructor") {
    const item = state.instructors.find((entry) => entry.id === id);
    confirm(`${item?.active ? "Desactivar" : "Activar"} instructor`, `Se actualizará el estado de ${item?.name}. Las clases existentes conservarán su historial.`,
      item?.active ? "Desactivar" : "Activar", () => perform(() => api.toggleInstructor(id), "Instructor actualizado."), item?.active);
  }
  else if (action === "toggle-student") {
    const item = state.students.find((entry) => entry.id === id);
    confirm(`${item?.active ? "Desactivar" : "Activar"} alumno`, `Se actualizará el estado de ${item?.name}.`,
      item?.active ? "Desactivar" : "Activar", () => perform(() => api.toggleStudent(id), "Alumno actualizado."), item?.active);
  }
  else if (action === "cancel-class") {
    const item = sessionOf(state, id);
    confirm("Cancelar clase", `Se cancelará ${disciplineOf(state, item?.disciplineId)?.name} del ${formatDate(item?.date)}. Sus reservas activas pasarán a canceladas y quedarán en el historial.`,
      "Cancelar clase", () => perform(() => api.cancelClass(id), "Clase y reservas activas canceladas."), true);
  }
});

document.addEventListener("submit", (event) => {
  // Un único listener recibe todos los formularios según su atributo data-form.
  const form = event.target.closest("form[data-form]");
  if (!form) return;
  event.preventDefault();
  // FormData devuelve cadenas; api.js convierte y valida los valores necesarios.
  const data = Object.fromEntries(new FormData(form));
  const id = form.dataset.id;
  const button = form.querySelector('[type="submit"]');
  if (button) button.disabled = true;
  const kind = form.dataset.form;
  if (kind === "contact") {
    toast("Formulario de demostración: tu mensaje no fue enviado.");
    form.reset();
  } else if (kind === "forgot") {
    toast("Recuperación no disponible en la demo. No se envió ningún correo.");
    form.reset();
  } else if (kind === "register") {
    perform(() => api.registerStudent(data), "Perfil demo creado.", "/student/home");
  } else if (kind === "attendance") {
    perform(() => api.saveAttendance(id, data), "Asistencia guardada.");
  } else if (kind === "discipline") {
    perform(() => api.saveDiscipline({ ...data, id: id || undefined }), "Disciplina guardada.");
  } else if (kind === "instructor") {
    perform(() => api.saveInstructor({ ...data, id: id || undefined }), "Instructor guardado.");
  } else if (kind === "class") {
    perform(() => api.saveClass({ ...data, id: id || undefined }), "Clase guardada.");
  }
  if (button?.isConnected) button.disabled = false;
});

document.addEventListener("change", (event) => {
  // Los selectores y fechas modifican solo filtros temporales, no el estado persistido.
  const name = event.target.name;
  const filters = {
    "public-discipline": "publicDiscipline", "public-date": "publicDate",
    "student-discipline": "studentDiscipline", "student-date": "studentDate",
    "booking-class": "bookingClass", "booking-date": "bookingDate", "booking-discipline": "bookingDiscipline",
  };
  if (filters[name]) {
    ui[filters[name]] = event.target.value;
    const scrollY = window.scrollY;
    render();
    window.scrollTo(0, scrollY);
  }
});

document.addEventListener("input", (event) => {
  // La búsqueda se renderiza en cada tecla; restauramos foco y posición del cursor.
  if (event.target.name !== "student-search") return;
  const position = event.target.selectionStart;
  ui.studentSearch = event.target.value;
  render();
  const input = document.getElementById("student-search");
  input?.focus();
  input?.setSelectionRange(position, position);
});

document.addEventListener("keydown", (event) => {
  // Escape cierra el modal y Tab mantiene el foco dentro mientras está abierto.
  if (event.key === "Escape") closeModal();
  if (event.key === "Tab" && modalRoot.firstElementChild) {
    const focusables = [...modalRoot.querySelectorAll('button:not(:disabled),input:not(:disabled),select:not(:disabled),textarea:not(:disabled),a[href]')];
    const first = focusables[0];
    const last = focusables.at(-1);
    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last?.focus(); }
    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first?.focus(); }
  }
});

window.addEventListener("hashchange", render);
// Si otra pestaña modifica localStorage, refrescamos la vista actual.
window.addEventListener("storage", render);
render();
