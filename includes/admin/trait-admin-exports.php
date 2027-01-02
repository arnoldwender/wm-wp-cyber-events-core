<?php
/**
 * Admin export and form pre-dispatch handlers (CSV, DATEV, CRUD actions).
 *
 * Extracted verbatim from includes/class-admin.php (P2-07 partition, 2027-01-02).
 *
 * @package CyberEvents
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

trait CyberEvents_Admin_Exports_Trait {

	/**
	 * Sanitize CSV cell against Formula Injection / DDE attacks (CWE-1236).
	 *
	 * @param mixed $value Cell content.
	 * @return string Neutralized cell string.
	 */
	public static function sanitize_csv_cell( $value ) {
		$str = (string) $value;
		if ( preg_match( '/^[=+\-@\t\r]/', $str ) ) {
			return "'" . $str;
		}
		return $str;
	}

	/**
	 * Pre-dispatch handler for file downloads and exports (admin_init).
	 *
	 * Ensures raw CSV and DATEV exports send HTTP headers before WordPress starts HTML output,
	 * while enforcing strict DSGVO compliance and audit logging.
	 */
	public static function handle_export_actions() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// 1. Handle Attendee List CSV Export
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['page'], $_GET['action'] ) && 'cybevents-registrations' === $_GET['page'] && 'export_csv' === $_GET['action'] ) {
			check_admin_referer( 'cybevents_export_csv' );

			if ( empty( $_GET['dsgvo_consent'] ) || '1' !== (string) $_GET['dsgvo_consent'] ) {
				wp_die(
					'<h1>' . esc_html__( 'DSGVO-Einverständnis erforderlich', 'wm-cyber-events-core' ) . '</h1>' .
					'<p>' . esc_html__( 'Dieser Export enthält schutzbedürftige personenbezogene Daten gemäß Art. 4 Nr. 1 DSGVO. Sie müssen vor dem Herunterladen bestätigen, dass Sie die Daten vertraulich behandeln, zweckgebunden verarbeiten und nach der Veranstaltung datenschutzkonform löschen.', 'wm-cyber-events-core' ) . '</p>' .
					'<p><a href="' . esc_url( admin_url( 'admin.php?page=cybevents-registrations' ) ) . '" class="button button-primary">' . esc_html__( 'Zurück zum Buchungsmanagement', 'wm-cyber-events-core' ) . '</a></p>',
					esc_html__( 'DSGVO-Schutz', 'wm-cyber-events-core' ),
					array( 'response' => 403 )
				);
			}

			CyberEvents_Database::log_audit(
				'dsgvo_csv_export_authorized',
				0,
				get_current_user_id(),
				'Teilnehmerdaten-Export (CSV) durch Admin autorisiert unter Bestätigung der DSGVO-Vertraulichkeitspflicht.'
			);

			self::export_attendees_csv();
		}

		// 2. Handle DATEV EXTF Export
		if ( isset( $_POST['cybevents_datev_nonce'] ) && check_admin_referer( 'cybevents_datev_action', 'cybevents_datev_nonce' ) ) {
			$date_from = sanitize_text_field( wp_unslash( $_POST['date_from'] ?? '' ) );
			$date_to   = sanitize_text_field( wp_unslash( $_POST['date_to'] ?? '' ) );

			if ( empty( $_POST['dsgvo_consent'] ) || '1' !== (string) $_POST['dsgvo_consent'] ) {
				wp_die(
					'<h1>' . esc_html__( 'DSGVO-Einverständnis erforderlich', 'wm-cyber-events-core' ) . '</h1>' .
					'<p>' . esc_html__( 'Der Export von Finanz- und Debitorendaten erfordert die Bestätigung, dass die Daten vertraulich und nur für die Buchhaltung verwendet werden.', 'wm-cyber-events-core' ) . '</p>' .
					'<p><a href="' . esc_url( admin_url( 'admin.php?page=cybevents-datev-export' ) ) . '" class="button button-primary">' . esc_html__( 'Zurück zum DATEV Studio', 'wm-cyber-events-core' ) . '</a></p>',
					esc_html__( 'DSGVO-Schutz', 'wm-cyber-events-core' ),
					array( 'response' => 403 )
				);
			}

			if ( ! empty( $date_from ) && ! empty( $date_to ) ) {
				CyberEvents_Database::log_audit(
					'dsgvo_datev_export_authorized',
					0,
					get_current_user_id(),
					sprintf( 'DATEV EXTF Export Zeitraum %s bis %s autorisiert unter DSGVO-Bestätigung.', $date_from, $date_to )
				);

				$csv = CyberEvents_DATEV_Exporter::generate_export( $date_from, $date_to );
				if ( is_wp_error( $csv ) ) {
					wp_die(
						'<p>' . esc_html( $csv->get_error_message() ) . '</p><p><a href="' . esc_url( admin_url( 'admin.php?page=cybevents-datev-export' ) ) . '" class="button button-primary">' . esc_html__( 'Zurück zum DATEV Studio', 'wm-cyber-events-core' ) . '</a></p>',
						esc_html__( 'DATEV-Export', 'wm-cyber-events-core' ),
						array( 'response' => 400 )
					);
				}

				header( 'Content-Type: text/csv; charset=windows-1252' );
				header( 'Content-Disposition: attachment; filename=EXTF_Buchungsstapel_' . gmdate( 'Ymd_His' ) . '.csv' );
				header( 'X-Content-Type-Options: nosniff' );
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a CSV download, not HTML.
				echo CyberEvents_DATEV_Exporter::to_windows_1252( $csv );
				exit;
			}
		}
		// 3. Handle Save Event (Dashboard Quick-Edit / Create)
		if ( isset( $_POST['cybevents_save_event_nonce'] ) && check_admin_referer( 'cybevents_save_event_action', 'cybevents_save_event_nonce' ) ) {
			global $wpdb;
			$event_id     = absint( $_POST['event_id'] ?? 0 );
			$wp_post_id   = absint( $_POST['wp_post_id'] ?? 0 );
			$title        = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) );
			$slug         = sanitize_title( wp_unslash( $_POST['slug'] ?? '' ) );
			$location     = sanitize_text_field( wp_unslash( $_POST['location'] ?? '' ) );
			$start_date   = sanitize_text_field( wp_unslash( $_POST['start_date'] ?? '' ) );
			$end_date     = sanitize_text_field( wp_unslash( $_POST['end_date'] ?? '' ) );
			$max_capacity = absint( $_POST['max_capacity'] ?? 500 );
			$ticket_price = (float) ( $_POST['ticket_price'] ?? 0.00 );
			$is_paid      = ! empty( $_POST['is_paid'] ) ? 1 : 0;
			$status       = in_array( $_POST['status'] ?? '', array( 'active', 'draft', 'archived' ), true ) ? $_POST['status'] : 'active';

			if ( ! empty( $title ) ) {
				// Normalize datetime strings (e.g. from 2026-10-15T09:00 to 2026-10-15 09:00:00)
				if ( strpos( $start_date, 'T' ) !== false ) {
					$start_date = str_replace( 'T', ' ', $start_date ) . ':00';
				}
				if ( strpos( $end_date, 'T' ) !== false ) {
					$end_date = str_replace( 'T', ' ', $end_date ) . ':00';
				}

				// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				if ( ! $wp_post_id && $event_id ) {
					$wp_post_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT wp_post_id FROM {$wpdb->prefix}cybevents_events WHERE id = %d", $event_id ) );
				}
				// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

				$post_status = ( 'active' === $status ) ? 'publish' : 'draft';

				if ( $wp_post_id && get_post( $wp_post_id ) ) {
					wp_update_post(
						array(
							'ID'          => $wp_post_id,
							'post_title'  => $title,
							'post_name'   => $slug ?: sanitize_title( $title ),
							'post_status' => $post_status,
						)
					);
				} else {
					$wp_post_id = wp_insert_post(
						array(
							'post_title'   => $title,
							'post_name'    => $slug ?: sanitize_title( $title ),
							'post_status'  => $post_status,
							'post_type'    => 'cybevent',
							'post_content' => '<!-- wp:wm-cyber-events/event-hero {"eventId":' . $event_id . '} /-->',
						)
					);
				}

				if ( $wp_post_id && ! is_wp_error( $wp_post_id ) ) {
					update_post_meta( $wp_post_id, '_cybevents_location', $location );
					update_post_meta( $wp_post_id, '_cybevents_start_date', $start_date );
					update_post_meta( $wp_post_id, '_cybevents_end_date', $end_date );
					update_post_meta( $wp_post_id, '_cybevents_max_capacity', $max_capacity );
					update_post_meta( $wp_post_id, '_cybevents_ticket_price', $ticket_price );
					update_post_meta( $wp_post_id, '_cybevents_is_paid', $is_paid );
				}

				$data = array(
					'wp_post_id'   => $wp_post_id,
					'title'        => $title,
					'slug'         => $slug ?: sanitize_title( $title ),
					'location'     => $location,
					'start_date'   => $start_date ?: current_time( 'mysql' ),
					'end_date'     => $end_date ?: current_time( 'mysql' ),
					'max_capacity' => $max_capacity,
					'ticket_price' => $ticket_price,
					'is_paid'      => $is_paid,
					'status'       => $status,
				);

				// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				if ( $event_id ) {
					$wpdb->update( "{$wpdb->prefix}cybevents_events", $data, array( 'id' => $event_id ) );
					CyberEvents_Database::log_audit( 'event_updated', $event_id, get_current_user_id(), sprintf( 'Veranstaltung #%d ("%s") im Admin-Dashboard aktualisiert.', $event_id, $title ) );
				} else {
					$wpdb->insert( "{$wpdb->prefix}cybevents_events", $data );
					$event_id = (int) $wpdb->insert_id;
					CyberEvents_Database::log_audit( 'event_created', $event_id, get_current_user_id(), sprintf( 'Neue Veranstaltung #%d ("%s") im Admin-Dashboard angelegt.', $event_id, $title ) );
				}
				// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

				wp_safe_redirect( admin_url( 'admin.php?page=cybevents-dashboard&updated=1' ) );
				exit;
			}
		}

		// 4. Handle Delete Event
		if ( isset( $_GET['page'], $_GET['action'], $_GET['event_id'] ) && 'cybevents-dashboard' === $_GET['page'] && 'delete_event' === $_GET['action'] ) {
			$event_id = absint( $_GET['event_id'] );
			check_admin_referer( 'cybevents_delete_event_' . $event_id );

			global $wpdb;
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wp_post_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT wp_post_id FROM {$wpdb->prefix}cybevents_events WHERE id = %d", $event_id ) );
			if ( $wp_post_id ) {
				wp_trash_post( $wp_post_id );
			}

			$wpdb->delete( "{$wpdb->prefix}cybevents_events", array( 'id' => $event_id ), array( '%d' ) );
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			CyberEvents_Database::log_audit( 'event_deleted', $event_id, get_current_user_id(), sprintf( 'Veranstaltung #%d gelöscht.', $event_id ) );

			wp_safe_redirect( admin_url( 'admin.php?page=cybevents-dashboard&deleted=1' ) );
			exit;
		}

		// 5. Handle Save Registration (Edit Attendee Modal)
		if ( isset( $_POST['cybevents_save_registration_nonce'] ) && check_admin_referer( 'cybevents_save_registration_action', 'cybevents_save_registration_nonce' ) ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Unzureichende Berechtigungen.', 'wm-cyber-events-core' ) );
			}

			global $wpdb;
			$reg_id         = absint( $_POST['reg_id'] ?? 0 );
			$event_id       = absint( $_POST['event_id'] ?? 0 );
			$first_name     = sanitize_text_field( wp_unslash( $_POST['first_name'] ?? '' ) );
			$last_name      = sanitize_text_field( wp_unslash( $_POST['last_name'] ?? '' ) );
			$email          = sanitize_email( wp_unslash( $_POST['email'] ?? '' ) );
			$company        = sanitize_text_field( wp_unslash( $_POST['company'] ?? '' ) );
			$posted_status  = sanitize_key( wp_unslash( $_POST['status'] ?? '' ) );
			$checked_in     = ! empty( $_POST['checked_in'] ) ? 1 : 0;
			$posted_payment = sanitize_key( wp_unslash( $_POST['payment_status'] ?? '' ) );
			$invoice_number = sanitize_text_field( wp_unslash( $_POST['invoice_number'] ?? '' ) );
			$consent_priv   = ! empty( $_POST['consent_privacy'] ) ? 1 : 0;
			$consent_photo  = ! empty( $_POST['consent_photo'] ) ? 1 : 0;

			if ( $reg_id && ! empty( $first_name ) && ! empty( $last_name ) && is_email( $email ) ) {
				// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$old_reg = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cybevents_registrations WHERE id = %d", $reg_id ) );
				// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

				if ( $old_reg ) {
					// A value the form does not know keeps what is stored. Until 2026-09-15 it became
					// 'confirmed' and 'free', and the status select had no 'bounced', so saving a bounced
					// registration in the modal confirmed it.
					$status         = in_array( $posted_status, array( 'confirmed', 'pending_doi', 'cancelled', 'bounced' ), true ) ? $posted_status : (string) $old_reg->status;
					$payment_status = in_array( $posted_payment, array( 'free', 'pending', 'paid', 'refunded' ), true ) ? $posted_payment : (string) $old_reg->payment_status;

					$checked_in_at = $old_reg->checked_in_at;
					if ( 1 === $checked_in && 0 === (int) $old_reg->checked_in ) {
						$checked_in_at = current_time( 'mysql' );
					} elseif ( 0 === $checked_in ) {
						$checked_in_at = null;
					}

					$doi_confirmed_at = $old_reg->doi_confirmed_at;
					if ( 'confirmed' === $status && 'pending_doi' === $old_reg->status && empty( $doi_confirmed_at ) ) {
						$doi_confirmed_at = current_time( 'mysql' );
					}

					$update_data = array(
						'event_id'         => $event_id ?: (int) $old_reg->event_id,
						'first_name'       => $first_name,
						'last_name'        => $last_name,
						'email'            => $email,
						'company'          => $company,
						'status'           => $status,
						'checked_in'       => $checked_in,
						'checked_in_at'    => $checked_in_at,
						'doi_confirmed_at' => $doi_confirmed_at,
						'payment_status'   => $payment_status,
						'invoice_number'   => $invoice_number,
						'consent_privacy'  => $consent_priv,
						'consent_photo'    => $consent_photo,
					);

					// Handle avatar update / delete / upload
					if ( ! empty( $_POST['delete_avatar'] ) ) {
						$update_data['avatar_url'] = '';
					} elseif ( ! empty( $_FILES['avatar']['name'] ) && ! empty( $_FILES['avatar']['tmp_name'] ) ) {
						$upload_res = CyberEvents_Database::handle_avatar_upload( $_FILES['avatar'] );
						if ( ! empty( $upload_res ) && ! is_wp_error( $upload_res ) && is_string( $upload_res ) ) {
							$update_data['avatar_url'] = $upload_res;
						}
					} elseif ( isset( $_POST['avatar_url'] ) ) {
						$update_data['avatar_url'] = esc_url_raw( wp_unslash( $_POST['avatar_url'] ) );
					}

					// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
					$wpdb->update(
						$wpdb->prefix . 'cybevents_registrations',
						$update_data,
						array( 'id' => $reg_id )
					);
					// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

					CyberEvents_Database::log_audit(
						'registration_updated',
						$reg_id,
						get_current_user_id(),
						sprintf( 'Teilnehmerdaten für #%d im Admin-Panel aktualisiert.', $reg_id )
					);

					$redirect_url = add_query_arg(
						array(
							'page'    => 'cybevents-registrations',
							'updated' => '1',
						),
						admin_url( 'admin.php' )
					);
					if ( ! empty( $_POST['filter_event_id'] ) ) {
						$redirect_url = add_query_arg( 'event_id', absint( $_POST['filter_event_id'] ), $redirect_url );
					}
					wp_safe_redirect( $redirect_url );
					exit;
				}
			}
		}

		// 6. Handle Delete Registration
		if ( isset( $_GET['page'], $_GET['action'], $_GET['reg_id'] ) && 'cybevents-registrations' === $_GET['page'] && 'delete_reg' === $_GET['action'] ) {
			$reg_id = absint( $_GET['reg_id'] );
			check_admin_referer( 'cybevents_delete_reg_' . $reg_id );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Unzureichende Berechtigungen.', 'wm-cyber-events-core' ) );
			}

			global $wpdb;
			// Through the GDPR helper so the booked seats are released and the avatar file goes with
			// the row; until 2026-09-15 the mapping rows were deleted and the seats stayed counted.
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$reg_row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}cybevents_registrations WHERE id = %d", $reg_id ) );
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $reg_row ) {
				CyberEvents_GDPR_Manager::delete_registration( $reg_row );
			}

			CyberEvents_Database::log_audit( 'registration_deleted', $reg_id, get_current_user_id(), sprintf( 'Teilnehmer #%d gelöscht.', $reg_id ) );

			$redirect_url = admin_url( 'admin.php?page=cybevents-registrations&deleted=1' );
			if ( ! empty( $_GET['event_id'] ) ) {
				$redirect_url = add_query_arg( 'event_id', absint( $_GET['event_id'] ), $redirect_url );
			}
			wp_safe_redirect( $redirect_url );
			exit;
		}

		// 7. Handle Toggle Check-In
		if ( isset( $_GET['page'], $_GET['action'], $_GET['reg_id'] ) && 'cybevents-registrations' === $_GET['page'] && 'toggle_checkin' === $_GET['action'] ) {
			$reg_id = absint( $_GET['reg_id'] );
			check_admin_referer( 'cybevents_toggle_checkin_' . $reg_id );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Unzureichende Berechtigungen.', 'wm-cyber-events-core' ) );
			}

			global $wpdb;
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$current_checkin = (int) $wpdb->get_var( $wpdb->prepare( "SELECT checked_in FROM {$wpdb->prefix}cybevents_registrations WHERE id = %d", $reg_id ) );
			$new_status      = ( 1 === $current_checkin ) ? 0 : 1;
			$checkin_time    = ( 1 === $new_status ) ? current_time( 'mysql' ) : null;

			$wpdb->update(
				"{$wpdb->prefix}cybevents_registrations",
				array(
					'checked_in'    => $new_status,
					'checked_in_at' => $checkin_time,
				),
				array( 'id' => $reg_id )
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

			CyberEvents_Database::log_audit(
				'checkin_toggled',
				$reg_id,
				get_current_user_id(),
				sprintf( 'Check-In Status für Teilnehmer #%d auf %s gesetzt.', $reg_id, 1 === $new_status ? 'Eingecheckt' : 'Nicht vor Ort' )
			);

			$redirect_url = admin_url( 'admin.php?page=cybevents-registrations&checkin_toggled=1' );
			if ( ! empty( $_GET['event_id'] ) ) {
				$redirect_url = add_query_arg( 'event_id', absint( $_GET['event_id'] ), $redirect_url );
			}
			wp_safe_redirect( $redirect_url );
			exit;
		}

		// 8. Handle Confirm DOI Manually
		if ( isset( $_GET['page'], $_GET['action'], $_GET['reg_id'] ) && 'cybevents-registrations' === $_GET['page'] && 'confirm_doi' === $_GET['action'] ) {
			$reg_id = absint( $_GET['reg_id'] );
			check_admin_referer( 'cybevents_confirm_doi_' . $reg_id );

			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( esc_html__( 'Unzureichende Berechtigungen.', 'wm-cyber-events-core' ) );
			}

			global $wpdb;
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			// Pending registrations only, and the DOI token becomes unusable, as with the link.
			$wpdb->update(
				"{$wpdb->prefix}cybevents_registrations",
				array(
					'status'           => 'confirmed',
					'doi_confirmed_at' => current_time( 'mysql' ),
					'doi_token_hash'   => null,
				),
				array(
					'id'     => $reg_id,
					'status' => 'pending_doi',
				)
			);
			// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

			CyberEvents_Database::log_audit(
				'doi_manually_confirmed',
				$reg_id,
				get_current_user_id(),
				sprintf( 'Double Opt-In für Teilnehmer #%d manuell durch Administrator bestätigt.', $reg_id )
			);

			$redirect_url = admin_url( 'admin.php?page=cybevents-registrations&doi_confirmed=1' );
			if ( ! empty( $_GET['event_id'] ) ) {
				$redirect_url = add_query_arg( 'event_id', absint( $_GET['event_id'] ), $redirect_url );
			}
			wp_safe_redirect( $redirect_url );
			exit;
		}
	}

	/**
	 * Export attendee list as CSV for Badges / Sign-in desks (Neutralizes Formula Injection CWE-1236).
	 */
	public static function export_attendees_csv() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'wm-cyber-events-core' ) );
		}

		global $wpdb;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$results = $wpdb->get_results( $wpdb->prepare( "SELECT id, first_name, last_name, company, email, status, invoice_number, checked_in FROM {$wpdb->prefix}cybevents_registrations WHERE status = %s ORDER BY last_name ASC", 'confirmed' ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=teilnehmer-' . gmdate( 'Y-m-d' ) . '.csv' ); // Named a client until 2026-09-15.
		header( 'X-Content-Type-Options: nosniff' );

		$output = fopen( 'php://output', 'w' );
		// Enclosure and escape explicit (PHP 8.4 deprecates the implicit backslash escape; empty = RFC 4180).
		fputcsv( $output, array( 'ID', 'Vorname', 'Nachname', 'Firma', 'E-Mail', 'Status', 'Rechnungsnummer', 'Eingecheckt' ), ';', '"', '' );

		foreach ( $results as $row ) {
			fputcsv(
				$output,
				array(
					(int) $row->id,
					self::sanitize_csv_cell( $row->first_name ),
					self::sanitize_csv_cell( $row->last_name ),
					self::sanitize_csv_cell( $row->company ),
					self::sanitize_csv_cell( $row->email ),
					self::sanitize_csv_cell( $row->status ),
					self::sanitize_csv_cell( $row->invoice_number ),
					(int) $row->checked_in === 1 ? 'JA' : 'NEIN',
				),
				';',
				'"',
				''
			);
		}
		// php://output is the HTTP response stream, not the filesystem; WP_Filesystem does not apply.
		fclose( $output ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
}
