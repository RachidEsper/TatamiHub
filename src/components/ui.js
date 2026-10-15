/**
 * Fragmentos HTML compartidos por varias pantallas. Las funciones reciben
 * datos y devuelven strings: main.js inserta esos strings en el documento.
 */
import { ACADEMY } from "../services/mockData.js";
import { duration, formatDate, formatTime } from "../utils/date.js";

// Las pantallas generan strings HTML; escapamos los textos variables antes de interpolarlos.
/** Convierte caracteres especiales para mostrar texto variable sin crear etiquetas HTML. */
export const esc = (value) => String(value ?? "").replace(/[&<>"']/g, (char) => ({
  "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;",
}[char]));

/** Relaciona nombres de navegación con símbolos de presentación. */
export const icon = (name) => ({
  home: "⌂", classes: "▦", bookings: "▤", profile: "◉", attendance: "✓",
  history: "◷", users: "♙", instructors: "♜", disciplines: "◇", logout: "↪",
}[name] || "•");

/** Logo y nombre enlazados a la página principal. */
export const brand = (light = false) => `<a class="brand" href="#/" aria-label="TatamiHub, inicio"><img src="./src/assets/logo.svg" alt="" /><span style="${light ? "color:white" : ""}">TatamiHub</span></a>`;
/** Traduce un estado interno a una etiqueta y un color visibles. */
export const badge = (status) => {
  const labels = {
    programada: "Programada", cancelada: "Cancelada", finalizada: "Finalizada",
    confirmada: "Confirmada", pendiente: "Pendiente", presente: "Presente", ausente: "Ausente",
    active: "Activo", inactive: "Inactivo",
  };
  const tones = { programada: "blue", confirmada: "green", presente: "green", active: "green", cancelada: "red", ausente: "red", inactive: "red", pendiente: "amber", finalizada: "" };
  return `<span class="badge ${tones[status] || ""}">${labels[status] || esc(status)}</span>`;
};

/** Mensaje reutilizable cuando una lista o búsqueda no tiene resultados. */
export const empty = (title, detail, action = "") => `
  <div class="empty"><div class="empty-icon" aria-hidden="true">◇</div>
    <h3>${esc(title)}</h3><p>${esc(detail)}</p>${action}</div>`;

/** Tarjeta pequeña para indicadores de los paneles. */
export const stat = (label, value, symbol = "◈") => `
  <div class="card stat-card"><span class="stat-icon" aria-hidden="true">${symbol}</span>
    <strong class="stat-value">${esc(value)}</strong><span class="stat-label">${esc(label)}</span></div>`;

/** Título, descripción y acción opcional de una pantalla interna. */
export const pageHeading = (eyebrow, title, subtitle, action = "") => `
  <div class="page-heading"><div><p class="eyebrow">${esc(eyebrow)}</p><h1>${esc(title)}</h1><p>${esc(subtitle)}</p></div>${action}</div>`;

/**
 * Campo de formulario con etiqueta. options puede configurar select, textarea,
 * tipo, límites, obligatoriedad y ayuda; el valor se escapa antes de insertarlo.
 */
export const field = (name, label, value = "", options = {}) => {
  const id = `field-${name}`;
  const common = `id="${id}" name="${esc(name)}" ${options.required ? "required" : ""}`;
  let control;
  if (options.choices) {
    control = `<select class="select" ${common}>${options.placeholder ? `<option value="">${esc(options.placeholder)}</option>` : ""}
      ${options.choices.map((choice) => `<option value="${esc(choice.value)}" ${choice.value === value ? "selected" : ""}>${esc(choice.label)}</option>`).join("")}</select>`;
  } else if (options.multiline) {
    control = `<textarea class="textarea" ${common}>${esc(value)}</textarea>`;
  } else {
    control = `<input class="input" type="${options.type || "text"}" ${common} value="${esc(value)}" ${options.min ? `min="${esc(options.min)}"` : ""} ${options.max ? `max="${esc(options.max)}"` : ""} ${options.placeholder ? `placeholder="${esc(options.placeholder)}"` : ""} />`;
  }
  return `<div class="field"><label for="${id}">${esc(label)}</label>${control}${options.hint ? `<small class="field-hint">${esc(options.hint)}</small>` : ""}</div>`;
};

// Búsquedas por ID y relaciones usadas por las páginas; si no existe, devuelven undefined.
export const disciplineOf = (state, id) => state.disciplines.find((item) => item.id === id);
export const instructorOf = (state, id) => state.instructors.find((item) => item.id === id);
export const studentOf = (state, id) => state.students.find((item) => item.id === id);
export const sessionOf = (state, id) => state.sessions.find((item) => item.id === id);
// A diferencia de una búsqueda por ID, esta función devuelve una lista de reservas vigentes.
export const confirmedFor = (state, id) => state.bookings.filter((item) => item.sessionId === id && item.status === "confirmada");
/** Forma las iniciales para los avatares de texto. */
export const initials = (name) => String(name || "?").split(" ").slice(0, 2).map((part) => part[0]).join("").toUpperCase();

