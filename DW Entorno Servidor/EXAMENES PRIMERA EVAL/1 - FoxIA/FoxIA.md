## 1 - INTRODUCCIÓN.

La principal razón por la que decidí elegir este proyecto fue el siguiente: a mucha gente no le agrada usar IA de terceros, no saber donde acaban sus datos o no poder usar esa misma IA sin conexión. Por eso hice FoxIA, porque es una alternativa muy sencilla para aquellos que no quieren depender de terceros, no quieren pagar una suscripción o dejar sus datos en manos de otros. 

## 2 - ¿PARA QUÉ SIRVE EL PROGRAMA?

FoxIA sirve para toda esas personas que he mencionado antes. Puedes usar la IA de manera local sin depender de conexión ya que la inteligencia artificial se ejecuta con Ollama.
Tus conversaciones no salen de tu equipo, no hay que pagar nada y una vez descargado el modelo no necesitas internet.

Las tres funciones que destacaría son:
- Creación de usuario y loggeo.
- Botón desplegable para poder elegir modelo según queramos.
- La propia app mientras la IA piensa una respuesta te dice cómo va la cosa y te comunica fallos y errores si los hay.

## 3 - CUESTIONES TÉCNICAS DEL PROYECTO.

La app consta de tres capas:
- Interfaz (HTML, CSS y JavaScript)
- Servidor en PHP
- Ollama (el motor de IA)

Usé PHP y SQLite ya que no obligan a instalar nada pesado y encima podía utilizar XAMPP (que es lo que uso de manera habitual para probar las apps). Lo malo de esto es que no está pensado para muchos usuarios a la vez y la respuesta llega toda de golpe y no palabra a palabra como las IAs populares, eso hace que pierda dinamismo.


Usé como asistente de IA Claude, me apoyé en el para rediseñar la interfaz con mi guía de estilos y para probar código poco a poco. Fui marcando objetivos y haciendo prueba y error.

Hablando de seguridad: las contraseñas se guardan hasheadas, cada petición lleva un token contra ataques CSRF, se limita el tamaño de los mensajes y lo que escribe la IA se muestra escapado para que no pueda inyectar código en la página. Probé los errores con un Ollama simulado. 
Fallo que detecté usando la app: "Unexpected end of JSON input". El servidor me devolvía una respuesta vacía, seguramente porque PHP al tardar demasiado cortaba la petición. Corregí este error quitando ese límite mientras la IA responde, tambien hice que ante cualquier fallo se notifique al usuario.

## 4 - DESPEDIDA, CIERRE Y RESUMEN.

Finalmente y como ya he comentado antes, esta aplicación pretende resolver el problema que muchos tienen: no saber donde acaban sus datos. FoxIA aún puede mejorar mucho más pero ya puede funcionar en tu propio ordenador, puedes crear una cuenta y puedes llevar un registro de tus conversaciones.
Hay cosas a mejorar por supuesto, no lo he probado con usuarios reales y depende de la potencia del ordenador también. La siguiente mejora sería mostrar las respuestas palabra a palabra, añadir generación de imágenes y probarlo con compañeros para ver su utilidad real. 