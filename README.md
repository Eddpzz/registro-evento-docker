# Registro de Participantes: PHP + PostgreSQL en Docker

Sitio web con CRUD de participantes y notificación por correo, empaquetado en Docker y desplegado en la nube (Render).

- Sitio en la nube: https://registro-evento-qayw.onrender.com
- Imagen en Docker Hub: `eddpzz/registro-evento`

## Arquitectura

- **web:** Apache + PHP 8.3, escucha en el puerto 80 del contenedor.
- **db:** PostgreSQL 18, puerto 5432 solo en la red interna, con volumen `pgdata` para persistencia.
- **Correo:** el sitio llama por HTTPS a la API de Resend (en Render gratuito el puerto SMTP está bloqueado).
- En Render: el servicio web y la base PostgreSQL gestionada se comunican por la red interna; la conexión llega por la variable `DATABASE_URL`.

## Variables de entorno

Copia `.env.example` a `.env` y completa los valores. El archivo `.env` está en `.gitignore` y nunca debe subirse.

| Variable | Descripción |
|---|---|
| POSTGRES_USER, POSTGRES_PASSWORD, POSTGRES_DB | Credenciales de la base de datos |
| RESEND_API_KEY | Llave de la API de Resend |
| MAIL_TO | Correo que recibe la notificación de cada registro |
| MAIL_FROM | Remitente (por defecto onboarding@resend.dev) |
| WEB_PORT | Puerto publicado en el servidor (por defecto 8090) |

## Levantar el servicio desde cero

```bash
git clone https://github.com/Eddpzz/registro-evento-docker.git
cd registro-evento-docker
cp .env.example .env
nano .env
docker compose up -d --build
docker compose ps
```

Abrir `http://IP_DEL_SERVIDOR:8090`.

## Despliegue en la nube (Render)

1. Construir y subir la imagen: `docker build -t eddpzz/registro-evento:2.1 .` y `docker push eddpzz/registro-evento:2.1`
2. Crear una base PostgreSQL en Render y copiar su Internal Database URL.
3. Crear un Web Service con la opción Existing Image: `docker.io/eddpzz/registro-evento:2.1`.
4. Variables de entorno del servicio: `PORT=80`, `DATABASE_URL`, `RESEND_API_KEY`, `MAIL_TO`.

## Respaldo y restauración

```bash
mkdir -p backups
# Respaldo de la base local
docker compose exec -T db sh -c 'pg_dump -U "$POSTGRES_USER" -d "$POSTGRES_DB" --clean --if-exists --no-owner --no-acl' > backups/respaldo_local.sql
# Restauración en la base local
docker compose exec -T db sh -c 'psql -U "$POSTGRES_USER" -d "$POSTGRES_DB"' < backups/respaldo_local.sql
# Respaldo de la base en la nube (External Database URL en la variable DBURL)
docker run --rm postgres:18 pg_dump "$DBURL" --clean --if-exists --no-owner --no-acl > backups/respaldo_nube.sql
# Restauración en la nube
docker run --rm -i postgres:18 psql "$DBURL" < backups/respaldo_nube.sql
```

## Seguridad

- Las credenciales viven solo en variables de entorno; el código las lee con `getenv`.
- `.env` y `backups/` están en `.gitignore`.
- La imagen pública de Docker Hub no contiene secretos.
