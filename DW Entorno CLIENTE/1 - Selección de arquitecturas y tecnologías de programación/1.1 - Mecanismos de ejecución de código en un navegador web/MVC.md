# Patrón MVC (Modelo-Vista-Controlador).

### ¿Qué es?

Es un estilo de arquitectura de software que separa la lógica de negocio, la interfaz de usuario y el flujo de datos en tres componentes independientes.

- **Modelo**: Maneja los datos y las reglas de negocio de la app. Se conecta a la BD (crear, leer, actualizar o eliminar datos).

- **Vista**: Interfaz gráfica con la quer interactúa el usuario. Muestra los datos que recibe del modelo en formato visual (como HTML) sin tomar decisiones de lógica.

- **Controlador**: Es el intermediario entre la vista y el modelo. Recibe las acciones del usuario (clicks, relleno de formularios, etc) pide los datos necesarios al modelo y selecciona una vista adecuada para responder.

### Flujo de trabajo.

1 - El usuario realiza una acción en la app (ej. hacer click en un botón).

2 - El controlador recibe esa petición.

3 - El controlador se comunica con el modelo para solicitar o modificar los datos requeridos.

4 - El modelo procesa la información con la BD y se la devuelve al controlador.

5 - El controlador envía esos datos a la Vista, la cual genera la interfaz final que se muestra de nuevo al usuario.

### Ventajas.

- Organización: Separaa las responsabilidades del código.

- Mantenimiento: Facilita encontrar y corregir errores sin romper otras partes del sistema.

- Escalabilidad: Permite que varios programadores trabajen al mismo tiempo en diferentes partes sin estorbarse.

- Reutilización: Permite usar un mismo modelo con diferentes vistas.