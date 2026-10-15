/**
 * Datos iniciales ficticios de Academia Norte. createSeed() genera un estado
 * completo y nuevo cada vez; nadie debería modificar estas constantes directamente.
 */
import { relativeDate } from "../utils/date.js";

export const ACADEMY = {
  name: "Academia Norte",
  tagline: "Entrená con propósito.",
  address: "Pasaje del Tatami 123, Buenos Aires",
  email: "hola@academianorte.example",
  phone: "+54 11 5555-0142",
};

const studentNames = [
  "Lucía Fernández", "Mateo Torres", "Valentina Silva", "Tomás Gómez", "Sofía Ramírez",
  "Julián Pérez", "Camila López", "Benjamín Díaz", "Martina Ruiz", "Agustín Castro",
  "Emilia Rojas", "Facundo Molina", "Catalina Ortiz", "Nicolás Herrera", "Renata Vega",
];

// Se invoca al iniciar o restablecer la demo; fechas relativas mantienen ejemplos futuros y pasados.
/** Crea alumnos, catálogo, clases, reservas y asistencias iniciales relacionados por ID. */
export function createSeed() {
  const students = studentNames.map((name, index) => ({
    id: `s${index + 1}`,
    name,
    email: `${name.toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").replace(/ /g, ".")}@example.com`,
    phone: `+54 11 5555-${String(1001 + index).padStart(4, "0")}`,
    active: index !== 14,
    joined: relativeDate(-90 + index * 3),
  }));

  const disciplines = [
    { id: "d1", name: "Brazilian Jiu-Jitsu", short: "BJJ", slug: "bjj", description: "Técnica, estrategia y control en cada movimiento.", active: true },
    { id: "d2", name: "Boxeo", short: "Boxeo", slug: "boxeo", description: "Velocidad, coordinación y carácter dentro del ring.", active: true },
    { id: "d3", name: "Muay Thai", short: "Muay Thai", slug: "muaythai", description: "Una disciplina completa de golpes, defensa y resistencia.", active: true },
    { id: "d4", name: "MMA", short: "MMA", slug: "mma", description: "Entrenamiento integral de combate y acondicionamiento.", active: true },
  ];

  const instructors = [
    { id: "i1", name: "Martín Ríos", email: "martin.rios@example.com", specialty: "BJJ y MMA", bio: "Cinturón negro con diez años formando atletas de todos los niveles.", active: true },
    { id: "i2", name: "Paula Méndez", email: "paula.mendez@example.com", specialty: "Boxeo", bio: "Entrenadora enfocada en técnica, confianza y progreso sostenido.", active: true },
    { id: "i3", name: "Diego Salas", email: "diego.salas@example.com", specialty: "Muay Thai y MMA", bio: "Combina fundamentos clásicos con sesiones dinámicas y accesibles.", active: true },
  ];

  const sessions = [
    // c1 y c2 permiten mostrar reserva y cupo completo; c9 y c10 ya terminaron.
    { id: "c1", disciplineId: "d1", instructorId: "i1", date: relativeDate(2), start: "18:00", end: "19:30", capacity: 8, status: "programada" },
    { id: "c2", disciplineId: "d2", instructorId: "i2", date: relativeDate(3), start: "19:00", end: "20:00", capacity: 3, status: "programada" },
    { id: "c3", disciplineId: "d3", instructorId: "i3", date: relativeDate(4), start: "18:00", end: "19:30", capacity: 10, status: "programada" },
    { id: "c4", disciplineId: "d4", instructorId: "i1", date: relativeDate(4), start: "18:30", end: "19:45", capacity: 7, status: "programada" },
    { id: "c5", disciplineId: "d1", instructorId: "i1", date: relativeDate(5), start: "19:00", end: "20:30", capacity: 10, status: "programada" },
    { id: "c6", disciplineId: "d2", instructorId: "i2", date: relativeDate(6), start: "17:00", end: "18:00", capacity: 8, status: "programada" },
    { id: "c7", disciplineId: "d4", instructorId: "i3", date: relativeDate(8), start: "20:00", end: "21:15", capacity: 9, status: "programada" },
    { id: "c8", disciplineId: "d2", instructorId: "i2", date: relativeDate(1), start: "10:00", end: "11:00", capacity: 8, status: "cancelada" },
    { id: "c9", disciplineId: "d1", instructorId: "i1", date: relativeDate(-2), start: "18:00", end: "19:30", capacity: 10, status: "programada" },
    { id: "c10", disciplineId: "d2", instructorId: "i2", date: relativeDate(-1), start: "17:00", end: "18:00", capacity: 8, status: "programada" },
    { id: "c11", disciplineId: "d3", instructorId: "i3", date: relativeDate(7), start: "18:00", end: "19:30", capacity: 9, status: "programada" },
    { id: "c12", disciplineId: "d4", instructorId: "i1", date: relativeDate(3), start: "17:00", end: "18:15", capacity: 6, status: "programada" },
  ];

  const bookingPairs = [
    ["c1", "s2"], ["c1", "s3"], ["c2", "s2"], ["c2", "s3"], ["c2", "s4"],
    ["c3", "s1"], ["c3", "s5"], ["c4", "s6"], ["c5", "s1"], ["c5", "s7"],
    ["c6", "s8"], ["c7", "s9"], ["c9", "s1"], ["c9", "s2"],
    ["c10", "s3"], ["c10", "s4"], ["c11", "s10"], ["c12", "s11"],
  ];
  // Cada par vincula una clase con un alumno. Solo "confirmada" consume cupo.
  const bookings = bookingPairs.map(([sessionId, studentId], index) => ({
    id: `b${index + 1}`, sessionId, studentId, status: "confirmada", createdAt: new Date().toISOString(),
  }));
  bookings.push(
    { id: "b19", sessionId: "c1", studentId: "s1", status: "cancelada", createdAt: new Date().toISOString(), cancelledAt: new Date().toISOString() },
    { id: "b20", sessionId: "c8", studentId: "s5", status: "cancelada", createdAt: new Date().toISOString(), cancelledAt: new Date().toISOString() },
  );

  // La asistencia se relaciona con la reserva, no directamente con el alumno.
  const attendance = [
    { id: "a1", bookingId: "b13", status: "presente", savedAt: new Date().toISOString() },
    { id: "a2", bookingId: "b14", status: "ausente", savedAt: new Date().toISOString() },
    { id: "a3", bookingId: "b15", status: "presente", savedAt: new Date().toISOString() },
    { id: "a4", bookingId: "b16", status: "presente", savedAt: new Date().toISOString() },
  ];

  return { version: 1, currentUser: null, students, instructors, disciplines, sessions, bookings, attendance };
}
