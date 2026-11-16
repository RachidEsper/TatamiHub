/**
 * Servicio de la demostración: concentra reglas de negocio y permisos simulados.
 * Cada operación lee el estado, valida, modifica una copia y la guarda. Las
 * pantallas llaman a estas funciones en vez de acceder directamente al almacenamiento.
 */
import { readState, writeState, resetState } from "./storage.js";
import { canCancelUntil, endsAt, hasStarted, localISO, overlaps, startsAt } from "../utils/date.js";

// UI modules use only this interface. A future Laravel adapter can implement
// these operations with Fetch API while preserving the rendering layer.
const fail = (message) => { throw new Error(message); };
// Los IDs nuevos solo necesitan ser distintos dentro de esta demo local.
const nextId = (prefix) => `${prefix}${Date.now().toString(36)}${Math.random().toString(36).slice(2, 6)}`;
// Todas las escrituras devuelven la misma forma de datos que usan las pantallas.
const save = (state) => { writeState(state); return snapshot(); };
// Estas comprobaciones de rol ilustran permisos; un servidor deberá repetirlas.
const requireRole = (state, role) => {
  if (state.currentUser?.role !== role) fail("Esta acción requiere el perfil " + role + ".");
};
// Para reservar exigimos además que la cuenta del alumno siga activa.
const requireActiveStudent = (state) => {
  requireRole(state, "student");
  const student = state.students.find((item) => item.id === state.currentUser.id);
  if (!student?.active) fail("La cuenta del alumno está inactiva.");
  return student;
};
const required = (value, label) => {
  if (!String(value ?? "").trim()) fail(`Ingresá ${label}.`);
};
// Las operaciones sobre clases fallan con un mensaje claro si el ID no existe.
const getSession = (state, id) => state.sessions.find((item) => item.id === id) || fail("Clase no encontrada.");
// Solo las reservas confirmadas ocupan lugares; las canceladas quedan para historial.
const confirmed = (state, sessionId) => state.bookings.filter((item) => item.sessionId === sessionId && item.status === "confirmada");
// El estado finalizada depende del reloj; no hace falta modificar cada clase al terminar.
const statusOf = (session) => session.status === "cancelada" ? "cancelada" : endsAt(session) <= new Date() ? "finalizada" : "programada";

/** Devuelve el estado para lectura, con estado visible y cupos calculados por clase. */
export function snapshot() {
  const state = readState();
  // Finalizada y los cupos son datos derivados: no modificamos el historial almacenado.
  return {
    ...state,
    sessions: state.sessions.map((session) => ({
      ...session,
      status: statusOf(session),
      enrolled: confirmed(state, session.id).length,
      available: Math.max(0, session.capacity - confirmed(state, session.id).length),
    })),
  };
}

/** Selecciona una identidad fija para probar un perfil sin contraseña. */
export function selectDemo(role) {
  const ids = { student: "s1", instructor: "i1", admin: "admin" };
  if (!ids[role]) fail("Perfil de demostración inválido.");
  const state = readState();
  state.currentUser = { role, id: ids[role] };
  return save(state);
}

/** Cierra únicamente la sesión simulada; no borra reservas ni otros datos. */
export function signOut() {
  const state = readState();
  state.currentUser = null;
  return save(state);
}

/** Crea un alumno local y lo deja como usuario actual de la demo. */
export function registerStudent({ name, email }) {
  required(name, "tu nombre");
  required(email, "tu correo");
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) fail("Ingresá un correo válido.");
  const state = readState();
  if ([...state.students, ...state.instructors].some((item) => item.email.toLowerCase() === email.trim().toLowerCase())) fail("Ese correo ya figura en la demostración.");
  const student = { id: nextId("s"), name: name.trim(), email: email.trim().toLowerCase(), phone: "", active: true, joined: new Date().toISOString().slice(0, 10) };
  state.students.push(student);
  state.currentUser = { role: "student", id: student.id };
  return save(state);
}

/**
 * Crea una reserva confirmada si el alumno, la clase, el cupo y el horario lo permiten.
 * Recibe el ID de una clase; lanza Error con un mensaje visible si una regla falla.
 */
