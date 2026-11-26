# Monitorías

Sistema web para gestionar monitorías académicas, convocatorias, postulaciones, asesorías e informes.

## Ejecución local

1. Instala XAMPP con Apache, MySQL y PHP, además de Composer.
2. Ejecuta `composer install` desde la carpeta del proyecto para instalar las dependencias.
3. Inicia MySQL y crea una base de datos llamada `monitorias_udem` con cotejamiento `utf8mb4_general_ci` (por ejemplo, desde phpMyAdmin).
4. Selecciona `monitorias_udem` en phpMyAdmin y usa **Importar** para cargar [`db/monitorias_udem.sql`](db/monitorias_udem.sql). El archivo crea las tablas e incluye datos ficticios para probar el proyecto; no crea ni selecciona la base de datos por sí mismo.
5. Configura `DB_HOST`, `DB_NAME`, `DB_USER` y `DB_PASSWORD` en el entorno de Apache/PHP para conectar con esa base. Usa `DB_NAME=monitorias_udem` y un usuario de MySQL con permisos sobre ella. `.env.example` muestra los nombres de las variables, pero el proyecto no carga archivos `.env` automáticamente.
6. Inicia Apache y abre `http://localhost/monitorias_publicacion_limpia/php/login.php` si conservaste ese nombre de carpeta en `htdocs`; ajusta la URL si la carpeta tiene otro nombre.

`vendor/` no se versiona. Los informes y archivos subidos por usuarios tampoco deben publicarse en el repositorio. El video de fondo incluido para la ejecución web está comprimido en `videos/videofondo-web.mp4`; el archivo fuente grande se conserva localmente y no se publica.

## Integración de IA (opcional)

Las funciones que generan o analizan contenido con OpenAI requieren que quien ejecute su propia instancia configure una clave de API propia en el entorno del servidor PHP como `OPENAI_API_KEY`.

- Si descargas y ejecutas este proyecto en tu equipo o servidor, configura una clave de tu propia organización de API y asegúrate de que tenga créditos disponibles. Sin ella, las funciones de IA no estarán disponibles; el resto del sistema puede ejecutarse.
- Si usas una instancia alojada por otra persona, las llamadas de IA usan la clave configurada por quien administra ese servidor y se cobran a su organización. No introduzcas ni compartas tu clave personal en una instancia ajena.
- La clave se utiliza desde PHP en el servidor; no debe ponerse en HTML, JavaScript, capturas, commits ni archivos públicos.
- `OPENAI_API_KEY` debe configurarse directamente en el entorno de Apache/PHP o del servidor de despliegue. `.env.example` es solo una plantilla de referencia; este proyecto no carga automáticamente un archivo `.env`.

No publiques claves reales. Si una clave se expone, revócala y reemplázala desde la plataforma de OpenAI.
