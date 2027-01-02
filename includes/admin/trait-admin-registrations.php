<?php
/**
 * Attendees and registrations management screen.
 *
 * Extracted verbatim from includes/class-admin.php (P2-07 partition, 2027-01-02).
 *
 * @package CyberEvents
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait CyberEvents_Admin_Registrations_Trait {

	/**
	 * Attendees / Registrations Studio Page.
	 */
	public static function render_registrations_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Unzureichende Berechtigungen.', 'wm-cyber-events-core' ) );
		}

		if ( isset( $_GET['updated'] ) ) {
			echo '<div class="notice notice-success is-dismissible" style="margin-top: 15px;"><p><strong>' . esc_html__( 'Teilnehmerdaten erfolgreich aktualisiert!', 'wm-cyber-events-core' ) . '</strong> ' . esc_html__( 'Die Registrierungsdaten und der Status wurden in der Datenbank gespeichert.', 'wm-cyber-events-core' ) . '</p></div>';
		}
		if ( isset( $_GET['deleted'] ) ) {
			echo '<div class="notice notice-success is-dismissible" style="margin-top: 15px;"><p><strong>' . esc_html__( 'Teilnehmer gelöscht!', 'wm-cyber-events-core' ) . '</strong> ' . esc_html__( 'Die Registrierung und alle zugehörigen Session-Buchungen wurden entfernt.', 'wm-cyber-events-core' ) . '</p></div>';
		}
		if ( isset( $_GET['checkin_toggled'] ) ) {
			echo '<div class="notice notice-success is-dismissible" style="margin-top: 15px;"><p><strong>' . esc_html__( 'Check-In Status aktualisiert!', 'wm-cyber-events-core' ) . '</strong> ' . esc_html__( 'Der Anwesenheitsstatus des Teilnehmers wurde umgeschaltet.', 'wm-cyber-events-core' ) . '</p></div>';
		}
		if ( isset( $_GET['doi_confirmed'] ) ) {
			echo '<div class="notice notice-success is-dismissible" style="margin-top: 15px;"><p><strong>' . esc_html__( 'Double Opt-In bestätigt!', 'wm-cyber-events-core' ) . '</strong> ' . esc_html__( 'Die Registrierung wurde manuell als bestätigt markiert.', 'wm-cyber-events-core' ) . '</p></div>';
		}

		global $wpdb;

		$filter_event_id    = absint( $_GET['event_id'] ?? 0 );
		$filter_event_title = '';

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$all_events = $wpdb->get_results( $wpdb->prepare( "SELECT id, title FROM {$wpdb->prefix}cybevents_events WHERE id > %d ORDER BY title ASC", 0 ) );

		if ( $filter_event_id ) {
			$filter_event_title = $wpdb->get_var( $wpdb->prepare( "SELECT title FROM {$wpdb->prefix}cybevents_events WHERE id = %d", $filter_event_id ) );
			$records            = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT r.*, e.title as event_title, i.zugferd_xml, i.gross_amount,
					(SELECT COUNT(*) FROM {$wpdb->prefix}cybevents_registration_sessions s WHERE s.registration_id = r.id) as session_count
					FROM {$wpdb->prefix}cybevents_registrations r
					LEFT JOIN {$wpdb->prefix}cybevents_events e ON e.id = r.event_id
					LEFT JOIN {$wpdb->prefix}cybevents_invoices i ON i.invoice_number = r.invoice_number
					WHERE r.event_id = %d
					ORDER BY r.id DESC LIMIT 200",
					$filter_event_id
				)
			);
		} else {
			$records = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT r.*, e.title as event_title, i.zugferd_xml, i.gross_amount,
					(SELECT COUNT(*) FROM {$wpdb->prefix}cybevents_registration_sessions s WHERE s.registration_id = r.id) as session_count
					FROM {$wpdb->prefix}cybevents_registrations r
					LEFT JOIN {$wpdb->prefix}cybevents_events e ON e.id = r.event_id
					LEFT JOIN {$wpdb->prefix}cybevents_invoices i ON i.invoice_number = r.invoice_number
					ORDER BY r.id DESC LIMIT %d",
					200
				)
			);
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$export_url = wp_nonce_url( admin_url( 'admin.php?page=cybevents-registrations&action=export_csv' ), 'cybevents_export_csv' );
		?>
		<div class="wrap wm-admin cybevents-admin-wrap">
			<header class="wm-admin-header cybevents-enterprise-banner">
				<div class="cybevents-banner-content">
					<div class="cybevents-banner-title">
						<h1>
							<span class="dashicons dashicons-tickets-alt cybevents-banner-icon" aria-hidden="true"></span>
							<span><?php esc_html_e( 'Teilnehmer & Buchungsmanagement', 'wm-cyber-events-core' ); ?></span>
						</h1>
						<p><?php esc_html_e( 'Alle Anmeldungen mit Double-Opt-in-Status, Session-Buchungen und Rechnungen.', 'wm-cyber-events-core' ); ?></p>
					</div>
					<div>
						<button type="button" id="cybevents-btn-open-export" class="cybevents-btn-enterprise">
							<?php esc_html_e( 'Namensschilder / Teilnehmerliste (CSV)', 'wm-cyber-events-core' ); ?>
						</button>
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

			<?php self::render_nav_tabs( 'cybevents-registrations' ); ?>

			<?php if ( $filter_event_id && $filter_event_title ) : ?>
				<div class="cybevents-filter-notice">
					<span><?php /* translators: 1: Event title, 2: Event ID */ echo esc_html( sprintf( __( 'Gefiltert nach Konferenz: "%1$s" (#%2$d)', 'wm-cyber-events-core' ), $filter_event_title, $filter_event_id ) ); ?></span>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=cybevents-registrations' ) ); ?>" class="button button-secondary"><?php esc_html_e( 'Filter aufheben', 'wm-cyber-events-core' ); ?></a>
				</div>
			<?php endif; ?>

			<!-- Filter & Live Search Bar -->
			<div class="cybevents-filter-bar">
				<div class="cybevents-filter-pills">
					<button class="cybevents-filter-pill is-active" data-status="all"><?php esc_html_e( 'Alle Teilnehmer', 'wm-cyber-events-core' ); ?></button>
					<button class="cybevents-filter-pill" data-status="confirmed"><?php esc_html_e( 'Bestätigt', 'wm-cyber-events-core' ); ?></button>
					<button class="cybevents-filter-pill" data-status="pending_doi"><?php esc_html_e( 'Ausstehend DOI', 'wm-cyber-events-core' ); ?></button>
					<button class="cybevents-filter-pill" data-status="cancelled"><?php esc_html_e( 'Storniert', 'wm-cyber-events-core' ); ?></button>
				</div>
				<div class="cybevents-search-box">
					<span class="dashicons dashicons-search cybevents-search-icon" aria-hidden="true"></span>
					<input type="text" id="cybevents-table-search" class="cybevents-search-input" placeholder="<?php esc_attr_e( 'Name, E-Mail oder Firma suchen...', 'wm-cyber-events-core' ); ?>" />
				</div>
			</div>

			<!-- Enterprise Table -->
			<div class="cybevents-table-wrap">
				<table class="cybevents-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Teilnehmer', 'wm-cyber-events-core' ); ?></th>
							<th><?php esc_html_e( 'Organisation / Firma', 'wm-cyber-events-core' ); ?></th>
							<th><?php esc_html_e( 'Status', 'wm-cyber-events-core' ); ?></th>
							<th><?php esc_html_e( 'Check-In', 'wm-cyber-events-core' ); ?></th>
							<th><?php esc_html_e( 'Sessions', 'wm-cyber-events-core' ); ?></th>
							<th><?php esc_html_e( 'Rechnung', 'wm-cyber-events-core' ); ?></th>
							<th><?php esc_html_e( 'Anmeldedatum', 'wm-cyber-events-core' ); ?></th>
							<th class="cybevents-th-actions"><?php esc_html_e( 'Aktionen', 'wm-cyber-events-core' ); ?></th>
						</tr>
					</thead>
					<tbody class="cybevents-table-body">
						<?php if ( empty( $records ) ) : ?>
							<tr><td colspan="8"><?php esc_html_e( 'Keine Registrierungen vorhanden.', 'wm-cyber-events-core' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $records as $r ) : ?>
								<?php
								// The row is embedded as JSON for the edit modal; the token hashes do not belong in the DOM.
								unset( $r->token_hash, $r->doi_token_hash );
								$initials           = strtoupper( mb_substr( $r->first_name, 0, 1 ) . mb_substr( $r->last_name, 0, 1 ) );
								$toggle_checkin_url = wp_nonce_url(
									admin_url( 'admin.php?page=cybevents-registrations&action=toggle_checkin&reg_id=' . $r->id . ( $filter_event_id ? '&event_id=' . $filter_event_id : '' ) ),
									'cybevents_toggle_checkin_' . $r->id
								);
								$delete_reg_url     = wp_nonce_url(
									admin_url( 'admin.php?page=cybevents-registrations&action=delete_reg&reg_id=' . $r->id . ( $filter_event_id ? '&event_id=' . $filter_event_id : '' ) ),
									'cybevents_delete_reg_' . $r->id
								);
								$confirm_doi_url    = wp_nonce_url(
									admin_url( 'admin.php?page=cybevents-registrations&action=confirm_doi&reg_id=' . $r->id . ( $filter_event_id ? '&event_id=' . $filter_event_id : '' ) ),
									'cybevents_confirm_doi_' . $r->id
								);
								?>
								<tr data-status="<?php echo esc_attr( $r->status ); ?>">
									<td>
										<div class="cybevents-user-cell">
											<div class="cybevents-avatar">
												<?php if ( ! empty( $r->avatar_url ) ) : ?>
													<img alt="<?php echo esc_attr( trim( $r->first_name . ' ' . $r->last_name ) ); ?>" src="<?php echo esc_url( $r->avatar_url ); ?>" />
												<?php else : ?>
													<span><?php echo esc_html( $initials ); ?></span>
												<?php endif; ?>
											</div>
											<div class="cybevents-user-info">
												<a href="#" class="cybevents-event-title-link cybevents-btn-edit-registration" data-registration="<?php echo esc_attr( wp_json_encode( $r ) ); ?>" title="<?php esc_attr_e( 'Teilnehmerdaten bearbeiten', 'wm-cyber-events-core' ); ?>">
													<strong><?php echo esc_html( $r->first_name . ' ' . $r->last_name ); ?></strong>
												</a>
												<span><?php echo esc_html( $r->email ); ?></span>
												<div class="row-actions">
													<span class="edit"><button type="button" class="button-link cybevents-btn-edit-registration" data-registration="<?php echo esc_attr( wp_json_encode( $r ) ); ?>"><?php esc_html_e( 'Bearbeiten', 'wm-cyber-events-core' ); ?></button> | </span>
													<span class="checkin"><a href="<?php echo esc_url( $toggle_checkin_url ); ?>"><?php echo 1 === (int) $r->checked_in ? esc_html__( 'Auschecken', 'wm-cyber-events-core' ) : esc_html__( 'Einchecken', 'wm-cyber-events-core' ); ?></a> | </span>
													<?php if ( 'pending_doi' === $r->status ) : ?>
														<span class="doi"><a href="<?php echo esc_url( $confirm_doi_url ); ?>"><?php esc_html_e( 'DOI bestätigen', 'wm-cyber-events-core' ); ?></a> | </span>
													<?php endif; ?>
													<span class="delete"><a href="<?php echo esc_url( $delete_reg_url ); ?>" class="cybevents-link-delete" onclick="return confirm('<?php echo esc_js( __( 'Möchten Sie diesen Teilnehmer wirklich unwiderruflich löschen?', 'wm-cyber-events-core' ) ); ?>');"><?php esc_html_e( 'Löschen', 'wm-cyber-events-core' ); ?></a></span>
												</div>
											</div>
										</div>
									</td>
									<td>
										<strong><?php echo esc_html( $r->company ?: '—' ); ?></strong>
										<?php if ( ! empty( $r->event_title ) ) : ?>
											<div class="cybevents-cell-note">
												<?php echo esc_html( $r->event_title ); ?>
											</div>
										<?php endif; ?>
									</td>
									<td>
										<span class="cybevents-badge cybevents-badge--<?php echo esc_attr( $r->status ); ?>">
											<?php echo esc_html( $r->status ); ?>
										</span>
									</td>
									<td>
										<a href="<?php echo esc_url( $toggle_checkin_url ); ?>" title="<?php esc_attr_e( 'Status umschalten', 'wm-cyber-events-core' ); ?>">
											<?php if ( 1 === (int) $r->checked_in ) : ?>
												<span class="cybevents-badge cybevents-badge--confirmed" title="<?php echo esc_attr( $r->checked_in_at ); ?>">
													<?php esc_html_e( 'Eingecheckt', 'wm-cyber-events-core' ); ?>
												</span>
											<?php else : ?>
												<span class="cybevents-badge cybevents-badge--free">
													<?php esc_html_e( 'Nicht vor Ort', 'wm-cyber-events-core' ); ?>
												</span>
											<?php endif; ?>
										</a>
									</td>
									<td>
										<span class="cybevents-badge cybevents-badge--free">
											<?php echo esc_html( $r->session_count ); ?> gebucht
										</span>
									</td>
									<td>
										<?php if ( ! empty( $r->invoice_number ) ) : ?>
											<div>
												<strong><?php echo esc_html( $r->invoice_number ); ?></strong>
												<?php if ( ! empty( $r->gross_amount ) ) : ?>
													<div class="cybevents-amount-ok"><?php echo esc_html( number_format( (float) $r->gross_amount, 2, ',', '.' ) ); ?> € (<?php echo esc_html( $r->payment_status ); ?>)</div>
												<?php endif; ?>
												<?php if ( ! empty( $r->zugferd_xml ) ) : ?>
													<button type="button" class="cybevents-btn-view-xml button button-small" data-xml="<?php echo esc_attr( $r->zugferd_xml ); ?>">
														<?php esc_html_e( 'Rechnungs-XML', 'wm-cyber-events-core' ); ?>
													</button>
												<?php endif; ?>
											</div>
										<?php else : ?>
											<span class="cybevents-cell-note"><?php esc_html_e( 'Kostenfrei / Keine', 'wm-cyber-events-core' ); ?></span>
										<?php endif; ?>
									</td>
									<td><?php echo esc_html( gmdate( 'd.m.Y H:i', strtotime( $r->created_at ) ) ); ?></td>
									<td class="cybevents-td-actions">
										<div class="cybevents-action-buttons">
											<button type="button" class="button button-small cybevents-btn-edit-registration" data-registration="<?php echo esc_attr( wp_json_encode( $r ) ); ?>" title="<?php esc_attr_e( 'Bearbeiten', 'wm-cyber-events-core' ); ?>">
												<?php esc_html_e( 'Edit', 'wm-cyber-events-core' ); ?>
											</button>
											<a href="<?php echo esc_url( $toggle_checkin_url ); ?>" class="button button-small" title="<?php echo 1 === (int) $r->checked_in ? esc_attr__( 'Auschecken', 'wm-cyber-events-core' ) : esc_attr__( 'Einchecken', 'wm-cyber-events-core' ); ?>"><span class="dashicons dashicons-tickets-alt" aria-hidden="true"></span><span class="screen-reader-text"><?php echo 1 === (int) $r->checked_in ? esc_html__( 'Auschecken', 'wm-cyber-events-core' ) : esc_html__( 'Einchecken', 'wm-cyber-events-core' ); ?></span></a>
											<a href="<?php echo esc_url( $delete_reg_url ); ?>" class="button button-small cybevents-btn-danger-text" title="<?php esc_attr_e( 'Löschen', 'wm-cyber-events-core' ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Möchten Sie diesen Teilnehmer wirklich löschen?', 'wm-cyber-events-core' ) ); ?>');"><span class="dashicons dashicons-trash" aria-hidden="true"></span><span class="screen-reader-text"><?php esc_html_e( 'Löschen', 'wm-cyber-events-core' ); ?></span></a>
										</div>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>

			<!-- Interactive Attendee Edit Modal -->
			<div class="cybevents-modal-backdrop" id="cybevents-registration-edit-modal" role="dialog" aria-modal="true" aria-labelledby="cybevents-reg-edit-modal-title">
				<div class="cybevents-modal-dialog">
					<div class="cybevents-modal-header">
						<h3 id="cybevents-reg-edit-modal-title"><?php esc_html_e( 'Teilnehmerdaten bearbeiten / Teilnehmerverwaltung', 'wm-cyber-events-core' ); ?></h3>
						<button type="button" class="cybevents-modal-close" id="cybevents-reg-edit-close" aria-label="<?php esc_attr_e( 'Schließen', 'wm-cyber-events-core' ); ?>">&times;</button>
					</div>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin.php?page=cybevents-registrations' ) ); ?>" enctype="multipart/form-data">
						<?php wp_nonce_field( 'cybevents_save_registration_action', 'cybevents_save_registration_nonce' ); ?>
						<input type="hidden" name="reg_id" id="edit_reg_id" value="0" />
						<input type="hidden" name="filter_event_id" value="<?php echo esc_attr( $filter_event_id ); ?>" />
						<div class="cybevents-modal-body">
							<div class="cybevents-modal-form-grid">
								<div class="cybevents-avatar-box">
									<div id="edit_reg_avatar_preview" class="cybevents-avatar cybevents-avatar--lg">
										<img id="edit_reg_avatar_img" src="" alt="" style="display: none;" />
										<span id="edit_reg_avatar_initials">?</span>
									</div>
									<div>
										<label for="edit_reg_avatar_file" class="cybevents-field-label"><?php esc_html_e( 'Profilfoto / Teilnehmer-Passbild (JPG, PNG, WebP · max. 5 MB):', 'wm-cyber-events-core' ); ?></label>
										<div class="cybevents-avatar-controls">
											<input type="file" id="edit_reg_avatar_file" name="avatar" accept="image/jpeg,image/png,image/webp" />
											<input type="hidden" id="edit_reg_avatar_url" name="avatar_url" value="" />
											<input type="hidden" id="edit_reg_delete_avatar" name="delete_avatar" value="0" />
											<button type="button" id="edit_reg_btn_delete_avatar" class="button button-link-delete cybevents-btn-danger-text" style="display: none;"><?php esc_html_e( 'Foto entfernen', 'wm-cyber-events-core' ); ?></button>
										</div>
									</div>
								</div>
								<div>
									<label for="edit_reg_first_name" class="cybevents-field-label"><?php esc_html_e( 'Vorname:', 'wm-cyber-events-core' ); ?></label>
									<input type="text" id="edit_reg_first_name" name="first_name" required class="widefat" />
								</div>
								<div>
									<label for="edit_reg_last_name" class="cybevents-field-label"><?php esc_html_e( 'Nachname:', 'wm-cyber-events-core' ); ?></label>
									<input type="text" id="edit_reg_last_name" name="last_name" required class="widefat" />
								</div>
								<div class="cybevents-field--full">
									<label for="edit_reg_email" class="cybevents-field-label"><?php esc_html_e( 'E-Mail-Adresse:', 'wm-cyber-events-core' ); ?></label>
									<input type="email" id="edit_reg_email" name="email" required class="widefat" />
								</div>
								<div class="cybevents-field--full">
									<label for="edit_reg_company" class="cybevents-field-label"><?php esc_html_e( 'Organisation / Firma / Behörde:', 'wm-cyber-events-core' ); ?></label>
									<input type="text" id="edit_reg_company" name="company" class="widefat" />
								</div>
								<div class="cybevents-field--full">
									<label for="edit_reg_event_id" class="cybevents-field-label"><?php esc_html_e( 'Zugewiesene Konferenz:', 'wm-cyber-events-core' ); ?></label>
									<select id="edit_reg_event_id" name="event_id" class="widefat">
										<?php if ( ! empty( $all_events ) ) : ?>
											<?php foreach ( $all_events as $ev_item ) : ?>
												<option value="<?php echo esc_attr( $ev_item->id ); ?>"><?php echo esc_html( $ev_item->title ); ?> (#<?php echo esc_html( $ev_item->id ); ?>)</option>
											<?php endforeach; ?>
										<?php endif; ?>
									</select>
								</div>
								<div>
									<label for="edit_reg_status" class="cybevents-field-label"><?php esc_html_e( 'Anmeldestatus:', 'wm-cyber-events-core' ); ?></label>
									<select id="edit_reg_status" name="status" class="widefat">
										<option value="confirmed"><?php esc_html_e( 'Bestätigt (Confirmed)', 'wm-cyber-events-core' ); ?></option>
										<option value="pending_doi"><?php esc_html_e( 'Ausstehend (Pending DOI)', 'wm-cyber-events-core' ); ?></option>
										<option value="cancelled"><?php esc_html_e( 'Storniert (Cancelled)', 'wm-cyber-events-core' ); ?></option>
										<option value="bounced"><?php esc_html_e( 'Unzustellbar (Bounced)', 'wm-cyber-events-core' ); ?></option>
									</select>
								</div>
								<div>
									<label for="edit_reg_checked_in" class="cybevents-field-label"><?php esc_html_e( 'Check-In Status (Vor Ort):', 'wm-cyber-events-core' ); ?></label>
									<select id="edit_reg_checked_in" name="checked_in" class="widefat">
										<option value="0"><?php esc_html_e( 'Nein / Nicht vor Ort', 'wm-cyber-events-core' ); ?></option>
										<option value="1"><?php esc_html_e( 'Ja / Eingecheckt', 'wm-cyber-events-core' ); ?></option>
									</select>
								</div>
								<div>
									<label for="edit_reg_invoice_number" class="cybevents-field-label"><?php esc_html_e( 'Rechnungsnummer:', 'wm-cyber-events-core' ); ?></label>
									<input type="text" id="edit_reg_invoice_number" name="invoice_number" class="widefat" />
								</div>
								<div>
									<label for="edit_reg_payment_status" class="cybevents-field-label"><?php esc_html_e( 'Zahlungsstatus:', 'wm-cyber-events-core' ); ?></label>
									<select id="edit_reg_payment_status" name="payment_status" class="widefat">
										<option value="free"><?php esc_html_e( 'Kostenfrei (Free)', 'wm-cyber-events-core' ); ?></option>
										<option value="pending"><?php esc_html_e( 'Ausstehend (Pending)', 'wm-cyber-events-core' ); ?></option>
										<option value="paid"><?php esc_html_e( 'Bezahlt (Paid)', 'wm-cyber-events-core' ); ?></option>
										<option value="refunded"><?php esc_html_e( 'Erstattet (Refunded)', 'wm-cyber-events-core' ); ?></option>
									</select>
								</div>
								<div class="cybevents-check-row">
									<label class="cybevents-check-label">
										<input type="checkbox" id="edit_reg_consent_privacy" name="consent_privacy" value="1" />
										<?php esc_html_e( 'DSGVO-Datenschutz zugestimmt', 'wm-cyber-events-core' ); ?>
									</label>
									<label class="cybevents-check-label">
										<input type="checkbox" id="edit_reg_consent_photo" name="consent_photo" value="1" />
										<?php esc_html_e( 'Foto- & Videoaufnahmen zugestimmt', 'wm-cyber-events-core' ); ?>
									</label>
								</div>
							</div>
						</div>
						<div class="cybevents-modal-footer">
							<button type="button" class="button button-secondary" id="cybevents-reg-edit-cancel"><?php esc_html_e( 'Abbrechen', 'wm-cyber-events-core' ); ?></button>
							<button type="submit" class="button button-primary"><?php esc_html_e( 'Änderungen speichern', 'wm-cyber-events-core' ); ?></button>
						</div>
					</form>
				</div>
			</div>

			<!-- DSGVO Compliance Export Confirmation Modal -->
			<div id="cybevents-export-modal" class="cybevents-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="cybevents-export-modal-title">
				<div class="cybevents-modal">
					<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
						<input type="hidden" name="page" value="cybevents-registrations" />
						<input type="hidden" name="action" value="export_csv" />
						<?php wp_nonce_field( 'cybevents_export_csv' ); ?>

						<div class="cybevents-modal-header">
							<h3 id="cybevents-export-modal-title"><?php esc_html_e( 'DSGVO-Datenschutz & Export-Einverständnis', 'wm-cyber-events-core' ); ?></h3>
							<button type="button" id="cybevents-export-modal-close" class="cybevents-modal-close" aria-label="<?php esc_attr_e( 'Schließen', 'wm-cyber-events-core' ); ?>">&times;</button>
						</div>

						<div class="cybevents-modal-body-html">
							<div class="cybevents-dsgvo-notice-box">
								<div class="cybevents-dsgvo-notice-title">
									<span class="dashicons dashicons-warning" aria-hidden="true"></span>
									<span><?php esc_html_e( 'Schutz personenbezogener Daten (Art. 4 & 5 DSGVO)', 'wm-cyber-events-core' ); ?></span>
								</div>
								<p><?php esc_html_e( 'Dieser Export generiert eine CSV-Datei mit schutzwürdigen personenbezogenen Teilnehmerdaten (Vollständige Namen, Firmen, geschäftliche E-Mail-Adressen, Rechnungsreferenzen und Check-In-Status).', 'wm-cyber-events-core' ); ?></p>
								<ul class="cybevents-dsgvo-list">
									<li><strong><?php esc_html_e( 'Zweckbindung (Art. 5 Abs. 1 lit. b DSGVO):', 'wm-cyber-events-core' ); ?></strong> <?php esc_html_e( 'Die Daten dürfen ausschließlich zur operativen Durchführung der Veranstaltung (z. B. Namensschilddruck, Akkreditierung am Einlass) genutzt werden.', 'wm-cyber-events-core' ); ?></li>
									<li><strong><?php esc_html_e( 'Vertraulichkeit & Schutz (Art. 5 Abs. 1 lit. f DSGVO):', 'wm-cyber-events-core' ); ?></strong> <?php esc_html_e( 'Eine Weitergabe an unbefugte Dritte oder Speicherung auf unverschlüsselten Mobilgeräten ist untersagt.', 'wm-cyber-events-core' ); ?></li>
									<li><strong><?php esc_html_e( 'Löschpflicht (Art. 17 DSGVO):', 'wm-cyber-events-core' ); ?></strong> <?php esc_html_e( 'Nach Abschluss der Konferenz ist die exportierte lokale Datei unverzüglich und datenschutzkonform zu löschen.', 'wm-cyber-events-core' ); ?></li>
								</ul>
							</div>

							<label class="cybevents-dsgvo-checkbox-wrap" for="cybevents-dsgvo-export-consent">
								<input type="checkbox" id="cybevents-dsgvo-export-consent" name="dsgvo_consent" value="1" required />
								<span class="cybevents-dsgvo-checkbox-label">
									<strong><?php esc_html_e( 'Ich bestätige das DSGVO-Einverständnis:', 'wm-cyber-events-core' ); ?></strong>
									<?php esc_html_e( 'Ich nehme zur Kenntnis, dass dieser Export vertrauliche personenbezogene Daten enthält. Ich verpflichte mich zur zweckgebundenen, sorgfältigen Verarbeitung und zur strikten Einhaltung der gesetzlichen Datenschutzanforderungen.', 'wm-cyber-events-core' ); ?>
								</span>
							</label>
						</div>

						<div class="cybevents-modal-footer">
							<button type="button" id="cybevents-btn-cancel-export" class="cybevents-btn-secondary">
								<?php esc_html_e( 'Abbrechen', 'wm-cyber-events-core' ); ?>
							</button>
							<button type="submit" id="cybevents-btn-confirm-export" class="cybevents-btn-enterprise" disabled>
								<?php esc_html_e( 'CSV-Export jetzt sicher herunterladen', 'wm-cyber-events-core' ); ?>
							</button>
						</div>
					</form>
				</div>
			</div>

			<!-- Invoice XML modal viewer -->
			<div id="cybevents-xml-modal" class="cybevents-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="cybevents-xml-modal-title">
				<div class="cybevents-modal">
					<div class="cybevents-modal-header">
						<h3 id="cybevents-xml-modal-title"><?php esc_html_e( 'Rechnungs-XML (CII, EN 16931)', 'wm-cyber-events-core' ); ?></h3>
						<button type="button" id="cybevents-xml-modal-close" class="cybevents-modal-close" aria-label="<?php esc_attr_e( 'Schließen', 'wm-cyber-events-core' ); ?>">&times;</button>
					</div>
					<pre id="cybevents-xml-content" class="cybevents-modal-body"></pre>
					<div class="cybevents-modal-footer">
						<button type="button" id="cybevents-btn-copy-xml" class="cybevents-btn-enterprise">
							<?php esc_html_e( 'XML in Zwischenablage kopieren', 'wm-cyber-events-core' ); ?>
						</button>
					</div>
				</div>
			</div>
		</div>
		<?php
	}
}