export function bookClass(sessionId) {
  // La disponibilidad visible es orientativa; comprobamos todas las reglas otra vez al guardar.
  const state = readState();
  const student = requireActiveStudent(state); // RN-01
  const session = getSession(state, sessionId);
  if (session.status === "cancelada" || hasStarted(session)) fail("La clase ya comenzó o fue cancelada."); // RN-06
  if (confirmed(state, sessionId).some((item) => item.studentId === student.id)) fail("Ya tenés una reserva activa para esta clase."); // RN-04
  if (confirmed(state, sessionId).length >= session.capacity) fail("La clase no tiene cupos disponibles."); // RN-02/03
  // Revisamos otras reservas del mismo alumno; overlaps compara intervalos del mismo día.
  const conflict = state.bookings.some((booking) => {
    if (booking.studentId !== student.id || booking.status !== "confirmada") return false;
    const bookedSession = getSession(state, booking.sessionId);
    return bookedSession.status !== "cancelada" && overlaps(session, bookedSession);
  });
  if (conflict) fail("Ya tenés una reserva en ese horario."); // RN-05
  state.bookings.push({ id: nextId("b"), sessionId, studentId: student.id, status: "confirmada", createdAt: new Date().toISOString() });
  return save(state);
}

/** Cancela una reserva propia hasta dos horas antes; conserva el registro histórico. */
export function cancelBooking(bookingId) {
  const state = readState();
  requireRole(state, "student");
  const student = state.students.find((item) => item.id === state.currentUser.id);
  if (!student) fail("Alumno no encontrado.");
  const booking = state.bookings.find((item) => item.id === bookingId && item.studentId === student.id);
  if (!booking || booking.status !== "confirmada") fail("No hay una reserva activa para cancelar.");
  const session = getSession(state, booking.sessionId);
  if (Date.now() > canCancelUntil(session)) fail("La reserva solo puede cancelarse hasta dos horas antes de la clase."); // RN-07
  // No se elimina la reserva: el estado cancelado conserva el historial y deja de consumir cupo.
  booking.status = "cancelada"; // RN-08
  booking.cancelledAt = new Date().toISOString();
  return save(state);
}

/**
 * Guarda estados de asistencia para una clase asignada al instructor actual.
 * updates es un objeto { idDeReserva: "pendiente" | "presente" | "ausente" }.
 */
export function saveAttendance(sessionId, updates) {
  const state = readState();
  requireRole(state, "instructor");
  const session = getSession(state, sessionId);
  if (session.instructorId !== state.currentUser.id) fail("Solo el instructor asignado puede registrar asistencia."); // RN-09
  if (session.status === "cancelada" || !hasStarted(session)) fail("La asistencia se habilita al comenzar la clase.");
  for (const [bookingId, status] of Object.entries(updates)) {
    if (!["pendiente", "presente", "ausente"].includes(status)) fail("Estado de asistencia inválido.");
    const booking = state.bookings.find((item) => item.id === bookingId && item.sessionId === sessionId && item.status === "confirmada");
    if (!booking) fail("Solo se registra asistencia de alumnos con reserva confirmada."); // RN-10
    const existing = state.attendance.find((item) => item.bookingId === bookingId);
    if (existing) { existing.status = status; existing.savedAt = new Date().toISOString(); }
    else state.attendance.push({ id: nextId("a"), bookingId, status, savedAt: new Date().toISOString() });
  }
  return save(state);
}

/** Crea o edita una disciplina; input.id indica edición. */
export function saveDiscipline(input) {
  const state = readState();
  requireRole(state, "admin");
  required(input.name, "el nombre de la disciplina");
  const name = input.name.trim();
  if (state.disciplines.some((item) => item.name.toLowerCase() === name.toLowerCase() && item.id !== input.id)) fail("Ya existe esa disciplina.");
  const item = input.id ? state.disciplines.find((entry) => entry.id === input.id) : null;
  if (input.id && !item) fail("Disciplina no encontrada.");
  if (item) Object.assign(item, { name, short: input.short?.trim() || name, description: input.description?.trim() || "", active: item.active });
  else state.disciplines.push({ id: nextId("d"), name, short: input.short?.trim() || name, slug: "custom", description: input.description?.trim() || "", active: true });
  return save(state);
}

/** Activa o desactiva una disciplina sin borrar las clases históricas. */
export function toggleDiscipline(id) {
  const state = readState();
  requireRole(state, "admin");
  const item = state.disciplines.find((entry) => entry.id === id) || fail("Disciplina no encontrada.");
  item.active = !item.active;
  return save(state);
}

/** Crea o edita un instructor y evita correos duplicados en la demo. */
export function saveInstructor(input) {
  const state = readState();
  requireRole(state, "admin");
  required(input.name, "el nombre del instructor");
  required(input.email, "el correo");
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.email)) fail("Ingresá un correo válido.");
  const item = input.id ? state.instructors.find((entry) => entry.id === input.id) : null;
  if (input.id && !item) fail("Instructor no encontrado.");
  if ([...state.instructors.filter((entry) => entry.id !== input.id), ...state.students].some((entry) => entry.email.toLowerCase() === input.email.trim().toLowerCase())) fail("Ese correo ya figura en la demostración.");
  const values = { name: input.name.trim(), email: input.email.trim(), specialty: input.specialty?.trim() || "", bio: input.bio?.trim() || "", active: item ? item.active : true };
  if (item) Object.assign(item, values);
  else state.instructors.push({ id: nextId("i"), ...values });
  return save(state);
}

