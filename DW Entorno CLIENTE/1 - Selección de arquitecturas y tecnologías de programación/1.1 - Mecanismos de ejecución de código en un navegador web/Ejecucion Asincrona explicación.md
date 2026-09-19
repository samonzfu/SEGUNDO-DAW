# Ejecución Asíncrona

### ¿Qué es?

Es una forma de programar que le permite al sistema realizar tareas largas sin bloquear el resto del programa.

### ¿Por qué se usa en JavaScript?

JavaScript es single-threaded, lo que significa que procesa las órdenes en una fila y de uno en uno. Por eso la asincronía es el truco para delegar tareas pesadas y no quedarse esperando.

### Ejemplo visual:

- Ejecución síncrona: En una cafetería el camarero te toma nota, se queda esperando a que el barista preparé el café Y NO ATIENDE A NADIE MÁS HASTA QUE TE ENTREGUEN TU PEDIDO.

- Ejecución asíncrona: El camarero te toma nota, te da un ticket y pasa inmediatamente al siguiente cliente. Cuando tu pedido está listo te llaman.

### Ejemplos de uso:

- YouTube: Cuando vas a ver un vídeo lo primero que carga son las miniaturas de otros vídeos, el logo y la barra de búsqueda etc, antes que el propio vídeo en sí.

- Peticiones a APIs (fetch): Tu web pide los datos a un servidor la asincronía evita que la pantalla se quede congelada mientras el servidor responde.

- 
### Ejemplo práctico:

```
<script>
console.log("1. Inicio del proceso");

// Tarea asíncrona que tarda 2 segundos
setTimeout(() => {
    console.log("2. Datos recibidos del servidor");
}, 2000);

console.log("3. Fin del script principal");
</script>
```

Esto en consola aparecería de la siguiente manera:

1 - "1. Inicio del proceso"
2 - "3. Fin del script principal"
3 - "2. Datos recibidos del servidor"