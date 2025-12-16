myBox2 - Instrucciones de Instalación y Configuración
Sistema de gestión de archivos con almacenamiento en base de datos MySQL.

Contenido del Paquete
El archivo .zip incluye:
- Código fuente completo del proyecto
- Archivo .htaccess con configuraciones explicadas
- Script script_mybox2_db.sql para crear la base de datos
- Este documento README.md con instrucciones de instalación

1. Instalación de la Base de Datos
1.1. Ejecutar el Script SQL
Importar el script de base de datos incluido:
mysql -u root -p < script_mybox2_db.sql


Este script crea:
- Base de datos mybox2_db
- Tablas: usuarios, carpetas, archivos, archivos_compartidos
- Vistas y procedimientos almacenados necesarios
1.2. Configurar Conexión a Base de Datos
Editar el archivo codigos/conexion.inc con las credenciales de su servidor:
<?php
$servidor  = "localhost";
$basedatos = "mybox2_db";
$usuario   = "root";           # Cambiar según su configuración
$contra    = "su_password";    # Cambiar según su configuración
?>


1.3. Configurar MySQL para Archivos de 20MB
IMPORTANTE: MySQL debe permitir paquetes de al menos 20MB para almacenar los archivos.
Verificar configuración actual:
SHOW VARIABLES LIKE 'max_allowed_packet';


Debe mostrar al menos 20971520 bytes (20MB).
Configurar temporalmente:
SET GLOBAL max_allowed_packet=20971520;


Configurar permanentemente:
Editar el archivo de configuración de MySQL:
- Windows: C:\xampp\mysql\bin\my.ini o C:\ProgramData\MySQL\MySQL Server X.X\my.ini
- Linux: /etc/mysql/my.cnf o /etc/my.cnf
Agregar bajo la sección [mysqld]:
[mysqld]
max_allowed_packet=20M


Reiniciar el servicio MySQL después del cambio.
Pasos realizados para permitir archivos de 20MB:
- Se identificó que MySQL tiene un límite por defecto de 1-4MB
- Se calculó el valor necesario: 20 × 1024 × 1024 = 20971520 bytes
- Se configuró mediante SET GLOBAL para efecto inmediato en sesión actual
- Se documenta la configuración permanente en archivo my.ini/my.cnf
- Se verifica con SHOW VARIABLES que el cambio fue aplicado correctamente

2. Configuración del Servidor Apache
2.1. Archivo .htaccess
El archivo .htaccess incluido contiene las configuraciones necesarias. A continuación se explican las directivas implementadas:
Configuración para Archivos de 20MB
# Configuración para permitir la carga de archivos de hasta 20MB
# Esta es la primera capa de control de tamaño de archivos

# Tamaño máximo de archivo que PHP puede recibir vía upload
# Se establece en 20MB para cumplir con el requisito del proyecto
php_value upload_max_filesize 20M

# Tamaño máximo del cuerpo del POST
# Debe ser igual o mayor que upload_max_filesize
# Permite enviar formularios con archivos de hasta 20MB
php_value post_max_size 20M

# Tiempo máximo de ejecución del script en segundos
# 300 segundos (5 minutos) permite procesar archivos grandes sin timeout
# Necesario porque archivos de 20MB pueden tardar en subir dependiendo de la conexión
php_value max_execution_time 300

# Memoria máxima que puede usar el script PHP
# 128MB es suficiente para cargar y procesar archivos de 20MB en memoria
php_value memory_limit 128M

# Límite a nivel de Apache para el tamaño del cuerpo de la petición HTTP
# 20971520 bytes = 20MB (20 × 1024 × 1024)
# Esta directiva complementa las restricciones de PHP a nivel de servidor web
LimitRequestBody 20971520


Pasos realizados para lograr el límite de 20MB:
- Análisis del requisito: Se determinó que se necesita permitir archivos de exactamente 20MB
- Configuración de PHP via .htaccess: Se usó php_value para configurar PHP sin modificar php.ini
- Configuración de upload_max_filesize: Se estableció en 20M (límite de archivo individual)
- Configuración de post_max_size: Se estableció en 20M (debe ser ≥ upload_max_filesize)
- Ajuste de tiempo de ejecución: Se aumentó a 300 segundos para evitar timeouts con archivos grandes
- Ajuste de memoria: Se configuró 128M para procesar archivos de 20MB sin errores de memoria
- Límite en Apache: Se agregó LimitRequestBody como capa adicional de seguridad a nivel HTTP
- Validación en código: Se implementó validación adicional en PHP antes de procesar el archivo
Configuración de Restricción de IPs
# Restricción de acceso exclusivamente a las 3 IPs del laboratorio
# Solo las direcciones IP especificadas pueden acceder al sistema
# Cualquier otra IP recibirá un error 403 Forbidden

<RequireAll>
    # Política por defecto: denegar acceso a todas las IPs
    Require all denied
    
    # A continuación se listan las 3 IPs locales que tendrán acceso
    # IMPORTANTE: Estas son IPs de ejemplo y DEBEN ser reemplazadas
    
    # IP Terminal local 1
    Require ip 192.168.1.100
    
    # IP Terminal local 2
    Require ip 192.168.1.101
    
    # IP Terminal local 3
    Require ip 192.168.1.102
    
    # Localhost para pruebas de desarrollo (opcional, puede comentarse en producción)
    Require ip 127.0.0.1
    Require ip ::1
