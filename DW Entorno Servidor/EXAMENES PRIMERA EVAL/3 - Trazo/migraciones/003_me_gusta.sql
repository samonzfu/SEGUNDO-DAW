-- Ejecutar una sola vez sobre red.db, tras realizar copia de seguridad (es idempotente).
-- Los "me gusta" reutilizan la tabla existente `reacciones` con tipo = 'me_gusta'.
-- Este índice impide que una persona dé el mismo tipo de reacción dos veces a una publicación.
CREATE UNIQUE INDEX IF NOT EXISTS idx_reacciones_unica ON reacciones(id_post,id_persona,tipo);
