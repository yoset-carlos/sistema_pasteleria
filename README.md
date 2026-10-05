# Sistema Pastelería

Aplicación de punto de venta y administración desarrollada en PHP con PDO y MySQL/MariaDB.

## Instalación local

1. Crea una base de datos y aplica [`database/migrations/001_initial_schema.sql`](database/migrations/001_initial_schema.sql) con MySQL/MariaDB.
2. Copia `.env.example` como referencia y configura esas variables en el entorno de PHP/Apache. No guardes credenciales reales en Git.
3. Configura el document root del servidor web en `public/`.
4. Crea un usuario inicial desde la pantalla de usuarios o con un hash de contraseña generado por `password_hash()`.

La migración es para una instalación nueva y no debe ejecutarse sobre una base existente. Antes de aplicar cambios en una base con datos, realiza una copia de seguridad.
