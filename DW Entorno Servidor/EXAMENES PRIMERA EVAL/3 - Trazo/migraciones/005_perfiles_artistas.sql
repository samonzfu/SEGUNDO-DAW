-- Ejecutar una sola vez sobre red.db, tras realizar copia de seguridad.
-- Perfil editable: foto (avatar), banner, biografía, disciplina principal y enlace al portafolio.
-- avatar y banner guardan solo el nombre del archivo, que vive en front/uploads/.
ALTER TABLE personas ADD COLUMN avatar TEXT;
ALTER TABLE personas ADD COLUMN banner TEXT;
ALTER TABLE personas ADD COLUMN bio TEXT;
ALTER TABLE personas ADD COLUMN disciplina TEXT;
ALTER TABLE personas ADD COLUMN web TEXT;
