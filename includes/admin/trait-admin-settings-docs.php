<?php
/**
 * Settings studio, contextual help tabs, and handbook screen.
 *
 * Extracted verbatim from includes/class-admin.php (P2-07 partition, 2027-01-02).
 *
 * @package CyberEvents
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait CyberEvents_Admin_Settings_Docs_Trait {

	/**
	 * Tabbed Settings Studio Page.
	 */
	public static function render_settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unzureichende Berechtigungen.', 'wm-cyber-events-core' ) );
		}

		// Handle Seed Demo Data
		if ( isset( $_POST['cybevents_seed_demo'] ) && check_admin_referer( 'cybevents_demo_action', 'cybevents_demo_nonce' ) ) {
			$res = CyberEvents_Seeder::seed_demo_data( true );
			/* translators: 1: event title, 2: number of sessions, 3: number of registrations */
			$seeded_text = __( 'Veranstaltung "%1$s" mit %2$d Sessions und %3$d Teilnehmern angelegt.', 'wm-cyber-events-core' );
			echo '<div class="notice notice-success is-dismissible" style="margin-top: 15px;"><p><strong>' . esc_html__( 'Demodaten erfolgreich importiert!', 'wm-cyber-events-core' ) . '</strong> ' . esc_html( sprintf( $seeded_text, $res['event_title'], count( $res['sessions'] ), count( $res['registrations'] ) ) ) . '</p></div>';
		}

		// Handle Delete Demo Data
		if ( isset( $_POST['cybevents_delete_demo'] ) && check_admin_referer( 'cybevents_demo_action', 'cybevents_demo_nonce' ) ) {
			$deleted = CyberEvents_Seeder::delete_demo_data();
			/* translators: 1: events deleted, 2: sessions deleted, 3: registrations deleted, 4: invoices deleted */
			$deleted_text = __( '%1$d Events, %2$d Sessions, %3$d Registrierungen und %4$d Rechnungen wurden gelöscht.', 'wm-cyber-events-core' );
			echo '<div class="notice notice-info is-dismissible" style="margin-top: 15px;"><p><strong>' . esc_html__( 'Demodaten bereinigt!', 'wm-cyber-events-core' ) . '</strong> ' . esc_html( sprintf( $deleted_text, (int) $deleted['events'], (int) $deleted['sessions'], (int) $deleted['registrations'], (int) $deleted['invoices'] ) ) . '</p></div>';
		}

		// Handle Factory Reset
		if ( isset( $_POST['cybevents_factory_reset'] ) && check_admin_referer( 'cybevents_reset_action', 'cybevents_reset_nonce' ) ) {
			CyberEvents_Seeder::reset_to_factory_defaults();
			echo '<div class="notice notice-warning is-dismissible" style="margin-top: 15px;"><p><strong>' . esc_html__( 'Werkseinstellungen wiederhergestellt!', 'wm-cyber-events-core' ) . '</strong> ' . esc_html__( 'Alle Tabellen wurden geleert und die Einstellungen zurückgesetzt.', 'wm-cyber-events-core' ) . '</p></div>';
		}

		// The demo and reset buttons sit in the same form and post the settings nonce as well. Until
		// 2026-09-15 pressing Factory Reset ran the reset and then wrote the form values back.
		$is_demo_or_reset = isset( $_POST['cybevents_seed_demo'] ) || isset( $_POST['cybevents_delete_demo'] ) || isset( $_POST['cybevents_factory_reset'] );
		if ( ! $is_demo_or_reset && isset( $_POST['cybevents_settings_nonce'] ) && check_admin_referer( 'cybevents_save_settings', 'cybevents_settings_nonce' ) ) {
			$previous = get_option( 'cybevents_settings', array() );
			$theme_preset  = sanitize_key( $_POST['theme_preset'] ?? 'theme_default' );
			$valid_presets = array_keys( CyberEvents_Theme_Manager::get_theme_presets() );
			if ( ! in_array( $theme_preset, $valid_presets, true ) ) {
				$theme_preset = 'theme_default';
			}

			// Handle Custom CSS File Upload
			if ( ! empty( $_FILES['theme_css_file']['name'] ) && ! empty( $_FILES['theme_css_file']['tmp_name'] ) ) {
				$upload_res = CyberEvents_Theme_Manager::handle_theme_upload( $_FILES['theme_css_file'] );
				if ( ! $upload_res['success'] ) {
					echo '<div class="notice notice-error"><p>' . esc_html( $upload_res['message'] ) . '</p></div>';
				} else {
					echo '<div class="notice notice-success"><p>' . esc_html( $upload_res['message'] ) . '</p></div>';
				}
			}

			// Handle Theme CSS File Delete
			if ( ! empty( $_POST['delete_uploaded_theme'] ) ) {
				CyberEvents_Theme_Manager::delete_uploaded_theme();
				echo '<div class="notice notice-info"><p>' . esc_html__( 'Hochgeladene Theme-Datei wurde entfernt.', 'wm-cyber-events-core' ) . '</p></div>';
			}

			$new_settings = array(
				'theme_preset'             => $theme_preset,
				'theme_custom_primary'     => sanitize_hex_color( $_POST['theme_custom_primary'] ?? '#0052cc' ) ?: '#0052cc',
				'theme_custom_accent'      => sanitize_hex_color( $_POST['theme_custom_accent'] ?? '#00b4d8' ) ?: '#00b4d8',
				'theme_custom_bg'          => sanitize_hex_color( $_POST['theme_custom_bg'] ?? '#f8fafc' ) ?: '#f8fafc',
				'theme_custom_card'        => sanitize_hex_color( $_POST['theme_custom_card'] ?? '#ffffff' ) ?: '#ffffff',
				'theme_custom_text'        => sanitize_hex_color( $_POST['theme_custom_text'] ?? '#0f172a' ) ?: '#0f172a',
				'theme_custom_radius'      => absint( $_POST['theme_custom_radius'] ?? 10 ),
				'theme_custom_css'         => sanitize_textarea_field( wp_unslash( $_POST['theme_custom_css'] ?? '' ) ),
				'brevo_api_key'            => sanitize_text_field( wp_unslash( $_POST['brevo_api_key'] ?? '' ) ),
				'brevo_webhook_secret'     => sanitize_text_field( wp_unslash( $_POST['brevo_webhook_secret'] ?? '' ) ),
				'brevo_doi_template_id'    => absint( $_POST['brevo_doi_template_id'] ?? 1 ),
				'brevo_list_id'            => absint( $_POST['brevo_list_id'] ?? 2 ),
				'staff_scanner_key'        => sanitize_text_field( wp_unslash( $_POST['staff_scanner_key'] ?? '' ) ),
				// Admissions per minute in front of registration and booking; 0 switches the waiting
				// room off, which is the default.
				'admission_per_minute'     => isset( $_POST['admission_per_minute'] ) ? min( absint( $_POST['admission_per_minute'] ), CyberEvents_Waiting_Room::MAX_LIMIT ) : absint( $previous['admission_per_minute'] ?? 0 ),
				'invoice_prefix'           => sanitize_text_field( wp_unslash( $_POST['invoice_prefix'] ?? 'CE-2026-' ) ),
				// No field for the counter or the account length: keep what is stored (both were reset to
				// 1000 and 4 by every save until 2026-09-15).
				'invoice_counter'          => isset( $_POST['invoice_counter'] ) ? absint( $_POST['invoice_counter'] ) : absint( $previous['invoice_counter'] ?? 1000 ),
				'friendly_captcha_sitekey' => sanitize_text_field( wp_unslash( $_POST['friendly_captcha_sitekey'] ?? '' ) ),
				'friendly_captcha_api_key' => sanitize_text_field( wp_unslash( $_POST['friendly_captcha_api_key'] ?? '' ) ),
				'enable_friendly_captcha'  => isset( $_POST['enable_friendly_captcha'] ) ? 1 : 0,
				'datev_beraternummer'      => sanitize_text_field( wp_unslash( $_POST['datev_beraternummer'] ?? '1001' ) ),
				'datev_mandantennummer'    => sanitize_text_field( wp_unslash( $_POST['datev_mandantennummer'] ?? '10001' ) ),
				'datev_sachkontenlaenge'   => isset( $_POST['datev_sachkontenlaenge'] ) ? sanitize_text_field( wp_unslash( $_POST['datev_sachkontenlaenge'] ) ) : (string) ( $previous['datev_sachkontenlaenge'] ?? '4' ),
				'datev_erloeskonto'        => sanitize_text_field( wp_unslash( $_POST['datev_erloeskonto'] ?? '8400' ) ),
				'datev_forderungen'        => sanitize_text_field( wp_unslash( $_POST['datev_forderungen'] ?? '1400' ) ),
				// Seller of every invoice (BG-4). Until 2026-09-15 a client's company was hardcoded.
				'seller_name'              => sanitize_text_field( wp_unslash( $_POST['seller_name'] ?? '' ) ),
				'seller_street'            => sanitize_text_field( wp_unslash( $_POST['seller_street'] ?? '' ) ),
				'seller_postcode'          => sanitize_text_field( wp_unslash( $_POST['seller_postcode'] ?? '' ) ),
				'seller_city'              => sanitize_text_field( wp_unslash( $_POST['seller_city'] ?? '' ) ),
				'seller_country'           => strtoupper( substr( sanitize_text_field( wp_unslash( $_POST['seller_country'] ?? 'DE' ) ), 0, 2 ) ),
				'seller_vat_id'            => strtoupper( str_replace( ' ', '', sanitize_text_field( wp_unslash( $_POST['seller_vat_id'] ?? '' ) ) ) ),
				'seller_tax_number'        => sanitize_text_field( wp_unslash( $_POST['seller_tax_number'] ?? '' ) ),
				'seller_email'             => sanitize_email( wp_unslash( $_POST['seller_email'] ?? '' ) ),
				'seller_iban'              => strtoupper( str_replace( ' ', '', sanitize_text_field( wp_unslash( $_POST['seller_iban'] ?? '' ) ) ) ),
				'delete_data_on_uninstall' => isset( $_POST['wm_cybevents_delete_data_on_uninstall'] ) ? 1 : 0,
			);
			update_option( 'cybevents_settings', $new_settings );
			update_option( 'wm_cybevents_delete_data_on_uninstall', isset( $_POST['wm_cybevents_delete_data_on_uninstall'] ) ? 1 : 0, false );
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Einstellungen sicher gespeichert.', 'wm-cyber-events-core' ) . '</p></div>';
		}

		$s = get_option( 'cybevents_settings', array() );
		$delete_on_uninstall = (bool) get_option( 'wm_cybevents_delete_data_on_uninstall', false ) || ! empty( $s['delete_data_on_uninstall'] );
		$active_preset = $s['theme_preset'] ?? 'theme_default';
		$theme_presets = CyberEvents_Theme_Manager::get_theme_presets();
		$uploaded_theme_css = CyberEvents_Theme_Manager::get_uploaded_theme_css();
		?>
		<div class="wrap wm-admin cybevents-admin-wrap">
			<header class="wm-admin-header cybevents-enterprise-banner">
				<div class="cybevents-banner-content">
					<div class="cybevents-banner-title">
						<h1>
							<span class="dashicons dashicons-admin-generic cybevents-banner-icon" aria-hidden="true"></span>
							<span><?php esc_html_e( 'Enterprise Konfiguration & Sicherheit', 'wm-cyber-events-core' ); ?></span>
						</h1>
						<p><?php esc_html_e( 'Design, Brevo, Rechnungen und DATEV, Bot-Schutz und Demodaten.', 'wm-cyber-events-core' ); ?></p>
					</div>
					<div class="cybevents-banner-actions">
						<span class="wm-badge-family" title="<?php esc_attr_e( 'Part of the WM Suite plugin family', 'wm-cyber-events-core' ); ?>">
							<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="3"/><circle cx="12" cy="4" r="2"/><circle cx="19" cy="16" r="2"/><circle cx="5" cy="16" r="2"/><path d="M12 7v2M13.9 13.2l3.4 2M10.1 13.2l-3.4 2"/></svg>
							<?php esc_html_e( 'WM Suite', 'wm-cyber-events-core' ); ?>
							<span class="wm-badge-family-state"><?php echo defined( 'WM_SUITE_HUB_VERSION' ) ? esc_html__( 'Hub', 'wm-cyber-events-core' ) : esc_html__( 'Standalone', 'wm-cyber-events-core' ); ?></span>
						</span>
					</div>
				</div>
			</header>

			<?php self::render_nav_tabs( 'cybevents-settings' ); ?>

			<form method="post" class="cybevents-admin-section" enctype="multipart/form-data">
				<?php wp_nonce_field( 'cybevents_save_settings', 'cybevents_settings_nonce' ); ?>
				
				<!-- Tab Navigation -->
				<div class="cybevents-settings-tabs">
					<button type="button" class="cybevents-tab-btn is-active" data-tab="theme"><?php esc_html_e( 'Design & Theme Studio', 'wm-cyber-events-core' ); ?></button>
					<button type="button" class="cybevents-tab-btn" data-tab="brevo"><?php esc_html_e( 'Brevo CRM & Webhooks', 'wm-cyber-events-core' ); ?></button>
					<button type="button" class="cybevents-tab-btn" data-tab="invoicing"><?php esc_html_e( 'Rechnungen & DATEV', 'wm-cyber-events-core' ); ?></button>
					<button type="button" class="cybevents-tab-btn" data-tab="captcha"><?php esc_html_e( 'Bot-Schutz (Friendly Captcha)', 'wm-cyber-events-core' ); ?></button>
					<button type="button" class="cybevents-tab-btn" data-tab="demo"><?php esc_html_e( 'Demodaten & Reset', 'wm-cyber-events-core' ); ?></button>
				</div>

				<!-- Tab 0: Design & Theme Studio -->
				<div id="tab-theme" class="cybevents-tab-pane is-active">
					<h2><?php esc_html_e( 'Frontend Design-System & Theme-Vererbung', 'wm-cyber-events-core' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Wählen Sie, wie Veranstaltungen und Buchungsformulare im Frontend gestaltet werden. Standardmäßig erbt das Plugin nahtlos alle Schriften, Farben und Buttons vom aktiven WordPress-Theme.', 'wm-cyber-events-core' ); ?></p>

					<!-- Theme Preset Cards Grid -->
					<div class="cybevents-theme-grid">
						<?php foreach ( $theme_presets as $key => $preset ) : ?>
							<?php $is_selected = ( $key === $active_preset ); ?>
							<label class="cybevents-theme-card <?php echo $is_selected ? 'is-selected' : ''; ?>" for="theme_preset_<?php echo esc_attr( $key ); ?>">
								<div class="cybevents-theme-card-header">
									<div class="cybevents-theme-card-radio">
										<input type="radio" name="theme_preset" id="theme_preset_<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $key ); ?>" <?php checked( true, $is_selected ); ?> />
										<span class="cybevents-theme-card-title"><?php echo esc_html( $preset['name'] ); ?></span>
									</div>
									<span class="cybevents-theme-badge <?php echo 'theme_default' === $key ? 'cybevents-theme-badge--recommended' : ''; ?>"><?php echo esc_html( $preset['badge'] ); ?></span>
								</div>

								<div class="cybevents-theme-palette-preview">
									<?php if ( ! empty( $preset['preview']['primary'] ) ) : ?>
										<span class="cybevents-palette-dot" style="background: <?php echo esc_attr( $preset['preview']['primary'] ); ?>;" title="<?php esc_attr_e( 'Primärfarbe', 'wm-cyber-events-core' ); ?>"></span>
									<?php endif; ?>
									<?php if ( ! empty( $preset['preview']['accent'] ) ) : ?>
										<span class="cybevents-palette-dot" style="background: <?php echo esc_attr( $preset['preview']['accent'] ); ?>;" title="<?php esc_attr_e( 'Akzentfarbe', 'wm-cyber-events-core' ); ?>"></span>
									<?php endif; ?>
									<?php if ( ! empty( $preset['preview']['card'] ) ) : ?>
										<span class="cybevents-palette-dot" style="background: <?php echo esc_attr( $preset['preview']['card'] ); ?>;" title="<?php esc_attr_e( 'Kartenhintergrund', 'wm-cyber-events-core' ); ?>"></span>
									<?php endif; ?>
									<?php if ( ! empty( $preset['preview']['text'] ) ) : ?>
										<span class="cybevents-palette-dot" style="background: <?php echo esc_attr( $preset['preview']['text'] ); ?>;" title="<?php esc_attr_e( 'Textfarbe', 'wm-cyber-events-core' ); ?>"></span>
									<?php endif; ?>
								</div>

								<p class="cybevents-theme-card-desc"><?php echo esc_html( $preset['description'] ); ?></p>
							</label>
						<?php endforeach; ?>
					</div>

					<!-- Custom Theme Options Section -->
					<div id="cybevents-custom-theme-box" class="cybevents-custom-theme-box">
						<h3><?php esc_html_e( 'Eigene Theme-Farben & Ränder (Custom Theme Customizer)', 'wm-cyber-events-core' ); ?></h3>
						<div class="cybevents-custom-color-grid">
							<div>
								<label for="theme_custom_primary" class="cybevents-field-label"><?php esc_html_e( 'Primärfarbe (Buttons & Akzente):', 'wm-cyber-events-core' ); ?></label>
								<input type="color" id="theme_custom_primary" name="theme_custom_primary" value="<?php echo esc_attr( $s['theme_custom_primary'] ?? '#0052cc' ); ?>" class="cybevents-color-input" />
							</div>
							<div>
								<label for="theme_custom_accent" class="cybevents-field-label"><?php esc_html_e( 'Akzentfarbe (Badges & Glow):', 'wm-cyber-events-core' ); ?></label>
								<input type="color" id="theme_custom_accent" name="theme_custom_accent" value="<?php echo esc_attr( $s['theme_custom_accent'] ?? '#00b4d8' ); ?>" class="cybevents-color-input" />
							</div>
							<div>
								<label for="theme_custom_bg" class="cybevents-field-label"><?php esc_html_e( 'Seitenhintergrund:', 'wm-cyber-events-core' ); ?></label>
								<input type="color" id="theme_custom_bg" name="theme_custom_bg" value="<?php echo esc_attr( $s['theme_custom_bg'] ?? '#f8fafc' ); ?>" class="cybevents-color-input" />
							</div>
							<div>
								<label for="theme_custom_card" class="cybevents-field-label"><?php esc_html_e( 'Kartenhintergrund:', 'wm-cyber-events-core' ); ?></label>
								<input type="color" id="theme_custom_card" name="theme_custom_card" value="<?php echo esc_attr( $s['theme_custom_card'] ?? '#ffffff' ); ?>" class="cybevents-color-input" />
							</div>
							<div>
								<label for="theme_custom_text" class="cybevents-field-label"><?php esc_html_e( 'Haupttextfarbe:', 'wm-cyber-events-core' ); ?></label>
								<input type="color" id="theme_custom_text" name="theme_custom_text" value="<?php echo esc_attr( $s['theme_custom_text'] ?? '#0f172a' ); ?>" class="cybevents-color-input" />
							</div>
							<div>
								<label for="theme_custom_radius" class="cybevents-field-label"><?php esc_html_e( 'Eckenabrundung (px):', 'wm-cyber-events-core' ); ?></label>
								<input type="number" id="theme_custom_radius" name="theme_custom_radius" min="0" max="32" value="<?php echo esc_attr( $s['theme_custom_radius'] ?? 10 ); ?>" class="cybevents-radius-input" />
							</div>
						</div>

						<h3><?php esc_html_e( 'Custom CSS-Theme hochladen (.css)', 'wm-cyber-events-core' ); ?></h3>
						<div class="cybevents-css-dropzone">
							<div>
								<input type="file" name="theme_css_file" id="theme_css_file" accept=".css,text/css" />
								<p class="description"><?php esc_html_e( 'Laden Sie eine maßgeschneiderte .css-Datei hoch (z.B. agentur-theme.css). Diese wird isoliert geladen und automatisch validiert.', 'wm-cyber-events-core' ); ?></p>
							</div>
							<?php if ( ! empty( $uploaded_theme_css ) ) : ?>
								<div class="cybevents-uploaded-theme">
									<span><?php esc_html_e( 'Aktives Custom-Theme vorhanden', 'wm-cyber-events-core' ); ?></span>
									<button type="submit" name="delete_uploaded_theme" value="1" class="button button-link-delete cybevents-btn-danger-text" onclick="return confirm('<?php echo esc_js( __( 'Möchten Sie die hochgeladene CSS-Theme-Datei wirklich löschen?', 'wm-cyber-events-core' ) ); ?>');"><?php esc_html_e( 'Theme löschen', 'wm-cyber-events-core' ); ?></button>
								</div>
							<?php endif; ?>
						</div>

						<h3><?php esc_html_e( 'Zusätzliches Benutzerdefiniertes CSS (Inline Editor)', 'wm-cyber-events-core' ); ?></h3>
						<textarea name="theme_custom_css" id="theme_custom_css" rows="6" class="large-text code" placeholder="<?php esc_attr_e( '/* Eigene CSS-Regeln hier eintragen, z.B.: */&#10;.cybevents-event-card { box-shadow: 0 10px 25px rgba(0,0,0,0.05); }', 'wm-cyber-events-core' ); ?>"><?php echo esc_textarea( $s['theme_custom_css'] ?? '' ); ?></textarea>
					</div>
				</div>

				<!-- Tab 1: Brevo & Staff Access -->
				<div id="tab-brevo" class="cybevents-tab-pane">
					<h2><?php esc_html_e( 'Brevo API v3 & Webhook-Authentifizierung', 'wm-cyber-events-core' ); ?></h2>
					<table class="form-table">
						<tr>
							<th><label for="brevo_api_key"><?php esc_html_e( 'Brevo API Key (v3)', 'wm-cyber-events-core' ); ?></label></th>
							<td>
								<input type="password" name="brevo_api_key" id="brevo_api_key" value="<?php echo esc_attr( $s['brevo_api_key'] ?? '' ); ?>" class="regular-text" />
								<p class="description"><?php esc_html_e( 'Wird für den asynchronen Double Opt-In E-Mail-Versand und Attribut-Sync genutzt.', 'wm-cyber-events-core' ); ?></p>
							</td>
						</tr>
						<tr>
							<th><label for="brevo_webhook_secret"><?php esc_html_e( 'Webhook Shared Secret / Signatur-Token', 'wm-cyber-events-core' ); ?></label></th>
							<td>
								<input type="password" name="brevo_webhook_secret" id="brevo_webhook_secret" value="<?php echo esc_attr( $s['brevo_webhook_secret'] ?? '' ); ?>" class="regular-text" />
								<p class="description"><?php esc_html_e( 'Timing-Attack-sicherer Token zur Validierung eingehender Brevo Webhook-Payloads.', 'wm-cyber-events-core' ); ?></p>
							</td>
						</tr>
						<tr>
							<th><label for="staff_scanner_key"><?php esc_html_e( 'Staff Scanner API Key (Einlass-Kontrolle)', 'wm-cyber-events-core' ); ?></label></th>
							<td>
								<input type="password" name="staff_scanner_key" id="staff_scanner_key" value="<?php echo esc_attr( $s['staff_scanner_key'] ?? '' ); ?>" class="regular-text" />
								<p class="description"><?php esc_html_e( 'Authentifizierungstoken für mobile Scanner-Geräte des Einlass-Personals.', 'wm-cyber-events-core' ); ?></p>
							</td>
						</tr>
						<tr>
							<th><label for="admission_per_minute"><?php esc_html_e( 'Warteraum: Zulassungen pro Minute', 'wm-cyber-events-core' ); ?></label></th>
							<td>
								<?php $admission_status = CyberEvents_Waiting_Room::status(); ?>
								<input type="number" name="admission_per_minute" id="admission_per_minute" value="<?php echo esc_attr( (string) ( $s['admission_per_minute'] ?? 0 ) ); ?>" min="0" max="<?php echo esc_attr( (string) CyberEvents_Waiting_Room::MAX_LIMIT ); ?>" class="small-text" />
								<p class="description">
									<?php esc_html_e( 'Anfragen an Anmeldung und Session-Buchung, die pro Minute und Veranstaltung durchgelassen werden. 0 schaltet den Warteraum ab (Standard). Darüber antwortet die Route mit HTTP 503 und Retry-After, bevor eine Datenbankabfrage läuft — ein Platz ist damit nicht reserviert.', 'wm-cyber-events-core' ); ?>
								</p>
								<p class="description">
									<?php
									printf(
										/* translators: %s: name of the counter backend in use */
										esc_html__( 'Zähler-Backend dieser Installation: %s.', 'wm-cyber-events-core' ),
										'object-cache' === $admission_status['backend'] ? esc_html__( 'persistenter Objekt-Cache', 'wm-cyber-events-core' ) : esc_html__( 'Datenbank (Transients)', 'wm-cyber-events-core' )
									);
									?>
								</p>
								<?php if ( '' !== $admission_status['database_backend_warning'] ) : ?>
									<div class="notice notice-warning inline"><p><?php echo esc_html( $admission_status['database_backend_warning'] ); ?></p></div>
								<?php endif; ?>
							</td>
						</tr>
						<tr>
							<th><label for="brevo_doi_template_id"><?php esc_html_e( 'DOI Template ID', 'wm-cyber-events-core' ); ?></label></th>
							<td><input type="number" name="brevo_doi_template_id" id="brevo_doi_template_id" value="<?php echo esc_attr( $s['brevo_doi_template_id'] ?? 1 ); ?>" class="small-text" /></td>
						</tr>
						<tr>
							<th><label for="brevo_list_id"><?php esc_html_e( 'Brevo Kontaktliste ID', 'wm-cyber-events-core' ); ?></label></th>
							<td><input type="number" name="brevo_list_id" id="brevo_list_id" value="<?php echo esc_attr( $s['brevo_list_id'] ?? 2 ); ?>" class="small-text" /></td>
						</tr>
					</table>
				</div>

				<!-- Tab 2: Invoicing & DATEV -->
				<div id="tab-invoicing" class="cybevents-tab-pane">
					<h2><?php esc_html_e( 'Rechnungen (CII-XML) & DATEV', 'wm-cyber-events-core' ); ?></h2>
					<table class="form-table">
						<tr>
							<th><label for="invoice_prefix"><?php esc_html_e( 'Rechnungsnummer-Präfix', 'wm-cyber-events-core' ); ?></label></th>
							<td><input type="text" name="invoice_prefix" id="invoice_prefix" value="<?php echo esc_attr( $s['invoice_prefix'] ?? 'CE-2026-' ); ?>" class="regular-text" /></td>
						</tr>
					</table>

					<h3><?php esc_html_e( 'Rechnungssteller', 'wm-cyber-events-core' ); ?></h3>
					<?php $seller_problems = CyberEvents_Invoicing::seller_problems( CyberEvents_Invoicing::seller() ); ?>
					<?php if ( $seller_problems ) : ?>
						<div class="notice notice-warning inline"><p><?php echo esc_html( sprintf( /* translators: %s: comma-separated list of missing fields */ __( 'Ohne diese Angaben werden keine Rechnungen und Gutschriften erstellt: %s.', 'wm-cyber-events-core' ), implode( ', ', $seller_problems ) ) ); ?></p></div>
					<?php endif; ?>
					<table class="form-table">
						<?php
						$seller_fields = array(
							'seller_name'       => __( 'Name / Firma', 'wm-cyber-events-core' ),
							'seller_street'     => __( 'Straße und Hausnummer', 'wm-cyber-events-core' ),
							'seller_postcode'   => __( 'PLZ', 'wm-cyber-events-core' ),
							'seller_city'       => __( 'Ort', 'wm-cyber-events-core' ),
							'seller_country'    => __( 'Land (ISO-Code, z. B. DE)', 'wm-cyber-events-core' ),
							'seller_vat_id'     => __( 'USt-IdNr.', 'wm-cyber-events-core' ),
							'seller_tax_number' => __( 'Steuernummer (falls keine USt-IdNr.)', 'wm-cyber-events-core' ),
							'seller_email'      => __( 'E-Mail für Rechnungen', 'wm-cyber-events-core' ),
							'seller_iban'       => __( 'IBAN für Überweisungen (optional)', 'wm-cyber-events-core' ),
						);
						foreach ( $seller_fields as $field_key => $field_label ) :
							$field_default = 'seller_country' === $field_key ? 'DE' : '';
							?>
							<tr>
								<th><label for="<?php echo esc_attr( $field_key ); ?>"><?php echo esc_html( $field_label ); ?></label></th>
								<td><input type="<?php echo 'seller_email' === $field_key ? 'email' : 'text'; ?>" name="<?php echo esc_attr( $field_key ); ?>" id="<?php echo esc_attr( $field_key ); ?>" value="<?php echo esc_attr( $s[ $field_key ] ?? $field_default ); ?>" class="regular-text" /></td>
							</tr>
						<?php endforeach; ?>
					</table>

					<h3><?php esc_html_e( 'DATEV', 'wm-cyber-events-core' ); ?></h3>
					<table class="form-table">
						<tr>
							<th><label for="datev_beraternummer"><?php esc_html_e( 'DATEV Beraternummer', 'wm-cyber-events-core' ); ?></label></th>
							<td><input type="text" name="datev_beraternummer" id="datev_beraternummer" value="<?php echo esc_attr( $s['datev_beraternummer'] ?? '1001' ); ?>" class="regular-text" /></td>
						</tr>
						<tr>
							<th><label for="datev_mandantennummer"><?php esc_html_e( 'DATEV Mandantennummer', 'wm-cyber-events-core' ); ?></label></th>
							<td><input type="text" name="datev_mandantennummer" id="datev_mandantennummer" value="<?php echo esc_attr( $s['datev_mandantennummer'] ?? '10001' ); ?>" class="regular-text" /></td>
						</tr>
						<tr>
							<th><label for="datev_erloeskonto"><?php esc_html_e( 'Erlöskonto (z.B. 8400 / 4400)', 'wm-cyber-events-core' ); ?></label></th>
							<td><input type="text" name="datev_erloeskonto" id="datev_erloeskonto" value="<?php echo esc_attr( $s['datev_erloeskonto'] ?? '8400' ); ?>" class="regular-text" /></td>
						</tr>
						<tr>
							<th><label for="datev_forderungen"><?php esc_html_e( 'Forderungskonto (z.B. 1400 / 1200)', 'wm-cyber-events-core' ); ?></label></th>
							<td><input type="text" name="datev_forderungen" id="datev_forderungen" value="<?php echo esc_attr( $s['datev_forderungen'] ?? '1400' ); ?>" class="regular-text" /></td>
						</tr>
					</table>
				</div>

				<!-- Tab 3: Bot Protection -->
				<div id="tab-captcha" class="cybevents-tab-pane">
					<h2><?php esc_html_e( 'Bot-Schutz (Friendly Captcha)', 'wm-cyber-events-core' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Das Plugin enthält noch kein Captcha-Widget: die Einstellung wird gespeichert, das Formular wird aber ohne Captcha verarbeitet.', 'wm-cyber-events-core' ); ?></p>
					<table class="form-table">
						<tr>
							<th><label for="enable_friendly_captcha"><?php esc_html_e( 'Friendly Captcha aktivieren', 'wm-cyber-events-core' ); ?></label></th>
							<td><input type="checkbox" name="enable_friendly_captcha" id="enable_friendly_captcha" value="1" <?php checked( 1, $s['enable_friendly_captcha'] ?? 0 ); ?> /></td>
						</tr>
						<tr>
							<th><label for="friendly_captcha_sitekey"><?php esc_html_e( 'Sitekey', 'wm-cyber-events-core' ); ?></label></th>
							<td><input type="text" name="friendly_captcha_sitekey" id="friendly_captcha_sitekey" value="<?php echo esc_attr( $s['friendly_captcha_sitekey'] ?? '' ); ?>" class="regular-text" /></td>
						</tr>
						<tr>
							<th><label for="friendly_captcha_api_key"><?php esc_html_e( 'API Key / Secret', 'wm-cyber-events-core' ); ?></label></th>
							<td><input type="password" name="friendly_captcha_api_key" id="friendly_captcha_api_key" value="<?php echo esc_attr( $s['friendly_captcha_api_key'] ?? '' ); ?>" class="regular-text" /></td>
						</tr>
					</table>
				</div>

				<!-- Tab 4: Demodaten-Management & Werkseinstellungen -->
				<div id="tab-demo" class="cybevents-tab-pane">
					<h2><?php esc_html_e( 'Demodaten-Management & Werkseinstellungen (Reset)', 'wm-cyber-events-core' ); ?></h2>
					<p class="description"><?php esc_html_e( 'Beispieldaten einspielen, wieder entfernen oder das Plugin auf Werkseinstellungen zurücksetzen.', 'wm-cyber-events-core' ); ?></p>

					<div class="cybevents-demo-box">
						<h3>
							<span class="dashicons dashicons-download" aria-hidden="true"></span> <?php esc_html_e( '1. Demodaten importieren', 'wm-cyber-events-core' ); ?>
						</h3>
						<p>
							<?php esc_html_e( 'Legt eine Beispielkonferenz mit Sessions und Beispiel-Teilnehmern an. Rechnungen entstehen nur, wenn die Rechnungssteller-Daten gesetzt sind.', 'wm-cyber-events-core' ); ?>
						</p>
						<button type="submit" name="cybevents_seed_demo" value="1" class="button button-primary" onclick="return confirm('<?php echo esc_js( __( 'Möchten Sie Beispieldaten jetzt importieren?', 'wm-cyber-events-core' ) ); ?>');">
							<?php esc_html_e( 'Demodaten importieren (Konferenzen, Sessions, Teilnehmer, Rechnungen)', 'wm-cyber-events-core' ); ?>
						</button>
						<?php wp_nonce_field( 'cybevents_demo_action', 'cybevents_demo_nonce' ); ?>
					</div>

					<div class="cybevents-demo-box cybevents-demo-box--warn">
						<h3>
							<span class="dashicons dashicons-trash" aria-hidden="true"></span> <?php esc_html_e( '2. Demodaten bereinigen (Nur Testdaten löschen)', 'wm-cyber-events-core' ); ?>
						</h3>
						<p>
							<?php esc_html_e( 'Löscht ausschließlich generierte Demo-Konferenzen, Demo-Sessions, Demo-Teilnehmer und Demo-Rechnungen. Reale Veranstaltungen und Buchungen bleiben vollständig unberührt.', 'wm-cyber-events-core' ); ?>
						</p>
						<button type="submit" name="cybevents_delete_demo" value="1" class="button cybevents-btn-warn" onclick="return confirm('<?php echo esc_js( __( 'Möchten Sie alle Demodaten sicher entfernen? Echte Daten bleiben erhalten.', 'wm-cyber-events-core' ) ); ?>');">
							<?php esc_html_e( 'Demodaten bereinigen (Nur Testdaten)', 'wm-cyber-events-core' ); ?>
						</button>
					</div>

					<div class="cybevents-demo-box cybevents-demo-box--danger">
						<h3>
							<span class="dashicons dashicons-warning" aria-hidden="true"></span> <?php esc_html_e( '3. Auf Werkseinstellungen zurücksetzen (Factory Reset)', 'wm-cyber-events-core' ); ?>
						</h3>
						<p>
							<strong><?php esc_html_e( 'Achtung (Irreversibel):', 'wm-cyber-events-core' ); ?></strong> <?php esc_html_e( 'Leert alle Event-, Session-, Registrierungs-, Rechnungs- und Audit-Log-Tabellen, löscht alle cybevent- und cybsession-Beiträge und setzt sämtliche Einstellungen auf den Auslieferungszustand zurück.', 'wm-cyber-events-core' ); ?>
						</p>
						<?php wp_nonce_field( 'cybevents_reset_action', 'cybevents_reset_nonce' ); ?>
						<button type="submit" name="cybevents_factory_reset" value="1" class="wm-btn wm-btn-danger" onclick="return confirm('<?php echo esc_js( __( 'WARNUNG: Sind Sie absolut sicher? Dies löscht ALLE Events, Registrierungen, Rechnungen und setzt die Einstellungen zurück!', 'wm-cyber-events-core' ) ); ?>');">
							<?php esc_html_e( 'Vollständiger Factory Reset (Alles löschen & auf Werkseinstellungen zurück)', 'wm-cyber-events-core' ); ?>
						</button>
					</div>

					<div class="cybevents-demo-box">
						<h3>
							<span class="dashicons dashicons-admin-plugins" aria-hidden="true"></span> <?php esc_html_e( '4. Verhalten bei Plugin-Deinstallation', 'wm-cyber-events-core' ); ?>
						</h3>
						<p>
							<label for="wm_cybevents_delete_data_on_uninstall" style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer;">
								<input type="checkbox" name="wm_cybevents_delete_data_on_uninstall" id="wm_cybevents_delete_data_on_uninstall" value="1" <?php checked( true, $delete_on_uninstall ); ?> />
								<span>
									<strong><?php esc_html_e( 'Alle Tabellen und Einstellungen bei Deinstallation löschen', 'wm-cyber-events-core' ); ?></strong><br />
									<?php esc_html_e( 'Standardmäßig bleiben alle Veranstaltungs-, Registrierungs-, Rechnungs- und Audit-Daten beim Löschen des Plugins erhalten (Aufbewahrungspflichten). Aktivieren Sie diese Option nur, wenn beim Entfernen des Plugins sämtliche Tabellen endgültig gelöscht werden sollen.', 'wm-cyber-events-core' ); ?>
								</span>
							</label>
						</p>
					</div>
				</div>

				<?php submit_button( __( 'Alle Einstellungen speichern', 'wm-cyber-events-core' ), 'primary' ); ?>
			</form>
		</div>
		<?php
	}

	/**
	 * Add WordPress Native Contextual Help Tabs
	 */
	public static function add_contextual_help() {
		$screen = get_current_screen();
		if ( ! $screen || ! str_contains( (string) $screen->id, 'cybevents' ) ) {
			return;
		}

		$screen->add_help_tab( array(
			'id'      => 'cybevents_help_concurrency',
			'title'   => __( 'Platzbuchung', 'wm-cyber-events-core' ),
			'content' => '<p>' . esc_html__( 'Ein Platz wird mit einem einzigen bedingten UPDATE gebucht (belegt = belegt + 1, nur solange belegt < kapazitaet). Von zwei gleichzeitigen Anfragen auf den letzten Platz ändert nur eine die Zeile; die andere erhält die Meldung „ausgebucht“.', 'wm-cyber-events-core' ) . '</p>',
		) );

		$screen->add_help_tab( array(
			'id'      => 'wm_cybevents_help_zugferd',
			'title'   => __( 'Rechnungs-XML', 'wm-cyber-events-core' ),
			'content' => '<p>' . esc_html__( 'Rechnungen und Gutschriften werden als CII-XML nach dem Profil EN 16931 erzeugt und im Test mit dem Validator Mustang geprüft. Es wird kein PDF erzeugt, das XML ist also keine ZUGFeRD-Hybriddatei. Ob die Rechnungen im Einzelfall die gesetzlichen Anforderungen erfüllen, prüft die Steuerberatung.', 'wm-cyber-events-core' ) . '</p>',
		) );

		$screen->add_help_tab( array(
			'id'      => 'wm_cybevents_help_datev',
			'title'   => __( 'DATEV EXTF & Buchhaltung', 'wm-cyber-events-core' ),
			'content' => '<p>' . esc_html__( 'Exportiert Rechnungen und Gutschriften eines Zeitraums als Buchungsstapel im DATEV-Format (EXTF 700, Kategorie 21) in Windows-1252. Forderungs- und Erlöskonto kommen aus den Einstellungen; jede Zeile trägt den Steuerschlüssel 3. Konten und Schlüssel mit der Steuerberatung abstimmen.', 'wm-cyber-events-core' ) . '</p>',
		) );

		$screen->set_help_sidebar(
			'<p><strong>' . esc_html__( 'Handbuch & API:', 'wm-cyber-events-core' ) . '</strong></p>' .
			'<p><a href="' . esc_url( admin_url( 'admin.php?page=cybevents-docs' ) ) . '" class="button button-secondary">' . esc_html__( 'Vollständiges Handbuch', 'wm-cyber-events-core' ) . '</a></p>' .
			'<p>' . esc_html__( 'Entwickelt von WM Suite.', 'wm-cyber-events-core' ) . '</p>'
		);
	}

	/**
	 * Render In-Plugin Handbook & Documentation Page
	 */
	public static function render_docs_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unzureichende Berechtigungen.', 'wm-cyber-events-core' ) );
		}
		?>
		<div class="wrap wm-admin cybevents-admin-wrap">
			<header class="wm-admin-header cybevents-enterprise-banner">
				<div class="cybevents-banner-content">
					<div class="cybevents-banner-title">
						<h1>
								<span class="dashicons dashicons-book cybevents-banner-icon" aria-hidden="true"></span>
								<span><?php esc_html_e( 'WM Cyber Events Core — Administrator- & Entwickler-Handbuch', 'wm-cyber-events-core' ); ?></span>
								<span class="cybevents-version-tag"><?php esc_html_e( 'Handbuch', 'wm-cyber-events-core' ); ?></span>
							</h1>
							<p>
							<?php esc_html_e( 'Platzbuchung, Rechnungs-XML, DATEV-Export, Brevo Double Opt-in, Shortcodes und Theme-Presets.', 'wm-cyber-events-core' ); ?>
						</p>
					</div>
					<div class="cybevents-banner-actions">
						<span class="wm-badge-family" title="<?php esc_attr_e( 'Part of the WM Suite plugin family', 'wm-cyber-events-core' ); ?>">
							<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="3"/><circle cx="12" cy="4" r="2"/><circle cx="19" cy="16" r="2"/><circle cx="5" cy="16" r="2"/><path d="M12 7v2M13.9 13.2l3.4 2M10.1 13.2l-3.4 2"/></svg>
							<?php esc_html_e( 'WM Suite', 'wm-cyber-events-core' ); ?>
							<span class="wm-badge-family-state"><?php echo defined( 'WM_SUITE_HUB_VERSION' ) ? esc_html__( 'Hub', 'wm-cyber-events-core' ) : esc_html__( 'Standalone', 'wm-cyber-events-core' ); ?></span>
						</span>
					</div>
				</div>
			</header>

			<?php self::render_nav_tabs( 'cybevents-docs' ); ?>

			<div class="wm-grid-2 cybevents-doc-grid">
				<!-- Card 1: Concurrency & Booking Core -->
				<div class="wm-card">
					<h2>
						<span class="dashicons dashicons-shield-alt cybevents-icon-accent" aria-hidden="true"></span>
						<?php esc_html_e( '1. Platzbuchung ohne Überbuchung', 'wm-cyber-events-core' ); ?>
					</h2>
					<p class="cybevents-doc-text">
						<?php esc_html_e( 'Der Belegungszähler wird in einer einzigen bedingten Anweisung erhöht; von zwei gleichzeitigen Anfragen auf den letzten Platz ändert nur eine die Zeile:', 'wm-cyber-events-core' ); ?>
					</p>
					<pre>UPDATE {$wpdb->prefix}cybevents_sessions
