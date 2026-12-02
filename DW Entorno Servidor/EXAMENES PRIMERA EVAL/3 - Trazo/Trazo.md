## 1 - INTRODUCCIÓN.

En mi opinión en las redes sociales actuales ahora hay demasiado contenido y demasiado variado. Trazo pretende centrarse en un único público: artistas. Para que puedan darse a conocer entre ellos y subir sus trabajos.

## 2 - ¿PARA QUÉ SIRVE EL PROGRAMA?

Esta app sirve tanto para portfolio como para disfrute personal. Puedes darte a conocer como artista y publicar videos y fotos o ver las obras de los demás. 

Entre sus funciones yo destacaría las siguientes:
- Cada usuario tiene su foto de perfil y banner, biografía y una cuadrícula con todos sus trabajos.
- Puede publicar fotos y vídeos indicando su disciplina.
- Puede seguir a otros usuarios y ver sus publicaciones, comentarlas o darle like.

## 3 - CUESTIONES TÉCNICAS DEL PROYECTO.

La app tiene tres partes más o menos.
- La pantalla (HTML, CSS y JavaScript sin librerías)
- Un archivo PHP que atiende las peticiones.
- Una base de datos SQLite con una carpeta para las fotos y los vídeos. 
De esta manera no hay nada que instalar y es fácil de explicar. Lo malo es que SQLite aguanta peor con muchos usuarios a la vez. 
Así se organiza la base de datos:  personas, publicaciones, comentarios, me gusta y conexiones. Para evitar duplicados, nadie puede dar dos me gusta a lo mismo, y los cambios de estructura se hacen con migraciones numeradas que no borran datos.

En cuanto a seguridad, para proteger a los usuarios, las contraseñas no se guardan en texto claro, las consultas a la base de datos van preparadas contra la inyección SQL, el servidor comprueba siempre que cada persona solo toque lo suyo. Las pruebas me hicieron encontrar un fallo: borrar una publicación con me gusta fallaba por cómo estaba definida la base de datos (ahora se borran antes sus me gusta y comentarios).
Faltaría añadir protección contra CSRF, límite de intentos de acceso y verificación del correo pero es una buena muestra de en lo que se puede convertir.

## 4 - DESPEDIDA, CIERRE Y RESUMEN.

El problema pincipal como mencioné antes era encontrar a otros artistas más fácilmente o darse a conocer en el mundillo, Trazo hace que eso sea posible. Es una red social más compactada. Como mejora me gustaría añadir la comunicación entre mensaje sy poder buscar artistas por disciplina, habría que probarla con más personas también.