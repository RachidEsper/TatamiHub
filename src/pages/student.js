/**
 * Pantallas del alumno. state viene de api.snapshot() y contiene cupos calculados;
 * ui guarda filtros temporales de búsqueda. Ninguna función escribe datos.
 */
import { badge, empty, esc, pageHeading, sessionCard, sessionOf, stat, studentOf, disciplineOf, instructorOf } from "../components/ui.js";
import { canCancelUntil, formatDate, formatTime, hasStarted } from "../utils/date.js";

// Estas funciones limitan la información al alumno que figura en currentUser.
const currentStudent = (state) => studentOf(state, state.currentUser.id);
const myBookings = (state) => state.bookings.filter((item) => item.studentId === state.currentUser.id);
// Copiamos la lista antes de ordenarla para no modificar el snapshot recibido.
const sortedSessions = (sessions) => [...sessions].sort((a, b) => (a.date + a.start).localeCompare(b.date + b.start));
// Una reserva confirmada de una clase terminada se presenta como finalizada.
const bookingStatus = (session, booking) => booking.status === "cancelada" ? "cancelada" : session.status === "cancelada" ? "cancelada" : session.status === "finalizada" ? "finalizada" : "confirmada";

/** Tarjeta de una reserva propia y botón de cancelar cuando todavía hay plazo. */
function bookingCard(state, booking) {
  const session = sessionOf(state, booking.sessionId);
  if (!session) return "";
  const status = bookingStatus(session, booking);
  const canCancel = status === "confirmada" && Date.now() <= canCancelUntil(session);
  return `<article class="card card-body">
    <div class="spread"><div><span class="eyebrow">${esc(disciplineOf(state, session.disciplineId)?.short || "Clase")}</span>
      <h3 style="margin:6px 0">${esc(disciplineOf(state, session.disciplineId)?.name)}</h3></div>${badge(status)}</div>
    <div class="session-meta" style="margin:12px 0 18px"><span>◷ ${formatDate(session.date)} · ${formatTime(session)}</span>
      <span>♙ ${esc(instructorOf(state, session.instructorId)?.name)}</span></div>
    ${canCancel ? `<button class="btn btn-danger btn-small" data-action="cancel-booking" data-id="${esc(booking.id)}">Cancelar reserva</button>` :
      status === "confirmada" ? '<small class="muted">El plazo de cancelación ya finalizó.</small>' : ""}
  </article>`;
}

/** Resumen del alumno: próxima clase, reservas activas e historial reciente. */
export function studentHome(state) {
  const student = currentStudent(state);
  const active = myBookings(state).filter((item) => item.status === "confirmada" && sessionOf(state, item.sessionId)?.status === "programada");
  const next = active.map((item) => sessionOf(state, item.sessionId)).sort((a, b) => (a.date + a.start).localeCompare(b.date + b.start))[0];
  const completed = myBookings(state).filter((item) => item.status === "confirmada" && sessionOf(state, item.sessionId)?.status === "finalizada");
  const recent = completed.slice(-3).reverse();
  const available = state.sessions.filter((item) => item.status === "programada" && item.available > 0).length;
  return `
    ${pageHeading("TU ENTRENAMIENTO", `Hola, ${student?.name.split(" ")[0] || "alumno"}`, "Organizá tu semana y seguí tu progreso en Academia Norte.")}
    <div class="grid grid-3" style="margin-bottom:22px">
      ${stat("Reservas activas", active.length, "▤")}${stat("Clases con cupos", available, "▦")}${stat("Clases completadas", completed.length, "✓")}
    </div>
    <div class="intro-panel" style="margin-bottom:25px"><div><span class="eyebrow">TU PRÓXIMA CLASE</span>
      <h2 style="margin:10px 0">${next ? esc(disciplineOf(state, next.disciplineId)?.name) : "Tu próximo desafío te espera"}</h2>
      <p style="margin:0">${next ? `${formatDate(next.date)} · ${formatTime(next)} · ${esc(instructorOf(state, next.instructorId)?.name)}` : "Explorá las clases disponibles y reservá tu primer lugar."}</p></div>
      <a class="btn btn-primary" href="#/student/classes">Explorar clases →</a></div>
    <div class="section-head"><div><h3>Historial reciente</h3><p>Tus últimas clases realizadas</p></div><a class="text-link" href="#/student/bookings">Ver mis reservas →</a></div>
    ${recent.length ? `<div class="grid grid-3">${recent.map((item) => bookingCard(state, item)).join("")}</div>` : empty("Todavía no hay historial", "Cuando completes clases, aparecerán acá.")}
  `;
}