/** Activa o desactiva un instructor sin borrar sus clases históricas. */
export function toggleInstructor(id) {
  const state = readState();
  requireRole(state, "admin");
  const item = state.instructors.find((entry) => entry.id === id) || fail("Instructor no encontrado.");
  item.active = !item.active;
  return save(state);
}

/** Activa o desactiva un alumno; una cuenta inactiva no puede reservar. */
export function toggleStudent(id) {
  const state = readState();
  requireRole(state, "admin");
  const item = state.students.find((entry) => entry.id === id) || fail("Alumno no encontrado.");
  item.active = !item.active;
  return save(state);
}

/**
 * Crea o edita una clase futura. Valida datos, capacidad y conflictos del
 * instructor; al editar también protege las reservas existentes de los alumnos.
 */
export function saveClass(input) {
  const state = readState();
  requireRole(state, "admin"); // RN-14
  const discipline = state.disciplines.find((item) => item.id === input.disciplineId && item.active);
  const instructor = state.instructors.find((item) => item.id === input.instructorId && item.active);
  if (!discipline || !instructor) fail("Seleccioná una disciplina y un instructor activos."); // RN-11
  if (!/^\d{4}-\d{2}-\d{2}$/.test(input.date || "") || !/^\d{2}:\d{2}$/.test(input.start || "") || !/^\d{2}:\d{2}$/.test(input.end || "")) fail("Ingresá una fecha y horarios válidos.");
  const candidate = { date: input.date, start: input.start, end: input.end };
  if (Number.isNaN(startsAt(candidate).getTime()) || localISO(startsAt(candidate)) !== input.date || input.start >= input.end || startsAt(candidate) <= new Date()) fail("La clase debe comenzar en una fecha futura válida y finalizar después de su inicio.");
  const capacity = Number(input.capacity);
  if (!Number.isInteger(capacity) || capacity < 1 || capacity > 200) fail("La capacidad debe estar entre 1 y 200.");
  const existing = input.id ? getSession(state, input.id) : null;
  if (existing?.status === "cancelada") fail("No se puede editar una clase cancelada.");
  if (existing && endsAt(existing) <= new Date()) fail("No se puede editar una clase finalizada.");
  if (existing && confirmed(state, existing.id).length > capacity) fail("La capacidad no puede ser menor que las reservas confirmadas.");
  if (existing) {
    // Mover una clase tampoco puede superponer las reservas de los alumnos ya inscriptos.
    const bookedStudents = new Set(confirmed(state, existing.id).map((booking) => booking.studentId));
    const createsConflict = state.bookings.some((booking) => {
      if (booking.status !== "confirmada" || !bookedStudents.has(booking.studentId) || booking.sessionId === existing.id) return false;
      const other = getSession(state, booking.sessionId);
      return other.status !== "cancelada" && overlaps(other, candidate);
    });
    if (createsConflict) fail("El nuevo horario se superpone con otra reserva de un alumno inscripto.");
  }
  if (state.sessions.some((item) => item.id !== input.id && item.instructorId === input.instructorId && item.status !== "cancelada" && overlaps(item, candidate))) fail("El instructor ya tiene una clase en ese horario."); // RN-12
  const values = { disciplineId: input.disciplineId, instructorId: input.instructorId, date: input.date, start: input.start, end: input.end, capacity };
  if (existing) Object.assign(existing, values);
  else state.sessions.push({ id: nextId("c"), ...values, status: "programada" });
  return save(state);
}

/** Cancela una clase vigente y sus reservas confirmadas, conservando el historial. */
export function cancelClass(id) {
  const state = readState();
  requireRole(state, "admin"); // RN-14
  const session = getSession(state, id);
  if (session.status === "cancelada" || endsAt(session) <= new Date()) fail("Solo se pueden cancelar clases vigentes.");
  session.status = "cancelada";
  for (const booking of confirmed(state, id)) {
    booking.status = "cancelada";
    booking.cancelledAt = new Date().toISOString();
    booking.cancelReason = "class";
  } // RN-13: records remain in history.
  return save(state);
}

/** Vuelve a generar todos los datos ficticios y cierra la sesión demo. */
export const resetDemo = () => resetState();
