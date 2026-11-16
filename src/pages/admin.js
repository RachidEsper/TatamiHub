/**
 * Pantallas del administrador. Construyen listados y formularios a partir del
 * snapshot; main.js envía cada acción a api.js, donde se comprueba el rol.
 */
import { badge, confirmedFor, disciplineOf, empty, esc, field, initials, instructorOf, pageHeading, sessionOf, stat, studentOf } from "../components/ui.js";
import { formatDate, formatTime, hasStarted, localISO } from "../utils/date.js";

const active = (item) => item.active ? badge("active") : badge("inactive");
// Orden descendente para consultar primero las clases más recientes.
const sortedSessions = (state) => [...state.sessions].sort((a, b) => (b.date + b.start).localeCompare(a.date + a.start));

/** Resumen: alumnos activos, clases próximas, reservas y porcentaje de ocupación. */
export function adminHome(state) {
  const upcoming = state.sessions.filter((item) => item.status === "programada");
  const confirmed = state.bookings.filter((item) => item.status === "confirmada" && upcoming.some((session) => session.id === item.sessionId));
  const capacity = upcoming.reduce((sum, item) => sum + item.capacity, 0);
  // Se evita dividir por cero cuando no hay clases futuras.
  const occupancy = capacity ? Math.round(confirmed.length / capacity * 100) : 0;
  const next = [...upcoming].sort((a, b) => (a.date + a.start).localeCompare(b.date + b.start)).slice(0, 5);
  return `${pageHeading("VISTA GENERAL", "Resumen de la academia", "Indicadores calculados a partir de los datos de la demostración.",
    '<button class="btn btn-primary" data-action="class-form">+ Nueva clase</button>')}
    <div class="grid grid-4" style="margin-bottom:26px">
      ${stat("Alumnos activos", state.students.filter((item) => item.active).length, "♙")}
      ${stat("Clases próximas", upcoming.length, "▦")}
      ${stat("Reservas confirmadas", confirmed.length, "▤")}
      ${stat("Ocupación próxima", `${occupancy}%`, "◈")}
    </div>
    <div class="section-head"><div><h3>Próximas sesiones</h3><p>Disponibilidad actual de las clases programadas</p></div><a class="text-link" href="#/admin/classes">Gestionar clases →</a></div>
    ${next.length ? `<div class="table-wrap"><table><thead><tr><th>Clase</th><th>Fecha</th><th>Instructor</th><th>Ocupación</th><th>Estado</th></tr></thead><tbody>
      ${next.map((session) => `<tr><td><strong>${esc(disciplineOf(state, session.disciplineId)?.name)}</strong></td>
        <td>${formatDate(session.date)} · ${formatTime(session)}</td><td>${esc(instructorOf(state, session.instructorId)?.name)}</td>
        <td>${session.enrolled}/${session.capacity}</td><td>${badge(session.status)}</td></tr>`).join("")}</tbody></table></div>` :
      empty("Sin clases programadas", "Creá una clase para empezar.")}
  `;
}

/** Catálogo de disciplinas con acciones de editar y activar/desactivar. */
export function adminDisciplines(state) {
  return `${pageHeading("CONFIGURACIÓN", "Disciplinas", "Organizá las disciplinas que ofrece la academia.",
    '<button class="btn btn-primary" data-action="discipline-form">+ Nueva disciplina</button>')}
    <div class="grid grid-2">${state.disciplines.map((item) => `<article class="card card-body">
      <div class="spread"><div><span class="eyebrow">${esc(item.short)}</span><h3 style="margin:6px 0">${esc(item.name)}</h3></div>${active(item)}</div>
      <p style="min-height:45px;margin:10px 0 18px">${esc(item.description || "Sin descripción")}</p>
      <div class="row"><button class="btn btn-outline btn-small" data-action="discipline-form" data-id="${esc(item.id)}">Editar</button>
        <button class="btn ${item.active ? "btn-danger" : "btn-outline"} btn-small" data-action="toggle-discipline" data-id="${esc(item.id)}">${item.active ? "Desactivar" : "Activar"}</button></div>
    </article>`).join("")}</div>`;
}

