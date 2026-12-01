# Sistema de Asistencia - Cashea (Pagos)

Sistema integral de control de asistencia, mitigación de errores operativos, cálculo de adherencia (ADH) y reportes automatizados para WhatsApp.

---

## 🚀 Puesta en Marcha Rápida en XAMPP

1. Abre el **Panel de Control de XAMPP**.
2. Inicia el módulo **Apache**.
3. Abre tu navegador web en:
   ```text
   http://localhost/Asistencia/
   ```
4. **¡Listo para usar!** El sistema funciona de forma autónoma e inmediata con base de datos SQLite precargada con la nómina real de Cashea Pagos (supervisores y analistas de las imágenes).

*(Nota: Si en algún momento prefieres usar MySQL en lugar de SQLite, solo debes cambiar `define('DB_DRIVER', 'mysql');` en `config.php` e importar el archivo `database/schema_mysql.sql`).*

---

## 📌 Correspondencia con los Requerimientos e Imágenes

### 1. Tablero Resumen de Supervisores (Imagen 1)
- **Ruta:** `index.php`
- Muestra la tabla exacta:
  - Columnas: `Supervisor` | `Cant. ejecutivo`
  - Totalización en fila destacada: `Total Analistas`
  - Métricas rápidas: Total analistas activos, nuevos ingresos, supervisores y egresos.
  - Al hacer clic en cualquier supervisor, te redirige directamente a la matriz filtrada con su equipo.

### 2. Directorio y Registro de Analistas (Imágenes 2 y 3)
- **Ruta:** `analistas.php`
- Rol **Coordinador**:
  - Registra a los supervisores (`supervisores.php`).
  - Registra analistas con todos los campos: Cédula, Nombres, Apellidos, Correo, ID Intercom, Rotación, Horario, Supervisor Asignado, Fecha de Ingreso y Culminación.
  - **Regla de 3 Semanas Automática:** Cualquier analista en estado "Nuevo Ingreso" pasa automáticamente a "Regular" tras cumplirse 21 días (3 semanas) desde su ingreso.
  - Cálculo de antigüedad en tiempo real: formato exacto `X meses , Y días.`

### 3. Matriz de Asistencia Interactiva (Imagen 4)
- **Ruta:** `asistencia.php`
- Calendario mensual con cabecera de 2 niveles:
  - Fila 1: Días de la semana (`Dom`, `Lun`, `Mar`, `Mié`, `Jue`, `Vie`, `Sáb`).
  - Fila 2: Fechas (`1 nov`, `2 nov`... `30 nov`).
- **Códigos de Asistencia y Colores:**
  - `AP`: Asistencia Puntual (Verde esmeralda).
  - `T`: Tarde (Melocotón). Conteo visible en la columna **"T del Mes"** por cada analista para tomar medidas.
  - `J`: Falta Justificada (Amarillo).
    - Despliega consulta: *¿Ya envió el correo?*
    - Si **NO** ha enviado el correo, muestra una **alerta visual parpadeante** (campana roja) en ese analista y día hasta que confirmen que ya lo enviaron.
    - Exige obligatoriamente comentario del porqué de la falta.
  - `E`: Falta Injustificada (Celeste).
    - Exige comentario del porqué de la falta.
    - **Alerta de Abandono de Trabajo:** Detecta automáticamente si un analista acumula **3 'E' en días continuos** y muestra una insignia y notificación destacada de *🚨 ABANDONO*.
  - `DL`: Día Libre (Gris oscuro).
  - `CAL`: Capacitación / Inducción (Blanco).
  - `R`: Retiro / Egreso (Salmón/Rojo suave). Al marcar un analista como **Egreso**, el sistema rellena automáticamente con **'R' todos los días restantes del mes**.
- **Filtros completos:**
  - Selector de Mes y Año para historial ilimitado.
  - Filtro por Horario (8:00am a 5:00pm, 9:00am a 6:00pm, 1:00pm a 10:00pm).
  - Filtro por Rotación (L-V, M-S, J-L, V-M, M-D, D-J, S-M).
  - Filtro por Supervisor.
  - Búsqueda en vivo por Cédula, Nombre o Apellido.

### 4. Calculadora de ADH (Imagen 5)
- **Ruta:** `adh.php`
- Campos idénticos a la Imagen 5:
  - `Analistas Requeridos (posiciones)` (ej. 36)
  - `Analistas Convocados con reductores (personas)` (ej. 38)
  - `Ejecutivos en sala` (ej. 29) — *Con botón "Auto-Detectar AP" desde la asistencia real de hoy*.
  - `Jornada Especial Diurna 9:00am a 1:00pm` (ej. 25)
  - `% de ADH`: Calculado automáticamente por el sistema con la fórmula `((en_sala + jornada_especial) / requeridos) * 100` dando **150%**.

### 5. Generador de Plantilla WhatsApp (Imagen 6)
- **Ruta:** `adh.php` (Panel Derecho)
- Previsualización en tiempo real con burbuja estilo WhatsApp:
  ```text
  *Buenos dias*
  *Reporte Cashea Pagos (22/11/2026)*
  *Turno: 09:00pm - 06:00pm*

  *Observaciones*
  * Analistas Requeridos: 36
  * Analistas Convocados con reductores: 38
  * Analistas Asistentes en sala: 29
  * Jornada Especial diurna 9:00am a 1:00pm: 25
  * Asistencia: 150%

  *Observaciones:*
  - Inplant en modalidad remota (Genesis Mendez)
  - Asistencia completa

  *¡Feliz dia para todos!* ✨
  ```
- **Botón "Copiar Reporte WhatsApp":** Copia el mensaje al portapapeles listo para enviar en 1 solo clic.
- **Botón "Abrir en WhatsApp":** Abre WhatsApp Web o la app directamente con el texto precargado.

---

## 👥 Manejo de Roles

En la esquina superior derecha de la barra de navegación se puede alternar el rol entre:
- **Coordinador:** Acceso total (Registrar y editar supervisores, registrar y editar analistas, carga masiva, marcar egresos, matriz general, calculadora).
- **Supervisor:** Marcado diario de asistencia de los analistas, registro de justificaciones, reposos por rango, visualización de tardanzas y alertas.

---

## ☁️ Despliegue en Git y Railway

El proyecto está preparado para desplegarse directamente en **Railway** mediante el `Dockerfile`, `railway.json` y `start.sh`:

1. **Subir a GitHub:**
   ```bash
   git remote add origin https://github.com/TU_USUARIO/asistencia-cashea.git
   git push -u origin main
   ```
2. **Crear proyecto en Railway:**
   - Entra a [railway.app](https://railway.app) → **New Project** → **Deploy from GitHub repo** y selecciona tu repositorio.
   - Railway detectará automáticamente `Dockerfile` y `railway.json`.
3. **Configurar persistencia de base de datos (Muy Importante):**
   - En tu servicio dentro de Railway, ve a **Volumes** → **Add Volume**.
   - Configura el **Mount Path** como `/data`.
   - Railway inyectará automáticamente `RAILWAY_VOLUME_MOUNT_PATH=/data` y el sistema almacenará ahí la base de datos SQLite (`asistencia.db`) para conservar todos los registros entre despliegues.
4. **Variables de entorno opcionales (Variables):**
   - `COORDINADOR_PASSWORD`: Contraseña para acceder al rol Coordinador (por defecto `1234`).
5. **Generar dominio público:**
   - En **Settings → Networking → Generate Domain** para obtener la URL pública operativa del sistema.
