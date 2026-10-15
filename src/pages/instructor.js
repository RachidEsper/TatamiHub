/**
 * Pantallas del instructor. Las listas muestran solo clases del instructor actual;
 * api.saveAttendance() repite esa validación cuando se intenta guardar.
 */
import { badge, confirmedFor, disciplineOf, empty, esc, instructorOf, pageHeading, sessionCard, sessionOf, stat, studentOf } from "../components/ui.js";
import { formatDate, formatTime, hasStarted, localISO } from "../utils/date.js";

// Clases asignadas al instructor actual, ordenadas cronológicamente.
const mine = (state) => state.sessions.filter((item) => item.instructorId === state.currentUser.id)
  .sort((a, b) => (a.date + a.start).localeCompare(b.date + b.start));
// La asistencia se habilita al comenzar una clase no cancelada.
const canRecord = (session) => session.status !== "cancelada" && hasStarted(session);
// Si todavía no hay registro guardado, se muestra pendiente.
const attendanceStatus = (state, bookingId) => state.attendance.find((item) => item.bookingId === bookingId)?.status || "pendiente";

/** Resumen de clases propias, alumnos inscriptos y acceso rápido a asistencia. */
export function instructorHome(state) {
  const sessions = mine(state);
  const upcoming = sessions.filter((item) => item.status === "programada");
  const today = sessions.filter((item) => item.date === localISO(new Date()) && item.status !== "cancelada");
  const enrolled = upcoming.reduce((sum, item) => sum + confirmedFor(state, item.id).length, 0);
  const recordable = sessions.filter(canRecord).slice(-1)[0];
  return `${pageHeading("PANEL DEL INSTRUCTOR", `Hola, ${instructorOf(state, state.currentUser.id)?.name.split(" ")[0] || "instructor"}`,
    "Tus clases y alumnos, organizados en un solo lugar.")}
    <div class="grid grid-3" style="margin-bottom:22px">
      ${stat("Próximas clases", upcoming.length, "▦")}${stat("Clases de hoy", today.length, "◷")}${stat("Inscriptos próximos", enrolled, "♙")}
    </div>
    <div class="intro-panel" style="margin-bottom:28px"><div><span class="eyebrow">ACCESO RÁPIDO</span><h2 style="margin:10px 0">Asistencia al día</h2><p style="margin:0">Registrá presentes y ausentes una vez iniciada cada clase.</p></div>
      ${recordable ? `<a class="btn btn-primary" href="#/instructor/attendance/${esc(recordable.id)}">Registrar asistencia →</a>` : '<a class="btn btn-primary" href="#/instructor/classes">Ver mis clases →</a>'}</div>
    <div class="section-head"><h3>Próximas clases</h3><a class="text-link" href="#/instructor/classes">Ver todas →</a></div>
    ${upcoming.length ? `<div class="grid grid-3">${upcoming.slice(0, 3).map((item) => sessionCard(state, item, `<small class="muted">${item.enrolled} alumnos inscriptos</small>`)).join("")}</div>` :
      empty("Sin clases próximas", "Cuando se te asigne una clase aparecerá acá.")}
  `;
}

/** Lista todas las clases asignadas y enlaza al detalle de cada una. */
export function instructorClasses(state) {
  const sessions = mine(state);
  return `${pageHeading("TU AGENDA", "Mis clases", "Consultá las sesiones asignadas y abrí el registro de asistencia.")}
    ${sessions.length ? `<div class="grid grid-3">${sessions.map((item) => sessionCard(state, item,
      `<span class="muted">${item.enrolled} inscriptos</span><a class="btn btn-outline btn-small" href="#/instructor/detail/${esc(item.id)}">Ver detalle →</a>`)).join("")}</div>` :
      empty("Sin clases asignadas", "El administrador podrá asignarte nuevas sesiones.")}
  `;
}

