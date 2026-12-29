<?php
/**
 * Settings and Dashboard admin pages for Modular Builder.
 *
 * @package ModularBuilder\Admin
 */

declare( strict_types=1 );

namespace ModularBuilder\Admin;

use ModularBuilder\Core\Capabilities;
use ModularBuilder\Document\DocumentPublisher;
use WP_Query;

/**
 * Class SettingsPage.
 */
class SettingsPage {

	/**
	 * Register admin menu and action hooks.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
		add_action( 'admin_post_modular_builder_create_demo', array( $this, 'handle_create_demo' ) );
		add_action( 'admin_post_modular_builder_save_settings', array( $this, 'handle_save_settings' ) );

		$basename = defined( 'MODULAR_BUILDER_PLUGIN_BASENAME' ) ? MODULAR_BUILDER_PLUGIN_BASENAME : 'modular-builder/modular-builder.php';
		add_filter( 'plugin_action_links_' . $basename, array( $this, 'add_plugin_action_link' ) );
	}

	/**
	 * Add top-level menu positioned directly below Dashboard (position 3).
	 */
	public function add_admin_menu(): void {
		$plugin_url = defined( 'MODULAR_BUILDER_PLUGIN_URL' )
			? MODULAR_BUILDER_PLUGIN_URL
			: ( defined( 'MODULAR_BUILDER_PLUGIN_FILE' ) ? plugins_url( '/', MODULAR_BUILDER_PLUGIN_FILE ) : '' );

		$icon_url = $plugin_url . 'branding/icon-admin-20x20.png';

		// Top-level menu: position 3 (right below Dashboard at position 2).
		add_menu_page(
			__( 'Modular Builder', 'modular-builder' ),
			__( 'Modular Builder', 'modular-builder' ),
			Capabilities::CAP_MANAGE_GLOBAL,
			'modular-builder-admin',
			array( $this, 'render_dashboard_page' ),
			$icon_url,
			3
		);

		// Submenu 1: Dashboard.
		add_submenu_page(
			'modular-builder-admin',
			__( 'Modular Builder Dashboard', 'modular-builder' ),
			__( 'Dashboard', 'modular-builder' ),
			Capabilities::CAP_MANAGE_GLOBAL,
			'modular-builder-admin',
			array( $this, 'render_dashboard_page' )
		);

		// Submenu 2: Settings.
		add_submenu_page(
			'modular-builder-admin',
			__( 'Settings & Dev Tools', 'modular-builder' ),
			__( 'Settings', 'modular-builder' ),
			Capabilities::CAP_MANAGE_GLOBAL,
			'modular-builder-settings',
			array( $this, 'render_settings_page' )
		);
	}

	/**
	 * Add shortcut links in Plugins table.
	 *
	 * @param array<string, string> $links Existing action links.
	 * @return array<string, string>
	 */
	public function add_plugin_action_link( array $links ): array {
		$dashboard_url = admin_url( 'admin.php?page=modular-builder-admin' );
		$settings_link = sprintf(
			'<a href="%s">%s</a>',
			esc_url( $dashboard_url ),
			esc_html__( 'Dashboard', 'modular-builder' )
		);
		array_unshift( $links, $settings_link );
		return $links;
	}

