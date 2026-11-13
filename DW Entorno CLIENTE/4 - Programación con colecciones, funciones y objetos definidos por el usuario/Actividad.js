const datos = [
  ["Ana", "7", "8", "9"],
  ["Luis", "4", "abc", "5", "-1"],
  ["Marta", "10", "9", "11", "8"],
  ["Pedro", "3", "x", "5", "4"],
  ["Sofía", "6.5", "7.5"],
];

// 1 - Clase Alumno 
class Alumno {
  constructor(nombre, notas) {
    this.nombre = nombre;
    this.notas = notas; // array de números
  }

  media() {
    if (this.notas.length === 0) {
      return 0; 
    }
    const suma = this.notas.reduce((total, nota) => total + nota, 0);
    return suma / this.notas.length;
  }

  aprobado(notaMinima = 5) {
    return this.media() >= notaMinima;
  }
}

// 2 - Declaración de función
function convertirNotas(textos) {
  return textos
    .map((texto) => parseFloat(texto))                       // "abc" → NaN
    .filter((nota) => !isNaN(nota) && nota >= 0 && nota <= 10);
}

// 3 - Un objeto Alumno por fila
const alumnos = datos.map((fila) => {
  const nombre = fila[0];
  const notas = convertirNotas(fila.slice(1));
  return new Alumno(nombre, notas);
});

// 4. Ordenar de mayor a menor (localcompare por si tienen la misma ordenar por nombre)
alumnos.sort((a, b) => b.media() - a.media() || a.nombre.localeCompare(b.nombre));

// Para redondear a 2 decimales
const redondear = (numero) => Math.round(numero * 100) / 100;

// 5 - Una línea por alumno
console.log("=== Clasificación ===");
alumnos.forEach((alumno) => {
  const estado = alumno.aprobado() ? "Aprobado" : "Suspenso";
  console.log(
    `${alumno.nombre}: ${alumno.notas.join(", ")} → media ${redondear(alumno.media())} (${estado})`
  );
});

// 6 - Aprobados
const nombresAprobados = alumnos
  .filter((alumno) => alumno.aprobado())
  .map((alumno) => alumno.nombre);

if (nombresAprobados.length > 0) {
  console.log(`Aprobados: ${nombresAprobados.join(", ")}.`);
} else {
  console.log("No hay aprobados.");
}

// 7 - Media de la clase 
const mediaClase =
  alumnos.reduce((total, alumno) => total + alumno.media(), 0) / alumnos.length;
console.log(`Media de la clase: ${redondear(mediaClase)}`);

// Nota más alta
let notaMaxima = -1;
let alumnoMaximo = "";

for (const alumno of alumnos) {
  for (const nota of alumno.notas) {
    if (nota > notaMaxima) {
      notaMaxima = nota;
      alumnoMaximo = alumno.nombre;
    }
  }
}

console.log(`Nota más alta: ${notaMaxima} (${alumnoMaximo})`);