/** Equipo de instructores con acciones de edición y estado. */
export function adminInstructors(state) {
  return `${pageHeading("EQUIPO", "Instructores", "Mantené actualizado el equipo docente.",
    '<button class="btn btn-primary" data-action="instructor-form">+ Nuevo instructor</button>')}
    <div class="grid grid-3">${state.instructors.map((item) => `<article class="card card-body">
      <div class="spread"><span class="avatar large red">${initials(item.name)}</span>${active(item)}</div>
      <span class="eyebrow" style="display:block;margin-top:18px">${esc(item.specialty || "Instructor")}</span>
      <h3 style="margin:7px 0">${esc(item.name)}</h3><p style="min-height:62px">${esc(item.bio || item.email)}</p>
      <div class="row"><button class="btn btn-outline btn-small" data-action="instructor-form" data-id="${esc(item.id)}">Editar</button>
        <button class="btn ${item.active ? "btn-danger" : "btn-outline"} btn-small" data-action="toggle-instructor" data-id="${esc(item.id)}">${item.active ? "Desactivar" : "Activar"}</button></div>
    </article>`).join("")}</div>`;
}

/** Busca alumnos por nombre y permite cambiar su estado activo. */
export function adminStudents(state, ui) {
  const query = ui.studentSearch.toLocaleLowerCase("es").trim();
  const students = state.students.filter((item) => item.name.toLocaleLowerCase("es").includes(query));
  return `${pageHeading("COMUNIDAD", "Alumnos", "Consultá y activá las cuentas de la academia.")}
    <div class="filter-bar"><div class="field"><label for="student-search">Buscar por nombre</label>
      <input class="input" id="student-search" name="student-search" type="search" value="${esc(ui.studentSearch)}" placeholder="Nombre del alumno" /></div></div>
    ${students.length ? `<div class="table-wrap"><table><thead><tr><th>Alumno</th><th>Correo</th><th>Alta</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
      ${students.map((item) => `<tr><td><div class="row"><span class="avatar">${initials(item.name)}</span><strong>${esc(item.name)}</strong></div></td>
        <td>${esc(item.email)}</td><td>${formatDate(item.joined)}</td><td>${active(item)}</td>
        <td><button class="btn ${item.active ? "btn-danger" : "btn-outline"} btn-small" data-action="toggle-student" data-id="${esc(item.id)}">${item.active ? "Desactivar" : "Activar"}</button></td></tr>`).join("")}
    </tbody></table></div>` : empty("Sin resultados", "Probá con otro nombre.")}
  `;
}

/** Lista clases, cupos y estado; solo ofrece edición antes de que comiencen. */
export function adminClasses(state) {
  const sessions = sortedSessions(state);
  return `${pageHeading("PROGRAMACIÓN", "Clases", "Cada clase es una sesión concreta con fecha, horario y capacidad.",
    '<button class="btn btn-primary" data-action="class-form">+ Nueva clase</button>')}
    ${sessions.length ? `<div class="table-wrap"><table><thead><tr><th>Clase</th><th>Fecha y hora</th><th>Instructor</th><th>Cupos</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
      ${sessions.map((item) => `<tr><td><strong>${esc(disciplineOf(state, item.disciplineId)?.name)}</strong></td>
        <td>${formatDate(item.date)}<br><span class="muted">${formatTime(item)}</span></td>
        <td>${esc(instructorOf(state, item.instructorId)?.name)}</td><td>${item.enrolled}/${item.capacity}</td><td>${badge(item.status)}</td>
        <td><div class="row">${item.status === "programada" && !hasStarted(item) ?
          `<button class="btn btn-outline btn-small" data-action="class-form" data-id="${esc(item.id)}">Editar</button>
           <button class="btn btn-danger btn-small" data-action="cancel-class" data-id="${esc(item.id)}">Cancelar</button>` :
          '<span class="muted">Sin acciones</span>'}</div></td></tr>`).join("")}</tbody></table></div>` :
      empty("Sin clases", "Creá la primera sesión programada.")}
  `;
}

