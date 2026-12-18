# Portal de trabajo — Plugin Profesional de Bolsa de Empleo para WordPress

**Portal de trabajo** (`portal-de-trabajo`) es un plugin autónomo, modular y moderno para WordPress (6.6+ / PHP 8.2+) que integra en una sola solución el núcleo de gestión de ofertas y todos los módulos avanzados (*Postulaciones Internas, Currículums, Monetización, Alertas de Empleo, Favoritos, Fechas Límite y Widget Embebible*) **sin dependencias de Composer ni plugins de terceros**.

---

## Características principales

- **Autoloader PSR-4 nativo:** Sube el `.zip` directamente desde WordPress, cPanel o FTP y funciona al instante.
- **Diseño SaaS Claro / Oscuro:** Inspirado en Linear, Wellfound y Notion, con variables CSS (`:root`) personalizables, color de marca configurable, skeleton loaders, notificaciones toast, drawer móvil y tablas responsivas.
- **Core de Empleos:** Buscador tipo cápsula flotante AJAX con chips de modalidad, vista Lista/Cuadrícula, paginación sincronizada en URL, feed RSS dinámico, formulario Wizard de 3 pasos con Vista Previa en vivo, panel de empleador con renovación de ofertas y **JSON-LD (`JobPosting`)** automático para Google Jobs.
- **Postulaciones Internas:** Modal integrado con drag & drop de CV o selección de CV guardado, **editor de campos y correos HTML desde el backend**, carpeta de CVs protegida (`.htaccess` + `web.config`), calificación por estrellas, notas privadas y **exportación a CSV**.
- **Currículums (Resume Manager):** Bloques repetibles (Experiencia, Educación, Enlaces), moderación opcional de ediciones, directorio AJAX y controles estrictos de privacidad.
- **Monetización:** Integración opcional con WooCommerce (`pdt_job_package` / `pdt_resume_package`) o modo directo sin WooCommerce (Stripe Checkout / PayPal).
- **Alertas de Empleo:** Modal en un clic para usuarios registrados e invitados (correo verificado) con envíos automáticos HTML por `WP-Cron`.
- **Favoritos con Notas:** Botón AJAX y shortcode `[pdt_my_bookmarks]` mostrando logos de empresa y fotos de candidatos.
- **Fechas Límite y Widget Embebible:** Bloqueo automático al vencer y generador `[pdt_widget_generator]` con vista previa en vivo (`<iframe>` / `<script>`).
- **Auto-actualización desde GitHub:** Conectado a `https://raw.githubusercontent.com/AbelDM/wp-plugins-updates/main/portal-de-trabajo/info.json`.

---

## Shortcodes disponibles

| Shortcode | Descripción |
| --- | --- |
| `[pdt_jobs]` | Buscador principal AJAX (soporta `author="ID"`, `view="list\|grid"`, `per_page="12"`). |
| `[pdt_submit_job]` | Formulario por pasos (Wizard) con guardado de borrador y vista previa. |
| `[pdt_job_dashboard]` | Panel del empleador con KPIs y acciones rápidas (editar, duplicar, renovar, cubrir, eliminar). |
| `[pdt_job_applications]` | Gestión visual de postulaciones con calificación, notas y exportación CSV. |
| `[pdt_submit_resume]` | Formulario de currículum con bloques repetibles. |
| `[pdt_resumes]` | Directorio AJAX de talento y currículums. |
| `[pdt_candidate_dashboard]` | Panel del candidato con controles de visibilidad y privacidad. |
| `[pdt_my_bookmarks]` | Favoritos guardados con pestañas, notas privadas y miniaturas. |
| `[pdt_packages]` | Paquetes activos y compra directa. |
| `[pdt_widget_generator]` | Generador en vivo de widget embebible (`<iframe>` / `<script>`). |

---

## Sobrescritura de plantillas

Copia cualquier archivo de `templates/` en:
`wp-content/themes/tu-tema/portal-de-trabajo/`

---

## Autor y Soporte

- **Autor:** Abel Daza
- **WhatsApp / Teléfono:** [+51 994447715](https://wa.me/51994447715)
- **Repositorio principal:** [https://github.com/AbelDM/Portal_Trabajo_Plugin_WP](https://github.com/AbelDM/Portal_Trabajo_Plugin_WP)
- **Actualizaciones:** [https://github.com/AbelDM/wp-plugins-updates](https://github.com/AbelDM/wp-plugins-updates)
