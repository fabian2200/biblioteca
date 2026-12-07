# Runbook — rotar la credencial de MongoDB Atlas

**Por qué:** una credencial de Atlas quedó en el historial de Git (se detectó en la auditoría de seguridad). Mientras siga
siendo válida, cualquiera con acceso al repositorio puede usarla. El historial **no se reescribe**: reescribirlo es destructivo,
no recupera copias ya clonadas y no hace falta si la credencial deja de servir. **Esta acción la hace el propietario de la cuenta de Atlas;
el código no puede hacerla.**

## Pasos
1. En Atlas → *Database Access*: crear un usuario de base de datos **nuevo** con una contraseña larga y aleatoria y el mínimo rol
   necesario (lectura/escritura solo sobre la base de la aplicación, no `atlasAdmin`).
2. En Atlas → *Network Access*: dejar solo las IP del servidor (quitar `0.0.0.0/0` si estuviera).
3. Actualizar `MONGO_URI` en el `.env` del servidor (nunca en el repositorio) con el usuario nuevo y reiniciar PHP.
4. Comprobar: `GET /api/v1/salud` debe responder `{"estado":"ok","mongo":"ok"}` y el login debe funcionar.
5. En Atlas → *Database Access*: **eliminar el usuario antiguo** (la credencial filtrada).
6. Comprobar que la antigua ya no sirve: un intento de conexión con ella debe fallar con error de autenticación
   (`mongosh "<URI antigua>"`).
7. Anotar la fecha de rotación aquí abajo.

## Higiene posterior
- El `.env` no se versiona (ya está en `.gitignore`); no pegar URIs con contraseña en issues, chats ni capturas.
- Repetir la rotación cada 6–12 meses y cuando salga alguien con acceso.
- Las respuestas de la API no incluyen la URI ni versiones (`/api/v1/salud`); `OcultarCredenciales` quita `password` y `dos_factores`.

## Registro de rotaciones
| Fecha | Quién | Notas |
|---|---|---|
| _pendiente_ | propietario de Atlas | Rotar y eliminar el usuario antiguo |