SET belegt = belegt + 1
WHERE id = %d AND belegt &lt; kapazitaet;

-- 1 betroffene Zeile = Platz gesichert
--  0 = ausgebucht oder Session unbekannt (kein Platz!)
--  false = Datenbankfehler (nicht mit 0 verwechseln)</pre>
				</div>

				<!-- Card 2: E-Invoicing & Compliance -->
				<div class="wm-card">
					<h2>
						<span class="dashicons dashicons-media-spreadsheet cybevents-icon-accent" aria-hidden="true"></span>
						<?php esc_html_e( '2. Rechnungs-XML & DATEV', 'wm-cyber-events-core' ); ?>
					</h2>
					<ul class="cybevents-doc-list">
						<li><strong><?php esc_html_e( 'CII-XML (EN 16931):', 'wm-cyber-events-core' ); ?></strong> <?php esc_html_e( 'Rechnungen und Gutschriften mit Rechnungssteller aus den Einstellungen, Leistungsdatum und fortlaufender Nummer. Kein PDF, keine Leitweg-ID.', 'wm-cyber-events-core' ); ?></li>
						<li><strong><?php esc_html_e( 'Gutschriften:', 'wm-cyber-events-core' ); ?></strong> <?php esc_html_e( 'Eigene Nummer, Typ 381 mit Verweis auf die Originalrechnung.', 'wm-cyber-events-core' ); ?></li>
						<li><strong><?php esc_html_e( 'DATEV EXTF 700:', 'wm-cyber-events-core' ); ?></strong> <?php esc_html_e( 'Buchungsstapel eines Zeitraums innerhalb eines Kalenderjahres, Windows-1252. Konten und Steuerschlüssel mit der Steuerberatung abstimmen.', 'wm-cyber-events-core' ); ?></li>
					</ul>
				</div>
			</div>

			<div class="wm-grid-2 cybevents-doc-grid">
				<!-- Card 3: Brevo CRM & Background Queue -->
				<div class="wm-card">
					<h2>
						<span class="dashicons dashicons-email-alt cybevents-icon-accent" aria-hidden="true"></span>
						<?php esc_html_e( '3. Brevo CRM Double Opt-In & Background Queue', 'wm-cyber-events-core' ); ?>
					</h2>
					<ul class="cybevents-doc-list">
						<li><strong><?php esc_html_e( 'Double Opt-In (DOI):', 'wm-cyber-events-core' ); ?></strong> <?php esc_html_e( 'Brevo versendet die Bestätigungs-E-Mail mit einem persönlichen Link; der Link bestätigt die Anmeldung einmalig. Unbestätigte Anmeldungen werden nach 14 Tagen gelöscht.', 'wm-cyber-events-core' ); ?></li>
						<li><strong><?php esc_html_e( 'Warteschlange:', 'wm-cyber-events-core' ); ?></strong> <?php esc_html_e( 'Aufrufe an Brevo laufen über eine Datenbank-Warteschlange, die WP-Cron jede Minute abarbeitet (oder wp cybevents queue-run), mit bis zu fünf Versuchen.', 'wm-cyber-events-core' ); ?></li>
					</ul>
				</div>

				<!-- Card 4: Shortcodes & Blocks -->
				<div class="wm-card">
					<h2>
						<span class="dashicons dashicons-shortcode cybevents-icon-accent" aria-hidden="true"></span>
						<?php esc_html_e( '4. Shortcodes & Gutenberg Integration', 'wm-cyber-events-core' ); ?>
					</h2>
					<ul class="cybevents-doc-list">
						<li><code>[cybevents_registration event_id="123"]</code> — <?php esc_html_e( 'Barrierefreies Registrierungsformular.', 'wm-cyber-events-core' ); ?></li>
						<li><code>[cybevents_agenda]</code> — <?php esc_html_e( 'Interaktive Konferenz-Agenda & Track-Übersicht.', 'wm-cyber-events-core' ); ?></li>
						<li><code>[cybevents_session_selector]</code> — <?php esc_html_e( 'Token-basierte Session-Auswahl nach DOI-Bestätigung.', 'wm-cyber-events-core' ); ?></li>
					</ul>
				</div>
			</div>

			<!-- Card 5: Developer Hooks -->
			<div class="wm-card cybevents-doc-card">
				<h2>
					<span class="dashicons dashicons-editor-code cybevents-icon-accent" aria-hidden="true"></span>
					<?php esc_html_e( '5. WP-CLI für Administratoren', 'wm-cyber-events-core' ); ?>
				</h2>
				<?php // Until 2026-09-15 this card showed a hook cybevents_registration_created that the plugin never fires; it offers no hooks of its own. ?>
				<pre><code>wp cybevents list                 <span class="wm-code-cm"># Veranstaltungen mit bestätigten Anmeldungen</span>
