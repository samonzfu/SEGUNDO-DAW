## 1 - INTRODUCCIÓN.

Hay muchas personas que necesitan imágenes sin copyright para darles diferentes usos, Imagina propone darles una solución sin tener que recurrir a IAs populares las cuales tienen limitación. Está pensada para que todo tipo de personas la puedan usar.

## 2 - ¿PARA QUÉ SIRVE EL PROGRAMA?

La app ayuda a cualquier persona a convertir una frase (idealmente en inglés)  en una imagen, aun sin tener ni idea de diseño ni de, por supuesto, programación. El usuario solo debe escribir lo que quiere, seleccionar los parámetros si es que desea ajustarlos y pulsar un botón.

Tres funciones a destacar:
- Barra de progreso: para mi esto es importante para que el usuario sepa lo que está pasando en todo momento y no piense que se ha colgado.
- Las ideas de ejemplo que he puesto hacen que el usuario sepa por dónde empezar.
- La galería, donde puedes ver tus imágenes generadas y descargarlas, eliminarlas o reutilizar la descripción que usaste para generarla.

En cuanto a limitaciones con una tarjeta gráfica tardaría segundos, pero solo con procesador puede tardar varios minutos, y a veces la imagen no sale como se espera.

## 3 - CUESTIONES TÉCNICAS DEL PROYECTO.

- La aplicación está hecha con Python y Flask
- El servidor se encarga de generar la imagen con Stable Diffusion.
- La web (HTML, CSS y JavaScript) solo muestra y pide.

Elegí un servidor local porque encaja con el objetivo de privacidad y no depende de servicios de terceros, aunque el coste es que exige un equipo potente y descargar el modelo (el cual pesa varios GB) la primera vez. Para que falle menos, las imágenes se generan en una cola y la web consulta el progreso, en lugar de esperar una petición larga que se corta. No uso base de datos y cada imagen se guarda como un PNG junto a un archivo con su descripción y ajustes, con nombres únicos para que nada se pise.

Para poder ejecutarla hace falta instalar Python y las librerías que se encuentran en el archivo Requirements.txt, también hay que abrir un localhost:5000. 

Aún no está publicada, para hacerlo haría falta un servidor con tarjeta gráfica y un buen sistema de usuarios.

Utilicé como ayuda Claude para proponer mejoras, revisar código y añadir funcionalidades. También lo usé para detectar fallos en la app, uno de ellos fue que el filtro de seguridad del modelo a veces devolvía una imagen negra sin motivo. Esto mismo lo corregí reintentándolo con otra semilla.

## 4 - DESPEDIDA, CIERRE Y RESUMEN.

Como mencioné antes, esta aplicación pretende solucionar el problema que comenté anteriormente. Poder darle forma a una idea transformándola en una imagen sin tener que pagar suscripciones o escribir grandes promps si lo que se busca es un resultado sencillo.
Finalmente la app funciona en tu propio ordenador, muestra el progreso, guarda tus creaciones y explica los errores.
No está perfecta, aún quedan cosas por mejorar como añadir un sistema de usuarios y generar copias de seguridad, pero lo esencial está resuelto.