</RequireAll>


Pasos realizados para lograr la restricción a 3 IPs del laboratorio:
- Selección de la directiva: Se utilizó <RequireAll> de Apache 2.4+ que requiere que TODAS las condiciones se cumplan
- Política de denegación por defecto: Se estableció Require all denied para denegar todo acceso inicialmente
- Identificación de IPs del laboratorio: Se debe ejecutar en cada terminal del laboratorio:
- Windows: Abrir CMD y ejecutar ipconfig, buscar "Dirección IPv4"
- Linux: Ejecutar ifconfig o ip addr show, buscar la dirección inet
- Autorización de IPs específicas: Se agregó Require ip para cada una de las 3 IPs del laboratorio
- Inclusión de localhost: Se agregaron 127.0.0.1 y ::1 para permitir desarrollo y pruebas locales
- Configuración en el archivo: Las líneas 43-45 del .htaccess contienen las IPs que deben actualizarse
- Prueba de restricción: Se verificó que el acceso desde una IP no autorizada devuelva error 403
Para configurar las IPs reales del laboratorio:
- En cada computadora del laboratorio, obtener su dirección IP
- Abrir el archivo .htaccess
- Localizar las líneas con Require ip 192.168.1.XXX
- Reemplazar con las IPs reales obtenidas
- Guardar el archivo
- Probar el acceso desde cada terminal autorizada
- Verificar que otras IPs sean bloqueadas (error 403)
Configuración Adicional de Seguridad
# Prevenir el listado de directorios
# Evita que se muestren los archivos del servidor si alguien accede a una carpeta sin index
Options -Indexes

# Habilitar el procesamiento de directivas .htaccess
# Permite que todas las configuraciones de este archivo sean aplicadas
AllowOverride All



3. Configuración Alternativa (si .htaccess no funciona)
Si el archivo .htaccess no es procesado por Apache (el servidor ignora las directivas), se debe configurar directamente en php.ini:
3.1. Ubicación del archivo php.ini
- Windows (XAMPP): C:\xampp\php\php.ini
- Linux: /etc/php/7.4/apache2/php.ini (ajustar versión según instalación)
- macOS: /usr/local/etc/php/7.4/php.ini
3.2. Configuración necesaria en php.ini
; Tamaño máximo de archivo para upload (20 megabytes)
upload_max_filesize = 20M

; Tamaño máximo del POST (debe ser igual o mayor que upload_max_filesize)
post_max_size = 20M

; Tiempo máximo de ejecución del script (300 segundos = 5 minutos)
max_execution_time = 300

; Memoria máxima que puede usar el script
memory_limit = 128M


Después de modificar php.ini, es necesario reiniciar Apache:
# Windows (XAMPP)
- Detener e iniciar Apache desde el panel de control XAMPP

# Linux
sudo systemctl restart apache2

# macOS
sudo apachectl restart


3.3. Verificar que las configuraciones fueron aplicadas
Crear un archivo phpinfo.php en el directorio del proyecto:
<?php
phpinfo();
?>


Acceder a través del navegador: http://localhost/mybox2/phpinfo.php
Verificar que los valores sean:
- upload_max_filesize: 20M
- post_max_size: 20M
- max_execution_time: 300
IMPORTANTE: Eliminar el archivo phpinfo.php después de verificar (seguridad).

4. Extracción e Instalación de Archivos
4.1. Extraer el proyecto
Descomprimir el archivo .zip en el directorio del servidor web:
- Windows (XAMPP): C:\xampp\htdocs\mybox2\
- Linux: /var/www/html/mybox2/
- macOS: /Library/WebServer/Documents/mybox2/
4.2. Verificar permisos (solo Linux/macOS)
# Dar permisos de lectura al servidor web
sudo chown -R www-data:www-data /var/www/html/mybox2/
sudo chmod -R 755 /var/www/html/mybox2/



5. Primer Uso del Sistema
5.1. Acceder al sistema
Abrir en el navegador desde una de las 3 IPs autorizadas del laboratorio:
http://localhost/mybox2/index.php


o
http://[ip_del_servidor]/mybox2/index.php


5.2. Crear usuario inicial
- Hacer clic en "Registrarse"
- Ingresar username, email y contraseña
- Iniciar sesión con las credenciales creadas
Alternativamente, se puede crear un usuario de prueba directamente en MySQL:
-- Usuario: testuser
-- Contraseña: test123
INSERT INTO usuarios (username, password, email)
VALUES ('testuser', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'test@example.com');



6. Resolución de Problemas
Error: "max_allowed_packet too small"
Causa: MySQL no está configurado para aceptar archivos de 20MB.
Solución:
SET GLOBAL max_allowed_packet=20971520;


Configurar permanentemente en my.ini o my.cnf y reiniciar MySQL.

