<?php
/**
 * CSV import, DATEV export studio, and audit log screens.
 *
 * Extracted verbatim from includes/class-admin.php (P2-07 partition, 2027-01-02).
 *
 * @package CyberEvents
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait CyberEvents_Admin_Tools_Trait {

	/**
	 * CSV Import Page (TF-01 with Upload Validation & Verification).
	 */
	public static function render_csv_import_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unzureichende Berechtigungen.', 'wm-cyber-events-core' ) );
		}

		global $wpdb;

		$message = '';
		$report  = null;

		if ( isset( $_POST['cybevents_csv_nonce'] ) && check_admin_referer( 'cybevents_csv_action', 'cybevents_csv_nonce' ) ) {
			$event_id = absint( $_POST['event_id'] ?? 0 );
			$csv_data = '';

			// 1. Secure File Upload Handling
			if ( ! empty( $_FILES['csv_file']['tmp_name'] ) ) {
				$tmp_file  = sanitize_text_field( wp_unslash( $_FILES['csv_file']['tmp_name'] ) );
				$file_name = sanitize_file_name( wp_unslash( $_FILES['csv_file']['name'] ?? '' ) );
				$file_size = (int) ( $_FILES['csv_file']['size'] ?? 0 );

				$ext = strtolower( pathinfo( $file_name, PATHINFO_EXTENSION ) );

				if ( ! is_uploaded_file( $tmp_file ) || 'csv' !== $ext ) {
					$message = '<div class="notice notice-error"><p>' . esc_html__( 'Sicherheitsfehler: Nur echte CSV-Dateien sind zulässig.', 'wm-cyber-events-core' ) . '</p></div>';
				} elseif ( $file_size > 5 * 1024 * 1024 ) {
					$message = '<div class="notice notice-error"><p>' . esc_html__( 'Die Datei ist zu groß (maximal 5 MB erlaubt).', 'wm-cyber-events-core' ) . '</p></div>';
				} else {
					$csv_data = file_get_contents( $tmp_file );
				}
			} elseif ( ! empty( $_POST['csv_raw'] ) ) {
				$csv_data = sanitize_textarea_field( wp_unslash( $_POST['csv_raw'] ) );
			}

			if ( empty( $message ) ) {
				if ( $event_id && ! empty( $csv_data ) ) {
					$report = CyberEvents_CSV_Importer::import_csv( $event_id, $csv_data, false );
				} else {
					$message = '<div class="notice notice-error"><p>' . esc_html__( 'Bitte wählen Sie ein Event und stellen Sie CSV-Daten bereit.', 'wm-cyber-events-core' ) . '</p></div>';
				}
			}
		}

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$events = $wpdb->get_results( $wpdb->prepare( "SELECT id, title FROM {$wpdb->prefix}cybevents_events WHERE id > %d ORDER BY id DESC", 0 ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		?>
		<div class="wrap wm-admin cybevents-admin-wrap">
			<header class="wm-admin-header cybevents-enterprise-banner">
				<div class="cybevents-banner-content">
					<div class="cybevents-banner-title">
						<h1>
							<span class="dashicons dashicons-upload cybevents-banner-icon" aria-hidden="true"></span>
							<span><?php esc_html_e( 'Teilnehmer CSV-Batch Import (Dublettenabwehr TF-01)', 'wm-cyber-events-core' ); ?></span>
						</h1>
						<p><?php esc_html_e( 'Automatischer Import von Teilnehmerlisten aus externen Systemen mit strikter Vermeidung doppelter Registrierungen.', 'wm-cyber-events-core' ); ?></p>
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

			<?php self::render_nav_tabs( 'cybevents-csv-import' ); ?>

			<?php echo wp_kses_post( $message ); ?>

			<?php if ( $report ) : ?>
				<div class="cybevents-admin-section cybevents-section--ok">
					<h2><?php esc_html_e( 'Import-Zusammenfassung', 'wm-cyber-events-core' ); ?></h2>
					<div class="cybevents-kpi-grid">
						<div class="cybevents-kpi-card">
							<span class="cybevents-kpi-title"><?php esc_html_e( 'Gesamtzeilen', 'wm-cyber-events-core' ); ?></span>
							<span class="cybevents-kpi-num"><?php echo esc_html( $report['total'] ); ?></span>
						</div>
						<div class="cybevents-kpi-card">
							<span class="cybevents-kpi-title"><?php esc_html_e( 'Neu Importiert', 'wm-cyber-events-core' ); ?></span>
							<span class="cybevents-kpi-num cybevents-kpi-num--ok"><?php echo esc_html( $report['imported'] ); ?></span>
						</div>
						<div class="cybevents-kpi-card">
							<span class="cybevents-kpi-title"><?php esc_html_e( 'Dubletten abgewiesen', 'wm-cyber-events-core' ); ?></span>
							<span class="cybevents-kpi-num cybevents-kpi-num--warn"><?php echo esc_html( $report['skipped'] ); ?></span>
						</div>
					</div>
				</div>
			<?php endif; ?>

			<div class="cybevents-admin-section">
				<h2><?php esc_html_e( 'Neue Teilnehmerliste importieren', 'wm-cyber-events-core' ); ?></h2>
				<form method="post" enctype="multipart/form-data">
					<?php wp_nonce_field( 'cybevents_csv_action', 'cybevents_csv_nonce' ); ?>
					<table class="form-table">
						<tr>
							<th scope="row"><label for="event_id"><?php esc_html_e( 'Ziel-Veranstaltung *', 'wm-cyber-events-core' ); ?></label></th>
							<td>
								<select name="event_id" id="event_id" required class="regular-text">
									<option value=""><?php esc_html_e( '— Veranstaltung auswählen —', 'wm-cyber-events-core' ); ?></option>
									<?php foreach ( $events as $ev ) : ?>
										<option value="<?php echo esc_attr( $ev->id ); ?>"><?php echo esc_html( $ev->title ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csv_file"><?php esc_html_e( 'CSV-Datei auswählen', 'wm-cyber-events-core' ); ?></label></th>
							<td>
								<input type="file" name="csv_file" id="csv_file" accept=".csv" />
								<p class="description"><?php esc_html_e( 'Format: Vorname;Nachname;E-Mail;Firma (Semikolon oder Komma getrennt, UTF-8)', 'wm-cyber-events-core' ); ?></p>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="csv_raw"><?php esc_html_e( 'Oder CSV-Text einfügen', 'wm-cyber-events-core' ); ?></label></th>
							<td>
								<textarea name="csv_raw" id="csv_raw" rows="6" class="large-text code" placeholder="Max;Mustermann;max@musterfirma.de;Muster AG"></textarea>
							</td>
						</tr>
					</table>
					<?php submit_button( __( 'CSV-Import jetzt ausführen', 'wm-cyber-events-core' ), 'primary' ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * DATEV Export Studio Page (Req. #32).
	 */
	public static function render_datev_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unzureichende Berechtigungen.', 'wm-cyber-events-core' ) );
		}
		?>
		<div class="wrap wm-admin cybevents-admin-wrap">
			<header class="wm-admin-header cybevents-enterprise-banner">
				<div class="cybevents-banner-content">
					<div class="cybevents-banner-title">
						<h1>
							<span class="dashicons dashicons-media-spreadsheet cybevents-banner-icon" aria-hidden="true"></span>
							<span><?php esc_html_e( 'DATEV EXTF Buchungsstapel Studio', 'wm-cyber-events-core' ); ?></span>
						</h1>
						<p><?php esc_html_e( 'Standardisierter Finanzexport (Kategorie 21, Formatversion 700 / 125 Felder) für Steuerberater und DATEV Rechnungswesen.', 'wm-cyber-events-core' ); ?></p>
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

			<?php self::render_nav_tabs( 'cybevents-datev-export' ); ?>

			<div class="cybevents-admin-section">
				<h2><?php esc_html_e( 'Exportzeitraum festlegen', 'wm-cyber-events-core' ); ?></h2>
				
				<div class="cybevents-date-presets">
					<button type="button" class="cybevents-date-preset button" data-preset="current_month"><?php esc_html_e( 'Laufender Monat', 'wm-cyber-events-core' ); ?></button>
					<button type="button" class="cybevents-date-preset button" data-preset="prev_month"><?php esc_html_e( 'Vormonat', 'wm-cyber-events-core' ); ?></button>
					<button type="button" class="cybevents-date-preset button" data-preset="year"><?php esc_html_e( 'Gesamtes Jahr 2026', 'wm-cyber-events-core' ); ?></button>
				</div>

				<form method="post">
					<?php wp_nonce_field( 'cybevents_datev_action', 'cybevents_datev_nonce' ); ?>
					<table class="form-table">
						<tr>
							<th scope="row"><label for="datev_date_from"><?php esc_html_e( 'Datum von *', 'wm-cyber-events-core' ); ?></label></th>
							<td><input type="date" name="date_from" id="datev_date_from" value="<?php echo esc_attr( gmdate( 'Y-m-01' ) ); ?>" required class="regular-text" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="datev_date_to"><?php esc_html_e( 'Datum bis *', 'wm-cyber-events-core' ); ?></label></th>
							<td><input type="date" name="date_to" id="datev_date_to" value="<?php echo esc_attr( gmdate( 'Y-m-d' ) ); ?>" required class="regular-text" /></td>
						</tr>
					</table>

					<div class="cybevents-dsgvo-notice-box cybevents-dsgvo-notice-box--plain">
						<label class="cybevents-dsgvo-checkbox-wrap cybevents-dsgvo-checkbox-wrap--plain" for="datev_dsgvo_consent">
							<input type="checkbox" name="dsgvo_consent" id="datev_dsgvo_consent" value="1" required />
							<span class="cybevents-dsgvo-checkbox-label">
								<strong><?php esc_html_e( 'Bestätigung für den Export von Debitorendaten:', 'wm-cyber-events-core' ); ?></strong>
								<?php esc_html_e( 'Ich bestätige, dass der Export von Finanz- und Rechnungsempfängerdaten personenbezogene Daten enthält und ausschließlich zur gesetzlich vorgeschriebenen Buchführung und steuerlichen Erfassung an die autorisierte Steuerkanzlei weitergeleitet wird.', 'wm-cyber-events-core' ); ?>
							</span>
						</label>
					</div>

					<?php submit_button( __( 'DATEV EXTF Buchungsstapel (.csv) herunterladen', 'wm-cyber-events-core' ), 'primary' ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	/**
	 * Audit Log View (GDPR / Compliance).
	 */
	public static function render_audit_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unzureichende Berechtigungen.', 'wm-cyber-events-core' ) );
		}

		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$logs = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cybevents_audit_log ORDER BY id DESC LIMIT %d", 100 ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		?>
		<div class="wrap wm-admin cybevents-admin-wrap">
			<header class="wm-admin-header cybevents-enterprise-banner">
				<div class="cybevents-banner-content">
					<div class="cybevents-banner-title">
						<h1>
							<span class="dashicons dashicons-shield-alt cybevents-banner-icon" aria-hidden="true"></span>
							<span><?php esc_html_e( 'Audit-Protokoll', 'wm-cyber-events-core' ); ?></span>
						</h1>
						<p><?php esc_html_e( 'Verketteter Prüfpfad aller sicherheitsrelevanten Vorgänge, Double Opt-Ins, Stornierungen und IDOR-Abwehrmaßnahmen.', 'wm-cyber-events-core' ); ?></p>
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

			<?php self::render_nav_tabs( 'cybevents-audit-log' ); ?>

			<?php
			// Measured on page load. Until this release the table had no hash column at all.
			$audit_integrity = CyberEvents_Database::verify_audit_chain();
			?>
			<div class="notice notice-<?php echo $audit_integrity['valid'] ? 'success' : 'error'; ?> inline" style="margin: 12px 0;">
				<p>
					<strong>
						<?php
						$audit_label = $audit_integrity['valid']
							? sprintf(
								/* translators: 1: entries verified by content, 2: pseudonymised entries */
								__( 'Audit-Kette integer — %1$d Einträge inhaltlich geprüft, %2$d pseudonymisiert (nur Kettenposition prüfbar).', 'wm-cyber-events-core' ),
								(int) $audit_integrity['checked'],
								(int) $audit_integrity['pseudonymized']
							)
							: __( 'Audit-Kette NICHT integer', 'wm-cyber-events-core' );
						echo esc_html( $audit_label );
						?>
					</strong>
				</p>
				<?php if ( ! $audit_integrity['valid'] ) : ?>
					<p><?php echo esc_html( (string) $audit_integrity['error'] ); ?></p>
				<?php endif; ?>
				<?php if ( $audit_integrity['unchained_legacy'] > 0 ) : ?>
					<p>
						<?php
						/* translators: %d: number of audit entries recorded before the chain existed */
						$legacy_text = __( '%d Eintrag/Einträge stammen aus der Zeit vor der Verkettung und tragen keine prüfbare Signatur. Sie gelten als ungeprüft, nicht als integer.', 'wm-cyber-events-core' );
						echo esc_html( sprintf( $legacy_text, (int) $audit_integrity['unchained_legacy'] ) );
						?>
					</p>
				<?php endif; ?>
				<?php if ( ! in_array( $audit_integrity['key_source'], array( 'wp-config', 'wp-config-dedicated' ), true ) ) : ?>
					<p><?php esc_html_e( 'AUTH_KEY ist nicht definiert: der Kettenschlüssel stammt aus der Datenbank — also von dort, wo ein Angreifer ohnehin schreiben würde. Setzen Sie AUTH_KEY in der wp-config.php.', 'wm-cyber-events-core' ); ?></p>
				<?php endif; ?>
			</div>

			<div class="cybevents-table-wrap">
				<table class="cybevents-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Zeitpunkt', 'wm-cyber-events-core' ); ?></th>
							<th><?php esc_html_e( 'Ereignistyp', 'wm-cyber-events-core' ); ?></th>
							<th><?php esc_html_e( 'Referenz-ID', 'wm-cyber-events-core' ); ?></th>
							<th><?php esc_html_e( 'IP-Adresse', 'wm-cyber-events-core' ); ?></th>
							<th><?php esc_html_e( 'Audit-Details (JSON)', 'wm-cyber-events-core' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $logs ) ) : ?>
							<tr><td colspan="5"><?php esc_html_e( 'Keine Log-Einträge vorhanden.', 'wm-cyber-events-core' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $logs as $l ) : ?>
								<?php
								$type_cls = 'cybevents-badge--free';
								if ( strpos( $l->event_type, 'blocked' ) !== false || strpos( $l->event_type, 'failed' ) !== false ) {
									$type_cls = 'cybevents-badge--cancelled';
								} elseif ( strpos( $l->event_type, 'confirmed' ) !== false || strpos( $l->event_type, 'created' ) !== false ) {
									$type_cls = 'cybevents-badge--confirmed';
								}
								?>
								<tr>
									<td><code><?php echo esc_html( $l->created_at ); ?></code></td>
									<td>
										<span class="cybevents-badge <?php echo esc_attr( $type_cls ); ?>">
											<?php echo esc_html( $l->event_type ); ?>
										</span>
									</td>
									<td>#<?php echo esc_html( $l->object_id ); ?></td>
									<td><code><?php echo esc_html( $l->ip_address ); ?></code></td>
									<td><code><?php echo esc_html( $l->details ); ?></code></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}
}