/** Lista reservas filtrables por clase, fecha y disciplina. */
export function adminBookings(state, ui) {
  const classes = [...state.sessions].sort((a, b) => (a.date + a.start).localeCompare(b.date + b.start));
  const rows = state.bookings.filter((booking) => {
    const session = sessionOf(state, booking.sessionId);
    return session &&
      (!ui.bookingClass || booking.sessionId === ui.bookingClass) &&
      (!ui.bookingDate || session.date === ui.bookingDate) &&
      (!ui.bookingDiscipline || session.disciplineId === ui.bookingDiscipline);
  }).sort((a, b) => {
    const first = sessionOf(state, a.sessionId);
    const second = sessionOf(state, b.sessionId);
    return (second.date + second.start).localeCompare(first.date + first.start);
  });
  return `${pageHeading("CONTROL DE CUPOS", "Reservas", "Consultá inscriptos, estados y ocupación por sesión.")}
    <div class="filter-bar">
      ${field("booking-class", "Clase", ui.bookingClass, { choices: [{ value: "", label: "Todas las clases" }, ...classes.map((item) => ({ value: item.id, label: `${disciplineOf(state, item.disciplineId)?.short} · ${formatDate(item.date)} ${item.start}` }))] })}
      ${field("booking-date", "Fecha", ui.bookingDate, { type: "date" })}
      ${field("booking-discipline", "Disciplina", ui.bookingDiscipline, { choices: [{ value: "", label: "Todas" }, ...state.disciplines.map((item) => ({ value: item.id, label: item.name }))] })}
      <button class="btn btn-ghost" data-action="clear-booking-filters">Limpiar filtros</button>
    </div>
    ${rows.length ? `<div class="table-wrap"><table><thead><tr><th>Alumno</th><th>Clase</th><th>Fecha</th><th>Estado</th><th>Ocupación</th></tr></thead><tbody>
      ${rows.map((booking) => {
        const session = sessionOf(state, booking.sessionId);
        return `<tr><td><strong>${esc(studentOf(state, booking.studentId)?.name || "Alumno")}</strong></td>
          <td>${esc(disciplineOf(state, session.disciplineId)?.name)}</td><td>${formatDate(session.date)} · ${formatTime(session)}</td>
          <td>${badge(booking.status)}</td><td>${session.enrolled}/${session.capacity}</td></tr>`;
      }).join("")}</tbody></table></div>` : empty("Sin reservas", "No hay inscripciones que coincidan con los filtros.")}
  `;
}

/** Formulario de disciplina; id presente significa edición. */
export function disciplineForm(state, id) {
  const item = state.disciplines.find((entry) => entry.id === id);
  return `<form class="stack" data-form="discipline" data-id="${esc(id || "")}">
    ${field("name", "Nombre", item?.name, { required: true })}
    ${field("short", "Nombre corto", item?.short, { required: true })}
    ${field("description", "Descripción", item?.description, { multiline: true })}
    <div class="form-actions"><button class="btn btn-outline" type="button" data-action="close-modal">Cancelar</button><button class="btn btn-primary" type="submit">Guardar disciplina</button></div>
  </form>`;
}

/** Formulario de instructor; id presente significa edición. */
export function instructorForm(state, id) {
  const item = state.instructors.find((entry) => entry.id === id);
  return `<form class="stack" data-form="instructor" data-id="${esc(id || "")}">
    <div class="form-grid">${field("name", "Nombre completo", item?.name, { required: true })}
      ${field("email", "Correo", item?.email, { type: "email", required: true })}</div>
    ${field("specialty", "Especialidad", item?.specialty, { required: true })}
    ${field("bio", "Presentación breve", item?.bio, { multiline: true })}
    <div class="form-actions"><button class="btn btn-outline" type="button" data-action="close-modal">Cancelar</button><button class="btn btn-primary" type="submit">Guardar instructor</button></div>
  </form>`;
}

/**
 * Formulario de clase. Ofrece recursos activos, pero conserva la opción actual
 * al editar; api.saveClass() decide si los datos finales son válidos.
 */
export function classForm(state, id) {
  const item = state.sessions.find((entry) => entry.id === id);
  const disciplines = state.disciplines.filter((entry) => entry.active || entry.id === item?.disciplineId);
  const instructors = state.instructors.filter((entry) => entry.active || entry.id === item?.instructorId);
  return `<form class="stack" data-form="class" data-id="${esc(id || "")}">
    <div class="form-grid">
      ${field("disciplineId", "Disciplina", item?.disciplineId || "", { required: true, choices: [{ value: "", label: "Seleccionar" }, ...disciplines.map((entry) => ({ value: entry.id, label: entry.name }))] })}
      ${field("instructorId", "Instructor", item?.instructorId || "", { required: true, choices: [{ value: "", label: "Seleccionar" }, ...instructors.map((entry) => ({ value: entry.id, label: entry.name }))] })}
      ${field("date", "Fecha", item?.date || "", { type: "date", required: true, min: localISO(new Date()) })}
      ${field("capacity", "Capacidad máxima", item?.capacity || 12, { type: "number", required: true, min: "1", max: "200" })}
      ${field("start", "Hora de inicio", item?.start || "", { type: "time", required: true })}
      ${field("end", "Hora de finalización", item?.end || "", { type: "time", required: true })}
    </div><p class="field-hint">Se rechazan fechas pasadas, cupos inválidos y horarios superpuestos del instructor.</p>
    <div class="form-actions"><button class="btn btn-outline" type="button" data-action="close-modal">Cancelar</button><button class="btn btn-primary" type="submit">Guardar clase</button></div>
  </form>`;
}