/** Lista clases futuras filtradas y elige qué acción mostrar en cada tarjeta. */
export function studentClasses(state, ui) {
  const disciplines = state.disciplines.filter((item) => item.active);
  const sessions = sortedSessions(state.sessions.filter((item) => item.status === "programada")
    .filter((item) => !ui.studentDiscipline || item.disciplineId === ui.studentDiscipline)
    .filter((item) => !ui.studentDate || item.date === ui.studentDate));
  const booked = new Set(myBookings(state).filter((item) => item.status === "confirmada").map((item) => item.sessionId));
  return `
    ${pageHeading("ENCONTRÁ TU CLASE", "Explorar clases", "Elegí una sesión, revisá sus cupos y asegurá tu lugar.")}
    <div class="filter-bar">
      <div class="field"><label for="student-discipline">Disciplina</label><select class="select" id="student-discipline" name="student-discipline">
        <option value="">Todas</option>${disciplines.map((item) => `<option value="${esc(item.id)}" ${ui.studentDiscipline === item.id ? "selected" : ""}>${esc(item.name)}</option>`).join("")}</select></div>
      <div class="field"><label for="student-date">Fecha</label><input class="input" id="student-date" name="student-date" type="date" value="${esc(ui.studentDate || "")}" /></div>
      <button class="btn btn-ghost" data-action="clear-student-filters">Limpiar filtros</button>
    </div>
    ${sessions.length ? `<div class="grid grid-3">${sessions.map((session) => {
      const action = booked.has(session.id) ? '<button class="btn btn-outline btn-small" disabled>Ya reservada</button>' :
        session.available && !hasStarted(session) ? `<button class="btn btn-primary btn-small" data-action="book" data-id="${esc(session.id)}">Reservar lugar</button>` :
          hasStarted(session) ? '<button class="btn btn-outline btn-small" disabled>Ya comenzó</button>' :
          '<button class="btn btn-outline btn-small" disabled>Sin cupos</button>';
      return sessionCard(state, session, action);
    }).join("")}</div>` : empty("No encontramos clases", "Probá otra fecha o disciplina.")}
  `;
}

/** Separa las reservas propias en próximas, finalizadas y canceladas. */
export function studentBookings(state) {
  const all = myBookings(state).map((booking) => ({ booking, session: sessionOf(state, booking.sessionId) }))
    .filter((item) => item.session);
  const upcoming = all.filter(({ booking, session }) => bookingStatus(session, booking) === "confirmada")
    .sort((a, b) => (a.session.date + a.session.start).localeCompare(b.session.date + b.session.start));
  const finished = all.filter(({ booking, session }) => bookingStatus(session, booking) === "finalizada")
    .sort((a, b) => (b.session.date + b.session.start).localeCompare(a.session.date + a.session.start));
  const cancelled = all.filter(({ booking, session }) => bookingStatus(session, booking) === "cancelada");
  return `
    ${pageHeading("TU AGENDA", "Mis reservas", "Controlá tus próximas clases y consultá tu historial.", '<a class="btn btn-primary" href="#/student/classes">Explorar clases</a>')}
    <div class="stack">
      <section><div class="section-head"><h3>Próximas reservas · ${upcoming.length}</h3></div>
        ${upcoming.length ? `<div class="grid grid-3">${upcoming.map(({ booking }) => bookingCard(state, booking)).join("")}</div>` : empty("Sin reservas próximas", "Encontrá una clase para empezar.", '<a class="btn btn-primary" href="#/student/classes">Ver clases</a>')}</section>
      <section><div class="section-head"><h3>Finalizadas · ${finished.length}</h3></div>
        ${finished.length ? `<div class="grid grid-3">${finished.map(({ booking }) => bookingCard(state, booking)).join("")}</div>` : empty("Sin clases finalizadas", "Tu historial aparecerá acá.")}</section>
      <section><div class="section-head"><h3>Canceladas · ${cancelled.length}</h3></div>
        ${cancelled.length ? `<div class="grid grid-3">${cancelled.map(({ booking }) => bookingCard(state, booking)).join("")}</div>` : empty("Sin cancelaciones", "Las reservas canceladas quedan en tu historial.")}</section>
    </div>`;
}

/** Muestra los datos básicos del alumno actual, sin edición en esta etapa. */
export function studentProfile(state) {
  const student = currentStudent(state);
  return `${pageHeading("TU CUENTA", "Mi perfil", "Datos básicos del perfil de demostración.")}
    <div class="card card-body" style="max-width:650px"><div class="row" style="margin-bottom:24px"><span class="avatar large red">${esc(student?.name.split(" ").map((part) => part[0]).slice(0,2).join(""))}</span>
      <div><h3 style="margin:0">${esc(student?.name)}</h3><span class="muted">Alumno · ${student?.active ? "Cuenta activa" : "Cuenta inactiva"}</span></div></div>
      <div class="detail-list"><div class="detail-line"><span>Correo</span><strong>${esc(student?.email)}</strong></div>
        <div class="detail-line"><span>Teléfono</span><strong>${esc(student?.phone || "No informado")}</strong></div>
        <div class="detail-line"><span>Miembro desde</span><strong>${formatDate(student?.joined)}</strong></div></div>
      <p class="field-hint" style="margin-top:22px">La edición del perfil estará disponible cuando se integre el backend.</p>
    </div>`;
}