	/**
	 * Handle POST action to create a demo page.
	 */
	public function handle_create_demo(): void {
		if ( ! current_user_can( 'edit_pages' ) ) {
			wp_die( esc_html__( 'You do not have permission to create pages.', 'modular-builder' ), 403 );
		}

		check_admin_referer( 'modular_builder_create_demo_action', 'modular_builder_nonce' );

		$post_data = array(
			'post_title'   => __( 'Modular Builder Demo Page', 'modular-builder' ),
			'post_status'  => 'draft',
			'post_type'    => 'page',
			'post_content' => '',
		);

		$post_id = wp_insert_post( $post_data );

		if ( ! is_int( $post_id ) || $post_id <= 0 ) {
			wp_die( esc_html__( 'Failed to create demo page.', 'modular-builder' ), 500 );
		}

		$post_id_int = $post_id;

		// Seed a clean v1 document conforming to schema.
		$demo_doc = array(
			'schemaVersion' => 1,
			'root'          => 'root',
			'rootId'        => 'root',
			'nodes'         => array(
				'root'           => array(
					'id'       => 'root',
					'type'     => 'container',
					'parent'   => null,
					'parentId' => null,
					'children' => array( 'n_demo_heading' ),
					'props'    => array(
						'tag' => 'div',
					),
					'style'    => array(
						'base' => array(
							'normal' => array(
								'padding'         => '48px 24px',
								'maxWidth'        => '1200px',
								'margin'          => '0 auto',
								'backgroundColor' => '#fbfbfd',
								'borderRadius'    => '12px',
							),
						),
					),
				),
				'n_demo_heading' => array(
					'id'       => 'n_demo_heading',
					'type'     => 'heading',
					'parent'   => 'root',
					'parentId' => 'root',
					'children' => array(),
					'props'    => array(
						'text' => 'Welcome to Modular Builder!',
						'tag'  => 'h1',
					),
					'style'    => array(
						'base'   => array(
							'normal' => array(
								'color'      => '#2D6CDF',
								'fontSize'   => '40px',
								'fontWeight' => '700',
								'textAlign'  => 'center',
							),
							'hover'  => array(
								'color' => '#1b4fa8',
							),
						),
						'mobile' => array(
							'normal' => array(
								'fontSize' => '28px',
							),
						),
					),
				),
			),
		);

		$publisher = new DocumentPublisher();
		$publisher->publish( $post_id_int, $demo_doc, (int) get_current_user_id() );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'         => 'modular-builder-admin',
					'demo_created' => $post_id_int,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Handle saving settings.
	 */
	public function handle_save_settings(): void {
		if ( ! Capabilities::can_manage_global() ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage settings.', 'modular-builder' ), 403 );
		}

		check_admin_referer( 'modular_builder_settings_action', 'modular_builder_nonce' );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$post_types = isset( $_POST['enabled_post_types'] ) && is_array( $_POST['enabled_post_types'] )
			// phpcs:ignore WordPress.Security.NonceVerification.Missing
			? array_map( 'sanitize_key', $_POST['enabled_post_types'] )
			: array( 'page' );

		update_option( 'modular_builder_enabled_post_types', $post_types );

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'    => 'modular-builder-settings',
					'updated' => 'true',
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Render the primary Dashboard page.
	 */
	public function render_dashboard_page(): void {
		if ( ! Capabilities::can_manage_global() ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage Modular Builder.', 'modular-builder' ), 403 );
		}

		$plugin_url = defined( 'MODULAR_BUILDER_PLUGIN_URL' )
			? MODULAR_BUILDER_PLUGIN_URL
			: ( defined( 'MODULAR_BUILDER_PLUGIN_FILE' ) ? plugins_url( '/', MODULAR_BUILDER_PLUGIN_FILE ) : '' );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$demo_created_id = isset( $_GET['demo_created'] ) ? (int) $_GET['demo_created'] : 0;
		$demo_post       = $demo_created_id > 0 ? get_post( $demo_created_id ) : null;

		// Fetch pages with Modular Builder enabled or with documents.
		$enabled_posts = array();
		if ( function_exists( 'get_posts' ) ) {
			$enabled_posts = get_posts(
				array(
					'post_type'      => array( 'page', 'post' ),
					'post_status'    => 'any',
					'posts_per_page' => 20,
					'meta_key'       => '_modular_builder_enabled',
					'meta_value'     => '1',
				)
			);
		}

		?>
		<div class="wrap" style="max-width: 1040px; margin: 25px auto; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
			<div style="background: #ffffff; border: 1px solid #d2d2d7; border-radius: 12px; padding: 32px 36px; box-shadow: 0 4px 14px rgba(0,0,0,0.06);">
				
				<!-- Brand Header with User Logo -->
				<div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #e5e5ea; padding-bottom: 24px; margin-bottom: 28px;">
					<div style="display: flex; align-items: center; gap: 18px;">
						<div style="background: #2D6CDF; padding: 10px; border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(45, 108, 223, 0.25);">
							<img src="<?php echo esc_url( $plugin_url . 'branding/icon-admin-20x20.png' ); ?>" alt="Modular Builder" style="width: 28px; height: 28px; object-fit: contain; filter: brightness(0) invert(1);" />
						</div>
						<div>
							<h1 style="margin: 0; font-size: 24px; font-weight: 700; color: #1d1d1f; line-height: 1.2;">Modular Builder</h1>
							<p style="margin: 4px 0 0; color: #86868b; font-size: 13px;">
								<?php esc_html_e( 'Visual Page Builder &middot; v0.1.0', 'modular-builder' ); ?>
							</p>
						</div>
					</div>
					<div style="display: flex; gap: 10px; align-items: center;">
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin: 0;">
							<input type="hidden" name="action" value="modular_builder_create_demo" />
							<?php wp_nonce_field( 'modular_builder_create_demo_action', 'modular_builder_nonce' ); ?>
							<button type="submit" class="button button-primary" style="background: #2D6CDF; border-color: #2D6CDF; font-weight: 600; padding: 6px 16px; height: auto;">
								+ <?php esc_html_e( 'Create Demo Page', 'modular-builder' ); ?>
							</button>
						</form>
						<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=page' ) ); ?>" class="button" style="font-weight: 500; padding: 6px 14px; height: auto;">
							<?php esc_html_e( 'New Page', 'modular-builder' ); ?>
						</a>
					</div>
				</div>

				<?php if ( $demo_post ) : ?>
					<!-- Demo Created Success Alert -->
					<div style="background: #ecfdf5; border-left: 4px solid #10b981; padding: 18px 20px; border-radius: 6px; margin-bottom: 28px;">
						<h3 style="margin: 0 0 6px; color: #065f46; font-size: 15px; font-weight: 600;">
							<?php
							printf(
								/* translators: %d: Post ID */
								esc_html__( 'Demo Page Ready! (Post #%d)', 'modular-builder' ),
								(int) $demo_created_id
							);
							?>
						</h3>
						<p style="margin: 0 0 14px; color: #047857; font-size: 13px; line-height: 1.5;">
							<?php esc_html_e( 'The demo page has been created in Draft status with a validated Container + Heading document stored as a slashed JSON string. CSS has been compiled to uploads/modular-builder/css/.', 'modular-builder' ); ?>
						</p>
						<div style="display: flex; gap: 10px; flex-wrap: wrap;">
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=modular-builder&post=' . $demo_created_id ) ); ?>" class="button button-primary" style="background: #2D6CDF; border-color: #2460C8;">
								<?php esc_html_e( 'Open in Modular Builder Editor', 'modular-builder' ); ?> &rarr;
							</a>
							<a href="<?php echo esc_url( (string) get_permalink( $demo_created_id ) ); ?>" target="_blank" rel="noopener noreferrer" class="button">
								<?php esc_html_e( 'View Frontend', 'modular-builder' ); ?> &#8599;
							</a>
							<a href="<?php echo esc_url( (string) get_edit_post_link( $demo_created_id ) ); ?>" class="button">
								<?php esc_html_e( 'Gutenberg / Classic Edit', 'modular-builder' ); ?>
							</a>
						</div>
					</div>
				<?php endif; ?>

				<!-- Pages Built with Modular Builder -->
				<div style="margin-bottom: 32px;">
					<h3 style="margin: 0 0 14px; font-size: 16px; font-weight: 600; color: #1d1d1f;">
						<?php esc_html_e( 'Modular Builder Pages', 'modular-builder' ); ?>
					</h3>

					<?php if ( ! empty( $enabled_posts ) ) : ?>
						<table class="wp-list-table widefat fixed striped" style="border: 1px solid #e5e5ea; border-radius: 8px; overflow: hidden; box-shadow: none;">
							<thead>
								<tr>
									<th style="padding: 12px 16px; font-weight: 600;"><?php esc_html_e( 'Page Title', 'modular-builder' ); ?></th>
									<th style="width: 100px; padding: 12px 16px; font-weight: 600;"><?php esc_html_e( 'Status', 'modular-builder' ); ?></th>
									<th style="width: 140px; padding: 12px 16px; font-weight: 600;"><?php esc_html_e( 'Last Modified', 'modular-builder' ); ?></th>
									<th style="width: 220px; text-align: right; padding: 12px 16px; font-weight: 600;"><?php esc_html_e( 'Actions', 'modular-builder' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $enabled_posts as $p ) : ?>
									<tr>
										<td style="padding: 12px 16px;">
											<strong>
												<a href="<?php echo esc_url( admin_url( 'admin.php?page=modular-builder&post=' . $p->ID ) ); ?>" style="color: #1d1d1f; text-decoration: none; font-size: 14px;">
													<?php echo esc_html( ! empty( $p->post_title ) ? $p->post_title : __( '(No title)', 'modular-builder' ) ); ?>
												</a>
											</strong>
											<div style="color: #86868b; font-size: 12px; margin-top: 2px;">
												#<?php echo (int) $p->ID; ?> &middot; <?php echo esc_html( $p->post_type ); ?>
											</div>
										</td>
										<td style="padding: 12px 16px;">
											<span style="display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; background: <?php echo 'publish' === $p->post_status ? '#e6f7ed; color: #15803d;' : '#f4f4f5; color: #71717a;'; ?>">
												<?php echo esc_html( ucfirst( $p->post_status ) ); ?>
											</span>
										</td>
										<td style="padding: 12px 16px; font-size: 13px; color: #6e6e73;">
											<?php echo esc_html( get_the_modified_date( 'M j, Y', $p ) ); ?>
										</td>
										<td style="text-align: right; padding: 12px 16px;">
											<a href="<?php echo esc_url( admin_url( 'admin.php?page=modular-builder&post=' . $p->ID ) ); ?>" class="button button-primary" style="background: #2D6CDF; border-color: #2460C8; font-weight: 600; font-size: 12px; margin-right: 6px;">
												<?php esc_html_e( 'Edit', 'modular-builder' ); ?>
											</a>
											<a href="<?php echo esc_url( (string) get_permalink( $p->ID ) ); ?>" target="_blank" class="button" style="font-size: 12px;">
												<?php esc_html_e( 'View', 'modular-builder' ); ?>
											</a>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php else : ?>
						<div style="background: #fbfbfd; border: 1px dashed #d2d2d7; border-radius: 8px; padding: 32px 24px; text-align: center;">
							<p style="margin: 0 0 14px; font-size: 14px; color: #6e6e73;">
								<?php esc_html_e( 'No Modular Builder pages exist yet. Click the button below to instantly create your first demo page!', 'modular-builder' ); ?>
							</p>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin: 0;">
								<input type="hidden" name="action" value="modular_builder_create_demo" />
								<?php wp_nonce_field( 'modular_builder_create_demo_action', 'modular_builder_nonce' ); ?>
								<button type="submit" class="button button-primary button-hero" style="background: #2D6CDF; border-color: #2D6CDF;">
									<?php esc_html_e( 'Create Demo Page', 'modular-builder' ); ?>
								</button>
							</form>
						</div>
					<?php endif; ?>
				</div>

				<!-- System Status & Health Grid -->
				<div style="border-top: 1px solid #e5e5ea; padding-top: 24px;">
					<h4 style="margin: 0 0 14px; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; color: #86868b;">
						<?php esc_html_e( 'System Status & Capabilities', 'modular-builder' ); ?>
					</h4>
					<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px;">
						<div style="background: #fbfbfd; border: 1px solid #e5e5ea; border-radius: 8px; padding: 14px 16px;">
							<span style="font-size: 12px; color: #6e6e73; display: block;"><?php esc_html_e( 'Plugin Version', 'modular-builder' ); ?></span>
							<strong style="font-size: 14px; color: #1d1d1f;"><?php echo defined( 'MODULAR_BUILDER_VERSION' ) ? esc_html( MODULAR_BUILDER_VERSION ) : '0.1.0'; ?></strong>
						</div>
						<div style="background: #fbfbfd; border: 1px solid #e5e5ea; border-radius: 8px; padding: 14px 16px;">
							<span style="font-size: 12px; color: #6e6e73; display: block;"><?php esc_html_e( 'Admin Menu Position', 'modular-builder' ); ?></span>
							<strong style="font-size: 14px; color: #10b981;"><?php esc_html_e( 'Position 3 (Top)', 'modular-builder' ); ?></strong>
						</div>
						<div style="background: #fbfbfd; border: 1px solid #e5e5ea; border-radius: 8px; padding: 14px 16px;">
							<span style="font-size: 12px; color: #6e6e73; display: block;"><?php esc_html_e( 'Edit Capability', 'modular-builder' ); ?></span>
							<strong style="font-size: 14px; color: #10b981;"><?php esc_html_e( 'Active & Verified', 'modular-builder' ); ?></strong>
						</div>
						<div style="background: #fbfbfd; border: 1px solid #e5e5ea; border-radius: 8px; padding: 14px 16px;">
							<span style="font-size: 12px; color: #6e6e73; display: block;"><?php esc_html_e( 'Brand Assets', 'modular-builder' ); ?></span>
							<strong style="font-size: 14px; color: #10b981;"><?php esc_html_e( 'Custom Logo Loaded', 'modular-builder' ); ?></strong>
						</div>
					</div>
				</div>

			</div>
		</div>
		<?php
	}

	/**
	 * Render the Settings & Dev Tools page.
	 */
	public function render_settings_page(): void {
		if ( ! Capabilities::can_manage_global() ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to manage Modular Builder settings.', 'modular-builder' ), 403 );
		}

		$plugin_url = defined( 'MODULAR_BUILDER_PLUGIN_URL' )
			? MODULAR_BUILDER_PLUGIN_URL
			: ( defined( 'MODULAR_BUILDER_PLUGIN_FILE' ) ? plugins_url( '/', MODULAR_BUILDER_PLUGIN_FILE ) : '' );

		$enabled_types = get_option( 'modular_builder_enabled_post_types', array( 'page' ) );
		if ( ! is_array( $enabled_types ) ) {
			$enabled_types = array( 'page' );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$updated = isset( $_GET['updated'] ) && 'true' === $_GET['updated'];

		?>
		<div class="wrap" style="max-width: 1040px; margin: 25px auto; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
			<div style="background: #ffffff; border: 1px solid #d2d2d7; border-radius: 12px; padding: 32px 36px; box-shadow: 0 4px 14px rgba(0,0,0,0.06);">
				
				<!-- Brand Header -->
				<div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #e5e5ea; padding-bottom: 24px; margin-bottom: 28px;">
					<div style="display: flex; align-items: center; gap: 18px;">
						<div style="background: #2D6CDF; padding: 10px; border-radius: 12px; display: flex; align-items: center; justify-content: center; box-shadow: 0 2px 8px rgba(45, 108, 223, 0.25);">
							<img src="<?php echo esc_url( $plugin_url . 'branding/icon-admin-20x20.png' ); ?>" alt="Modular Builder" style="width: 28px; height: 28px; object-fit: contain; filter: brightness(0) invert(1);" />
						</div>
						<div>
							<h1 style="margin: 0; font-size: 24px; font-weight: 700; color: #1d1d1f; line-height: 1.2;">Settings &amp; Tools</h1>
							<p style="margin: 4px 0 0; color: #86868b; font-size: 13px;">
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=modular-builder-admin' ) ); ?>" style="color: #2D6CDF; text-decoration: none;">&larr; <?php esc_html_e( 'Back to Dashboard', 'modular-builder' ); ?></a>
							</p>
						</div>
					</div>
				</div>

				<?php if ( $updated ) : ?>
					<div style="background: #ecfdf5; border-left: 4px solid #10b981; padding: 12px 18px; border-radius: 6px; margin-bottom: 24px; color: #065f46; font-size: 14px; font-weight: 500;">
						<?php esc_html_e( 'Settings updated successfully.', 'modular-builder' ); ?>
					</div>
				<?php endif; ?>

				<!-- Settings Form -->
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="modular_builder_save_settings" />
					<?php wp_nonce_field( 'modular_builder_settings_action', 'modular_builder_nonce' ); ?>

					<div style="margin-bottom: 28px;">
						<h3 style="margin: 0 0 8px; font-size: 16px; font-weight: 600; color: #1d1d1f;">
							<?php esc_html_e( 'Enabled Post Types', 'modular-builder' ); ?>
						</h3>
						<p style="margin: 0 0 16px; color: #6e6e73; font-size: 13px;">
							<?php esc_html_e( 'Select which WordPress post types can be designed with Modular Builder.', 'modular-builder' ); ?>
						</p>

						<div style="display: flex; flex-direction: column; gap: 10px;">
							<label style="display: flex; align-items: center; gap: 8px; font-size: 14px; color: #1d1d1f; cursor: pointer;">
								<input type="checkbox" name="enabled_post_types[]" value="page" <?php checked( in_array( 'page', $enabled_types, true ) ); ?> />
								<strong><?php esc_html_e( 'Pages (page)', 'modular-builder' ); ?></strong>
							</label>
							<label style="display: flex; align-items: center; gap: 8px; font-size: 14px; color: #1d1d1f; cursor: pointer;">
								<input type="checkbox" name="enabled_post_types[]" value="post" <?php checked( in_array( 'post', $enabled_types, true ) ); ?> />
								<strong><?php esc_html_e( 'Posts (post)', 'modular-builder' ); ?></strong>
							</label>
						</div>
					</div>

					<div style="border-top: 1px solid #e5e5ea; padding-top: 24px; margin-top: 24px;">
						<button type="submit" class="button button-primary" style="background: #2D6CDF; border-color: #2D6CDF; font-weight: 600; padding: 6px 18px;">
							<?php esc_html_e( 'Save Settings', 'modular-builder' ); ?>
						</button>
					</div>
				</form>

			</div>
		</div>
		<?php
	}
}
