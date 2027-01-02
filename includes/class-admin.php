<?php
/**
 * Admin Dashboard, Views, Modals & Enterprise Management Studio (Security Hardened).
 *
 * Composes cohesive traits under includes/admin/ while preserving the public
 * CyberEvents_Admin API, hooks, menus, and abilities unchanged.
 *
 * @package CyberEvents
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

require_once __DIR__ . '/admin/trait-admin-exports.php';
require_once __DIR__ . '/admin/trait-admin-dashboard.php';
require_once __DIR__ . '/admin/trait-admin-registrations.php';
require_once __DIR__ . '/admin/trait-admin-tools.php';
require_once __DIR__ . '/admin/trait-admin-settings-docs.php';

class CyberEvents_Admin {
	use CyberEvents_Admin_Exports_Trait;
	use CyberEvents_Admin_Dashboard_Trait;
	use CyberEvents_Admin_Registrations_Trait;
	use CyberEvents_Admin_Tools_Trait;
	use CyberEvents_Admin_Settings_Docs_Trait;

	/**
	 * Get count of pending DOI registrations.
	 *
	 * @return int
	 */
	public static function get_pending_registrations_count() {
		global $wpdb;
		$table = $wpdb->prefix . 'cybevents_registrations';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$count = $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = %s", 'pending_doi' ) );
		return (int) $count;
	}

	/**
	 * Fix active parent menu highlight for custom post types, taxonomy, and plugin pages.
	 *
	 * @param string $parent_file Current parent file.
	 * @return string
	 */
	public static function fix_admin_parent_file( $parent_file ) {
		global $current_screen, $plugin_page;
		if ( ! empty( $plugin_page ) && 0 === strpos( (string) $plugin_page, 'cybevents' ) ) {
			return 'cybevents-dashboard';
		}
		if ( $current_screen && ( in_array( $current_screen->post_type, array( 'cybevent', 'cybsession' ), true ) || 'cybvenue' === $current_screen->taxonomy ) ) {
			return 'cybevents-dashboard';
		}
		return $parent_file;
	}

	/**
	 * Fix active submenu highlight for custom post types and taxonomy.
	 *
	 * @param string $submenu_file Current submenu file.
	 * @return string
	 */
	public static function fix_admin_submenu_file( $submenu_file ) {
		global $current_screen, $pagenow;
		if ( $current_screen && 'cybvenue' === $current_screen->taxonomy ) {
			return 'edit-tags.php?taxonomy=cybvenue&post_type=cybevent';
		}
		if ( $current_screen && 'cybevent' === $current_screen->post_type ) {
			if ( 'post-new.php' === $pagenow || 'add' === $current_screen->action ) {
				return 'post-new.php?post_type=cybevent';
			}
			return 'edit.php?post_type=cybevent';
		}
		if ( $current_screen && 'cybsession' === $current_screen->post_type ) {
			if ( 'post-new.php' === $pagenow || 'add' === $current_screen->action ) {
				return 'post-new.php?post_type=cybsession';
			}
			return 'edit.php?post_type=cybsession';
		}
		return $submenu_file;
	}

	/**
	 * Family menu icon: a monochrome hub-and-spoke mark, filled shapes only so the WordPress
	 * svg-painter can recolour it with the admin colour scheme. Placeholder until the family
	 * icon is decided (hackaton plan D12).
	 */
	public static function family_menu_icon(): string {
		$svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><circle cx="10" cy="10" r="2.6" fill="black"/><circle cx="10" cy="3" r="1.8" fill="black"/><circle cx="16.1" cy="13.5" r="1.8" fill="black"/><circle cx="3.9" cy="13.5" r="1.8" fill="black"/><rect x="9.3" y="4.5" width="1.4" height="3.4" fill="black"/><rect x="9.3" y="12.1" width="1.4" height="3.4" fill="black" transform="rotate(-60 10 10)"/><rect x="9.3" y="12.1" width="1.4" height="3.4" fill="black" transform="rotate(60 10 10)"/></svg>';
		return 'data:image/svg+xml;base64,' . base64_encode( $svg );
	}

	/**
	 * Register Admin Menus with strict logical workflow organization.
	 */
	public static function register_admin_menus() {
		// Top Level: Cyber Events
		add_menu_page(
			__( 'Cyber Events', 'wm-cyber-events-core' ),
			__( 'Cyber Events', 'wm-cyber-events-core' ),
			'manage_options',
			'cybevents-dashboard',
			array( __CLASS__, 'render_dashboard_page' ),
			self::family_menu_icon(),
			26
		);

		// 1. Dashboard & Live-Monitoring
		add_submenu_page(
			'cybevents-dashboard',
			__( 'Dashboard & KPIs', 'wm-cyber-events-core' ),
			__( 'Dashboard', 'wm-cyber-events-core' ),
			'manage_options',
			'cybevents-dashboard',
			array( __CLASS__, 'render_dashboard_page' )
		);

		// 2. Events: Alle Veranstaltungen
		add_submenu_page(
			'cybevents-dashboard',
			__( 'Alle Veranstaltungen', 'wm-cyber-events-core' ),
			__( 'Veranstaltungen', 'wm-cyber-events-core' ),
			'manage_options',
			'edit.php?post_type=cybevent'
		);

		// 3. Events: Neue Veranstaltung
		add_submenu_page(
			'cybevents-dashboard',
			__( 'Neue Veranstaltung erstellen', 'wm-cyber-events-core' ),
			__( 'Neue Veranstaltung', 'wm-cyber-events-core' ),
			'manage_options',
			'post-new.php?post_type=cybevent'
		);

		// 4. Locations: Veranstaltungsorte & Tagungsstätten
		add_submenu_page(
			'cybevents-dashboard',
			__( 'Veranstaltungsorte & Tagungsstätten', 'wm-cyber-events-core' ),
			__( 'Veranstaltungsorte', 'wm-cyber-events-core' ),
			'manage_options',
			'edit-tags.php?taxonomy=cybvenue&post_type=cybevent'
		);

		// 5. Agenda: Sessions & Tracks
		add_submenu_page(
			'cybevents-dashboard',
			__( 'Sessions & Agenda', 'wm-cyber-events-core' ),
			__( 'Sessions & Agenda', 'wm-cyber-events-core' ),
			'manage_options',
			'edit.php?post_type=cybsession'
		);

		// 6. Agenda: Neue Session
		add_submenu_page(
			'cybevents-dashboard',
			__( 'Neue Session erstellen', 'wm-cyber-events-core' ),
			__( 'Neue Session', 'wm-cyber-events-core' ),
			'manage_options',
			'post-new.php?post_type=cybsession'
		);

		// 6. Operations: Teilnehmer & Buchungen
		$pending_count = self::get_pending_registrations_count();
		$reg_label     = __( 'Teilnehmer & Buchungen', 'wm-cyber-events-core' );
		if ( $pending_count > 0 ) {
			$reg_label .= sprintf( ' <span class="awaiting-mod update-plugins count-%1$d"><span class="pending-count">%1$d</span></span>', $pending_count );
		}

		add_submenu_page(
			'cybevents-dashboard',
			__( 'Teilnehmer & Buchungen', 'wm-cyber-events-core' ),
			$reg_label,
			'manage_options',
			'cybevents-registrations',
			array( __CLASS__, 'render_registrations_page' )
		);

		// 7. Operations: CSV-Import & Onboarding
		add_submenu_page(
			'cybevents-dashboard',
			__( 'CSV-Import & Onboarding', 'wm-cyber-events-core' ),
			__( 'CSV-Import', 'wm-cyber-events-core' ),
			'manage_options',
			'cybevents-csv-import',
			array( __CLASS__, 'render_csv_import_page' )
		);

		// 8. Finance: DATEV export
		add_submenu_page(
			'cybevents-dashboard',
			__( 'Finanzen & DATEV-Export', 'wm-cyber-events-core' ),
			__( 'Finanzen & DATEV', 'wm-cyber-events-core' ),
			'manage_options',
			'cybevents-datev-export',
			array( __CLASS__, 'render_datev_page' )
		);

		// 9. Audit log
		add_submenu_page(
			'cybevents-dashboard',
			__( 'Audit-Log', 'wm-cyber-events-core' ),
			__( 'Audit-Log', 'wm-cyber-events-core' ),
			'manage_options',
			'cybevents-audit-log',
			array( __CLASS__, 'render_audit_page' )
		);

		// 10. System: Einstellungen & Theme Studio
		add_submenu_page(
			'cybevents-dashboard',
			__( 'Einstellungen & Theme Studio', 'wm-cyber-events-core' ),
			__( 'Einstellungen', 'wm-cyber-events-core' ),
			'manage_options',
			'cybevents-settings',
			array( __CLASS__, 'render_settings_page' )
		);

		// 11. Documentation & Handbook
		add_submenu_page(
			'cybevents-dashboard',
			__( 'Handbuch & Dokumentation', 'wm-cyber-events-core' ),
			__( 'Handbuch', 'wm-cyber-events-core' ),
			'manage_options',
			'cybevents-docs',
			array( __CLASS__, 'render_docs_page' )
		);
	}

	/**
	 * Register modern WordPress Abilities Categories.
	 */
	public static function register_ability_categories() {
		if ( function_exists( 'wp_register_ability_category' ) ) {
			wp_register_ability_category(
				'cybevents-events',
				array(
					'label'       => __( 'Events & Konferenzen', 'wm-cyber-events-core' ),
					'description' => __( 'Fähigkeiten für Event- und Konferenzmanagement.', 'wm-cyber-events-core' ),
				)
			);
		}
	}

	/**
	 * Register modern WordPress Abilities.
	 */
	public static function register_abilities() {
		if ( function_exists( 'wp_register_ability' ) ) {
			wp_register_ability(
				'cybevents/manage-registrations',
				array(
					'label'               => __( 'Teilnehmer verwalten', 'wm-cyber-events-core' ),
					'description'         => __( 'Erlaubt das Einsehen und Exportieren von Veranstaltungsanmeldungen ohne WordPress-Vollzugriff.', 'wm-cyber-events-core' ),
					'category'            => 'cybevents-events',
					'execute_callback'    => function( $input = array() ) {
						return array( 'status' => 'success' );
					},
					'permission_callback' => function( $user_id ) {
						return user_can( $user_id, 'edit_posts' );
					},
				)
			);
		}
	}

	/**
	 * Render Unified Navigation Tabs
	 */
	public static function render_nav_tabs( string $current_page ): void {
		// The icon of each tab is a dashicon rendered next to the label (no emoji in the strings).
		$tabs = [
			'cybevents-dashboard'     => [ 'label' => __( 'Dashboard & KPIs', 'wm-cyber-events-core' ), 'icon' => 'dashicons-dashboard' ],
			'cybevents-registrations' => [ 'label' => __( 'Teilnehmer & Buchungen', 'wm-cyber-events-core' ), 'icon' => 'dashicons-tickets-alt' ],
			'cybevents-csv-import'    => [ 'label' => __( 'CSV-Import & Onboarding', 'wm-cyber-events-core' ), 'icon' => 'dashicons-upload' ],
			'cybevents-datev-export'  => [ 'label' => __( 'Finanzen & DATEV', 'wm-cyber-events-core' ), 'icon' => 'dashicons-media-spreadsheet' ],
			'cybevents-audit-log'     => [ 'label' => __( 'Audit-Log', 'wm-cyber-events-core' ), 'icon' => 'dashicons-shield-alt' ],
			'cybevents-settings'      => [ 'label' => __( 'Einstellungen & Theme', 'wm-cyber-events-core' ), 'icon' => 'dashicons-admin-generic' ],
			'cybevents-docs'          => [ 'label' => __( 'Handbuch & Doku', 'wm-cyber-events-core' ), 'icon' => 'dashicons-book' ],
		];
		?>
		<nav class="wm-nav-tabs" aria-label="<?php esc_attr_e( 'Plugin-Navigation', 'wm-cyber-events-core' ); ?>">
			<?php foreach ( $tabs as $page => $data ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $page ) ); ?>"
				   class="wm-tab-link <?php echo $current_page === $page ? 'active' : ''; ?>"<?php echo $current_page === $page ? ' aria-current="page"' : ''; ?>>
					<span class="dashicons <?php echo esc_attr( $data['icon'] ); ?>" aria-hidden="true"></span>
					<?php echo esc_html( $data['label'] ); ?>
				</a>
			<?php endforeach; ?>
		</nav>
		<?php
	}
}