wp cybevents queue-run            <span class="wm-code-cm"># Brevo-Warteschlange abarbeiten</span>
wp cybevents verify-audit         <span class="wm-code-cm"># Audit-Kette prüfen, Exit-Code 1 bei Bruch</span>
wp cybevents demodaten --import   <span class="wm-code-cm"># oder --delete, --reset</span></code></pre>
			</div>

			<!-- Card 6: Theme Studio & Design Tokens -->
			<div class="wm-card cybevents-doc-card">
				<h2>
					<span class="dashicons dashicons-art cybevents-icon-purple" aria-hidden="true"></span>
					<?php esc_html_e( '6. Theme-Presets & Design Tokens', 'wm-cyber-events-core' ); ?>
				</h2>
				<p class="cybevents-doc-text">
					<?php esc_html_e( 'Das Frontend passt sich flexibel an jedes WordPress-Theme an oder nutzt vorgefertigte Design-Presets:', 'wm-cyber-events-core' ); ?>
				</p>
				<ul class="cybevents-doc-list">
					<li><strong><?php esc_html_e( 'Presets:', 'wm-cyber-events-core' ); ?></strong> <?php esc_html_e( 'Mehrere Farb-Presets, darunter eines in Dunkellila, Violett und Rose (#482683, #7D40E7, #DF0079).', 'wm-cyber-events-core' ); ?></li>
					<li><strong><?php esc_html_e( 'Theme-Vererbung (Standard):', 'wm-cyber-events-core' ); ?></strong> <?php esc_html_e( 'Erbt Schriftarten, Rahmenradien und Primärfarben nahtlos vom aktiven Theme (GeneratePress, Astra, Twenty Twenty-Four).', 'wm-cyber-events-core' ); ?></li>
					<li><strong><?php esc_html_e( 'CSS Custom Properties:', 'wm-cyber-events-core' ); ?></strong> Alle Formulare und Agenden verwenden Design Tokens wie <code>var(--cyb-primary)</code>, <code>var(--cyb-font-sans)</code> und <code>var(--cyb-radius-md)</code>.</li>
				</ul>
			</div>

			<!-- Card 7: Gotchas -->
			<div class="wm-card">
				<h2>
					<span class="dashicons dashicons-info cybevents-icon-accent" aria-hidden="true"></span>
					<?php esc_html_e( '7. Gotchas & Best Practices', 'wm-cyber-events-core' ); ?>
				</h2>
				<ul class="cybevents-doc-list">
					<li><strong><?php esc_html_e( 'InnoDB:', 'wm-cyber-events-core' ); ?></strong> <?php esc_html_e( 'Die Tabellen werden mit ENGINE=InnoDB angelegt.', 'wm-cyber-events-core' ); ?></li>
					<li><strong><?php esc_html_e( 'Löschfristen:', 'wm-cyber-events-core' ); ?></strong> <?php esc_html_e( 'Unbestätigte Anmeldungen werden nach 14 Tagen gelöscht, Einträge im Audit-Log nach 90 Tagen pseudonymisiert (außer Rechnungsereignissen). Bestätigte Anmeldungen und Rechnungen löscht das Plugin nicht automatisch; dafür gibt es keine Einstellung.', 'wm-cyber-events-core' ); ?></li>
					<li><strong><?php esc_html_e( 'WP-Cron:', 'wm-cyber-events-core' ); ?></strong> <?php esc_html_e( 'Warteschlange und Löschfristen laufen über WP-Cron; auf Seiten ohne regelmäßige Besucher braucht es einen echten Cronjob.', 'wm-cyber-events-core' ); ?></li>
				</ul>
			</div>
		</div>
		<?php
	}
}
