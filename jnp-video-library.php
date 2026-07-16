<?php
/**
 * Plugin Name:       JNP Biblioteca de Videos
 * Plugin URI:        https://jhorman.com/
 * Description:       Crea galerías de videos desde YouTube, proveedores oEmbed, archivos directos o URLs embebibles, con 2 o 3 columnas y buscador por título sincronizado con la URL.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Jhorman Nieto P
 * Author URI:        https://jhorman.com/
 * Text Domain:       jnp-video-library
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class JNP_Video_Library {
	const VERSION     = '1.0.0';
	const POST_TYPE   = 'jnp_video';
	const META_URL    = '_jnp_video_url';
	const META_SOURCE = '_jnp_video_source';
	const OPTION_KEY  = 'jnp_video_library_settings';

	/**
	 * Instancia única del plugin.
	 *
	 * @var JNP_Video_Library|null
	 */
	private static $instance = null;

	/**
	 * Devuelve la instancia única.
	 *
	 * @return JNP_Video_Library
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Inicializa hooks.
	 */
	private function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'init', array( $this, 'register_shortcode' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_video_meta_box' ) );
		add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_video_meta' ) );
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );

		add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'add_admin_columns' ) );
		add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'render_admin_columns' ), 10, 2 );
		add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), array( $this, 'add_plugin_action_links' ) );
	}

	/**
	 * Registra el tipo de contenido Video.
	 */
	public function register_post_type() {
		$labels = array(
			'name'                  => __( 'Videos', 'jnp-video-library' ),
			'singular_name'         => __( 'Video', 'jnp-video-library' ),
			'menu_name'             => __( 'Galería de videos', 'jnp-video-library' ),
			'name_admin_bar'        => __( 'Video', 'jnp-video-library' ),
			'add_new'               => __( 'Añadir nuevo', 'jnp-video-library' ),
			'add_new_item'          => __( 'Añadir nuevo video', 'jnp-video-library' ),
			'new_item'              => __( 'Nuevo video', 'jnp-video-library' ),
			'edit_item'             => __( 'Editar video', 'jnp-video-library' ),
			'view_item'             => __( 'Ver video', 'jnp-video-library' ),
			'all_items'             => __( 'Todos los videos', 'jnp-video-library' ),
			'search_items'          => __( 'Buscar videos', 'jnp-video-library' ),
			'not_found'             => __( 'No se encontraron videos.', 'jnp-video-library' ),
			'not_found_in_trash'    => __( 'No se encontraron videos en la papelera.', 'jnp-video-library' ),
			'featured_image'        => __( 'Imagen de portada', 'jnp-video-library' ),
			'set_featured_image'    => __( 'Establecer imagen de portada', 'jnp-video-library' ),
			'remove_featured_image' => __( 'Quitar imagen de portada', 'jnp-video-library' ),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => false,
			'publicly_queryable' => false,
			'show_ui'            => true,
			'show_in_menu'       => true,
			'show_in_rest'       => true,
			'menu_icon'          => 'dashicons-video-alt3',
			'menu_position'      => 25,
			'supports'           => array( 'title', 'editor', 'thumbnail', 'page-attributes' ),
			'has_archive'        => false,
			'rewrite'            => false,
			'query_var'          => false,
			'map_meta_cap'       => true,
		);

		register_post_type( self::POST_TYPE, $args );
	}

	/**
	 * Registra el shortcode público.
	 */
	public function register_shortcode() {
		add_shortcode( 'jnp_video_gallery', array( $this, 'render_gallery_shortcode' ) );
	}

	/**
	 * Agrega la caja de configuración del video.
	 */
	public function add_video_meta_box() {
		add_meta_box(
			'jnp-video-source',
			__( 'Fuente del video', 'jnp-video-library' ),
			array( $this, 'render_video_meta_box' ),
			self::POST_TYPE,
			'normal',
			'high'
		);
	}

	/**
	 * Renderiza la caja de URL y tipo de fuente.
	 *
	 * @param WP_Post $post Entrada actual.
	 */
	public function render_video_meta_box( $post ) {
		$url    = get_post_meta( $post->ID, self::META_URL, true );
		$source = get_post_meta( $post->ID, self::META_SOURCE, true );

		if ( ! in_array( $source, array( 'auto', 'direct', 'iframe' ), true ) ) {
			$source = 'auto';
		}

		wp_nonce_field( 'jnp_save_video_meta', 'jnp_video_meta_nonce' );
		?>
		<p>
			<label for="jnp-video-url"><strong><?php esc_html_e( 'URL del video', 'jnp-video-library' ); ?></strong></label>
		</p>
		<p>
			<input
				type="url"
				id="jnp-video-url"
				name="jnp_video_url"
				value="<?php echo esc_attr( $url ); ?>"
				class="widefat"
				placeholder="https://www.youtube.com/watch?v=..."
				required
			/>
		</p>
		<p class="description">
			<?php esc_html_e( 'Acepta YouTube, Vimeo y otros proveedores oEmbed; enlaces directos MP4, WebM u OGV; y URLs que permitan mostrarse dentro de un iframe.', 'jnp-video-library' ); ?>
		</p>

		<p>
			<label for="jnp-video-source"><strong><?php esc_html_e( 'Tipo de reproducción', 'jnp-video-library' ); ?></strong></label>
		</p>
		<p>
			<select id="jnp-video-source" name="jnp_video_source" class="widefat">
				<option value="auto" <?php selected( $source, 'auto' ); ?>><?php esc_html_e( 'Automático (recomendado)', 'jnp-video-library' ); ?></option>
				<option value="direct" <?php selected( $source, 'direct' ); ?>><?php esc_html_e( 'Archivo de video directo', 'jnp-video-library' ); ?></option>
				<option value="iframe" <?php selected( $source, 'iframe' ); ?>><?php esc_html_e( 'Forzar iframe', 'jnp-video-library' ); ?></option>
			</select>
		</p>
		<p class="description">
			<?php esc_html_e( 'En Automático se intenta oEmbed primero, luego video directo y finalmente iframe. Puedes usar la imagen destacada como portada para archivos directos.', 'jnp-video-library' ); ?>
		</p>
		<?php
	}

	/**
	 * Guarda la configuración del video con validaciones de seguridad.
	 *
	 * @param int $post_id ID de la entrada.
	 */
	public function save_video_meta( $post_id ) {
		if ( ! isset( $_POST['jnp_video_meta_nonce'] ) ) {
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST['jnp_video_meta_nonce'] ) );

		if ( ! wp_verify_nonce( $nonce, 'jnp_save_video_meta' ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$url = isset( $_POST['jnp_video_url'] )
			? esc_url_raw( wp_unslash( $_POST['jnp_video_url'] ) )
			: '';

		$source = isset( $_POST['jnp_video_source'] )
			? sanitize_key( wp_unslash( $_POST['jnp_video_source'] ) )
			: 'auto';

		if ( ! in_array( $source, array( 'auto', 'direct', 'iframe' ), true ) ) {
			$source = 'auto';
		}

		if ( '' !== $url ) {
			update_post_meta( $post_id, self::META_URL, $url );
		} else {
			delete_post_meta( $post_id, self::META_URL );
		}

		update_post_meta( $post_id, self::META_SOURCE, $source );
	}

	/**
	 * Agrega columnas útiles al listado administrativo.
	 *
	 * @param array $columns Columnas actuales.
	 * @return array
	 */
	public function add_admin_columns( $columns ) {
		$new_columns = array();

		foreach ( $columns as $key => $label ) {
			$new_columns[ $key ] = $label;

			if ( 'title' === $key ) {
				$new_columns['jnp_video_source'] = __( 'Tipo', 'jnp-video-library' );
				$new_columns['jnp_video_url']    = __( 'URL', 'jnp-video-library' );
			}
		}

		return $new_columns;
	}

	/**
	 * Renderiza las columnas personalizadas.
	 *
	 * @param string $column  Nombre de la columna.
	 * @param int    $post_id ID del video.
	 */
	public function render_admin_columns( $column, $post_id ) {
		if ( 'jnp_video_source' === $column ) {
			$source = get_post_meta( $post_id, self::META_SOURCE, true );
			$labels = array(
				'auto'   => __( 'Automático', 'jnp-video-library' ),
				'direct' => __( 'Directo', 'jnp-video-library' ),
				'iframe' => __( 'Iframe', 'jnp-video-library' ),
			);

			echo esc_html( isset( $labels[ $source ] ) ? $labels[ $source ] : $labels['auto'] );
		}

		if ( 'jnp_video_url' === $column ) {
			$url = get_post_meta( $post_id, self::META_URL, true );

			if ( $url ) {
				printf(
					'<a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a>',
					esc_url( $url ),
					esc_html( wp_html_excerpt( $url, 55, '…' ) )
				);
			} else {
				echo '&mdash;';
			}
		}
	}

	/**
	 * Registra la pantalla de ajustes.
	 */
	public function add_settings_page() {
		add_submenu_page(
			'edit.php?post_type=' . self::POST_TYPE,
			__( 'Ajustes de la galería', 'jnp-video-library' ),
			__( 'Ajustes', 'jnp-video-library' ),
			'manage_options',
			'jnp-video-library-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Registra opciones del plugin.
	 */
	public function register_settings() {
		register_setting(
			'jnp_video_library_group',
			self::OPTION_KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
				'default'           => $this->get_default_settings(),
			)
		);

		add_settings_section(
			'jnp_video_library_main',
			__( 'Configuración predeterminada', 'jnp-video-library' ),
			'__return_false',
			'jnp-video-library-settings'
		);

		add_settings_field(
			'jnp_video_columns',
			__( 'Columnas', 'jnp-video-library' ),
			array( $this, 'render_columns_field' ),
			'jnp-video-library-settings',
			'jnp_video_library_main'
		);

		add_settings_field(
			'jnp_video_query_key',
			__( 'Parámetro de búsqueda en URL', 'jnp-video-library' ),
			array( $this, 'render_query_key_field' ),
			'jnp-video-library-settings',
			'jnp_video_library_main'
		);

		add_settings_field(
			'jnp_video_placeholder',
			__( 'Texto del buscador', 'jnp-video-library' ),
			array( $this, 'render_placeholder_field' ),
			'jnp-video-library-settings',
			'jnp_video_library_main'
		);
	}

	/**
	 * Valores iniciales de ajustes.
	 *
	 * @return array
	 */
	private function get_default_settings() {
		return array(
			'columns'     => 3,
			'query_key'   => 'video_busqueda',
			'placeholder' => __( 'Buscar video por título…', 'jnp-video-library' ),
		);
	}

	/**
	 * Recupera ajustes normalizados.
	 *
	 * @return array
	 */
	private function get_settings() {
		$saved = get_option( self::OPTION_KEY, array() );

		return wp_parse_args( is_array( $saved ) ? $saved : array(), $this->get_default_settings() );
	}

	/**
	 * Sanea ajustes guardados.
	 *
	 * @param mixed $input Datos recibidos.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$defaults = $this->get_default_settings();
		$input    = is_array( $input ) ? $input : array();
		$columns  = isset( $input['columns'] ) ? absint( $input['columns'] ) : $defaults['columns'];
		$query    = isset( $input['query_key'] ) ? sanitize_key( $input['query_key'] ) : $defaults['query_key'];
		$text     = isset( $input['placeholder'] ) ? sanitize_text_field( $input['placeholder'] ) : $defaults['placeholder'];

		if ( ! in_array( $columns, array( 2, 3 ), true ) ) {
			$columns = 3;
		}

		if ( '' === $query ) {
			$query = $defaults['query_key'];
		}

		if ( '' === $text ) {
			$text = $defaults['placeholder'];
		}

		return array(
			'columns'     => $columns,
			'query_key'   => $query,
			'placeholder' => $text,
		);
	}

	/**
	 * Campo de columnas.
	 */
	public function render_columns_field() {
		$settings = $this->get_settings();
		?>
		<select name="<?php echo esc_attr( self::OPTION_KEY ); ?>[columns]">
			<option value="2" <?php selected( (int) $settings['columns'], 2 ); ?>><?php esc_html_e( '2 columnas', 'jnp-video-library' ); ?></option>
			<option value="3" <?php selected( (int) $settings['columns'], 3 ); ?>><?php esc_html_e( '3 columnas', 'jnp-video-library' ); ?></option>
		</select>
		<?php
	}

	/**
	 * Campo de query string.
	 */
	public function render_query_key_field() {
		$settings = $this->get_settings();
		?>
		<input
			type="text"
			name="<?php echo esc_attr( self::OPTION_KEY ); ?>[query_key]"
			value="<?php echo esc_attr( $settings['query_key'] ); ?>"
			class="regular-text"
		/>
		<p class="description">
			<?php esc_html_e( 'Ejemplo: video_busqueda genera una URL como ?video_busqueda=nombre.', 'jnp-video-library' ); ?>
		</p>
		<?php
	}

	/**
	 * Campo de placeholder.
	 */
	public function render_placeholder_field() {
		$settings = $this->get_settings();
		?>
		<input
			type="text"
			name="<?php echo esc_attr( self::OPTION_KEY ); ?>[placeholder]"
			value="<?php echo esc_attr( $settings['placeholder'] ); ?>"
			class="regular-text"
		/>
		<?php
	}

	/**
	 * Pantalla de ajustes e instrucciones.
	 */
	public function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Ajustes de la galería de videos', 'jnp-video-library' ); ?></h1>

			<form action="options.php" method="post">
				<?php
				settings_fields( 'jnp_video_library_group' );
				do_settings_sections( 'jnp-video-library-settings' );
				submit_button();
				?>
			</form>

			<hr>

			<h2><?php esc_html_e( 'Cómo insertar la galería', 'jnp-video-library' ); ?></h2>
			<p><code>[jnp_video_gallery]</code></p>
			<p><code>[jnp_video_gallery columns="2"]</code></p>
			<p><code>[jnp_video_gallery columns="3" search="yes" query_key="buscar_video"]</code></p>

			<h3><?php esc_html_e( 'Atributos disponibles', 'jnp-video-library' ); ?></h3>
			<ul>
				<li><code>columns="2|3"</code>: <?php esc_html_e( 'cantidad de columnas.', 'jnp-video-library' ); ?></li>
				<li><code>search="yes|no"</code>: <?php esc_html_e( 'muestra u oculta el buscador.', 'jnp-video-library' ); ?></li>
				<li><code>query_key="video_busqueda"</code>: <?php esc_html_e( 'nombre del parámetro en la URL.', 'jnp-video-library' ); ?></li>
				<li><code>limit="-1"</code>: <?php esc_html_e( 'cantidad máxima de videos; -1 muestra todos.', 'jnp-video-library' ); ?></li>
				<li><code>orderby="date|title|menu_order|rand"</code>: <?php esc_html_e( 'criterio de orden.', 'jnp-video-library' ); ?></li>
				<li><code>order="ASC|DESC"</code>: <?php esc_html_e( 'dirección del orden.', 'jnp-video-library' ); ?></li>
			</ul>
		</div>
		<?php
	}

	/**
	 * Agrega enlace rápido de Ajustes.
	 *
	 * @param array $links Enlaces actuales.
	 * @return array
	 */
	public function add_plugin_action_links( $links ) {
		$url = admin_url( 'edit.php?post_type=' . self::POST_TYPE . '&page=jnp-video-library-settings' );

		array_unshift(
			$links,
			'<a href="' . esc_url( $url ) . '">' . esc_html__( 'Ajustes', 'jnp-video-library' ) . '</a>'
		);

		return $links;
	}

	/**
	 * Renderiza la galería pública.
	 *
	 * @param array $atts Atributos del shortcode.
	 * @return string
	 */
	public function render_gallery_shortcode( $atts ) {
		$settings = $this->get_settings();

		$atts = shortcode_atts(
			array(
				'columns'     => $settings['columns'],
				'search'      => 'yes',
				'query_key'   => $settings['query_key'],
				'placeholder' => $settings['placeholder'],
				'limit'       => -1,
				'orderby'     => 'date',
				'order'       => 'DESC',
			),
			$atts,
			'jnp_video_gallery'
		);

		$columns = absint( $atts['columns'] );
		$columns = in_array( $columns, array( 2, 3 ), true ) ? $columns : 3;

		$show_search = in_array( strtolower( (string) $atts['search'] ), array( '1', 'true', 'yes', 'si', 'sí' ), true );
		$query_key   = sanitize_key( $atts['query_key'] );
		$query_key   = $query_key ? $query_key : 'video_busqueda';
		$placeholder = sanitize_text_field( $atts['placeholder'] );
		$limit       = intval( $atts['limit'] );
		$order       = 'ASC' === strtoupper( (string) $atts['order'] ) ? 'ASC' : 'DESC';
		$orderby     = sanitize_key( $atts['orderby'] );
		$allowed     = array( 'date', 'title', 'menu_order', 'rand' );
		$orderby     = in_array( $orderby, $allowed, true ) ? $orderby : 'date';

		if ( 0 === $limit || $limit < -1 ) {
			$limit = -1;
		}

		$initial_search = isset( $_GET[ $query_key ] )
			? sanitize_text_field( wp_unslash( $_GET[ $query_key ] ) )
			: '';

		$query = new WP_Query(
			array(
				'post_type'              => self::POST_TYPE,
				'post_status'            => 'publish',
				'posts_per_page'         => $limit,
				'orderby'                => $orderby,
				'order'                  => $order,
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);

		$has_posts = $query->have_posts();

		wp_enqueue_style(
			'jnp-video-library',
			plugins_url( 'assets/css/frontend.css', __FILE__ ),
			array(),
			self::VERSION
		);

		wp_enqueue_script(
			'jnp-video-library',
			plugins_url( 'assets/js/frontend.js', __FILE__ ),
			array(),
			self::VERSION,
			true
		);

		$gallery_id = wp_unique_id( 'jnp-video-gallery-' );
		$input_id   = $gallery_id . '-search';

		ob_start();
		?>
		<section
			id="<?php echo esc_attr( $gallery_id ); ?>"
			class="jnp-video-gallery jnp-video-gallery--columns-<?php echo esc_attr( $columns ); ?>"
			data-query-key="<?php echo esc_attr( $query_key ); ?>"
		>
			<?php if ( $show_search ) : ?>
				<form class="jnp-video-gallery__search" role="search" novalidate>
					<label class="screen-reader-text" for="<?php echo esc_attr( $input_id ); ?>">
						<?php esc_html_e( 'Buscar video por título', 'jnp-video-library' ); ?>
					</label>
					<span class="jnp-video-gallery__search-icon" aria-hidden="true"></span>
					<input
						type="search"
						id="<?php echo esc_attr( $input_id ); ?>"
						class="jnp-video-gallery__search-input"
						value="<?php echo esc_attr( $initial_search ); ?>"
						placeholder="<?php echo esc_attr( $placeholder ); ?>"
						autocomplete="off"
					/>
				</form>
			<?php endif; ?>

			<div class="jnp-video-gallery__grid" style="--jnp-video-columns: <?php echo esc_attr( $columns ); ?>;">
				<?php if ( $has_posts ) : ?>
					<?php while ( $query->have_posts() ) : ?>
						<?php
						$query->the_post();
						$post_id     = get_the_ID();
						$title       = get_the_title();
						$url         = get_post_meta( $post_id, self::META_URL, true );
						$source      = get_post_meta( $post_id, self::META_SOURCE, true );
						$description = has_excerpt( $post_id ) ? get_the_excerpt() : '';
						?>
						<article class="jnp-video-card" data-video-title="<?php echo esc_attr( $title ); ?>">
							<div class="jnp-video-card__media">
								<?php echo $this->get_video_markup( $url, $source, $post_id, $title ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
							<div class="jnp-video-card__content">
								<h3 class="jnp-video-card__title"><?php echo esc_html( $title ); ?></h3>
								<?php if ( $description ) : ?>
									<p class="jnp-video-card__description"><?php echo esc_html( $description ); ?></p>
								<?php endif; ?>
							</div>
						</article>
					<?php endwhile; ?>
				<?php endif; ?>
			</div>

			<p class="jnp-video-gallery__empty" role="status" hidden>
				<?php esc_html_e( 'No se encontraron videos con ese título.', 'jnp-video-library' ); ?>
			</p>

			<?php if ( ! $has_posts ) : ?>
				<p class="jnp-video-gallery__no-videos">
					<?php esc_html_e( 'Todavía no hay videos publicados.', 'jnp-video-library' ); ?>
				</p>
			<?php endif; ?>
		</section>
		<?php
		wp_reset_postdata();

		return (string) ob_get_clean();
	}

	/**
	 * Construye el reproductor apropiado para una URL.
	 *
	 * @param string $url     URL guardada.
	 * @param string $source  Tipo de reproducción.
	 * @param int    $post_id ID del video.
	 * @param string $title   Título accesible.
	 * @return string
	 */
	private function get_video_markup( $url, $source, $post_id, $title ) {
		$url = esc_url_raw( $url );

		if ( '' === $url ) {
			return '<div class="jnp-video-card__error">' . esc_html__( 'Este video no tiene una URL configurada.', 'jnp-video-library' ) . '</div>';
		}

		if ( ! in_array( $source, array( 'auto', 'direct', 'iframe' ), true ) ) {
			$source = 'auto';
		}

		if ( 'iframe' === $source ) {
			return $this->get_iframe_markup( $url, $title );
		}

		if ( 'direct' === $source || $this->is_direct_video_url( $url ) ) {
			return $this->get_direct_video_markup( $url, $post_id );
		}

		$oembed = $this->get_cached_oembed( $url );

		if ( $oembed ) {
			return $this->make_embed_lazy( $oembed, $title );
		}

		return $this->get_iframe_markup( $url, $title );
	}

	/**
	 * Detecta extensiones comunes de video.
	 *
	 * @param string $url URL a revisar.
	 * @return bool
	 */
	private function is_direct_video_url( $url ) {
		$path      = (string) wp_parse_url( $url, PHP_URL_PATH );
		$extension = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );

		return in_array( $extension, array( 'mp4', 'm4v', 'webm', 'ogv', 'ogg', 'mov' ), true );
	}

	/**
	 * Crea reproductor HTML5 usando el shortcode nativo de WordPress.
	 *
	 * @param string $url     URL directa.
	 * @param int    $post_id ID del video.
	 * @return string
	 */
	private function get_direct_video_markup( $url, $post_id ) {
		$attributes = array(
			'src'     => $url,
			'preload' => 'metadata',
		);
		$poster     = get_the_post_thumbnail_url( $post_id, 'large' );

		if ( $poster ) {
			$attributes['poster'] = $poster;
		}

		return wp_video_shortcode( $attributes );
	}

	/**
	 * Obtiene oEmbed con caché para reducir peticiones externas.
	 *
	 * @param string $url URL del proveedor.
	 * @return string
	 */
	private function get_cached_oembed( $url ) {
		$cache_key = 'jnp_video_' . md5( $url );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return '__jnp_no_embed__' === $cached ? '' : (string) $cached;
		}

		$html = wp_oembed_get(
			$url,
			array(
				'width'  => 1280,
				'height' => 720,
			)
		);

		if ( $html ) {
			set_transient( $cache_key, $html, 12 * HOUR_IN_SECONDS );
			return $html;
		}

		set_transient( $cache_key, '__jnp_no_embed__', HOUR_IN_SECONDS );
		return '';
	}

	/**
	 * Añade lazy loading y título accesible a iframes oEmbed.
	 *
	 * @param string $html  HTML del proveedor.
	 * @param string $title Título del video.
	 * @return string
	 */
	private function make_embed_lazy( $html, $title ) {
		if ( false !== stripos( $html, '<iframe' ) ) {
			if ( false === stripos( $html, ' loading=' ) ) {
				$html = preg_replace( '/<iframe\b/i', '<iframe loading="lazy"', $html, 1 );
			}

			if ( false === stripos( $html, ' title=' ) ) {
				$html = preg_replace( '/<iframe\b/i', '<iframe title="' . esc_attr( $title ) . '"', $html, 1 );
			}
		}

		return (string) $html;
	}

	/**
	 * Crea iframe de respaldo para URLs embebibles.
	 *
	 * @param string $url   URL a mostrar.
	 * @param string $title Título accesible.
	 * @return string
	 */
	private function get_iframe_markup( $url, $title ) {
		return sprintf(
			'<iframe src="%1$s" title="%2$s" loading="lazy" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>',
			esc_url( $url ),
			esc_attr( $title )
		);
	}

	/**
	 * Activa el plugin y actualiza reglas.
	 */
	public static function activate() {
		self::instance()->register_post_type();
		flush_rewrite_rules();
	}

	/**
	 * Desactiva el plugin y actualiza reglas.
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}

JNP_Video_Library::instance();

register_activation_hook( __FILE__, array( 'JNP_Video_Library', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'JNP_Video_Library', 'deactivate' ) );
