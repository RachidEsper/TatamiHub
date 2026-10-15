/**
 * Persistencia de la demo. Todo el estado se guarda bajo una sola clave.
 * La versión permite detectar datos viejos si cambia el formato en el futuro.
 */
import { createSeed } from "./mockData.js";

const KEY = "tatamihub-demo-v1";
let memory = null;

// Este archivo es la única capa que conoce localStorage. El servicio trabaja con objetos.
/** Lee el estado guardado o crea datos semilla si todavía no existe. */
export function readState() {
  try {
    const raw = localStorage.getItem(KEY);
    const parsed = raw ? JSON.parse(raw) : null;
    if (parsed?.version === 1 && Array.isArray(parsed.sessions) && Array.isArray(parsed.bookings)) return parsed;
  } catch {
    // The demo remains usable in browsers that block localStorage.
  }
  // Sin datos válidos o sin permiso de almacenamiento, iniciamos la demo en memoria.
  if (!memory) memory = createSeed();
  return structuredClone(memory);
}

/** Guarda el estado tanto en memoria como en localStorage cuando está disponible. */
export function writeState(state) {
  memory = structuredClone(state);
  try { localStorage.setItem(KEY, JSON.stringify(state)); } catch { /* In-memory demo fallback. */ }
}

/** Reemplaza los cambios locales por un conjunto nuevo de datos de prueba. */
export function resetState() {
  const state = createSeed();
  writeState(state);
  return state;
}