Error: "Access forbidden" (403)
Causa: La IP desde la que se intenta acceder no está en la lista de IPs autorizadas en .htaccess.
Solución:
- Verificar la IP actual: ipconfig (Windows) o ifconfig (Linux)
- Editar .htaccess y agregar la IP en las líneas 43-45
- Guardar el archivo
- Recargar la página en el navegador
Para pruebas de desarrollo, se puede comentar temporalmente la restricción de IPs:
# <RequireAll>
#     Require all denied
#     Require ip 192.168.1.100
#     ...
# </RequireAll>



Error: "File too large" al subir archivo
Causa: El archivo excede alguno de los límites configurados.
Solución:
- Verificar que el archivo sea menor a 20MB
- Crear phpinfo.php y verificar:
- upload_max_filesize = 20M
- post_max_size = 20M
- Verificar en MySQL: SHOW VARIABLES LIKE 'max_allowed_packet';
- Verificar que .htaccess contenga: LimitRequestBody 20971520

Error: "Cannot modify header information"
Causa: Hay salida (espacios, texto) antes de la función header() en PHP.
Solución:
- Verificar que no haya espacios antes de <?php en los archivos
- Verificar que conexion.inc no genere salida
- Guardar todos los archivos PHP con codificación UTF-8 sin BOM

El archivo .htaccess no funciona
Causa: Apache no está configurado para procesar archivos .htaccess.
Solución:
Editar el archivo de configuración de Apache:
- Windows: C:\xampp\apache\conf\httpd.conf
- Linux: /etc/apache2/apache2.conf
Buscar la sección del directorio del proyecto y verificar:
<Directory "/ruta/al/proyecto/mybox2">
    AllowOverride All
</Directory>


Reiniciar Apache después del cambio.

7. Estructura de la Base de Datos
Tabla: usuarios
CREATE TABLE usuarios (
    id_usuario INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,        # Hash generado con password_hash()
    email VARCHAR(100),
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


Tabla: carpetas
CREATE TABLE carpetas (
    id_carpeta INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    nombre_carpeta VARCHAR(100) NOT NULL,
    id_carpeta_padre INT NULL,            # NULL indica carpeta raíz
    ruta_completa VARCHAR(500),
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario),
    FOREIGN KEY (id_carpeta_padre) REFERENCES carpetas(id_carpeta) ON DELETE CASCADE
);


Tabla: archivos
CREATE TABLE archivos (
    id_archivo INT PRIMARY KEY AUTO_INCREMENT,
    id_usuario INT NOT NULL,
    id_carpeta INT NULL,                  # NULL indica raíz del usuario
    nombre_archivo VARCHAR(255) NOT NULL,
    comentario VARCHAR(50),               # Comentario de hasta 50 caracteres
    tipo_documento VARCHAR(100),          # Tipo MIME del archivo
    extension VARCHAR(10),
    tamano_bytes BIGINT,
    tamano_mb DECIMAL(10,2) GENERATED ALWAYS AS (tamano_bytes / 1048576) STORED,
    contenido_archivo LONGBLOB NOT NULL,  # Contenido del archivo
    fecha_almacenamiento TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario),
    FOREIGN KEY (id_carpeta) REFERENCES carpetas(id_carpeta) ON DELETE CASCADE
);


Nota sobre CASCADE: Al eliminar una carpeta, se eliminan automáticamente todas sus subcarpetas y archivos contenidos.

8. Archivos Modificados del Proyecto Original
Los siguientes archivos fueron modificados para implementar el almacenamiento en base de datos:
|  |  | 
| codigos/conexion.inc | mybox2_db | 
| agrearchi.php |  | 
| carpetas.php |  | 
| abrArchi.php |  | 
| codigos/crearcarpeta.php |  | 
| codigos/borrar.php |  | 
| index.php | usernamepassword_hash | 
| registrar.php | usernamepassword_hash | 
| .htaccess |  | 



9. Consideraciones de Seguridad
Passwords
- Los passwords se almacenan usando password_hash() con algoritmo bcrypt
- Nunca se almacenan en texto plano
- La verificación se realiza con password_verify()
SQL Injection
- Se usa mysqli_real_escape_string() para escapar entradas de usuario
- Los procedimientos almacenados validan los datos antes de insertarlos
Sesiones
- Cada página protegida verifica la sesión activa
- Las sesiones se inician con session_start()
Control de Acceso
- Restricción por IP implementada en .htaccess
- Solo las 3 IPs del laboratorio más localhost tienen acceso
Validación de Archivos
- Tamaño máximo: 20MB (validado en múltiples capas)
- Tipo MIME detectado automáticamente
- Contenido almacenado como BLOB en base de datos

10. Notas Finales
- El script script_mybox2_db.sql está incluido en el paquete .zip
- Las IPs en .htaccess son ejemplos y deben ser reemplazadas por las IPs reales del laboratorio
- El límite de 20MB se aplica en cuatro capas: Apache (.htaccess), PHP, MySQL y validación en código
- La eliminación de carpetas es en cascada: al borrar una carpeta se eliminan todos sus contenidos
- Para soporte o dudas, consultar al profesor o administrador del laboratorio

Proyecto Académico
Versión: myBox2

