## 1 - INTRODUCCIÓN.

Me basé en ScarletRed para hacer esta app. En este caso cogí como ejemplo una veterinaria cuyo problema es que sigue sin digitalizar su información. PawCare pretende ayudar a esas veterinarias a poder migrar todos sus datos y poder llevar un buen registro de todos sus movimientos. Así como también un control de gastos y agenda.

## 2 - ¿PARA QUÉ SIRVE EL PROGRAMA?

La app ayuda tanto al personal de recepción como al de veterinaria.
Las funciones que personalmente destacaría son las siguientes:
- Fichas de mascota (con todos los datos de la misma).
- Alertas, ya sean de vencimiento de citas y medicamentos como de pagos, etc.
- Roles (admin, recepción y veterinario). Esto lo encuentro increíblemente útil a la hora de llevar un buen control y como añadido hace que la app sea más accesible ya que tienes justo la información esencial asociada a tu rol.

Por ahora hay varios límites como que los avisos no se envían solos y hay que llamar o escribir.

## 3 - CUESTIONES TÉCNICAS DEL PROYECTO.

Está hecha con PHP y SQLite y se ejecuta en un servidor local (XAMPP o el propio servidor de PHP). solo hace falta PHP con la extensión sqlite3. 
Elegí PHP y SQLite porque son lo que he trabajado en clase y porque son sencillos de instalar, en lugar de un framework o MySQL. Lo malo de esto es que no escala bien con muchos usuarios a la vez.
La base de datos es un único archivo. Se organiza en 18 tablas relacionadas: una mascota pertenece a un propietario, una cita a una mascota y a un veterinario, una factura a una cita. Hay valores únicos (chip, número de factura) para evitar duplicados, y la base impide borrar un registro que tiene otros asociados.

En cuanto a seguridad las contraseñas se guardan cifradas, los formularios llevan token anti-CSRF, el borrado se hace por POST, las entradas se validan en el servidor, cada rol solo accede a sus tablas y se bloquea el login un minuto tras cinco fallos. 
Usé Claude para analizar la app original hecha en clase, proponer ideas, añadir funcionalidades y hacer prueba y error. 

## 4 - DESPEDIDA, CIERRE Y RESUMEN.

Como mencioné antes esta app surge de un problema: una veterinaria con la información dispersa y sin digitalizar. PawCare se encarga de ordenar los datos, mostrar una ficha completa de las mascotas y avisar de vacunas y stock. Faltaría probarla en una clínica real con datos reales y recibir feedback. Como novedad añadiría el poder enviar avisos automáticamente por correo o SMS, copias de seguridad y pruebas automáticas.