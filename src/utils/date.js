export const localISO = (date) => {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
};

export function relativeDate(days) {
  const date = new Date();
  date.setHours(12, 0, 0, 0);
  date.setDate(date.getDate() + days);
  return localISO(date);
}

export const startsAt = (session) => new Date(`${session.date}T${session.start}:00`);
export const endsAt = (session) => new Date(`${session.date}T${session.end}:00`);
export const isPast = (session) => endsAt(session).getTime() <= Date.now();
export const hasStarted = (session) => startsAt(session).getTime() <= Date.now();
export const canCancelUntil = (session) => startsAt(session).getTime() - 2 * 60 * 60 * 1000;
export const overlaps = (a, b) => a.date === b.date && a.start < b.end && b.start < a.end;

export function formatDate(value, options = { weekday: "short", day: "numeric", month: "short" }) {
  if (!value) return "—";
  const date = new Date(`${value}T12:00:00`);
  return new Intl.DateTimeFormat("es-AR", options).format(date);
}

export const formatTime = (session) => `${session.start}–${session.end}`;
export const duration = (session) => {
  const minutes = (Number(session.end.slice(0, 2)) * 60 + Number(session.end.slice(3))) -
    (Number(session.start.slice(0, 2)) * 60 + Number(session.start.slice(3)));
  return `${minutes} min`;
};