/** Detalle de una clase asignada, con cupos y alumnos con reserva confirmada. */
export function instructorDetail(state, id) {
  const session = sessionOf(state, id);
  if (!session || session.instructorId !== state.currentUser.id) return empty("Clase no disponible", "Solo podés consultar clases asignadas a tu perfil.");
  const bookings = confirmedFor(state, id);
  return `${pageHeading("DETALLE DE CLASE", disciplineOf(state, session.disciplineId)?.name || "Clase",
    `${formatDate(session.date)} · ${formatTime(session)}`, '<a class="btn btn-outline" href="#/instructor/classes">← Mis clases</a>')}
    <div class="grid grid-3" style="margin-bottom:22px">
      ${stat("Inscriptos", bookings.length, "♙")}${stat("Capacidad", session.capacity, "▦")}${stat("Cupos libres", session.available, "◈")}
    </div>
    <div class="card card-body" style="margin-bottom:22px"><div class="spread"><div><h3>Registro de asistencia</h3>
      <p style="margin:0">${canRecord(session) ? "La clase ya comenzó. Podés registrar presentes y ausentes." : "Disponible desde el inicio de la clase."}</p></div>
      ${canRecord(session) ? `<a class="btn btn-primary" href="#/instructor/attendance/${esc(id)}">Abrir registro</a>` :
        '<button class="btn btn-outline" disabled>Aún no disponible</button>'}</div></div>
    <h3>Alumnos inscriptos</h3>
    ${bookings.length ? `<div class="stack">${bookings.map((booking) => `<div class="card card-body spread"><div class="row">
      <span class="avatar">${esc(studentOf(state, booking.studentId)?.name.split(" ").map((part) => part[0]).slice(0, 2).join("") || "?")}</span>
      <strong>${esc(studentOf(state, booking.studentId)?.name || "Alumno")}</strong></div>
      ${badge(attendanceStatus(state, booking.id))}</div>`).join("")}</div>` :
      empty("Sin inscriptos", "Los alumnos con reservas confirmadas aparecerán acá.")}
  `;
}

/** Formulario de asistencia; cada select se identifica por el ID de la reserva. */
export function attendancePage(state, id) {
  const session = sessionOf(state, id);
  if (!session || session.instructorId !== state.currentUser.id) return empty("Clase no disponible", "Solo podés consultar clases asignadas a tu perfil.");
  if (!canRecord(session)) return `${pageHeading("REGISTRO DE ASISTENCIA", "Aún no disponible", "El registro se habilita al comenzar la clase.")}
    <a class="btn btn-outline" href="#/instructor/classes">Volver a mis clases</a>`;
  const bookings = confirmedFor(state, id);
  return `${pageHeading("REGISTRO DE ASISTENCIA", disciplineOf(state, session.disciplineId)?.name || "Clase",
    `${formatDate(session.date)} · ${formatTime(session)} · ${bookings.length} alumnos inscriptos`,
    '<a class="btn btn-outline" href="#/instructor/classes">← Mis clases</a>')}
    <div class="card card-body" style="margin-bottom:20px"><div class="spread"><div><strong>Marcá el estado de cada alumno</strong>
      <p style="margin:4px 0 0">Solo aparecen reservas confirmadas. Los cambios se guardan en este navegador.</p></div>${badge(session.status)}</div></div>
    ${bookings.length ? `<form data-form="attendance" data-id="${esc(id)}"><div class="stack">
      ${bookings.map((booking) => `<div class="card card-body spread"><div class="row"><span class="avatar">${esc(studentOf(state, booking.studentId)?.name.split(" ").map((part) => part[0]).slice(0, 2).join("") || "?")}</span>
        <div><strong>${esc(studentOf(state, booking.studentId)?.name || "Alumno")}</strong><small class="muted" style="display:block">Reserva confirmada</small></div></div>
        <div class="field" style="min-width:160px"><label for="attendance-${esc(booking.id)}">Asistencia</label>
          <select class="select" id="attendance-${esc(booking.id)}" name="${esc(booking.id)}">
            ${["pendiente", "presente", "ausente"].map((status) => `<option value="${status}" ${attendanceStatus(state, booking.id) === status ? "selected" : ""}>${status[0].toUpperCase() + status.slice(1)}</option>`).join("")}
          </select></div></div>`).join("")}
      </div><div class="form-actions"><button class="btn btn-primary" type="submit">Guardar asistencia</button></div></form>` :
      empty("Sin alumnos inscriptos", "Todavía no hay reservas confirmadas para esta clase.")}
  `;
}

/** Historial de clases terminadas con totales de presentes y ausentes. */
export function instructorHistory(state) {
  const sessions = mine(state).filter((item) => item.status === "finalizada").reverse();
  return `${pageHeading("HISTORIAL", "Clases anteriores", "Consultá los registros de asistencia guardados.")}
    ${sessions.length ? `<div class="stack">${sessions.map((session) => {
      const bookings = confirmedFor(state, session.id);
      const present = bookings.filter((item) => attendanceStatus(state, item.id) === "presente").length;
      const absent = bookings.filter((item) => attendanceStatus(state, item.id) === "ausente").length;
      return `<div class="card card-body spread"><div><span class="eyebrow">${esc(disciplineOf(state, session.disciplineId)?.name)}</span>
        <h3 style="margin:6px 0">${formatDate(session.date)} · ${formatTime(session)}</h3>
        <span class="muted">${bookings.length} inscriptos · ${present} presentes · ${absent} ausentes</span></div>
        <a class="btn btn-outline btn-small" href="#/instructor/attendance/${esc(session.id)}">Ver registro →</a></div>`;
    }).join("")}</div>` : empty("Todavía no hay historial", "Las clases finalizadas aparecerán acá.")}
  `;
}
