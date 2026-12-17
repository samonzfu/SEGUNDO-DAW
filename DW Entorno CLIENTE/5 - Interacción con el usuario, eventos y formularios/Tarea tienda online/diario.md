1 - Mi prompt.

Actúa como un tutor de programación para la asignatura "Desarrollo Web en Entorno Cliente". Queremos construir una pequeña tienda online en HTML, CSS y JavaScript puro (vanilla JS), sin servidor ni backend, con pago simulado.

Reglas de trabajo (muy importantes):

Código básico y comprensible: Usa JavaScript sencillo, claro y bien comentado (por ejemplo, variables let/const, arrays, objetos, funciones, document.querySelector, addEventListener, createElement o plantillas simples). Evita frameworks, librerías externas, sintaxis muy avanzada o patrones complejos si no son necesarios. Si usas algún concepto que no sea básico, explícalo brevemente.

Paso a paso y con pruebas: No escribas todo el proyecto de golpe. Empieza únicamente por darme una planificación por pasos del proyecto. Después, cuando yo te lo pida, iremos bloque a bloque: primero me explicas qué vas a hacer, me das una parte pequeña de código para que la lea y la entienda, y me indicas qué pruebas hacer antes de pasar al siguiente paso.

Validaciones reales en cliente: Incluye validaciones reales en JavaScript (con mensajes de error claros en pantalla) para:

DNI/NIE español (comprobando formato y cálculo de la letra).

Código postal (5 dígitos).

Teléfono móvil (9 dígitos).

Tarjeta (formato/longitud y comprobación básica, por ejemplo Luhn si encaja en nivel básico).

Fecha de caducidad (formato MM/AA y que no esté caducada).

Requisitos de la tienda:

Temática: Pastelería.

Catálogo: Entre 4 y 6 productos de distintos tipos de pasteles o tartas (con nombre, precio, descripción breve y, si aplica, imagen/emoji o bloque visual sencillo).

Carrito: Añadir productos, modificar cantidades (sumar/restar o cambiar número, y eliminar si llega a 0 o se borra) y actualizar el total al momento.

Checkout: Formulario con datos de envío y datos de pago (simulado, mostrando un resumen/confirmación al completar).


2 - Como he ido haciendo paso a paso con ayuda de la IA la app:

1. Fase 1. Crear la estructura HTML
   - Crear el documento HTML.
   - Añadir cabecera con nombre y menú.
   - Crear una sección principal de bienvenida.
   - Preparar la sección del catálogo.
   - Crear el espacio donde aparecerá el carrito.
   - Preparar el apartado de compra.
   Conceptos: HTML semántico y estructura DOM

2. Fase 2. Diseñar la tienda con CSS
   - Definir una paleta de colores.
   - Diseñar la cabecera y el menú.
   - Crear tarjetas para los productos.
   - Diseñar los botones.
   - Organizar el carrito.
   - Adaptar la tienda a móviles y ordenadores.
   Conceptos: CSS, Flexbox y Grid

3. Fase 3. Crear el catálogo de productos
   Elegir los productos.
   - Crear un array de objetos con los productos.
   - Guardar nombre, precio, descripción e imagen.
   - Recorrer el array con un bucle.
   - Mostrar las tarjetas dinámicamente en HTML.
   Conceptos: arrays, objetos, bucles y createElement

4. Fase 4. Implementar el carrito
   - Añadir productos al carrito.
   - Evitar duplicados: si añadimos un producto existente, aumentar su cantidad.
   - Mostrar los productos seleccionados.
   - Permitir sumar y restar unidades.
   - Eliminar productos cuando su cantidad llegue a cero.
   - Calcular el subtotal de cada producto.
   - Actualizar el total general automáticamente.
   - Mostrar un mensaje cuando el carrito esté vacío.
   Conceptos: eventos, arrays, objetos y funciones

5. Fase 5. Crear el formulario de checkout
   
   El usuario podrá introducir sus datos de envío y pago.
   
   Datos personales y envío:
   - Nombre y apellidos.
   - DNI/NIE.
   - Dirección.
   - Código postal.
   - Teléfono móvil.
   Datos de pago simulado:
   - Número de tarjeta.
   - Fecha de caducidad.
   - CVV.
   También mostraremos el resumen del pedido antes de confirmar la compra.
   Conceptos: formularios, inputs y eventos submit

6. Fase 6. Programar las validaciones en JavaScript
   
   Crearemos funciones independientes para comprobar cada campo.
   Campo	Validación
   DNI	8 números y letra correcta
   NIE	Formato español y letra correcta
   Código postal	Exactamente 5 dígitos
   Teléfono	9 dígitos
   Tarjeta	Longitud/formato y algoritmo de Luhn
   Caducidad	Formato MM/AA y fecha no caducada
   CVV	3 o 4 dígitos
   Las validaciones mostrarán mensajes de error junto a los campos correspondientes.
   
   Por ejemplo:
   - «El DNI introducido no es válido».
   - «El código postal debe tener 5 dígitos».
   - «La tarjeta está caducada».
   Conceptos: condicionales, expresiones regulares y funciones

7. Fase 7. Simular el proceso de compra
   
   Cuando todos los datos sean correctos:
   - Comprobar que el carrito no esté vacío.
   - Mostrar un resumen del pedido.
   - Simular el procesamiento del pago.
   - Mostrar una pantalla de compra completada.
   - Generar un número de pedido ficticio.
   - Vaciar el carrito.
   Conceptos: condiciones y manipulación del DOM
   
8. Fase 8. Pruebas y revisión final
   
   Comprobaremos cada funcionalidad:
   - Añadir varios productos.
   - Añadir repetidamente el mismo producto.
   - Aumentar y reducir cantidades.
   - Eliminar productos.
   - Comprobar los cálculos del carrito.
   - Introducir DNI/NIE incorrectos y correctos.
   - Probar códigos postales y teléfonos.
   - Probar tarjetas con números incorrectos.
   - Probar fechas caducadas.
   - Completar una compra correctamente.
   - Comprobar que no se pueda comprar con el carrito vacío.