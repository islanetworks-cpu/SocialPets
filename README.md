# SocialPets

**La red social para amantes de las mascotas.**

SocialPets es una plataforma social completa orientada a la comunidad de amantes de los animales. Permite compartir momentos con tus mascotas, conectar con otros usuarios, comprar productos para tus animales y participar en foros de ayuda.

![Landing Page](docs/screenshots/01-landing.png)

---

## Tabla de contenidos

- [Caracteristicas principales](#caracteristicas-principales)
- [Tech Stack](#tech-stack)
- [Requisitos previos](#requisitos-previos)
- [Instalacion](#instalacion)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Base de datos](#base-de-datos)
- [Modulos y funcionalidades](#modulos-y-funcionalidades)
  - [Autenticacion](#1-autenticacion)
  - [Feed social](#2-feed-social)
  - [Stories](#3-stories)
  - [Explorar](#4-explorar)
  - [Perfiles y mascotas](#5-perfiles-y-mascotas)
  - [Mensajeria directa](#6-mensajeria-directa)
  - [Tienda](#7-tienda)
  - [Foro de ayuda](#8-foro-de-ayuda)
- [API REST](#api-rest)
- [Seguridad](#seguridad)
- [Diseno responsive](#diseno-responsive)
- [Contribuir](#contribuir)
- [Licencia](#licencia)

---

## Caracteristicas principales

| Funcionalidad | Descripcion |
|---------------|-------------|
| Feed social | Publicaciones con imagenes, hashtags, ubicacion y etiquetado de mascotas |
| Stories 24h | Contenido efimero que expira automaticamente tras 24 horas |
| Sistema de seguimiento | Seguir/dejar de seguir usuarios con contadores en tiempo real |
| Likes y comentarios | Interacciones AJAX en tiempo real sin recargar pagina |
| Mensajeria directa | Conversaciones privadas con soporte de archivos adjuntos |
| Tienda online | E-commerce completo con carrito, checkout y seguimiento de pedidos |
| Foro comunitario | Categorias tematicas, hilos, respuestas y marcado de soluciones |
| Gestion de mascotas | Registro de mascotas con especie, raza, edad, peso y fotos |
| Notificaciones | Sistema de alertas para likes, comentarios, seguimientos y mensajes |
| Busqueda avanzada | Buscar usuarios, hashtags, productos y temas del foro |

---

## Tech Stack

| Componente | Tecnologia |
|------------|-----------|
| **Backend** | PHP 7+ (PDO, sesiones, subida de archivos) |
| **Base de datos** | MySQL 8.x con UTF8MB4 (soporte emoji) |
| **Frontend** | HTML5, CSS3, JavaScript vanilla (Fetch API) |
| **Interactividad** | AJAX con event delegation para elementos dinamicos |
| **Seguridad** | CSRF tokens, prepared statements, bcrypt, XSS sanitization |
| **Servidor dev** | PHP built-in server (`php -S`) |

---

## Requisitos previos

- **PHP** >= 7.4 con extensiones: `pdo_mysql`, `mbstring`, `gd`, `fileinfo`
- **MySQL** >= 5.7 o MariaDB >= 10.3
- **Git** (para clonar el repositorio)

---

## Instalacion

### 1. Clonar el repositorio

```bash
git clone https://github.com/tu-usuario/SocialPets.git
cd SocialPets
```

### 2. Configurar la base de datos

Importar el esquema SQL:

```bash
mysql -u root -p < sql/schema.sql
```

Esto crea la base de datos `socialpets` con todas las tablas, indices y datos iniciales (categorias del foro y categorias de productos).

### 3. Configurar la conexion

Editar `config/database.php` con tus credenciales:

```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');         // tu password de MySQL
define('DB_NAME', 'socialpets');
```

### 4. Crear directorios de uploads

```bash
mkdir -p uploads/{avatars,posts,stories,products,messages}
chmod 755 uploads/
```

### 5. Iniciar el servidor de desarrollo

```bash
php -S localhost:8080
```

Abrir en el navegador: **http://localhost:8080**

---

## Estructura del proyecto

```
SocialPets/
|
|-- auth/                    # Sistema de autenticacion
|   |-- login.php            # Inicio de sesion (email/usuario + contrasena)
|   |-- register.php         # Registro de nuevos usuarios
|   |-- recover.php          # Recuperacion de contrasena (token por email)
|   |-- reset.php            # Restablecer contrasena con token
|   +-- logout.php           # Cerrar sesion y destruir cookies
|
|-- config/
|   +-- database.php         # Conexion PDO singleton + constantes globales
|
|-- includes/
|   |-- functions.php        # Funciones auxiliares (auth, uploads, social, etc.)
|   +-- header.php           # Navegacion global con badges de notificaciones
|
|-- feed/
|   |-- create.php           # Crear nueva publicacion (imagen + caption + hashtags)
|   |-- post.php             # Vista detallada de un post con comentarios
|   |-- explore.php          # Descubrir contenido, hashtags trending, usuarios
|   +-- stories.php          # Crear y visualizar stories efimeros
|
|-- profile/
|   |-- view.php             # Perfil publico (posts, mascotas, guardados)
|   +-- edit.php             # Editar perfil y gestionar mascotas
|
|-- messages/
|   |-- index.php            # Lista de conversaciones
|   +-- conversation.php     # Hilo de mensajes con un usuario
|
|-- shop/
|   |-- index.php            # Catalogo con filtros (categoria, especie, precio)
|   |-- product.php          # Detalle de producto con resenas
|   |-- cart.php             # Carrito de compras
|   |-- checkout.php         # Proceso de pago
|   +-- orders.php           # Historial de pedidos
|
|-- forum/
|   |-- index.php            # Categorias del foro + temas recientes
|   |-- category.php         # Temas de una categoria
|   |-- topic.php            # Hilo de discusion con respuestas
|   +-- create_topic.php     # Crear nuevo tema
|
|-- api/                     # Endpoints JSON para AJAX
|   |-- like.php             # Toggle like en posts
|   |-- comment.php          # Anadir comentarios
|   |-- follow.php           # Toggle seguir/dejar de seguir
|   |-- save.php             # Toggle guardar post
|   |-- cart.php             # Operaciones del carrito (CRUD)
|   |-- message.php          # Enviar/recibir mensajes (polling)
|   +-- story.php            # Subir nueva story
|
|-- css/
|   +-- style.css            # Estilos globales (sistema de diseno completo)
|
|-- js/
|   +-- app.js               # Logica frontend (AJAX, stories viewer, etc.)
|
|-- sql/
|   +-- schema.sql           # Esquema completo de la base de datos
|
|-- uploads/                 # Archivos subidos por usuarios
|   |-- avatars/             # Fotos de perfil
|   |-- posts/               # Imagenes de publicaciones
|   |-- stories/             # Imagenes de stories
|   |-- products/            # Fotos de productos
|   +-- messages/            # Archivos adjuntos en mensajes
|
+-- index.php                # Punto de entrada (landing o feed segun sesion)
```

---

## Base de datos

El esquema contiene **20+ tablas** organizadas en 7 dominios funcionales:

### Diagrama de relaciones

```
USUARIOS Y SOCIAL
  users ──< follows
  users ──< pets
  users ──< notifications

FEED
  users ──< posts ──< post_likes
                   ──< post_comments
                   ──< post_saves
                   ──< post_hashtags >── hashtags

STORIES
  users ──< stories ──< story_views

MENSAJERIA
  users ──< conversations ──< messages

E-COMMERCE
  product_categories ──< products ──< product_reviews
  users ──< cart_items >── products
  users ──< orders ──< order_items >── products

FORO
  forum_categories ──< forum_topics ──< forum_replies
```

### Tablas principales

| Tabla | Descripcion | Relaciones clave |
|-------|-------------|-----------------|
| `users` | Usuarios con avatar, bio, verificacion, flags admin/seller | Tabla central |
| `pets` | Mascotas registradas (especie, raza, edad, peso) | `user_id` -> users |
| `posts` | Publicaciones con imagen, caption, ubicacion | `user_id` -> users, `pet_id` -> pets |
| `post_likes` | Likes unicos por usuario/post | UNIQUE(user_id, post_id) |
| `post_comments` | Comentarios con soporte de hilos (parent_id) | `post_id` -> posts |
| `follows` | Relaciones de seguimiento | UNIQUE(follower_id, following_id) |
| `stories` | Contenido efimero con `expires_at` | `user_id` -> users |
| `conversations` | Hilos de mensajes directos | `user1_id`, `user2_id` -> users |
| `messages` | Mensajes con adjuntos opcionales | `conversation_id` -> conversations |
| `products` | Productos con precio, descuento, stock, rating | `seller_id` -> users |
| `orders` | Pedidos con estados (pending/paid/shipped/delivered) | `user_id` -> users |
| `forum_topics` | Temas del foro (pinned, solved) | `category_id` -> forum_categories |
| `forum_replies` | Respuestas con marcado de solucion | `topic_id` -> forum_topics |
| `hashtags` | Tags con contador de uso | Trending por `post_count` |
| `notifications` | Actividad (likes, follows, mensajes) | `user_id`, `from_user_id` -> users |

### Patrones de diseno en la BD

- **CASCADE DELETE**: Al eliminar un usuario se eliminan sus posts, likes, comentarios, etc.
- **SET NULL**: Referencias opcionales (ej: `pet_id` en posts)
- **UNIQUE constraints**: Previenen duplicados (un like por usuario por post, un follow unico)
- **Contadores denormalizados**: `likes_count`, `comments_count`, `replies_count` en tablas padre para rendimiento
- **Indices compuestos**: En consultas frecuentes (categoria + pinned + fecha)

---

## Modulos y funcionalidades

### 1. Autenticacion

Sistema completo de autenticacion basado en sesiones PHP.

#### Inicio de sesion

Permite acceso con **email o nombre de usuario**. Incluye opcion "Recordarme" con cookie de 30 dias, y login social con Google.

![Login](docs/screenshots/02-login.png)

**Caracteristicas tecnicas:**
- Verificacion con `password_verify()` (bcrypt)
- Tracking de `last_login` timestamp
- Flash messages para feedback visual
- Proteccion CSRF en todos los formularios

#### Registro

Formulario de registro con validaciones en servidor: email RFC, username alfanumerico (3-30 chars), contrasena minimo 6 caracteres. Deteccion de duplicados.

![Registro](docs/screenshots/03-register.png)

**Flujo:**
1. Usuario completa el formulario
2. Servidor valida todos los campos
3. Password se hashea con `PASSWORD_BCRYPT`
4. Se crea el usuario y se inicia sesion automaticamente
5. Redireccion al feed principal

#### Recuperacion de contrasena

Sistema basado en tokens con expiracion de 1 hora. Genera un enlace unico para restablecer la contrasena.

![Recuperar contrasena](docs/screenshots/04-recover.png)

---

### 2. Feed social

El corazon de SocialPets. Feed tipo Instagram con publicaciones de la comunidad.

#### Feed principal (usuario autenticado)

Muestra las publicaciones del usuario y de las cuentas que sigue, ordenadas cronologicamente. Incluye barra de stories en la parte superior.

![Feed principal](docs/screenshots/05-feed.png)

**Cada publicacion incluye:**
- Imagen del post
- Avatar y nombre del autor (con badge de verificacion)
- Caption con hashtags clicables
- Nombre de la mascota etiquetada
- Ubicacion
- Botones de accion: Like, Comentar, Compartir, Guardar
- Contadores de likes y comentarios
- Formulario inline para comentar
- Timestamp relativo ("hace 2 minutos")

**Paginacion:** 10 posts por pagina con navegacion inferior.

#### Crear publicacion

Formulario para subir una nueva publicacion con imagen, caption, seleccion de mascota y ubicacion.

![Crear publicacion](docs/screenshots/07-create-post.png)

**Proceso:**
1. Seleccionar imagen (JPEG, PNG, GIF, WEBP - max 10MB)
2. Escribir caption (hashtags se extraen automaticamente con regex Unicode)
3. Seleccionar mascota del dropdown (opcional)
4. Anadir ubicacion (opcional)
5. El sistema extrae y registra hashtags en la tabla `hashtags` con contadores

---

### 3. Stories

Contenido efimero que desaparece tras 24 horas, similar a Instagram Stories.

![Stories](docs/screenshots/08-stories.png)

**Crear story:**
- Subir imagen + caption opcional
- Se genera `expires_at` = ahora + 24 horas
- Aparece en la barra de stories de los seguidores

**Visualizar stories:**
- Visor a pantalla completa con barra de progreso
- Navegacion con flechas (anterior/siguiente)
- Muestra avatar, username y tiempo
- Registra visualizacion automaticamente en `story_views`
- Auto-avance temporizado

---

### 4. Explorar

Seccion de descubrimiento para encontrar contenido nuevo, hashtags trending y usuarios sugeridos.

![Explorar](docs/screenshots/06-explore.png)

**Funcionalidades:**
- **Busqueda**: Por hashtag (#tag) o texto general (busca usuarios y hashtags)
- **Hashtags trending**: Ordenados por numero de publicaciones
- **Posts populares**: Grid con los posts con mas likes
- **Usuarios sugeridos**: Perfiles que no sigues, ordenados por popularidad
- **Grid con overlay**: Hover muestra contador de likes y comentarios

---

### 5. Perfiles y mascotas

#### Vista de perfil

Perfil completo del usuario con tres pestanas: publicaciones, mascotas y guardados.

![Perfil de usuario](docs/screenshots/09-profile.png)

**Cabecera del perfil:**
- Foto de portada (cover)
- Avatar circular
- Nombre completo + badge de verificacion
- @username
- Bio del usuario
- Ubicacion, sitio web, fecha de registro
- Contadores: publicaciones, seguidores, siguiendo
- Boton seguir/dejar de seguir (si no es tu perfil)

**Pestanas:**
- **Posts**: Grid de publicaciones del usuario
- **Mascotas**: Tarjetas con foto, nombre, especie, raza, edad y peso
- **Guardados**: Posts marcados como favoritos (solo visible para el propietario)

#### Editar perfil

Panel para actualizar informacion personal y gestionar mascotas.

![Editar perfil](docs/screenshots/10-edit-profile.png)

**Datos editables:**
- Username, email, nombre completo
- Bio, ubicacion, sitio web, telefono
- Foto de avatar (upload)
- Foto de portada (upload)

**Gestion de mascotas:**
- Anadir nueva mascota: nombre, especie (perro/gato/ave/reptil/pez/roedor), raza, edad, peso, bio, foto
- Editar mascotas existentes
- Eliminar mascotas

---

### 6. Mensajeria directa

Sistema de mensajes privados en tiempo real entre usuarios.

#### Lista de conversaciones

![Mensajes](docs/screenshots/11-messages.png)

**Caracteristicas:**
- Lista de conversaciones ordenada por ultimo mensaje
- Preview del ultimo mensaje en cada conversacion
- Contador de mensajes no leidos
- Indicador de estado online/ultima conexion
- Busqueda para iniciar nueva conversacion

#### Conversacion activa

**Funcionalidades:**
- Historial completo de mensajes
- Envio de texto + archivos adjuntos (imagenes, PDFs, ZIPs)
- Indicadores de lectura
- Polling automatico para mensajes nuevos (via API GET)
- Cabecera con avatar y nombre del otro usuario

---

### 7. Tienda

E-commerce integrado para productos de mascotas.

#### Catalogo

![Tienda](docs/screenshots/12-shop.png)

**Hero banner** con buscador de productos y descripcion de la tienda.

**Sistema de filtros:**
- **Categoria**: Alimentacion, Accesorios, Camas y casetas, Higiene, Juguetes, Ropa, Salud, Transporte
- **Especie**: Perro, Gato, Ave, Reptil, Pez, Roedor
- **Rango de precio**: Precio minimo y maximo
- **Ordenar por**: Mas popular, Mas reciente, Precio ascendente/descendente

**Tarjetas de producto:**
- Imagen principal
- Nombre y descripcion corta
- Precio (con precio original tachado si hay descuento)
- Rating con estrellas
- Badge de "En oferta" si aplica
- Boton "Anadir al carrito"

**Paginacion:** 12 productos por pagina.

#### Carrito de compras

![Carrito](docs/screenshots/13-cart.png)

- Lista de items con imagen, precio unitario
- Selector de cantidad con botones +/-
- Subtotal por item
- Total general
- Botones: "Seguir comprando" y "Proceder al pago"
- Opcion de eliminar items

#### Detalle de producto

- Galeria de imagenes (principal + thumbnails)
- Precio con descuento si aplica
- Especificaciones: categoria, especie, stock disponible
- Informacion del vendedor con enlace a su tienda
- Rating promedio + numero de resenas
- Selector de cantidad + boton "Anadir al carrito"
- Seccion de resenas de clientes
- Productos relacionados

#### Checkout y pedidos

- Resumen de la orden
- Formulario de direccion de envio
- Seleccion de metodo de pago
- Confirmacion del pedido
- Historial de pedidos con estados: `pending` -> `paid` -> `shipped` -> `delivered`

---

### 8. Foro de ayuda

Foro comunitario para resolver dudas sobre mascotas.

![Foro](docs/screenshots/14-forum.png)

**Categorias predefinidas:**
| Categoria | Descripcion |
|-----------|-------------|
| Salud y veterinaria | Consultas sobre salud de mascotas |
| Alimentacion | Dietas, piensos y nutricion |
| Comportamiento | Educacion y conducta animal |
| Adopcion | Animales en busca de hogar |
| Razas y cria | Informacion sobre razas |
| Soporte tecnico | Ayuda con la plataforma |

**Funcionalidades:**
- Crear temas con titulo y contenido
- Responder a temas existentes
- Marcar respuestas como **solucion** (solo el autor del tema)
- Temas **fijados** (pinned) por administradores
- Badge de **resuelto** en temas con solucion
- Contador de vistas y respuestas
- Temas recientes en la pagina principal del foro

#### Crear tema

![Crear tema](docs/screenshots/15-forum-create.png)

---

## API REST

Todos los endpoints devuelven JSON y requieren autenticacion via sesion.

### Endpoints disponibles

#### `POST /api/like.php`

Toggle de like en una publicacion.

```
Request:  { post_id: int }
Response: { liked: bool, count: int }
```

Efectos: Actualiza `post_likes`, incrementa/decrementa `likes_count` en `posts`, crea notificacion.

#### `POST /api/comment.php`

Anadir un comentario a una publicacion.

```
Request:  { post_id: int, content: string }
Response: { success: bool, html: string, count: int, comment_id: int }
```

Retorna el HTML renderizado del comentario para insercion directa en el DOM.

#### `POST /api/follow.php`

Toggle de seguir/dejar de seguir a un usuario.

```
Request:  { user_id: int }
Response: { following: bool }
```

Efectos: Actualiza tabla `follows`, crea notificacion al usuario seguido.

#### `POST /api/save.php`

Toggle de guardar/desguardar una publicacion (bookmarks privados).

```
Request:  { post_id: int }
Response: { saved: bool }
```

#### `GET/POST /api/cart.php`

Operaciones CRUD del carrito de compras.

```
GET:                         -> { items: [], count: int, total: float }
POST { action: "add" }      -> Anadir producto (verifica stock)
POST { action: "update" }   -> Actualizar cantidad
POST { action: "remove" }   -> Eliminar del carrito
```

#### `GET/POST /api/message.php`

Mensajeria en tiempo real.

```
GET  ?conversation_id=X&after=Y  -> Mensajes nuevos (long-polling)
POST { conversation_id, content, attachment? } -> Enviar mensaje
```

#### `POST /api/story.php`

Subir una nueva story.

```
Request:  FormData { image: File, caption?: string }
Response: { success: bool, story_id: int, image_url: string, expires_at: datetime }
```

---

## Seguridad

### Medidas implementadas

| Vulnerabilidad | Proteccion |
|----------------|-----------|
| **SQL Injection** | Prepared statements con PDO en todas las consultas |
| **XSS** | `sanitize()` (htmlspecialchars) en toda salida de datos de usuario |
| **CSRF** | Tokens de sesion en todos los formularios con `generateCsrf()`/`verifyCsrf()` |
| **Fuerza bruta** | Hash con bcrypt (`PASSWORD_BCRYPT`) + tokens de recuperacion con expiracion |
| **Subida de archivos** | Validacion de MIME type, limite de 10MB, nombres unicos generados |
| **Sesiones** | Cookies con flags `secure` y `httponly`, destruccion completa en logout |
| **Autorizacion** | Verificacion de propiedad en todas las operaciones (editar, eliminar) |

### Funciones de seguridad clave

```php
sanitize($text)          // Previene XSS
generateToken()          // Token criptograficamente seguro (random_bytes)
generateCsrf()           // Token CSRF almacenado en sesion
verifyCsrf($token)       // Valida token CSRF
uploadImage($file, $dir) // Valida MIME, tamano, genera nombre unico
requireLogin()           // Middleware de autenticacion con redireccion
```

---

## Diseno responsive

La interfaz se adapta completamente a dispositivos moviles con un enfoque mobile-first.

### Sistema de diseno

| Variable | Valor | Uso |
|----------|-------|-----|
| Primary | `#FF6B35` | Botones, enlaces, acentos (naranja) |
| Secondary | `#2E4057` | Textos, cabeceras (azul oscuro) |
| Accent | `#48BF84` | Estados de exito, badges (verde) |
| Background | `#FFF8F0` | Fondo general (crema claro) |
| Border | `#E8E0D8` | Bordes y separadores |

### Vistas moviles

<table>
  <tr>
    <td><strong>Feed movil</strong></td>
    <td><strong>Tienda movil</strong></td>
    <td><strong>Perfil movil</strong></td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/16-mobile-feed.png" width="250" /></td>
    <td><img src="docs/screenshots/17-mobile-shop.png" width="250" /></td>
    <td><img src="docs/screenshots/18-mobile-profile.png" width="250" /></td>
  </tr>
</table>

**Adaptaciones moviles:**
- Menu hamburguesa en navegacion
- Grids de una columna
- Botones de tamano tactil
- Tipografia escalada
- Imagenes responsive

---

## JavaScript frontend (`js/app.js`)

### Funciones principales

| Funcion | Descripcion |
|---------|-------------|
| `toggleLike(postId)` | Like/unlike via AJAX, actualiza icono y contador |
| `addComment(postId)` | Envia comentario, inserta HTML en DOM, actualiza contador |
| `toggleFollow(userId)` | Seguir/dejar de seguir, cambia estilo del boton |
| `toggleSave(postId)` | Guardar/desguardar post, muestra notificacion |
| `addToCart(productId)` | Anade al carrito via API, actualiza badge |
| `apiPost(url, data)` | Helper AJAX para peticiones POST con FormData |
| `apiGet(url)` | Helper AJAX para peticiones GET |

### Stories Viewer

Visor personalizado de stories con:
- Datos cargados desde atributo JSON en el DOM
- Barra de progreso animada
- Navegacion con flechas
- Auto-avance temporizado
- Registro automatico de visualizaciones

### Objeto global

```javascript
window.SocialPets = {
  toggleLike,
  addComment,
  toggleFollow,
  toggleSave,
  addToCart,
  // ... mas funciones expuestas
};
```

---

## Contribuir

1. Fork del repositorio
2. Crear una rama: `git checkout -b feature/nueva-funcionalidad`
3. Hacer commit: `git commit -m "Agrega nueva funcionalidad"`
4. Push: `git push origin feature/nueva-funcionalidad`
5. Abrir un Pull Request

---

## Licencia

Este proyecto esta bajo la licencia MIT. Ver el archivo [LICENSE](LICENSE) para mas detalles.

---

<p align="center">
  <strong>SocialPets</strong> - La red social para amantes de las mascotas
</p>
