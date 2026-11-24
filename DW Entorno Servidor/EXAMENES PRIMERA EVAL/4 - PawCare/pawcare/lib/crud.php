<?php
// CRUD genérico: listado con búsqueda/orden/paginación, alta, edición y borrado validados

function filtro_busqueda(string $t, array $cols, string $q): array {
    if ($q === '') return ['', []];
    $fks = claves_foraneas($t); $or = [];
    foreach ($cols as $c) {
        $n = $c['name']; if ($n === 'contrasena') continue;
        $or[] = 'CAST("' . $n . '" AS TEXT) LIKE :q';
        if (isset($fks[$n]) && isset(ETIQUETA_SQL[$fks[$n]['tabla']]))   // también busca por el nombre del registro relacionado
            $or[] = '"' . $n . '" IN (SELECT "' . $fks[$n]['a'] . '" FROM "' . $fks[$n]['tabla'] . '" WHERE (' . etiqueta_sql($fks[$n]['tabla']) . ') LIKE :q)';
    }
    return [' WHERE ' . implode(' OR ', $or), ['q' => '%' . $q . '%']];
}
function crud_listar(string $t, array $cols, ?string $pk, string $q, string $orden, string $dir, int $pagina, bool $todo = false): array {
    [$where, $p] = filtro_busqueda($t, $cols, $q);
    $nombres = array_column($cols, 'name');
    if (!in_array($orden, $nombres, true)) $orden = $pk ?? $nombres[0];
    $dir = strtoupper($dir) === 'DESC' ? 'DESC' : 'ASC';
    $total = (int)escalar('SELECT COUNT(*) FROM "' . $t . '"' . $where, $p);
    $paginas = max(1, (int)ceil($total / FILAS_PAGINA)); $pagina = min(max(1, $pagina), $paginas);
    $limite = $todo ? '' : ' LIMIT ' . FILAS_PAGINA . ' OFFSET ' . (($pagina - 1) * FILAS_PAGINA);
    $filas = consulta('SELECT * FROM "' . $t . '"' . $where . ' ORDER BY "' . $orden . '" ' . $dir . $limite, $p);
    return compact('filas', 'total', 'paginas', 'pagina', 'orden', 'dir');
}

function recalcular_total_cita($citaId): void {
    if ($citaId) ejecutar('UPDATE citas SET total=(SELECT ROUND(COALESCE(SUM(cantidad*precio_unitario),0),2) FROM lineas_cita WHERE cita_id=citas.id) WHERE id=:c', ['c' => (int)$citaId]);
}

