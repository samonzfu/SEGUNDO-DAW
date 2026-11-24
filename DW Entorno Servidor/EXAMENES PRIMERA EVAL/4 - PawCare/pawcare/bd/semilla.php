<?php
// Crea el esquema y los datos de demostración (ficticios). Las fechas son relativas a HOY para que
// el calendario y las alertas siempre tengan contenido. Para regenerar: borra bd/pawcare.db.
function sembrar(SQLite3 $db): void {
    $d = fn(int $n) => date('Y-m-d', strtotime(($n >= 0 ? '+' : '') . $n . ' days'));
    $ins = function (string $t, array $f) use ($db) {
        $st = $db->prepare('INSERT INTO ' . $t . '(' . implode(',', array_keys($f)) . ') VALUES(' . implode(',', array_map(fn($k) => ':' . $k, array_keys($f))) . ')');
        foreach ($f as $k => $v) $st->bindValue(':' . $k, $v);
        $st->execute();
    };
    $db->exec('BEGIN');
    $db->exec(file_get_contents(__DIR__ . '/esquema.sql'));

    foreach (['Administrador', 'Veterinario/a', 'Recepción'] as $n) $ins('tipos_rol', ['nombre' => $n]);
    foreach ([['admin', 'admin', 'Administrador', 1], ['vet', 'vet123', 'Dra. Lucía Prats', 2], ['recepcion', 'recepcion123', 'Marta Gil', 3]] as [$u, $p, $n, $r])
        $ins('usuarios', ['usuario' => $u, 'contrasena' => password_hash($p, PASSWORD_DEFAULT), 'nombre' => $n, 'rol' => $r]);

    // Permisos: tabla => [crear, editar, borrar]
    $perm = [
        1 => ['propietarios' => [1,1,1], 'mascotas' => [1,1,1], 'historial_clinico' => [1,1,1], 'vacunas' => [1,1,1], 'citas' => [1,1,1],
              'lineas_cita' => [1,1,1], 'facturas' => [1,1,1], 'pagos' => [1,1,1], 'productos' => [1,1,1], 'categorias' => [1,1,1],
              'proveedores' => [1,1,1], 'almacenes' => [1,1,1], 'inventario' => [1,1,1], 'empleados' => [1,1,1], 'usuarios' => [1,1,1],
              'roles' => [1,1,1], 'tipos_rol' => [1,1,1], 'registro_actividad' => [0,0,0]],
        2 => ['propietarios' => [0,0,0], 'mascotas' => [1,1,0], 'historial_clinico' => [1,1,0], 'vacunas' => [1,1,0], 'citas' => [0,1,0],
              'lineas_cita' => [1,1,1], 'productos' => [0,0,0], 'inventario' => [0,0,0]],
        3 => ['propietarios' => [1,1,0], 'mascotas' => [1,1,0], 'citas' => [1,1,1], 'lineas_cita' => [1,1,1], 'facturas' => [1,1,0],
              'pagos' => [1,1,0], 'productos' => [0,0,0]],
    ];
    foreach ($perm as $r => $ts) foreach ($ts as $t => [$c, $e, $b]) $ins('roles', ['idrol' => $r, 'tabla' => $t, 'puede_crear' => $c, 'puede_editar' => $e, 'puede_borrar' => $b]);

    foreach ([
        ['Carmen','Ortiz Vidal','612345001','carmen.ortiz@example.com','C/ Colón 12, 3ºA','Valencia','Valencia','46004'],
        ['Javier','Soler Pons','612345002','javier.soler@example.com','Av. del Cid 45','Valencia','Valencia','46018'],
        ['Laura','Ferrer Gil','612345003','laura.ferrer@example.com','C/ Mayor 8','Burjassot','Valencia','46100'],
        ['Andrés','Navarro Ruiz','612345004','andres.navarro@example.com','Pl. del Ayuntamiento 3','Paterna','Valencia','46980'],
        ['Marina','Esteve Mas','612345005','marina.esteve@example.com','C/ San Vicente 101','Valencia','Valencia','46007'],
        ['Pablo','Climent Sanz','612345006','pablo.climent@example.com','Av. Blasco Ibáñez 77','Valencia','Valencia','46022'],
        ['Rocío','Blasco León','612345007','rocio.blasco@example.com','C/ Reina 19','Mislata','Valencia','46920'],
        ['Héctor','Marín Cano','612345008','hector.marin@example.com','C/ del Mar 5','Alboraya','Valencia','46120'],
        ['Inés','Tormo Bellver','612345009','ines.tormo@example.com','Av. Constitución 22','Torrent','Valencia','46900'],
        ['David','Gimeno Peris','612345010','david.gimeno@example.com','C/ Játiva 31','Valencia','Valencia','46002'],
    ] as $f) $ins('propietarios', array_combine(['nombre','apellidos','telefono','email','direccion','ciudad','provincia','codigo_postal'], $f));

    foreach ([
        ['Lucía','Prats Vera','lucia.prats@pawcare.example','960000001','Veterinario/a',2100,'2019-02-01'],
        ['Sergio','Roca Mir','sergio.roca@pawcare.example','960000002','Veterinario/a',2050,'2020-09-15'],
        ['Elena','Ruiz Cabo','elena.ruiz@pawcare.example','960000003','Veterinario/a',2150,'2021-04-05'],
        ['Marta','Gil Soto','marta.gil@pawcare.example','960000004','Recepción',1500,'2022-01-10'],
        ['Óscar','Lledó Ferri','oscar.lledo@pawcare.example','960000005','Auxiliar',1450,'2023-06-01'],
    ] as $f) $ins('empleados', array_combine(['nombre','apellidos','email','telefono','puesto','salario','fecha_alta'], $f));

    foreach ([
        ['Luna','perro','Labrador','hembra','2019-03-14',28.5,1],['Milo','gato','Europeo común','macho','2021-06-02',4.6,1],
        ['Rocky','perro','Bulldog francés','macho','2020-11-20',12.8,2],['Nala','gato','Siamés','hembra','2018-09-09',3.9,3],
        ['Toby','perro','Beagle','macho','2022-01-17',11.2,4],['Kira','perro','Pastor alemán','hembra','2017-05-25',31.0,5],
        ['Simba','gato','Maine Coon','macho','2020-02-11',7.4,6],['Coco','ave','Agapornis','macho','2023-04-01',0.05,6],
        ['Bimba','conejo','Cabeza de león','hembra','2022-08-30',1.6,7],['Thor','perro','Husky siberiano','macho','2021-12-05',23.4,8],
        ['Mía','gato','Persa','hembra','2016-07-19',4.2,9],['Max','perro','Cocker spaniel','macho','2019-10-10',14.1,10],
        ['Lola','perro','Yorkshire','hembra','2023-02-14',3.1,2],['Nube','gato','Ragdoll','hembra','2022-05-21',4.8,5],
    ] as $i => [$n,$e,$r,$s,$nac,$p,$o]) $ins('mascotas', ['nombre'=>$n,'especie'=>$e,'raza'=>$r,'sexo'=>$s,'fecha_nacimiento'=>$nac,
        'chip'=>in_array($n, ['Coco','Bimba']) ? null : sprintf('94100000000%04d', 101 + $i),'peso'=>$p,'propietario_id'=>$o,
        'notas'=>$n === 'Kira' ? 'Vigilar articulaciones. Carácter tranquilo.' : null]);

    foreach ([['Consultas y servicios','Consultas, cirugía menor y pruebas'],['Vacunación','Vacunas y revacunaciones'],['Medicación','Fármacos y antiparasitarios'],
              ['Alimentación','Piensos y dietas veterinarias'],['Accesorios','Collares, transportines y más'],['Higiene','Champús y cuidado de la piel']] as [$n,$ds])
        $ins('categorias', ['nombre'=>$n,'descripcion'=>$ds]);
    foreach ([['VetDistribución Levante','Raúl Ibáñez','960100001','pedidos@vetlevante.example','Valencia'],['Laboratorios Mediterráneo','Ana Mora','960100002','ventas@labmed.example','Alicante'],
              ['NutriPet Ibérica','Carlos Vidal','910100003','info@nutripet.example','Madrid'],['Accesorios Huella Viva','Sonia Pla','930100004','hola@huellaviva.example','Barcelona']] as $f)
        $ins('proveedores', array_combine(['nombre','contacto','telefono','email','ciudad'], $f));

    // nombre, precio, stock, mínimo, categoría, proveedor (los servicios no llevan stock real)
    $prod = [['Consulta general',35,999,0,1,null],['Revisión dental',60,999,0,1,null],['Vacuna polivalente canina',28,14,5,2,2],['Vacuna trivalente felina',26,3,5,2,2],
        ['Vacuna antirrábica',22,9,4,2,2],['Desparasitante interno',9.5,40,15,3,2],['Pipeta antiparasitaria',14.9,4,10,3,2],['Antibiótico amoxicilina',12.4,18,8,3,1],
        ['Antiinflamatorio',15.8,2,6,3,1],['Pienso hipoalergénico 2 kg',18.9,25,10,4,3],['Pienso gatos esterilizados 1,5 kg',12.5,30,12,4,3],['Collar isabelino',8.9,12,4,5,4],
        ['Transportín mediano',24.9,6,3,5,4],['Champú dermatológico',11.7,20,8,6,1],['Microchip y registro',45,999,0,1,null]];
    foreach ($prod as [$n,$p,$s,$m,$c,$pv]) $ins('productos', ['nombre'=>$n,'precio'=>$p,'stock'=>$s,'stock_minimo'=>$m,'categoria_id'=>$c,'proveedor_id'=>$pv]);
    $ins('almacenes', ['nombre'=>'Farmacia clínica','direccion'=>'C/ Colón 12','ciudad'=>'Valencia']);
    $ins('almacenes', ['nombre'=>'Almacén trastienda','direccion'=>'C/ Colón 12 (sótano)','ciudad'=>'Valencia']);
    foreach ($prod as $i => [$n,$p,$s]) if ($s < 999 && $s > 0) {
        $f = (int)ceil($s * 0.4);
        $ins('inventario', ['almacen_id'=>1,'producto_id'=>$i+1,'unidades'=>$f,'ubicacion'=>'Estante A' . (($i % 4) + 1)]);
        if ($s - $f > 0) $ins('inventario', ['almacen_id'=>2,'producto_id'=>$i+1,'unidades'=>$s-$f,'ubicacion'=>'Caja ' . (($i % 6) + 1)]);
    }

    // offset de días, hora, mascota, veterinario, motivo, estado, [[producto, cantidad]...]
    $citas = [
        [-58,'09:30',1,1,'Revisión anual y vacunación','completada',[[1,1],[3,1]]],[-52,'11:00',3,2,'Problemas de piel','completada',[[1,1],[14,1],[9,1]]],
        [-47,'17:15',4,1,'Vacunación trivalente','completada',[[1,1],[4,1]]],[-41,'10:00',5,2,'Primera consulta cachorro','completada',[[1,1],[6,1],[3,1]]],
        [-39,'12:30',6,1,'Cojera pata trasera','completada',[[1,1],[9,1]]],[-33,'16:00',7,2,'Limpieza dental','completada',[[2,1]]],
        [-30,'09:00',2,1,'Desparasitación','completada',[[1,1],[6,1]]],[-26,'18:00',9,3,'Revisión del conejo','completada',[[1,1]]],
        [-21,'10:30',10,1,'Vacunación antirrábica','completada',[[1,1],[5,1]]],[-19,'11:45',11,2,'Revisión senior','completada',[[1,1],[8,1]]],
        [-14,'17:30',12,1,'Otitis','cancelada',[]],[-12,'09:45',13,2,'Primera vacuna','completada',[[1,1],[3,1]]],
        [-9,'12:00',14,1,'Seguimiento postoperatorio','completada',[[1,1],[7,1]]],[-6,'10:15',1,2,'Control de peso','completada',[[1,1],[10,1]]],
        [-4,'16:45',8,3,'Revisión de plumaje','completada',[[1,1]]],[-2,'11:30',3,1,'Revisión de piel','completada',[[1,1],[14,1]]],
        [0,'10:00',5,1,'Revisión rutinaria','confirmada',[[1,1]]],[0,'12:30',2,2,'Vacuna trivalente','confirmada',[[1,1],[4,1]]],
        [1,'09:30',10,1,'Control antiinflamatorio','pendiente',[[1,1]]],[2,'11:00',6,2,'Revisión de cadera','confirmada',[[1,1]]],
        [3,'17:00',7,1,'Vacunación anual','pendiente',[[1,1],[3,1]]],[5,'10:30',9,3,'Desparasitación del conejo','confirmada',[[1,1],[6,1]]],
        [8,'18:00',12,2,'Revisión dermatológica','pendiente',[[1,1]]],[12,'09:00',4,1,'Chequeo geriátrico','confirmada',[[1,1]]],
        [17,'12:00',11,2,'Colocación de microchip','pendiente',[[15,1]]],[26,'10:00',13,1,'Segunda dosis de vacuna','pendiente',[[1,1],[3,1]]],
    ];
    $nf = 0; $metodos = ['tarjeta','efectivo','bizum','tarjeta'];
    foreach ($citas as [$o,$h,$m,$v,$mo,$es,$items]) {
        $tot = 0; foreach ($items as [$p,$q]) $tot += $prod[$p-1][1] * $q;
        $ins('citas', ['fecha'=>$d($o),'hora'=>$h,'mascota_id'=>$m,'empleado_id'=>$v,'motivo'=>$mo,'estado'=>$es,'total'=>round($tot,2)]);
        $cid = $db->lastInsertRowID();
        foreach ($items as [$p,$q]) $ins('lineas_cita', ['cita_id'=>$cid,'producto_id'=>$p,'cantidad'=>$q,'precio_unitario'=>$prod[$p-1][1]]);
        if ($es === 'completada') {
            $nf++; $iva = round($tot * 0.21, 2); $pagada = $o < -5;
            $ins('facturas', ['numero'=>sprintf('F-%s-%04d', date('Y'), $nf),'cita_id'=>$cid,'fecha'=>$d($o),'base_imponible'=>round($tot,2),'iva'=>$iva,'total'=>round($tot+$iva,2),'estado'=>$pagada ? 'pagada' : 'pendiente']);
            if ($pagada) $ins('pagos', ['factura_id'=>$db->lastInsertRowID(),'fecha'=>$d($o),'importe'=>round($tot+$iva,2),'metodo'=>$metodos[$nf % 4],'referencia'=>sprintf('PAG-%04d', $nf)]);
        }
    }

    foreach ([
        [1,-58,1,28.2,'Revisión anual sin hallazgos relevantes','Vacuna polivalente aplicada; dieta de mantenimiento'],[1,-6,2,28.5,'Control de peso: ligero sobrepeso','Pienso hipoalergénico y paseos más largos'],
        [3,-52,2,12.6,'Dermatitis alérgica','Champú dermatológico y antiinflamatorio durante 7 días'],[3,-2,1,12.8,'Mejoría de la dermatitis','Continuar con champú semanal'],
        [4,-47,1,3.9,'Estado general bueno','Vacuna trivalente'],[5,-41,2,6.1,'Cachorro sano; plan de vacunación','Desparasitación y primera vacuna'],
        [6,-39,1,31.0,'Sospecha de displasia de cadera leve','Antiinflamatorio y reposo; radiografía programada'],[7,-33,2,7.3,'Sarro grado II','Limpieza dental bajo sedación'],
        [2,-30,1,4.5,'Parásitos intestinales leves','Desparasitante interno'],[9,-26,3,1.6,'Revisión sin hallazgos','Heno y verdura fresca a diario'],
        [10,-21,1,23.2,'Estado general bueno','Vacuna antirrábica'],[11,-19,2,4.2,'Insuficiencia renal incipiente','Dieta renal y analítica en 3 meses'],
        [13,-12,2,2.9,'Cachorra sana','Primera vacuna polivalente'],[14,-9,1,4.8,'Postoperatorio correcto','Retirar el collar isabelino en 5 días'],
        [8,-4,3,0.05,'Plumaje en buen estado','Sin tratamiento'],[12,-60,1,14.0,'Otitis externa leve','Gotas óticas durante 10 días'],
    ] as [$m,$o,$v,$p,$dg,$tr]) $ins('historial_clinico', ['mascota_id'=>$m,'fecha'=>$d($o),'empleado_id'=>$v,'peso'=>$p,'diagnostico'=>$dg,'tratamiento'=>$tr]);

    foreach ([
        [1,'Polivalente canina',-58,307,1],[1,'Antirrábica',-200,-5,1],[1,'Leishmania',-100,265,2],[2,'Trivalente felina',-340,25,1],[3,'Polivalente canina',-300,-12,2],
        [4,'Trivalente felina',-47,318,1],[5,'Polivalente canina (1.ª dosis)',-41,4,2],[6,'Antirrábica',-330,35,1],[7,'Trivalente felina',-350,15,2],[9,'Mixomatosis',-150,215,3],
        [10,'Antirrábica',-21,344,1],[11,'Trivalente felina',-365,-20,2],[12,'Polivalente canina',-320,45,1],[13,'Polivalente canina (1.ª dosis)',-12,9,2],[14,'Trivalente felina',-180,185,1],
    ] as $i => [$m,$n,$a,$pr,$v]) $ins('vacunas', ['mascota_id'=>$m,'nombre'=>$n,'fecha_aplicada'=>$d($a),'proxima_dosis'=>$d($pr),'lote'=>'L' . (2400 + $i) . chr(65 + $i % 4),'empleado_id'=>$v]);

    $ins('registro_actividad', ['fecha'=>date('Y-m-d H:i:s'),'usuario'=>'sistema','accion'=>'instalación','tabla'=>null,'registro_id'=>null,'detalle'=>'Base de datos creada con datos de demostración']);
    $db->exec('COMMIT');
}
