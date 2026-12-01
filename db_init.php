<?php
/**
 * db_init.php - Inicializador de tablas y datos semilla
 */
require_once __DIR__ . '/config.php';

$pdo = getDBConnection();

// Crear tablas si no existen
$pdo->exec("
CREATE TABLE IF NOT EXISTS supervisores (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre TEXT NOT NULL,
    correo TEXT,
    telefono TEXT,
    activo INTEGER DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS analistas (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    supervisor_id INTEGER NULL,
    cedula TEXT UNIQUE NOT NULL,
    nombres TEXT NOT NULL,
    apellidos TEXT NOT NULL,
    correo TEXT,
    id_intercom TEXT,
    fecha_ingreso DATE NOT NULL,
    fecha_culminacion DATE NULL,
    rotacion TEXT NOT NULL,
    horario TEXT NOT NULL,
    estado TEXT DEFAULT 'Nuevo Ingreso',
    en_transicion_ati INTEGER DEFAULT 0,
    fecha_inicio_transicion DATE NULL,
    carta_transicion_enviada INTEGER DEFAULT 0,
    fecha_carta_transicion DATE NULL,
    fecha_egreso DATE NULL,
    motivo_egreso TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (supervisor_id) REFERENCES supervisores(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS asistencias (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    analista_id INTEGER NOT NULL,
    fecha DATE NOT NULL,
    codigo TEXT NOT NULL,
    correo_enviado INTEGER DEFAULT 0,
    comentario TEXT NULL,
    updated_by INTEGER NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE(analista_id, fecha),
    FOREIGN KEY (analista_id) REFERENCES analistas(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS adh_calculos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    fecha DATE NOT NULL,
    turno TEXT NOT NULL,
    requeridos INTEGER DEFAULT 0,
    convocados INTEGER DEFAULT 0,
    en_sala INTEGER DEFAULT 0,
    jornada_especial INTEGER DEFAULT 0,
    porcentaje_adh REAL DEFAULT 0.0,
    observaciones TEXT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS usuarios (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE NOT NULL,
    nombre TEXT NOT NULL,
    rol TEXT NOT NULL, -- 'coordinador' o 'supervisor'
    supervisor_id INTEGER NULL,
    password TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS auditoria_asistencias (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    analista_id INTEGER NOT NULL,
    fecha_asistencia DATE NOT NULL,
    codigo_anterior VARCHAR(10),
    codigo_nuevo VARCHAR(10),
    comentario_anterior TEXT,
    comentario_nuevo TEXT,
    usuario_rol VARCHAR(50),
    usuario_nombre VARCHAR(100),
    origen VARCHAR(50),
    detalles TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (analista_id) REFERENCES analistas(id) ON DELETE CASCADE
);
");

// Verificar si ya existen supervisores
$stmt = $pdo->query("SELECT COUNT(*) as total FROM supervisores");
$countSupervisores = $stmt->fetch()['total'];

if ($countSupervisores == 0) {
    // Insertar supervisores vistos en las imágenes
    $supervisoresData = [
        ['Yamileth Garrido', 'yamilethgarrido@cashea.app'],
        ['Anderson Rey', 'andersonrey@cashea.app'],
        ['Carlos Díaz', 'carlosdiaz@cashea.app'],
        ['Ruben Gonzalez', 'rubengonzalez@cashea.app'],
        ['Yunetsi Santos', 'yunetsisantos@cashea.app'],
        ['Rosalya Carpio', 'rosalyacarpio@cashea.app'],
        ['Fernando D\'Amato', 'fernandodamato@cashea.app'],
        ['Edgar Lopez', 'edgarlopez@cashea.app'],
        ['Alejandro Zamora', 'alejandrozamora@cashea.app'],
        ['Greyeis Flores', 'greyeisflores@cashea.app'],
        ['Antonio Lima', 'antoniolima@cashea.app'],
        ['Elis Acevedo', 'elisacevedo@cashea.app']
    ];

    $insertSup = $pdo->prepare("INSERT INTO supervisores (nombre, correo) VALUES (?, ?)");
    $supMap = [];
    foreach ($supervisoresData as $sup) {
        $insertSup->execute([$sup[0], $sup[1]]);
        $supMap[$sup[0]] = $pdo->lastInsertId();
    }

    // Insertar usuarios de acceso rápido
    $insertUser = $pdo->prepare("INSERT INTO usuarios (username, nombre, rol, supervisor_id, password) VALUES (?, ?, ?, ?, ?)");
    // Coordinador
    $insertUser->execute(['coordinador', 'Coordinador General', 'coordinador', null, password_hash('123456', PASSWORD_DEFAULT)]);
    
    // Usuario para cada supervisor
    foreach ($supMap as $nom => $idSup) {
        $userKey = strtolower(explode(' ', $nom)[0]);
        $insertUser->execute([$userKey, $nom, 'supervisor', $idSup, password_hash('123456', PASSWORD_DEFAULT)]);
    }

    // Insertar analistas de las imágenes 2 y 3
    $analistasData = [
        ['Yamileth Garrido', '26159641', 'GENESIS YUBISAY', 'CELIS RUIZ', 'genesiscelis@cashea.app', '8993910', '2025-09-23', '2026-05-05', 'L - V', '9:00am a 6:00pm', 'Regular'],
        ['Yamileth Garrido', '14966774', 'KARINA ROSANA', 'LOVERA COLLS', 'karinalovera@cashea.app', '8943782', '2025-09-15', '2027-05-27', 'M - S', '8:00am a 5:00pm', 'Regular'],
        ['Yunetsi Santos', '6215435', 'JUAN CARLOS', 'MADRIZ MOY', 'juanmadriz@cashea.app', '9355074', '2025-11-17', '2026-08-27', 'J - L', '8:00am a 5:00pm', 'Regular'],
        ['Carlos Díaz', '23434720', 'LUCY MAOLI', 'DIA SUAREZ', 'lucydia@cashea.app', '9793456', '2026-01-19', '2026-12-14', 'M - D', '8:00am a 5:00pm', 'Regular'],
        ['Yunetsi Santos', '17142053', 'AIMED YEDITZA', 'ACOSTA PEREZ', 'aimedacosta@cashea.app', '9038688', '2025-09-30', '2026-06-11', 'V - M', '8:00am a 5:00pm', 'Regular'],
        ['Ruben Gonzalez', '18752800', 'ADRIAN JOSE', 'EGAÑEZ MARTINEZ', 'adrianeganez@cashea.app', '9718838', '2026-01-12', '2026-02-25', 'L - V', '9:00am a 6:00pm', 'Regular'],
        ['Yamileth Garrido', '30772969', 'ASHLY ALEXANDRA', 'SIMANCAS PACHECO', 'ashlysimancas@cashea.app', '8993919', '2025-09-23', '2026-05-05', 'L - V', '9:00am a 6:00pm', 'Regular'],
        ['Ruben Gonzalez', '18369293', 'NAIRELYS MARÍA', 'UZCÁTEGUI LIENDO', 'nairelysuzcategui@cashea.app', '9092458', '2025-10-07', '2027-06-16', 'M - D', '9:00am a 6:00pm', 'Regular'],
        ['Yamileth Garrido', '27755307', 'KARLIS DANIELA', 'MEJIAS FERNANDEZ', 'karlismejias@cashea.app', '9863494', '2026-02-03', '2026-11-13', 'L - V', '9:00am a 6:00pm', 'Regular'],
        ['Ruben Gonzalez', '29991147', 'GREGORY JOSÉ', 'RODRIGUEZ DIAZ', 'gregoryrodriguez@cashea.app', '9481270', '2026-02-03', '2026-09-11', 'M - S', '9:00am a 6:00pm', 'Regular'],
        ['Yamileth Garrido', '11958775', 'BERNARDA MARIA', 'MOLINA DE ARMAS', 'bernardaarmas@cashea.app', '8943781', '2026-02-03', '2026-05-27', 'L - V', '9:00am a 6:00pm', 'Regular'],
        ['Rosalya Carpio', '29612173', 'BARBARA ALEJANDRA', 'ACEVEDO CARACCIOLO', 'barbaraacevedo@cashea.app', '9486588', '2025-11-24', '2026-09-04', 'L - V', '1:00pm a 10:00pm', 'Regular'],
        ['Anderson Rey', '26908492', 'FRANKLIN JHOUBRAND', 'ALCALA TOVAR', 'franklinalcala@cashea.app', '9489985', '2025-12-11', '2026-07-20', 'L - V', '9:00am a 6:00pm', 'Regular'],
        ['Ruben Gonzalez', '23618305', 'MIRELYS DEL CARMEN', 'CASTILLO BELLO', 'mirelyscastillo@cashea.app', '10112398', '2026-03-09', '2027-03-30', 'V - M', '9:00am a 6:00pm', 'Regular'],
        ['Carlos Díaz', '30175888', 'ORLANDO ANTONIO', 'MIJARES DIAZ', 'orlandomijares@cashea.app', '10112290', '2026-03-09', '2027-03-30', 'M - D', '8:00am a 5:00pm', 'Regular'],
        ['Yunetsi Santos', '27794093', 'YONEIRET DEL VALLE', 'APARICIO ACOSTADO', 'yoneiretaparicio@cashea.app', '10102506', '2026-03-03', '2027-01-22', 'L - V', '9:00am a 6:00pm', 'Regular'],
        ['Anderson Rey', '30513924', 'ANGELY LIUZMAR', 'TARAZONA SUAREZ', 'angelytarazona@cashea.app', '10189050', '2026-03-16', '2026-06-10', 'M - S', '9:00am a 6:00pm', 'Regular'],
        ['Ruben Gonzalez', '31699426', 'REBECA VALENTINA', 'DIAZ GOMEZ', 'rebecadiaz@cashea.app', '10174430', '2026-03-17', '2027-04-08', 'L - V', '9:00am a 6:00pm', 'Regular'],
        ['Yunetsi Santos', '28058877', 'HITSANDRA ANABEL', 'FUENTES CARDONA', 'hitsandrafuentes@cashea.app', '8904268', '2025-08-27', '2025-10-10', 'M - S', '9:00am a 6:00pm', 'Regular'],
        ['Yunetsi Santos', '27408434', 'MANUEL OCTAVIO', 'MONTAÑEZ MARRERO', 'manuelmontanez@cashea.app', '9759882', '2026-01-16', '2026-12-23', 'M - D', '8:00am a 5:00pm', 'Regular'],
        ['Carlos Díaz', '26470647', 'WILMER JESUS', 'GONZALEZ VILLARROEL', 'wilmergonzalez@cashea.app', '9997850', '2026-02-18', '2027-03-09', 'M - D', '8:00am a 5:00pm', 'Regular'],
        ['Ruben Gonzalez', '20464932', 'VALERIA LAIS', 'VASQUEZ GUERRA', 'valeriavasquez@cashea.app', '9350717', '2025-11-11', '2026-09-16', 'V - M', '8:00am a 5:00pm', 'Regular'],
        ['Yamileth Garrido', '29828855', 'KEVIN GREGORIO', 'CARDENAS RAMIREZ', 'kevincardenas@cashea.app', '9997356', '2026-02-18', '2027-03-09', 'M - S', '9:00am a 6:00pm', 'Regular'],
        ['Ruben Gonzalez', '31418583', 'OMARYULIS YEMILETH', 'PEÑALOZA MUÑOZ', 'omaryulispenaloza@cashea.app', '9996112', '2026-02-13', '2027-03-08', 'M - D', '8:00am a 5:00pm', 'Regular'],
        ['Carlos Díaz', '27516233', 'DRIAXIHARYK NAZARETH', 'CONDE VILLANUEVA', 'driaxiharykconde@cashea.app', '9794500', '2026-01-16', '2026-03-21', 'M - S', '8:00am a 5:00pm', 'Regular'],
        
        // Más analistas regulares y nuevos ingresos
        ['Fernando D\'Amato', '30235258', 'ARIADNY MADELEY', 'ACOSTA PALACIOS', 'ariadnyacosta@cashea.app', '10998811', '2026-07-01', '2026-09-25', 'M - S', '1:00pm a 10:00pm', 'Regular'],
        ['Elis Acevedo', '84581207', 'BRIGITTE KIARA', 'SALAZAR VALENZUELA', 'brigittesalazar@cashea.app', '10998812', '2026-07-22', '2026-10-16', 'M - S', '1:00pm a 10:00pm', 'Regular'],
        ['Greyeis Flores', '30188351', 'NATHALIA ISABEL', 'BENITES MARTIN', 'nathaliabenites@cashea.app', '10998813', '2026-07-20', '2026-10-14', 'M - S', '1:00pm a 10:00pm', 'Regular'],
        ['Antonio Lima', '34964575', 'JORGE LUIS', 'CHACON VARGAS', 'jorgechacon@cashea.app', '10998814', '2026-07-22', '2026-10-16', 'V - M', '1:00pm a 10:00pm', 'Regular'],
        ['Carlos Díaz', '28624822', 'NAHOMI VIRTUDES', 'BANDRES MESA', 'nahomibandres@cashea.app', '11205574', '2026-07-23', '2026-10-16', 'J - L', '8:00am a 5:00pm', 'Regular'],
        ['Rosalya Carpio', '21073194', 'LUISA MARIA', 'VALDERRAMA BECERRA', 'luisavalderrama@cashea.app', '10998815', '2026-07-29', '2026-10-23', 'M - S', '1:00pm a 10:00pm', 'Regular'],
        ['Alejandro Zamora', '29777822', 'JORGEL RICARDO', 'DUN FIGUEROA', 'jorgedu@cashea.app', '10998816', '2026-07-27', '2026-10-21', 'V - M', '9:00am a 6:00pm', 'Regular'],
        ['Carlos Díaz', '30346900', 'KAYL ACCEEL', 'ARAUJO VIELMA', 'kaylaraujo@cashea.app', '10558692', '2026-04-30', '2026-10-21', 'J - L', '9:00am a 6:00pm', 'Regular'],

        // Casos de Nuevo Ingreso (fecha reciente, ej. noviembre 2026)
        ['Fernando D\'Amato', '29661100', 'FERNANDO STEFANO', 'D AMATO LOPEZ', 'fernandodamato@cashea.app', '11420608', '2026-11-10', '2026-11-13', 'V - M', '1:00pm a 10:00pm', 'Nuevo Ingreso'],
        ['Yunetsi Santos', '28324868', 'JOSE FRANCISCO', 'CAMACARO MOLINA', 'josecamacaro@cashea.app', '11420565', '2026-11-12', '2026-11-13', 'M - S', '9:00am a 6:00pm', 'Nuevo Ingreso'],
        ['Anderson Rey', '17167292', 'JOHANA CAROLINA', 'RINCON LUNA', 'johanarincon@cashea.app', '11436387', '2026-11-14', '2026-11-13', 'M - S', '9:00am a 6:00pm', 'Nuevo Ingreso'],
        ['Anderson Rey', '24216879', 'JOPHIEL AUGUSTO', 'BATATIN CASTRO', 'jophielbatatin@cashea.app', '11509452', '2026-11-15', '2026-11-27', 'M - D', '8:00am a 5:00pm', 'Nuevo Ingreso'],
        
        // Caso de Egreso
        ['Anderson Rey', '18740230', 'NELCY CORINA', 'FLORES GRANADO', 'nelcyflores@cashea.app', '11509402', '2026-08-31', '2026-11-15', 'L - V', '9:00am a 6:00pm', 'Egreso']
    ];

    $insertAna = $pdo->prepare("
        INSERT INTO analistas (supervisor_id, cedula, nombres, apellidos, correo, id_intercom, fecha_ingreso, fecha_culminacion, rotacion, horario, estado, fecha_egreso, motivo_egreso)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $analistaIds = [];
    foreach ($analistasData as $ana) {
        $supId = isset($supMap[$ana[0]]) ? $supMap[$ana[0]] : null;
        $fechaEgreso = ($ana[10] === 'Egreso') ? '2026-11-15' : null;
        $motivoEgreso = ($ana[10] === 'Egreso') ? 'Renuncia voluntaria' : null;
        $insertAna->execute([
            $supId, $ana[1], $ana[2], $ana[3], $ana[4], $ana[5], $ana[6], $ana[7], $ana[8], $ana[9], $ana[10], $fechaEgreso, $motivoEgreso
        ]);
        $analistaIds[] = [
            'id' => $pdo->lastInsertId(),
            'estado' => $ana[10],
            'fecha_egreso' => $fechaEgreso,
            'rotacion' => $ana[8]
        ];
    }

    // Generar asistencias de ejemplo para Noviembre 2026 (días 1 al 23)
    $insertAsis = $pdo->prepare("
        INSERT INTO asistencias (analista_id, fecha, codigo, correo_enviado, comentario)
        VALUES (?, ?, ?, ?, ?)
    ");

    $anio = 2026;
    $mes = 11;
    $diasEnMes = 30;

    foreach ($analistaIds as $idx => $anaInfo) {
        $aId = $anaInfo['id'];
        $estado = $anaInfo['estado'];
        $fechaEgreso = $anaInfo['fecha_egreso'];
        $rotacion = $anaInfo['rotacion'];

        for ($dia = 1; $dia <= $diasEnMes; $dia++) {
            $fechaStr = sprintf("%04d-%02d-%02d", $anio, $mes, $dia);
            $dayOfWeek = date('N', strtotime($fechaStr)); // 1 (Lun) a 7 (Dom)

            // Si es posterior al egreso, poner 'R'
            if ($estado === 'Egreso' && $fechaEgreso && $fechaStr >= $fechaEgreso) {
                $insertAsis->execute([$aId, $fechaStr, 'R', 1, 'Analista retirado / Egreso']);
                continue;
            }

            // Días libres según rotación típica
            $esDiaLibre = false;
            if (strpos($rotacion, 'L - V') !== false && ($dayOfWeek == 6 || $dayOfWeek == 7)) {
                $esDiaLibre = true;
            } elseif (strpos($rotacion, 'M - S') !== false && ($dayOfWeek == 7 || $dayOfWeek == 1)) {
                $esDiaLibre = true;
            } elseif (strpos($rotacion, 'V - M') !== false && ($dayOfWeek == 3 || $dayOfWeek == 4)) {
                $esDiaLibre = true;
            }

            if ($esDiaLibre) {
                $insertAsis->execute([$aId, $fechaStr, 'DL', 1, null]);
            } else {
                // Generar patrón realista según lo visto en la imagen 4
                // La mayoría AP, algunos T, algunos J, algunos E, algunos CAL
                $codigo = 'AP';
                $correo = 1;
                $comentario = null;

                // Casos especiales de prueba para ver todas las funcionalidades
                if ($idx == 0 && $dia == 7) {
                    $codigo = 'T';
                    $comentario = 'Retraso de 15 minutos por transporte';
                } elseif ($idx == 0 && $dia == 12) {
                    $codigo = 'T';
                    $comentario = 'Tráfico pesado';
                } elseif ($idx == 1 && $dia == 6) {
                    $codigo = 'T';
                    $comentario = 'Llegada 8:18 AM';
                } elseif ($idx == 2 && $dia == 17) {
                    $codigo = 'J';
                    $correo = 0; // ALERTA: No ha enviado correo
                    $comentario = 'Cita médica odontológica programada';
                } elseif ($idx == 3 && ($dia == 8 || $dia == 9 || $dia == 10)) {
                    // Ejemplo de abandono (3 E consecutivas)
                    $codigo = 'E';
                    $correo = 0;
                    $comentario = 'No se presentó ni atendió llamadas';
                } elseif ($idx == 4 && $dia == 11) {
                    $codigo = 'E';
                    $correo = 0;
                    $comentario = 'Falla de conexión sin reporte previo';
                } elseif ($idx == 5 && ($dia >= 3 && $dia <= 7)) {
                    $codigo = 'CAL';
                    $comentario = 'Inducción de Procesos y Calidad';
                }

                $insertAsis->execute([$aId, $fechaStr, $codigo, $correo, $comentario]);
            }
        }
    }

    // Registro de prueba para la calculadora de ADH
    $insertAdh = $pdo->prepare("
        INSERT INTO adh_calculos (fecha, turno, requeridos, convocados, en_sala, jornada_especial, porcentaje_adh, observaciones)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $insertAdh->execute([
        '2026-11-22',
        '09:00pm - 06:00pm',
        36,
        38,
        29,
        25,
        150.0,
        "Inplant en modalidad remota (Genesis Mendez)\nAsistencia completa"
    ]);
}

// Ejecutar promoción automática de analistas con > 21 días
actualizarEstadosAutomaticos($pdo);

echo "Base de datos inicializada correctamente.\n";
