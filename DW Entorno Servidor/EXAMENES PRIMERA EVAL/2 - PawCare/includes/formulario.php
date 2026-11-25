<?php
// Formulario genérico de alta/edición: control adecuado a cada columna, desplegables para claves foráneas y errores por campo
$editando = $accion === 'editar'; $datos = [];
if ($editando) {
    $datos = una('SELECT * FROM "' . $tabla . '" WHERE "' . $pk . '"=:id', ['id' => (string)($_GET['id'] ?? '')]) ?? [];
    if (!$datos) { echo '<div class="aviso aviso-error">El registro no existe.</div>'; return; }
}
$nombres = array_column($cols, 'name');
$mostrar = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : ($editando ? $datos : array_intersect_key($_GET, array_flip($nombres)));   // en "nuevo" se pueden precargar valores por URL
$destino = url_tabla($tabla, $editando ? ['accion' => 'editar', 'id' => $_GET['id'] ?? ''] : ['accion' => 'nuevo']);
?>
<div class="caja formulario-caja">
<h2><?= $editando ? 'Editar registro' : 'Añadir nuevo registro' ?></h2>
<?php if (isset($errores['_'])) echo '<div class="aviso aviso-error" role="alert">' . h($errores['_']) . '</div>'; elseif ($errores) echo '<div class="aviso aviso-error" role="alert">Revisa los campos marcados.</div>'; ?>
<form method="POST" action="<?= h($destino) ?>">
<?= csrf_campo() ?>
<?php foreach ($cols as $c) {
    $n = $c['name']; $v = $mostrar[$n] ?? ''; $info = campo_info($tabla, $c, $fks);
    $req = (int)$c['notnull'] === 1 && $c['dflt_value'] === null && $info['tipo'] !== 'password' || ($info['tipo'] === 'password' && !$editando);
    if ($n === $pk) { if ($editando) echo '<div class="campo"><label>ID</label><input type="text" value="' . h($v) . '" readonly></div>'; continue; }
    $e = $errores[$n] ?? null; $a = ' id="f_' . h($n) . '" name="' . h($n) . '"' . ($req ? ' required' : '') . ($e ? ' aria-invalid="true"' : '');
    echo '<div class="campo' . ($e ? ' con-error' : '') . ($info['tipo'] === 'textarea' ? ' campo-ancho' : '') . '"><label for="f_' . h($n) . '">' . h(etiqueta($n)) . ($req ? ' <span class="req" aria-hidden="true">*</span>' : '') . '</label>';
    switch ($info['tipo']) {
        case 'select':
            echo '<select' . $a . '><option value="">— Selecciona —</option>';
            foreach ($info['opciones'] as $ov => $ot) echo '<option value="' . h($ov) . '"' . ((string)$v === (string)$ov ? ' selected' : '') . '>' . h($ot) . '</option>';
            echo '</select>'; break;
        case 'textarea': echo '<textarea' . $a . ' rows="4">' . h($v) . '</textarea>'; break;
        case 'password': echo '<input type="password"' . $a . ' autocomplete="new-password" minlength="6" placeholder="' . ($editando ? 'Déjala vacía para no cambiarla' : 'Mínimo 6 caracteres') . '">'; break;
        case 'number': echo '<input type="number"' . $a . ' value="' . h($v) . '" min="0" step="' . $info['step'] . '">'; break;
        default: echo '<input type="' . $info['tipo'] . '"' . $a . ' value="' . h($v) . '">';
    }
    if ($e) echo '<small class="error-campo">' . h($e) . '</small>';
    echo '</div>';
} ?>
<div class="form-botones">
  <button class="boton boton-primario" type="submit" name="guardar" value="1"><?= $editando ? 'Actualizar' : 'Añadir registro' ?></button>
  <a class="boton boton-secundario" href="<?= h(url_tabla($tabla)) ?>">Cancelar</a>
</div>
</form>
</div>
