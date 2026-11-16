/**
 * Fechas y horarios de la demo. date es "AAAA-MM-DD" y start/end son "HH:MM".
 * new Date() interpreta esos horarios en la zona local del navegador.
 */
/** Devuelve una fecha local en formato YYYY-MM-DD, sin conversión a UTC. */
export const localISO = (date) => {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
};

/** Fecha relativa a hoy, usada para generar datos de prueba vigentes. */
export function relativeDate(days) {
  const date = new Date();
  // Mediodía evita cambios inesperados de fecha al calcular días cerca de cambios de horario.
  date.setHours(12, 0, 0, 0);
  date.setDate(date.getDate() + days);
  return localISO(date);
}

// Se usa la misma fecha local para construir instantes de inicio y fin.
export const startsAt = (session) => new Date(`${session.date}T${session.start}:00`);
export const endsAt = (session) => new Date(`${session.date}T${session.end}:00`);
// Estas consultas comparan contra el momento actual, no contra una fecha fija.
export const isPast = (session) => endsAt(session).getTime() <= Date.now();
export const hasStarted = (session) => startsAt(session).getTime() <= Date.now();
// El plazo de cancelación termina exactamente dos horas antes del comienzo.
export const canCancelUntil = (session) => startsAt(session).getTime() - 2 * 60 * 60 * 1000;
// Intervalos [inicio, fin): si una clase termina al empezar otra, no hay superposición.
export const overlaps = (a, b) => a.date === b.date && a.start < b.end && b.start < a.end;

/** Presenta una fecha para la interfaz en español de Argentina. */
export function formatDate(value, options = { weekday: "short", day: "numeric", month: "short" }) {
  if (!value) return "—";
  const date = new Date(`${value}T12:00:00`);
  return new Intl.DateTimeFormat("es-AR", options).format(date);
}

/** Presenta el rango horario tal como se guardó en la clase. */
export const formatTime = (session) => `${session.start}–${session.end}`;
/** Calcula los minutos entre inicio y fin de una clase. */
export const duration = (session) => {
  const minutes = (Number(session.end.slice(0, 2)) * 60 + Number(session.end.slice(3))) -
    (Number(session.start.slice(0, 2)) * 60 + Number(session.start.slice(3)));
  return `${minutes} min`;
};
