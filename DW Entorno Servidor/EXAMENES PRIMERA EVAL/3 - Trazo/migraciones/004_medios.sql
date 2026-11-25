-- Ejecutar una sola vez sobre red.db, tras realizar copia de seguridad.
-- Guarda el nombre del archivo (foto o vídeo) subido con una publicación; los archivos viven en front/uploads/.
ALTER TABLE publicaciones ADD COLUMN medio TEXT;