/** Busca el nombre de disciplina de una clase y ofrece un texto de respaldo. */
export const sessionTitle = (state, session) => disciplineOf(state, session.disciplineId)?.name || "Disciplina no disponible";
/** Fecha, instructor y duración que se repiten en las tarjetas de clase. */
export const sessionMeta = (state, session) => `
  <span>◷ ${formatDate(session.date)} · ${formatTime(session)}</span>
  <span>♙ ${esc(instructorOf(state, session.instructorId)?.name || "Sin instructor")}</span>
  <span>⌛ ${duration(session)}</span>`;

/** Tarjeta de clase con ocupación calculada por api.snapshot() y acción opcional. */
export function sessionCard(state, session, action = "") {
  const fill = Math.min(100, Math.round(session.enrolled / session.capacity * 100));
  return `<article class="card session-card"><div class="card-body">
    <div class="spread"><span class="eyebrow">${esc(disciplineOf(state, session.disciplineId)?.short || "Clase")}</span>${badge(session.status)}</div>
    <h3>${esc(sessionTitle(state, session))}</h3>
    <div class="session-meta">${sessionMeta(state, session)}</div>
    <div><div class="spread"><small class="muted">${session.available} cupos disponibles</small><small class="muted">${session.enrolled}/${session.capacity}</small></div>
      <div class="progress" role="meter" aria-label="Ocupación" aria-valuenow="${session.enrolled}" aria-valuemin="0" aria-valuemax="${session.capacity}"><span style="width:${fill}%"></span></div></div>
    ${action ? `<div class="spread">${action}</div>` : ""}
  </div></article>`;
}

/** Opciones del menú lateral para cada rol; main.js usa las mismas rutas. */
export const navFor = {
  student: [
    ["home", "Inicio", "home"], ["classes", "Explorar clases", "classes"],
    ["bookings", "Mis reservas", "bookings"], ["profile", "Mi perfil", "profile"],
  ],
  instructor: [
    ["home", "Inicio", "home"], ["classes", "Mis clases", "classes"],
    ["history", "Historial", "history"],
  ],
  admin: [
    ["home", "Resumen", "home"], ["disciplines", "Disciplinas", "disciplines"],
    ["instructors", "Instructores", "instructors"], ["students", "Alumnos", "users"],
    ["classes", "Clases", "classes"], ["bookings", "Reservas", "bookings"],
  ],
};

/** Envuelve una pantalla interna con menú lateral y barra superior del perfil. */
export function appShell(state, role, path, content) {
  const person = role === "student" ? studentOf(state, state.currentUser.id) :
    role === "instructor" ? instructorOf(state, state.currentUser.id) : { name: "Administrador" };
  const roleLabel = { student: "Alumno", instructor: "Instructor", admin: "Administrador" }[role];
  const links = navFor[role].map(([slug, label, symbol]) => `
    <a class="side-link ${path === slug || (["attendance", "detail"].includes(path) && slug === "classes") ? "active" : ""}" href="#/${role}/${slug}">
      <span class="nav-symbol" aria-hidden="true">${icon(symbol)}</span>${label}</a>`).join("");
  return `<div class="app-shell" id="app-shell">
    <div class="mobile-backdrop" data-action="close-menu"></div>
    <aside class="sidebar" aria-label="Navegación del panel">
      ${brand(true)}
      <div class="sidebar-label">Panel ${roleLabel}</div>
      <nav>${links}</nav>
      <div class="sidebar-bottom">
        <button class="side-link btn-block" data-action="reset-demo"><span class="nav-symbol">↺</span>Restablecer demo</button>
        <button class="side-link btn-block" data-action="logout"><span class="nav-symbol">↪</span>Cerrar sesión</button>
        <div class="sidebar-user"><span class="avatar red">${initials(person?.name)}</span><div><strong>${esc(person?.name || roleLabel)}</strong><small>${roleLabel} demo</small></div></div>
      </div>
    </aside>
    <main class="app-main">
      <header class="app-topbar"><div class="row">
        <button class="btn btn-ghost mobile-menu" data-action="side-toggle" aria-label="Abrir menú" aria-expanded="false">☰</button>
        <strong>${esc(ACADEMY.name)}</strong>
      </div><div class="topbar-right"><span class="badge amber">Modo demostración</span><span class="muted">${esc(person?.name || roleLabel)}</span></div></header>
      <div class="app-content">${content}</div>
    </main>
  </div>`;
}