/** Valida y guarda. Devuelve [errores por campo, valores, id]. $id = null → alta; si no → edición. */
function crud_guardar(string $t, array $cols, string $pk, array $post, ?string $id): array {
    $fks = claves_foraneas($t); $err = []; $vals = []; $editar = $id !== null;
    foreach ($cols as $c) {
        $n = $c['name']; if ($n === $pk) continue;
        $info = campo_info($t, $c, $fks); $raw = is_string($post[$n] ?? null) ? trim($post[$n]) : '';
        $obligatorio = (int)$c['notnull'] === 1;
        if ($info['tipo'] === 'password') {                       // la contraseña se guarda siempre con password_hash
            if ($raw === '') { if (!$editar) $err[$n] = 'Campo obligatorio'; continue; }   // vacío al editar = conservar
            if (strlen($raw) < 6) { $err[$n] = 'Mínimo 6 caracteres'; continue; }
            $vals[$n] = password_hash($raw, PASSWORD_DEFAULT); continue;
        }
        if ($raw === '') {
            if (!$obligatorio) $vals[$n] = null;
            elseif ($c['dflt_value'] === null || $editar) $err[$n] = 'Campo obligatorio';   // con valor por defecto, en alta se omite
            continue;
        }
        switch ($info['tipo']) {
            case 'select':
                if (!array_key_exists($raw, $info['opciones'])) { $err[$n] = 'Valor no válido'; break; }
                $vals[$n] = ($info['fk'] ?? false) || strtoupper($c['type']) === 'INTEGER' ? (int)$raw : $raw; break;
            case 'number':
                $x = str_replace(',', '.', $raw);
                if (!is_numeric($x) || (float)$x < 0) { $err[$n] = 'Introduce un número positivo'; break; }
                if ($info['step'] === '1' && !preg_match('/^\d+$/', $x)) { $err[$n] = 'Debe ser un número entero'; break; }
                $vals[$n] = $info['step'] === '1' ? (int)$x : round((float)$x, 2); break;
            case 'date':
                $d = DateTime::createFromFormat('Y-m-d', $raw);
                if (!$d || $d->format('Y-m-d') !== $raw) $err[$n] = 'Fecha no válida'; else $vals[$n] = $raw; break;
            case 'time':
                if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $raw)) $err[$n] = 'Hora no válida (HH:MM)'; else $vals[$n] = $raw; break;
            case 'email':
                if (!filter_var($raw, FILTER_VALIDATE_EMAIL)) $err[$n] = 'Correo no válido'; else $vals[$n] = $raw; break;
            case 'tel':
                if (!preg_match('/^[0-9+\s().-]{6,20}$/', $raw)) $err[$n] = 'Teléfono no válido'; else $vals[$n] = $raw; break;
            default:
                if (mb_strlen($raw) > ($info['tipo'] === 'textarea' ? 2000 : 255)) $err[$n] = 'Texto demasiado largo'; else $vals[$n] = $raw;
        }
    }
    if ($err) return [$err, $vals, $id];
    try {
        if ($editar) {
            $old = una('SELECT * FROM "' . $t . '" WHERE "' . $pk . '"=:id', ['id' => $id]);
            if (!$old) return [['_' => 'El registro ya no existe.'], $vals, $id];
            if ($vals) ejecutar('UPDATE "' . $t . '" SET ' . implode(',', array_map(fn($n) => '"' . $n . '"=:' . $n, array_keys($vals))) . ' WHERE "' . $pk . '"=:__id', $vals + ['__id' => $id]);
            $dif = [];
            foreach ($vals as $n => $v) if ((string)$v !== (string)($old[$n] ?? '')) $dif[] = $n === 'contrasena' ? 'contraseña cambiada' : "$n: " . ($old[$n] ?? '') . ' → ' . $v;
            registrar('editar', $t, $id, $dif ? implode('; ', $dif) : 'sin cambios');
            if ($t === 'lineas_cita') { recalcular_total_cita($old['cita_id']); recalcular_total_cita($vals['cita_id'] ?? null); }
        } else {
            if ($vals) ejecutar('INSERT INTO "' . $t . '"(' . implode(',', array_map(fn($n) => '"' . $n . '"', array_keys($vals))) . ') VALUES(' . implode(',', array_map(fn($n) => ':' . $n, array_keys($vals))) . ')', $vals);
            else db()->exec('INSERT INTO "' . $t . '" DEFAULT VALUES');
            $id = (string)db()->lastInsertRowID();
            registrar('crear', $t, $id, mb_substr(implode(', ', array_map(fn($k, $v) => $k === 'contrasena' ? 'contraseña' : "$k=$v", array_keys($vals), $vals)), 0, 300));
            if ($t === 'lineas_cita') recalcular_total_cita($vals['cita_id'] ?? null);
        }
    } catch (Exception $e) {
        $m = $e->getMessage();
        $err['_'] = str_contains($m, 'UNIQUE') ? 'Ya existe un registro con ese valor único (chip, usuario, número de factura…).'
                  : (str_contains($m, 'FOREIGN KEY') ? 'Alguna referencia no es válida.' : 'No se pudo guardar el registro.');
    }
    return [$err, $vals, $id];
}

/** Borra un registro. Devuelve '' si todo va bien o el mensaje de error. */
function crud_borrar(string $t, string $pk, string $id): string {
    if ($t === 'usuarios' && (int)$id === (int)$_SESSION['uid']) return 'No puedes eliminar tu propia cuenta.';
    $old = una('SELECT * FROM "' . $t . '" WHERE "' . $pk . '"=:id', ['id' => $id]);
    if (!$old) return 'El registro no existe.';
    try { ejecutar('DELETE FROM "' . $t . '" WHERE "' . $pk . '"=:id', ['id' => $id]); }
    catch (Exception $e) { return 'No se puede eliminar: tiene registros relacionados (citas, vacunas, facturas…).'; }
    if ($t === 'lineas_cita') recalcular_total_cita($old['cita_id']);
    registrar('borrar', $t, $id, mb_substr(implode(', ', array_slice(array_map(fn($k, $v) => $k === 'contrasena' ? "$k=***" : "$k=$v", array_keys($old), $old), 0, 4)), 0, 300));
    return '';
}
