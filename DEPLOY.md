# Publicar actualizaciones del plugin

Cómo pasar de un cambio en local a que los WordPress donde está instalado avisen
de que hay una actualización.

---

## 1. Preparar el repositorio (una sola vez)

El plugin tiene que ser **la raíz del repositorio**, no una subcarpeta. Si no,
el ZIP que se genera queda mal y WordPress instala el plugin dentro de otra
carpeta.

```bash
cd pluggin-wp/reservasdoscar
git init
git add .
git commit -m "Versión inicial del plugin"
git branch -M main
git remote add origin https://github.com/TU-USUARIO/TU-REPO.git
git push -u origin main
```

Después, cambia el nombre del repositorio en **dos sitios** (tienen que coincidir):

| Archivo | Línea |
|---|---|
| `reservasdoscar.php` | `* Update URI: https://github.com/TU-USUARIO/TU-REPO` |
| `includes/class-rd-updater.php` | `const REPO = 'TU-USUARIO/TU-REPO';` |

---

## 2. Publicar una versión nueva

Cada vez que quieras que los clientes vean "hay una actualización":

```bash
# 1. Sube el número de versión en DOS sitios:
#      reservasdoscar.php  ->  * Version: 1.0.1
#      reservasdoscar.php  ->  define( 'RD_VERSION', '1.0.1' );
#    Y si has tocado tablas, también RD_DB_VERSION.

git add .
git commit -m "Lo que hayas cambiado"
git push

# 2. Etiqueta con la MISMA versión, con v delante:
git tag v1.0.1
git push --tags
```

Al llegar la etiqueta, GitHub Actions:

1. Comprueba que la etiqueta y la cabecera `Version` coinciden (si no, falla y
   no publica nada: es la red de seguridad contra el despiste más típico).
2. Valida la sintaxis de todos los PHP.
3. Construye `reservasdoscar.zip` con la carpeta bien nombrada dentro.
4. Crea la release con ese ZIP adjunto y las notas de los commits.

---

## 3. Qué ve el cliente

WordPress comprueba actualizaciones **cada 12 horas**, así que no es instantáneo.
Cuando le toca:

- En **Plugins** aparece "Hay una nueva versión de Reservas Doscar disponible".
- En **Ver detalles** salen las notas de la release.
- El botón "Actualizar ahora" funciona igual que con cualquier plugin del
  repositorio oficial.

Para verlo sin esperar, en el WordPress del cliente: **Escritorio →
Actualizaciones → Comprobar de nuevo**. Si aun así no aparece, el plugin cachea
la respuesta de GitHub 6 horas; bórrala desde la base de datos eliminando el
transient `rd_github_release`, o usa la URL de forzado:

```
/wp-admin/admin-post.php?action=rd_buscar_update&_wpnonce=...
```

---

## 4. Repositorio privado

Si no quieres el código público, el repositorio puede ser privado. Entonces cada
WordPress necesita un token de lectura en su `wp-config.php`:

```php
define( 'RD_GITHUB_TOKEN', 'ghp_xxxxxxxxxxxx' );
```

Usa un *fine-grained token* con permiso **sólo de lectura de contenido** y
**sólo sobre ese repositorio**. Nunca uses un token con permisos amplios: va en
el servidor del cliente.

Si el repositorio es privado y falta el token, el plugin simplemente no verá
actualizaciones; no da error ni rompe nada.

---

## 5. Reglas para no romper instalaciones

**Numeración.** Usa versiones semánticas (`1.0.1`, `1.1.0`, `2.0.0`). WordPress
compara con `version_compare`, así que `1.10.0` es mayor que `1.9.0`, pero
`1.1` es menor que `1.1.0`. Escribe siempre los tres números.

**Cambios en la base de datos.** Si tocas el esquema en `class-rd-db.php`, sube
también `RD_DB_VERSION`. Es lo que hace que `maybe_upgrade()` vuelva a pasar
`dbDelta` en el sitio del cliente. Si no la subes, el código nuevo buscará
columnas que allí no existen.

`dbDelta` **añade** columnas e índices, pero no borra ni renombra. Si necesitas
renombrar algo, hazlo con una migración explícita en `maybe_upgrade()`.

**Nunca borres datos en una actualización.** Si una versión necesita deshacerse
de algo, deja los datos viejos y deja de leerlos; así una vuelta atrás no pierde
nada.

**Prueba antes de etiquetar.** La release es inmediata para todos los clientes.
Lo habitual es instalar el ZIP a mano en un WordPress de pruebas, comprobar, y
sólo entonces etiquetar.

**Borradores y prereleases.** El plugin las ignora a propósito: si marcas una
release como *pre-release*, nadie la verá. Útil para probar el ZIP sin avisar a
los clientes.

---

## 6. Cómo revertir

Si una versión sale mal:

1. En GitHub, borra la release (o márcala como *pre-release*).
2. Publica enseguida una versión superior con el arreglo (`v1.0.2`), no vuelvas
   a publicar la anterior: a quien ya se actualizó, WordPress no le va a ofrecer
   "bajar" de versión.
3. A quien necesite volver atrás ya mismo: subir a mano el ZIP de la versión
   buena desde Plugins → Añadir nuevo → Subir plugin.
