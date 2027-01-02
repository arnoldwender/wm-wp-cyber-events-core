<?php
/**
 * Admin dashboard widget and executive mission control screen.
 *
 * Extracted verbatim from includes/class-admin.php (P2-07 partition, 2027-01-02).
 *
 * @package CyberEvents
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait CyberEvents_Admin_Dashboard_Trait {

	/**
	 * Register Admin Dashboard Widget
	 */
	public static function register_dashboard_widget(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			'wm_cyber_events_widget',
			__( 'WM Cyber Events — Mission Control & Auslastung', 'wm-cyber-events-core' ),
			array( __CLASS__, 'render_dashboard_widget' )
		);
	}

	/**
	 * Render Admin Dashboard Widget
	 */
	public static function render_dashboard_widget(): void {
		global $wpdb;
		$table_events = $wpdb->prefix . 'cybevents_events';
		$table_reg    = $wpdb->prefix . 'cybevents_registrations';
		
		$events_count = 0;
		$reg_count    = 0;
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_events ) ) === $table_events ) {
			$events_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_events} WHERE id > %d", 0 ) );
		}
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table_reg ) ) === $table_reg ) {
			$reg_count = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$table_reg} WHERE status = %s", 'confirmed' ) );
		}
		$pending_count = self::get_pending_registrations_count();
		?>
		<div class="wm-dash-widget-box cybevents-dash-widget" data-wm-theme="<?php echo esc_attr( function_exists( 'wm_get_suite_theme' ) ? wm_get_suite_theme() : 'cyber-events' ); ?>">
			<div class="wm-dash-banner is-valid">
				<span class="dashicons dashicons-tickets-alt" aria-hidden="true"></span>
				<div>
					<div class="wm-dash-banner-title">
						<?php esc_html_e( 'CyberEvents Enterprise Engine aktiv', 'wm-cyber-events-core' ); ?>
					</div>
					<div class="wm-dash-banner-sub"><?php esc_html_e( 'Kapazitätsmanagement, DATEV-Export und Check-in', 'wm-cyber-events-core' ); ?></div>
				</div>
			</div>

			<div class="wm-dash-kpi-grid">
				<div class="wm-dash-kpi-card">
					<div class="wm-dash-kpi-val"><?php echo esc_html( (string) $events_count ); ?></div>
					<div class="wm-dash-kpi-lbl"><?php esc_html_e( 'Events', 'wm-cyber-events-core' ); ?></div>
				</div>
				<div class="wm-dash-kpi-card">
					<div class="wm-dash-kpi-val is-on"><?php echo esc_html( (string) $reg_count ); ?></div>
					<div class="wm-dash-kpi-lbl"><?php esc_html_e( 'Bestätigte Gäste', 'wm-cyber-events-core' ); ?></div>
				</div>
				<div class="wm-dash-kpi-card">
					<div class="wm-dash-kpi-val <?php echo $pending_count > 0 ? 'is-warn' : ''; ?>"><?php echo esc_html( (string) $pending_count ); ?></div>
					<div class="wm-dash-kpi-lbl"><?php esc_html_e( 'Ausstehende DOI', 'wm-cyber-events-core' ); ?></div>
				</div>
			</div>

			<div class="wm-dash-actions">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=cybevents-dashboard' ) ); ?>" class="wm-dash-btn">
					<?php esc_html_e( 'Mission Control öffnen', 'wm-cyber-events-core' ); ?> <span class="dashicons dashicons-arrow-right-alt" aria-hidden="true"></span>
				</a>
			</div>
		</div>
		<?php
	}

	/**
	 * Executive Dashboard & Analytics Page.
	 */
	public static function render_dashboard_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unzureichende Berechtigungen.', 'wm-cyber-events-core' ) );
		}

		if ( isset( $_GET['updated'] ) ) {
			echo '<div class="notice notice-success is-dismissible" style="margin-top: 15px;"><p><strong>' . esc_html__( 'Veranstaltung erfolgreich gespeichert!', 'wm-cyber-events-core' ) . '</strong> ' . esc_html__( 'Die Daten wurden synchron in der Datenbank und im WordPress-System aktualisiert.', 'wm-cyber-events-core' ) . '</p></div>';
		}
		if ( isset( $_GET['deleted'] ) ) {
			echo '<div class="notice notice-success is-dismissible" style="margin-top: 15px;"><p><strong>' . esc_html__( 'Veranstaltung gelöscht!', 'wm-cyber-events-core' ) . '</strong> ' . esc_html__( 'Der Datensatz wurde entfernt und der Beitrag in den Papierkorb verschoben.', 'wm-cyber-events-core' ) . '</p></div>';
		}

		if ( isset( $_POST['cybevents_seed_demo_nonce'] ) && wp_verify_nonce( sanitize_key( $_POST['cybevents_seed_demo_nonce'] ), 'cybevents_seed_demo' ) ) {
			CyberEvents_Seeder::seed_demo_data( true );
			echo '<div class="notice notice-success is-dismissible" style="margin-top: 15px;"><p><strong>' . esc_html__( 'Demodaten angelegt.', 'wm-cyber-events-core' ) . '</strong> ' . esc_html__( 'Beispielveranstaltung, Sessions und Beispiel-Teilnehmer wurden angelegt; Rechnungen nur, wenn die Rechnungssteller-Daten gesetzt sind.', 'wm-cyber-events-core' ) . '</p></div>';
		}

		global $wpdb;

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$total_events   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cybevents_events WHERE id > %d", 0 ) );
		$total_capacity = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(max_capacity), 0) FROM {$wpdb->prefix}cybevents_events WHERE id > %d", 0 ) );
		$total_regs     = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cybevents_registrations WHERE status = %s", 'confirmed' ) );
		$checked_in     = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cybevents_registrations WHERE checked_in = %d", 1 ) );
		$pending_doi    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cybevents_registrations WHERE status = %s", 'pending_doi' ) );
		// Invoices in force: standard invoices not cancelled. Until 2026-09-15 the count and the sum took
		// every 'issued' row, which includes the negative credit notes, while the cancelled originals
		// were left out, so each cancellation was subtracted twice.
		$total_inv      = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cybevents_invoices WHERE invoice_type = 'standard' AND status = %s", 'issued' ) );
		$total_storno   = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cybevents_invoices WHERE invoice_type = 'standard' AND status = %s", 'cancelled' ) );
		$total_volume   = (float) $wpdb->get_var( $wpdb->prepare( "SELECT COALESCE(SUM(gross_amount), 0) FROM {$wpdb->prefix}cybevents_invoices WHERE invoice_type = 'standard' AND status = %s", 'issued' ) );
		$regs_24h       = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cybevents_registrations WHERE created_at >= %s", gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) ) );
		$sessions_total = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cybevents_sessions WHERE id > %d", 0 ) );

		// Ensure schema is up to date if any table is missing
		$queue_table = $wpdb->prefix . 'cybevents_queue';
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $queue_table ) ) !== $queue_table ) {
			// Schema only: activate() also seeds demo data.
			CyberEvents_Activator::migrate();
		}

		$queue_sent    = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cybevents_queue WHERE status IN (%s, %s)", 'sent', 'completed' ) );
		$queue_pending = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}cybevents_queue WHERE status = %s", 'pending' ) );

		$events_list = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT e.*,
				(SELECT COUNT(*) FROM {$wpdb->prefix}cybevents_registrations r WHERE r.event_id = e.id AND r.status = %s) AS confirmed_count,
				(SELECT COUNT(*) FROM {$wpdb->prefix}cybevents_registrations r WHERE r.event_id = e.id AND r.checked_in = %d) AS checked_in_count,
				(SELECT COUNT(*) FROM {$wpdb->prefix}cybevents_sessions s WHERE s.event_id = e.id) AS session_count
				FROM {$wpdb->prefix}cybevents_events e ORDER BY e.id DESC LIMIT %d",
				'confirmed',
				1,
				50
			)
		);

		$recent_audits = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cybevents_audit_log ORDER BY id DESC LIMIT %d", 5 )
		);
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		// Telemetry calculations
		$display_capacity = max( $total_capacity, 100 );
		$auslastung_pct   = min( 100, round( ( $total_regs / max( 1, $display_capacity ) ) * 100 ) );
		$checkin_pct      = $total_regs > 0 ? min( 100, round( ( $checked_in / $total_regs ) * 100 ) ) : 0;
		$queue_total      = max( 1, $queue_sent + $queue_pending );
		$queue_pct        = min( 100, round( ( $queue_sent / $queue_total ) * 100, 1 ) );

		// Donut segments from the real counts (until 2026-09-14 the three arcs were fixed at
		// 94 / 4 / 2 % whatever the data). Circumference of r=38 rounded to 238.
		$donut_total = max( 1, $total_inv + $total_storno + $pending_doi );
		$seg_inv     = round( 238 * $total_inv / $donut_total, 1 );
		$seg_storno  = round( 238 * $total_storno / $donut_total, 1 );
		$seg_pending = round( 238 * $pending_doi / $donut_total, 1 );

		foreach ( $events_list as $ev ) {
			if ( empty( $ev->wp_post_id ) || ! get_post( $ev->wp_post_id ) ) {
				$ev->wp_post_id = CyberEvents_Events_Manager::get_or_create_cpt_for_event( $ev->id );
			}
			$ev->confirmed_count = (int) ( $ev->confirmed_count ?? 0 );
			$ev->attendee_count  = $ev->confirmed_count;
			$ev->edit_url        = admin_url( 'post.php?post=' . $ev->wp_post_id . '&action=edit' );
			$ev->view_url        = get_permalink( $ev->wp_post_id ) ?: home_url( '/veranstaltungen/' . $ev->slug );
			$ev->delete_url      = wp_nonce_url( admin_url( 'admin.php?page=cybevents-dashboard&action=delete_event&event_id=' . $ev->id ), 'cybevents_delete_event_' . $ev->id );
		}
		?>
		<div class="wrap wm-admin cybevents-admin-wrap">
			<!-- Enterprise Mission Control Command Header (WordPress Admin Native) -->
			<header class="wm-admin-header cybevents-enterprise-banner">
				<div class="cybevents-banner-content">
					<div class="cybevents-banner-title">
						<h1>
							<span class="dashicons dashicons-shield cybevents-logo-icon" aria-hidden="true"></span>
							<span><?php esc_html_e( 'CyberEvents Command Console', 'wm-cyber-events-core' ); ?></span>
							<span class="cybevents-version-tag"><?php esc_html_e( 'Enterprise 2026', 'wm-cyber-events-core' ); ?></span>
						</h1>
						<p><?php esc_html_e( 'Veranstaltungen, Sessions und Anmeldungen mit Double Opt-in über Brevo, Check-in, Rechnungs-XML und DATEV-Export.', 'wm-cyber-events-core' ); ?></p>
					</div>
					<div class="cybevents-banner-actions">
						<span class="wm-badge-family" title="<?php esc_attr_e( 'Part of the WM Suite plugin family', 'wm-cyber-events-core' ); ?>">
							<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="3"/><circle cx="12" cy="4" r="2"/><circle cx="19" cy="16" r="2"/><circle cx="5" cy="16" r="2"/><path d="M12 7v2M13.9 13.2l3.4 2M10.1 13.2l-3.4 2"/></svg>
							<?php esc_html_e( 'WM Suite', 'wm-cyber-events-core' ); ?>
							<span class="wm-badge-family-state"><?php echo defined( 'WM_SUITE_HUB_VERSION' ) ? esc_html__( 'Hub', 'wm-cyber-events-core' ) : esc_html__( 'Standalone', 'wm-cyber-events-core' ); ?></span>
						</span>
						<?php // A static system status with a green dot stood here until 2026-09-15; nothing measured it. ?>
						<form method="post">
							<?php wp_nonce_field( 'cybevents_seed_demo', 'cybevents_seed_demo_nonce' ); ?>
							<button type="submit" class="button button-secondary cybevents-btn-refresh-demo">
								<?php esc_html_e( 'Demo-Daten auffrischen', 'wm-cyber-events-core' ); ?>
							</button>
						</form>
					</div>
				</div>
			</header>

			<?php self::render_nav_tabs( 'cybevents-dashboard' ); ?>

			<!-- Quick Jump Navigation -->
			<nav class="wm-jump-nav">
				<span class="wm-jump-nav-label"><?php esc_html_e( 'Springen zu:', 'wm-cyber-events-core' ); ?></span>
				<a href="#wm-sec-guide" class="wm-jump-link"><span class="dashicons dashicons-lightbulb" aria-hidden="true"></span><?php esc_html_e( 'Kurzanleitung', 'wm-cyber-events-core' ); ?></a>
				<a href="#wm-sec-telemetry" class="wm-jump-link"><span class="dashicons dashicons-chart-area" aria-hidden="true"></span><?php esc_html_e( 'Kennzahlen', 'wm-cyber-events-core' ); ?></a>
				<a href="#wm-sec-events" class="wm-jump-link"><span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span><?php esc_html_e( 'Veranstaltungen', 'wm-cyber-events-core' ); ?></a>
				<a href="#wm-sec-invoices" class="wm-jump-link"><span class="dashicons dashicons-chart-bar" aria-hidden="true"></span><?php esc_html_e( 'Rechnungen', 'wm-cyber-events-core' ); ?></a>
				<a href="#wm-sec-audit" class="wm-jump-link"><span class="dashicons dashicons-shield-alt" aria-hidden="true"></span><?php esc_html_e( 'Audit-Protokoll', 'wm-cyber-events-core' ); ?></a>
			</nav>

			<!-- Quick Plain Language Guide -->
			<section id="wm-sec-guide" class="wm-quick-guide">
				<div class="wm-quick-guide-title">
					<span class="dashicons dashicons-lightbulb" aria-hidden="true"></span>
					<span><?php esc_html_e( 'Was macht CyberEvents, und was finden Sie hier?', 'wm-cyber-events-core' ); ?></span>
				</div>
				<p class="wm-quick-guide-desc">
					<?php esc_html_e( 'Das Plugin verwaltet Veranstaltungen mit Sessions und Anmeldungen. Teilnehmer bestätigen ihre Anmeldung über einen Double-Opt-in-Link, den Brevo versendet (API-Schlüssel nötig), wählen danach Sessions, deren Plätze nicht überbucht werden, und werden am Einlass über ihr Token eingecheckt. Rechnungen entstehen als CII-XML (EN 16931) und lassen sich als DATEV-Buchungsstapel exportieren.', 'wm-cyber-events-core' ); ?>
				</p>
				<div class="wm-quick-guide-actions">
					<strong><?php esc_html_e( 'Schnellzugriff:', 'wm-cyber-events-core' ); ?></strong>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=cybevents-registrations' ) ); ?>" class="wm-preset-pill-btn">
						<span class="dashicons dashicons-tickets-alt" aria-hidden="true"></span>
						<?php esc_html_e( 'Teilnehmer und Anmeldungen', 'wm-cyber-events-core' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=cybevents-datev-export' ) ); ?>" class="wm-preset-pill-btn">
						<span class="dashicons dashicons-media-spreadsheet" aria-hidden="true"></span>
						<?php esc_html_e( 'Rechnungen als DATEV-Stapel exportieren', 'wm-cyber-events-core' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=cybevents-settings' ) ); ?>" class="wm-preset-pill-btn">
						<span class="dashicons dashicons-admin-generic" aria-hidden="true"></span>
						<?php esc_html_e( 'Einstellungen', 'wm-cyber-events-core' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=cybevents-docs' ) ); ?>" class="wm-preset-pill-btn">
						<span class="dashicons dashicons-book" aria-hidden="true"></span>
						<?php esc_html_e( 'Handbuch', 'wm-cyber-events-core' ); ?>
					</a>
				</div>
			</section>

			<!-- Mission Control Telemetry Cockpit (WordPress Admin Style Light Cards) -->
			<div id="wm-sec-telemetry" class="cybevents-telemetry-grid">
				<!-- Widget 1: Event Auslastung Radial Gauge -->
				<div class="cybevents-telemetry-card cybevents-telemetry-card--gauge">
					<div class="cybevents-telemetry-header">
						<span class="cybevents-telemetry-title"><?php esc_html_e( 'Event Auslastung', 'wm-cyber-events-core' ); ?></span>
						<span class="cybevents-telemetry-badge <?php echo esc_attr( $auslastung_pct >= 90 ? 'cybevents-telemetry-badge--critical' : 'cybevents-telemetry-badge--optimal' ); ?>">
							<?php echo $auslastung_pct >= 90 ? esc_html__( 'Kritisch', 'wm-cyber-events-core' ) : esc_html__( 'Optimal', 'wm-cyber-events-core' ); ?>
						</span>
					</div>
					<div class="cybevents-gauge-container">
						<svg class="cybevents-radial-gauge" viewBox="0 0 120 70">
							<path class="cybevents-gauge-bg" d="M 10,65 A 50,50 0 0,1 110,65" fill="none" stroke-width="12" />
							<path class="cybevents-gauge-fill" d="M 10,65 A 50,50 0 0,1 110,65" fill="none" stroke-width="12"
								stroke-dasharray="157"
								stroke-dashoffset="<?php echo esc_attr( 157 - ( 157 * ( $auslastung_pct / 100 ) ) ); ?>" />
						</svg>
						<div class="cybevents-gauge-val">
							<span class="cybevents-gauge-num"><?php echo esc_html( $auslastung_pct ); ?>%</span>
						</div>
					</div>
					<div class="cybevents-telemetry-footer">
						<span><?php esc_html_e( 'Max. Kapazität:', 'wm-cyber-events-core' ); ?> <strong><?php echo esc_html( number_format_i18n( $display_capacity ) ); ?></strong></span>
						<span><?php esc_html_e( 'Gebucht:', 'wm-cyber-events-core' ); ?> <strong><?php echo esc_html( number_format_i18n( $total_regs ) ); ?></strong></span>
					</div>
				</div>

				<!-- Widget 2: Live Check-In Counter & Area Sparkline -->
				<div class="cybevents-telemetry-card cybevents-telemetry-card--spark">
					<div class="cybevents-telemetry-header">
						<span class="cybevents-telemetry-title"><?php esc_html_e( 'Live Check-In Counter', 'wm-cyber-events-core' ); ?></span>
						<span class="cybevents-telemetry-subtag"><?php echo esc_html( $checkin_pct ); ?>% <?php esc_html_e( 'Anwesend', 'wm-cyber-events-core' ); ?></span>
					</div>
					<div class="cybevents-telemetry-main-num">
						<?php echo esc_html( number_format_i18n( $checked_in ) ); ?> <span class="cybevents-num-sub">/ <?php echo esc_html( number_format_i18n( $total_regs ) ); ?></span>
					</div>
					<div class="cybevents-telemetry-footer cybevents-tags-row">
						<span class="cybevents-mini-stat"><span class="dot dot--blue"></span> <?php esc_html_e( 'Registriert:', 'wm-cyber-events-core' ); ?> <?php echo esc_html( $total_regs ); ?></span>
						<span class="cybevents-mini-stat"><span class="dot dot--green"></span> <?php esc_html_e( 'Eingecheckt:', 'wm-cyber-events-core' ); ?> <?php echo esc_html( $checked_in ); ?></span>
						<span class="cybevents-mini-stat"><span class="dot dot--amber"></span> <?php esc_html_e( 'Wartend:', 'wm-cyber-events-core' ); ?> <?php echo esc_html( max( 0, $total_regs - $checked_in ) ); ?></span>
					</div>
				</div>

				<!-- Widget 3: registrations of the last 24 hours (measured; the card used to print an invented "145.8 ops/sek") -->
				<div class="cybevents-telemetry-card">
					<div class="cybevents-telemetry-header">
						<span class="cybevents-telemetry-title"><?php esc_html_e( 'Neue Anmeldungen (24 h)', 'wm-cyber-events-core' ); ?></span>
						<span class="cybevents-telemetry-subtag"><?php echo esc_html( number_format_i18n( $sessions_total ) ); ?> <?php esc_html_e( 'Sessions', 'wm-cyber-events-core' ); ?></span>
					</div>
					<div class="cybevents-telemetry-main-num">
						<?php echo esc_html( number_format_i18n( $regs_24h ) ); ?> <span class="cybevents-num-sub"><?php esc_html_e( 'in 24 h', 'wm-cyber-events-core' ); ?></span>
					</div>
					<div class="cybevents-telemetry-footer">
						<span><?php esc_html_e( 'Ausstehende DOI:', 'wm-cyber-events-core' ); ?> <strong><?php echo esc_html( number_format_i18n( $pending_doi ) ); ?></strong></span>
						<span><?php esc_html_e( 'Eingecheckt:', 'wm-cyber-events-core' ); ?> <strong class="cybevents-text-ok"><?php echo esc_html( number_format_i18n( $checked_in ) ); ?></strong></span>
					</div>
				</div>

				<!-- Widget 4: Brevo CRM Queue Telemetry -->
				<div class="cybevents-telemetry-card">
					<div class="cybevents-telemetry-header">
						<span class="cybevents-telemetry-title"><?php esc_html_e( 'Brevo CRM Queue Telemetrie', 'wm-cyber-events-core' ); ?></span>
						<span class="cybevents-telemetry-subtag"><?php echo esc_html( number_format_i18n( $queue_sent + $queue_pending ) ); ?> <?php esc_html_e( 'Jobs', 'wm-cyber-events-core' ); ?></span>
					</div>
					<div class="cybevents-telemetry-main-num">
						<?php echo esc_html( $queue_pct ); ?>% <span class="cybevents-num-sub"><?php esc_html_e( 'Verarbeitung', 'wm-cyber-events-core' ); ?></span>
					</div>
					<div class="cybevents-telemetry-footer cybevents-tags-row">
						<span class="cybevents-mini-stat"><span class="dot dot--blue"></span> <?php esc_html_e( 'Verarbeitet:', 'wm-cyber-events-core' ); ?> <?php echo esc_html( number_format_i18n( $queue_sent ) ); ?></span>
						<span class="cybevents-mini-stat"><span class="dot dot--amber"></span> <?php esc_html_e( 'Wartend:', 'wm-cyber-events-core' ); ?> <?php echo esc_html( number_format_i18n( $queue_pending ) ); ?></span>
					</div>
				</div>
			</div>

			<!-- Quick Actions Toolbar -->
			<div class="cybevents-admin-section cybevents-quick-actions-section">
				<div class="cybevents-section-header-compact">
					<h2><?php esc_html_e( 'Schnellaktionen', 'wm-cyber-events-core' ); ?></h2>
				</div>
				<div class="cybevents-quick-actions">
					<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=cybevent' ) ); ?>" class="button button-primary">
						<?php esc_html_e( 'Neue Konferenz anlegen', 'wm-cyber-events-core' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=cybevent' ) ); ?>" class="button button-secondary">
						<?php esc_html_e( 'Alle Veranstaltungen', 'wm-cyber-events-core' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=cybevents-registrations' ) ); ?>" class="button button-secondary">
						<?php esc_html_e( 'Teilnehmerliste & Check-in', 'wm-cyber-events-core' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=cybevents-csv-import' ) ); ?>" class="button button-secondary">
						<?php esc_html_e( 'CSV-Batch Import', 'wm-cyber-events-core' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=cybevents-datev-export' ) ); ?>" class="button button-secondary">
						<?php esc_html_e( 'DATEV-Export', 'wm-cyber-events-core' ); ?>
					</a>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=cybevents-audit-log' ) ); ?>" class="button button-secondary">
						<?php esc_html_e( 'Audit-Protokoll', 'wm-cyber-events-core' ); ?>
					</a>
				</div>
			</div>

			<!-- Full-Width Main Section: Events Overview & Capacity Monitoring Table -->
			<div id="wm-sec-events" class="cybevents-admin-section cybevents-events-monitor-section">
				<div class="cybevents-section-header">
					<div>
						<h2><?php esc_html_e( 'Veranstaltungsübersicht & Auslastungs-Monitoring', 'wm-cyber-events-core' ); ?></h2>
						<p class="cybevents-section-sub"><?php esc_html_e( 'Bestätigte Anmeldungen je Veranstaltung im Verhältnis zur eingetragenen Kapazität.', 'wm-cyber-events-core' ); ?></p>
					</div>
					<div class="cybevents-header-controls">
						<input type="text" id="cybevents-event-search" class="cybevents-search-input" placeholder="<?php esc_attr_e( 'Event suchen...', 'wm-cyber-events-core' ); ?>" />
						<a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=cybevent' ) ); ?>" class="button button-primary">
							<?php esc_html_e( 'Neue Konferenz', 'wm-cyber-events-core' ); ?>
						</a>
					</div>
				</div>
				<div class="cybevents-table-wrap">
					<table class="cybevents-table" id="cybevents-events-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Konferenz / Event', 'wm-cyber-events-core' ); ?></th>
								<th><?php esc_html_e( 'Zeitraum', 'wm-cyber-events-core' ); ?></th>
								<th><?php esc_html_e( 'Ort', 'wm-cyber-events-core' ); ?></th>
								<th><?php esc_html_e( 'Sessions', 'wm-cyber-events-core' ); ?></th>
								<th><?php esc_html_e( 'Kapazität & Belegung', 'wm-cyber-events-core' ); ?></th>
								<th><?php esc_html_e( 'Status', 'wm-cyber-events-core' ); ?></th>
								<th class="cybevents-th-actions"><?php esc_html_e( 'Aktionen', 'wm-cyber-events-core' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php if ( empty( $events_list ) ) : ?>
								<tr><td colspan="7"><?php esc_html_e( 'Keine Veranstaltungen gefunden.', 'wm-cyber-events-core' ); ?></td></tr>
							<?php else : ?>
								<?php foreach ( $events_list as $ev ) : ?>
									<?php
									$cap      = (int) $ev->max_capacity; // A capacity of 0 was displayed as 100 seats until 2026-09-15.
									$conf     = (int) $ev->confirmed_count;
									$pct      = $cap > 0 ? min( 100, round( ( $conf / $cap ) * 100 ) ) : 0;
									$fill_cls = $pct >= 90 ? 'cybevents-capacity-fill--full' : ( $pct >= 70 ? 'cybevents-capacity-fill--high' : '' );
									?>
									<tr class="cybevents-event-row">
										<td>
											<a href="<?php echo esc_url( $ev->edit_url ); ?>" class="cybevents-event-title-link" title="<?php esc_attr_e( 'Im Gutenberg Block-Editor bearbeiten', 'wm-cyber-events-core' ); ?>">
												<strong><?php echo esc_html( $ev->title ); ?></strong>
											</a>
											<div class="row-actions">
												<span class="edit"><a href="<?php echo esc_url( $ev->edit_url ); ?>"><?php esc_html_e( 'Bearbeiten', 'wm-cyber-events-core' ); ?></a> | </span>
												<span class="inline"><button type="button" class="button-link cybevents-btn-quick-edit" data-event="<?php echo esc_attr( wp_json_encode( $ev ) ); ?>"><?php esc_html_e( 'Schnellbearbeitung', 'wm-cyber-events-core' ); ?></button> | </span>
												<span class="view"><a href="<?php echo esc_url( $ev->view_url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Vorschau', 'wm-cyber-events-core' ); ?></a> | </span>
												<span class="attendees"><a href="<?php echo esc_url( admin_url( 'admin.php?page=cybevents-registrations&event_id=' . $ev->id ) ); ?>"><?php /* translators: %d: Total attendee count */ echo esc_html( sprintf( __( 'Teilnehmer (%d)', 'wm-cyber-events-core' ), (int) $ev->confirmed_count ) ); ?></a> | </span>
												<span class="delete"><a href="<?php echo esc_url( $ev->delete_url ); ?>" class="cybevents-link-delete" onclick="return confirm('<?php echo esc_js( __( 'Möchten Sie diese Veranstaltung wirklich unwiderruflich löschen?', 'wm-cyber-events-core' ) ); ?>');"><?php esc_html_e( 'Löschen', 'wm-cyber-events-core' ); ?></a></span>
											</div>
										</td>
										<td><?php echo esc_html( gmdate( 'd.m.Y', strtotime( $ev->start_date ) ) ); ?></td>
										<td><?php echo esc_html( $ev->location ?: '—' ); ?></td>
										<td>
											<a href="<?php echo esc_url( admin_url( 'edit.php?post_type=cybsession' ) ); ?>" class="cybevents-badge">
												<?php /* translators: %d: number of sessions */ echo esc_html( sprintf( __( '%d Sessions', 'wm-cyber-events-core' ), (int) $ev->session_count ) ); ?>
											</a>
										</td>
										<td>
											<div class="cybevents-capacity-meter">
												<div class="cybevents-capacity-text">
													<span><strong><?php echo esc_html( $conf ); ?></strong> <?php echo $cap > 0 ? esc_html( sprintf( /* translators: %d: capacity */ __( '/ %d Plätze', 'wm-cyber-events-core' ), $cap ) ) : esc_html__( '(ohne Kapazitätsgrenze)', 'wm-cyber-events-core' ); ?></span>
													<span><?php echo esc_html( $pct ); ?>%</span>
												</div>
												<div class="cybevents-capacity-bar">
													<div class="cybevents-capacity-fill <?php echo esc_attr( $fill_cls ); ?>" style="width: <?php echo esc_attr( $pct ); ?>%;"></div>
												</div>
											</div>
										</td>
										<td>
											<span class="cybevents-badge cybevents-badge--confirmed">
												● <?php echo esc_html( ucfirst( $ev->status ) ); ?>
											</span>
										</td>
										<td class="cybevents-td-actions">
											<div class="cybevents-action-buttons">
												<a href="<?php echo esc_url( $ev->edit_url ); ?>" class="button button-small button-primary" title="<?php esc_attr_e( 'Im Gutenberg Editor bearbeiten', 'wm-cyber-events-core' ); ?>"><?php esc_html_e( 'Editor', 'wm-cyber-events-core' ); ?></a>
												<button type="button" class="button button-small button-secondary cybevents-btn-quick-edit" data-event="<?php echo esc_attr( wp_json_encode( $ev ) ); ?>" title="<?php esc_attr_e( 'Schnellbearbeitung öffnen', 'wm-cyber-events-core' ); ?>"><?php esc_html_e( 'Quick', 'wm-cyber-events-core' ); ?></button>
												<a href="<?php echo esc_url( $ev->view_url ); ?>" target="_blank" rel="noopener" class="button button-small" title="<?php esc_attr_e( 'Frontend-Seite anzeigen', 'wm-cyber-events-core' ); ?>" aria-label="<?php esc_attr_e( 'Frontend-Seite anzeigen', 'wm-cyber-events-core' ); ?>"><span class="dashicons dashicons-visibility" aria-hidden="true"></span></a>
											</div>
										</td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>

			<!-- Bottom 2-column grid: invoices and DATEV export -->
			<div id="wm-sec-invoices" class="cybevents-dashboard-bottom-grid">
				<!-- Card 1: invoices -->
				<div class="cybevents-admin-section">
					<h2><?php esc_html_e( 'Rechnungen', 'wm-cyber-events-core' ); ?></h2>
					<p class="cybevents-section-sub"><?php esc_html_e( 'Gültige und stornierte Rechnungen sowie unbestätigte Anmeldungen.', 'wm-cyber-events-core' ); ?></p>
					
					<div class="cybevents-donut-panel">
						<div class="cybevents-donut-chart-wrap">
							<svg class="cybevents-donut-svg" viewBox="0 0 100 100">
								<circle class="donut-bg" cx="50" cy="50" r="38" stroke-width="16" fill="transparent" />
								<circle class="donut-segment donut-segment--cyan" cx="50" cy="50" r="38" stroke-width="16" fill="transparent"
									stroke-dasharray="<?php echo esc_attr( (string) $seg_inv ); ?> 238" stroke-dashoffset="0" />
								<circle class="donut-segment donut-segment--rose" cx="50" cy="50" r="38" stroke-width="16" fill="transparent"
									stroke-dasharray="<?php echo esc_attr( (string) $seg_storno ); ?> 238" stroke-dashoffset="-<?php echo esc_attr( (string) $seg_inv ); ?>" />
								<circle class="donut-segment donut-segment--amber" cx="50" cy="50" r="38" stroke-width="16" fill="transparent"
									stroke-dasharray="<?php echo esc_attr( (string) $seg_pending ); ?> 238" stroke-dashoffset="-<?php echo esc_attr( (string) ( $seg_inv + $seg_storno ) ); ?>" />
							</svg>
							<div class="cybevents-donut-center">
								<span class="cybevents-donut-amount"><?php echo esc_html( number_format( $total_volume, 0, ',', '.' ) ); ?> €</span>
								<span class="cybevents-donut-sub"><?php esc_html_e( 'Brutto, gültige Rechnungen', 'wm-cyber-events-core' ); ?></span>
							</div>
						</div>
						<div class="cybevents-donut-legend">
							<div class="cybevents-legend-item">
								<span class="legend-color legend-color--cyan"></span>
								<span><?php esc_html_e( 'Gültige Rechnungen', 'wm-cyber-events-core' ); ?> (<?php echo esc_html( $total_inv ); ?>)</span>
							</div>
							<div class="cybevents-legend-item">
								<span class="legend-color legend-color--rose"></span>
								<span><?php esc_html_e( 'Storniert', 'wm-cyber-events-core' ); ?> (<?php echo esc_html( $total_storno ); ?>)</span>
							</div>
							<div class="cybevents-legend-item">
								<span class="legend-color legend-color--amber"></span>
								<span><?php esc_html_e( 'Unbestätigte Anmeldungen', 'wm-cyber-events-core' ); ?> (<?php echo esc_html( $pending_doi ); ?>)</span>
							</div>
						</div>
					</div>
				</div>

				<!-- Card 2: DATEV export and audit log -->
				<div class="cybevents-admin-section">
					<h2><?php esc_html_e( 'DATEV-Export & Audit-Log', 'wm-cyber-events-core' ); ?></h2>
					<p class="cybevents-section-sub"><?php esc_html_e( 'Buchungsstapel der Rechnungen und Gutschriften eines Zeitraums; Konten und Steuerschlüssel mit der Steuerberatung abstimmen.', 'wm-cyber-events-core' ); ?></p>
					
					<div class="cybevents-compliance-hub-content">
						<div class="cybevents-kpi-sub-grid">
							<div class="cybevents-fact-box">
								<span class="cybevents-fact-label"><?php esc_html_e( 'DATEV Format', 'wm-cyber-events-core' ); ?></span>
								<strong class="cybevents-fact-value"><?php esc_html_e( 'Kategorie 21 (v13)', 'wm-cyber-events-core' ); ?></strong>
								<span class="cybevents-fact-note cybevents-fact-note--ok"><?php esc_html_e( 'Windows-1252', 'wm-cyber-events-core' ); ?></span>
							</div>
							<div class="cybevents-fact-box">
								<span class="cybevents-fact-label"><?php esc_html_e( 'Audit-Log', 'wm-cyber-events-core' ); ?></span>
								<strong class="cybevents-fact-value"><?php esc_html_e( 'HMAC-SHA256-Kette', 'wm-cyber-events-core' ); ?></strong>
								<span class="cybevents-fact-note cybevents-fact-note--info"><?php esc_html_e( 'Pseudonymisierung nach 90 Tagen', 'wm-cyber-events-core' ); ?></span>
							</div>
						</div>

						<div class="cybevents-actions-row">
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=cybevents-datev-export' ) ); ?>" class="button button-primary">
								<?php esc_html_e( 'DATEV Export Studio öffnen', 'wm-cyber-events-core' ); ?>
							</a>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=cybevents-audit-log' ) ); ?>" class="button button-secondary">
								<?php esc_html_e( 'Audit-Protokoll einsehen', 'wm-cyber-events-core' ); ?>
							</a>
						</div>
					</div>
				</div>
			</div>

			<!-- Bottom section: latest audit log entries -->
			<div id="wm-sec-audit" class="cybevents-admin-section">
				<div class="cybevents-section-header">
					<div>
						<h2><?php esc_html_e( 'Audit-Protokoll', 'wm-cyber-events-core' ); ?></h2>
						<p class="cybevents-section-sub"><?php esc_html_e( 'Fortlaufend verkettetes Audit-Log: jeder Eintrag signiert seinen Vorgänger mit, sodass nachträgliche Änderungen, Löschungen und Einschleusungen auffallen. Manipulationsnachweis, keine Unveränderbarkeit — wer die wp-config.php liest, hält den Schlüssel.', 'wm-cyber-events-core' ); ?></p>
					</div>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=cybevents-audit-log' ) ); ?>" class="button button-secondary">
						<?php esc_html_e( 'Vollständiges Audit-Log öffnen', 'wm-cyber-events-core' ); ?>
					</a>
				</div>
				<div class="cybevents-table-wrap">
					<table class="cybevents-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Zeitstempel', 'wm-cyber-events-core' ); ?></th>
								<th><?php esc_html_e( 'Ereignis-Typ', 'wm-cyber-events-core' ); ?></th>
								<th><?php esc_html_e( 'Benutzer / System', 'wm-cyber-events-core' ); ?></th>
								<th><?php esc_html_e( 'Objekt-ID', 'wm-cyber-events-core' ); ?></th>
								<th><?php esc_html_e( 'Audit-Details & Nachweis', 'wm-cyber-events-core' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php if ( empty( $recent_audits ) ) : ?>
								<tr><td colspan="5"><?php esc_html_e( 'Bislang keine Audit-Einträge protokolliert.', 'wm-cyber-events-core' ); ?></td></tr>
							<?php else : ?>
								<?php foreach ( $recent_audits as $log ) : ?>
									<tr>
										<td><code><?php echo esc_html( $log->created_at ); ?></code></td>
										<td><span class="cybevents-badge cybevents-badge--audit">● <?php echo esc_html( $log->event_type ); ?></span></td>
										<td><?php echo esc_html( $log->user_id ? 'Admin (#' . $log->user_id . ')' : 'System' ); ?></td>
										<td>#<?php echo esc_html( $log->object_id ); ?></td>
										<td><?php echo esc_html( $log->details ); ?></td>
									</tr>
								<?php endforeach; ?>
							<?php endif; ?>
						</tbody>
					</table>
				</div>
			</div>

			<!-- Interactive Event Quick-Edit Modal -->
			<div class="cybevents-modal-backdrop" id="cybevents-event-edit-modal" role="dialog" aria-modal="true" aria-labelledby="cybevents-edit-modal-title">
				<div class="cybevents-modal-dialog">
					<div class="cybevents-modal-header">
						<h3 id="cybevents-edit-modal-title"><?php esc_html_e( 'Veranstaltung bearbeiten / Schnellkonfiguration', 'wm-cyber-events-core' ); ?></h3>
						<button type="button" class="cybevents-modal-close" id="cybevents-event-edit-close" aria-label="<?php esc_attr_e( 'Schließen', 'wm-cyber-events-core' ); ?>">&times;</button>
					</div>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=cybevents-dashboard' ) ); ?>">
						<?php wp_nonce_field( 'cybevents_save_event_action', 'cybevents_save_event_nonce' ); ?>
						<input type="hidden" name="event_id" id="edit_event_id" value="0" />
						<input type="hidden" name="wp_post_id" id="edit_wp_post_id" value="0" />
						<div class="cybevents-modal-body">
							<div class="cybevents-modal-form-grid">
								<div class="cybevents-field--full">
									<label for="edit_event_title" class="cybevents-field-label"><?php esc_html_e( 'Titel der Konferenz / Veranstaltung:', 'wm-cyber-events-core' ); ?></label>
									<input type="text" id="edit_event_title" name="title" required class="widefat" />
								</div>
								<div class="cybevents-field--full">
									<label for="edit_event_slug" class="cybevents-field-label"><?php esc_html_e( 'URL-Slug:', 'wm-cyber-events-core' ); ?></label>
									<input type="text" id="edit_event_slug" name="slug" class="widefat" />
								</div>
								<div class="cybevents-field--full">
									<label for="edit_event_location" class="cybevents-field-label"><?php esc_html_e( 'Tagungsort / Location:', 'wm-cyber-events-core' ); ?></label>
									<input type="text" id="edit_event_location" name="location" class="widefat" />
								</div>
								<div>
									<label for="edit_event_start_date" class="cybevents-field-label"><?php esc_html_e( 'Beginn (Datum & Zeit):', 'wm-cyber-events-core' ); ?></label>
									<input type="datetime-local" id="edit_event_start_date" name="start_date" required class="widefat" />
								</div>
								<div>
									<label for="edit_event_end_date" class="cybevents-field-label"><?php esc_html_e( 'Ende (Datum & Zeit):', 'wm-cyber-events-core' ); ?></label>
									<input type="datetime-local" id="edit_event_end_date" name="end_date" required class="widefat" />
								</div>
								<div>
									<label for="edit_event_max_capacity" class="cybevents-field-label"><?php esc_html_e( 'Max. Teilnehmerkapazität:', 'wm-cyber-events-core' ); ?></label>
									<input type="number" id="edit_event_max_capacity" name="max_capacity" min="1" max="10000" class="widefat" />
								</div>
								<div>
									<label for="edit_event_ticket_price" class="cybevents-field-label"><?php esc_html_e( 'Ticketpreis (Netto in €):', 'wm-cyber-events-core' ); ?></label>
									<input type="number" step="0.01" id="edit_event_ticket_price" name="ticket_price" class="widefat" />
								</div>
								<div>
									<label for="edit_event_status" class="cybevents-field-label"><?php esc_html_e( 'Status:', 'wm-cyber-events-core' ); ?></label>
									<select id="edit_event_status" name="status" class="widefat">
										<option value="active"><?php esc_html_e( 'Aktiv (Veröffentlicht)', 'wm-cyber-events-core' ); ?></option>
										<option value="draft"><?php esc_html_e( 'Entwurf (Draft)', 'wm-cyber-events-core' ); ?></option>
										<option value="archived"><?php esc_html_e( 'Archiviert', 'wm-cyber-events-core' ); ?></option>
									</select>
								</div>
								<div class="cybevents-field--inline">
									<label class="cybevents-check-label">
										<input type="checkbox" id="edit_event_is_paid" name="is_paid" value="1" />
										<?php esc_html_e( 'Kostenpflichtig', 'wm-cyber-events-core' ); ?>
									</label>
								</div>
							</div>
						</div>
						<div class="cybevents-modal-footer cybevents-modal-footer--split">
							<a href="#" id="edit_event_gutenberg_link" class="button button-link cybevents-link-inline"><?php esc_html_e( 'Im Gutenberg Block-Editor öffnen', 'wm-cyber-events-core' ); ?></a>
							<div class="cybevents-modal-footer-actions">
								<button type="button" class="button button-secondary" id="cybevents-event-edit-cancel"><?php esc_html_e( 'Abbrechen', 'wm-cyber-events-core' ); ?></button>
								<button type="submit" class="button button-primary"><?php esc_html_e( 'Änderungen speichern', 'wm-cyber-events-core' ); ?></button>
							</div>
						</div>
					</form>
				</div>
			</div>
		</div>
		<?php
	}
}
