<?php
/**
 * Notification management.
 *
 * @package Xenbel
 */
namespace Xenbel\Notifications;
defined( 'ABSPATH' ) || exit;

function query_value( $key, $fallback = '' ) {
 // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only view state.
	return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : $fallback;
}
function url( $tab, $args = array() ) {
	return add_query_arg(
		array(
			'page' => 'xnm-manager',
			'tab'  => $tab,
		) + $args,
		admin_url( 'admin.php' )
	);
}
function link( $url, $label ) {
	echo '<a href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
}
function native_link( $id, $nid = '' ) {
	link(
		add_query_arg(
			array(
				'page'    => 'gf_edit_forms',
				'view'    => 'settings',
				'subview' => 'notification',
				'id'      => $id,
				'nid'     => $nid,
			),
			admin_url( 'admin.php' )
		),
		__( 'Native editor', 'xenbel-notification-manager-for-gravity-forms' )
	);
}
function hidden( $name, $value ) {
	echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
}
function start( $op, $params = array() ) {
	echo '<form method="post" class="xnm-' . esc_attr( $op ) . '">';
	hidden( 'xenbel_nm_nonce', wp_create_nonce( 'xenbel_nm_' . $op ) );
	hidden( 'op', $op );
	foreach ( $params as $key => $value ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $item ) {
				hidden( $key . '[]', $item );
			}
		} else {
			hidden( $key, $value );
		}
	}
}
function finish( $label, $secondary = false ) {
	echo '<button class="gform-button ' . esc_attr( $secondary ? 'gform-button--secondary' : 'gform-button--primary' ) . '" type="submit">' . esc_html( $label ) . '</button></form>';
}
function input( $label, $name, $value = '', $type = 'text' ) {
	echo '<label>' . esc_html( $label ) . ' <input type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" required></label> ';
}
function choose( $label, $name, $options, $current = '' ) {
	echo '<label>' . esc_html( $label ) . ' <select name="' . esc_attr( $name ) . '">';
	foreach ( $options as $value => $text ) {
		echo '<option value="' . esc_attr( $value ) . '" ' . selected( $current, $value, false ) . '>' . esc_html( $text ) . '</option>';
	}
	echo '</select></label> ';
}
function check( $label, $name, $value, $on = false ) {
	echo '<label class="xnm-option"><input type="checkbox" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" ' . checked( $on, true, false ) . '>' . esc_html( $label ) . '</label> ';
}
function scope() {
	$ids   = array_values( array_filter( \GFFormsModel::get_form_ids( null, false ), __NAMESPACE__ . '\allowed' ) );
	$page  = max( 1, (int) query_value( 'batch', 1 ) );
	$forms = array_filter( array_map( __NAMESPACE__ . '\form', array_slice( $ids, ( $page - 1 ) * 50, 50 ) ) );
	return array( $forms, $page, ceil( count( $ids ) / 50 ) );
}
function can_view_directory( $d ) {
	foreach ( $d['links'] as $key => $person ) {
		if ( ! allowed( (int) $key ) ) {
			return false; }
	}
	return true;
}
function permitted_directory() {
	$d = directory();
	ensure( can_view_directory( $d ) );
	return $d;
}
function overview( $forms, $d ) {
	$rows = array();
	foreach ( $forms as $f ) {
		$fid = $f['id'];
		if ( query_value( 'fid' ) && query_value( 'fid' ) !== (string) $fid ) {
			continue;
		}
		if ( query_value( 'form_state' ) && query_value( 'form_state' ) !== ( empty( $f['is_active'] ) ? 'inactive' : 'active' ) ) {
			continue;
		}
		foreach ( $f['notifications'] ?? array() as $id => $n ) {
			$key    = $fid . '/' . $id;
			$person = $d['links'][ $key ] ?? '';
			if ( query_value( 'person' ) && query_value( 'person' ) !== $person ) {
				continue;
			}
			if ( query_value( 'state' ) && query_value( 'state' ) !== ( active( $n ) ? 'enabled' : 'disabled' ) ) {
				continue;
			}
			$type = kind( $n );
			$to   = 'routing' === $type ? implode( ', ', array_filter( array_column( routes( $n ), 'email' ), 'is_string' ) ) : ( $n['to'] ?? '' );
			if ( $person ) {
				$type = __( 'Managed', 'xenbel-notification-manager-for-gravity-forms' ) . ' ' . ( $d['people'][ $person ]['name'] ?? '?' ) . ( ( $d['people'][ $person ]['email'] ?? null ) !== $to || 'email' !== kind( $n ) ? ' — ' . __( 'Conflict', 'xenbel-notification-manager-for-gravity-forms' ) : '' );
			} elseif ( 'email' === $type && is_string( $to ) && str_contains( $to, '{' ) ) {
				$type = __( 'Merge tag', 'xenbel-notification-manager-for-gravity-forms' );
			}
			$row = array( $f['title'] . ' #' . $fid, $n['name'] . ' #' . $id, $n['event'] ?? '', active( $n ) ? __( 'Enabled', 'xenbel-notification-manager-for-gravity-forms' ) : __( 'Disabled', 'xenbel-notification-manager-for-gravity-forms' ), $type, $to, ( $n['fromName'] ?? '' ) . ' ' . ( $n['from'] ?? '' ), $n['replyTo'] ?? '', $n['cc'] ?? '', $n['bcc'] ?? '', $n['subject'] ?? '' );
			$row = array_map( fn( $v )=>is_scalar( $v ) ? (string) $v : '', $row );
			if ( false !== stripos( implode( ' ', $row ), query_value( 'q' ) ) ) {
				$rows[ $key ] = array( $row, $n );
			}
		}
	}
	$index = array_search( query_value( 'sort' ), array( 'form', 'name', 'event', 'state', 'type', 'to', 'from', 'reply', 'cc', 'bcc', 'subject' ), true );
	$index = (int) $index;
	uasort( $rows, fn( $a, $b )=>strnatcasecmp( $a[0][ $index ], $b[0][ $index ] ) * ( 'desc' === query_value( 'order' ) ? -1 : 1 ) );
	return $rows;
}
function columns() {
	return array( __( 'Form', 'xenbel-notification-manager-for-gravity-forms' ), __( 'Notification', 'xenbel-notification-manager-for-gravity-forms' ), __( 'Event', 'xenbel-notification-manager-for-gravity-forms' ), __( 'State', 'xenbel-notification-manager-for-gravity-forms' ), __( 'Destination', 'xenbel-notification-manager-for-gravity-forms' ), __( 'To', 'xenbel-notification-manager-for-gravity-forms' ), __( 'Sender', 'xenbel-notification-manager-for-gravity-forms' ), __( 'Reply-To', 'xenbel-notification-manager-for-gravity-forms' ), __( 'CC', 'xenbel-notification-manager-for-gravity-forms' ), __( 'BCC', 'xenbel-notification-manager-for-gravity-forms' ), __( 'Subject', 'xenbel-notification-manager-for-gravity-forms' ) );
}
function safe_cell( $value ) {
	return preg_match( '/^[\s\x{FEFF}]*[=+\-@\t\r\n＝＋－＠]/u', $value ) ? "'" . $value : $value;
}
function export_rows( $rows ) {
	nocache_headers();
	header( 'Content-Type: text/csv; charset=UTF-8' );
	header( 'Content-Disposition: attachment; filename="notifications.csv"' );
 // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Output stream only.
	$stream = fopen( 'php://output', 'w' );
	fputcsv( $stream, columns(), ',', '"', '' );
	foreach ( $rows as $row ) {
		fputcsv( $stream, array_map( __NAMESPACE__ . '\safe_cell', $row[0] ), ',', '"', '' );
	}
	exit;
}
function state( &$set = null ) {
	static $view = array();
	if ( null !== $set ) {
		$view = $set;
	}
	return $view;
}
function dispatch() {
	if ( ! allowed() ) {
		wp_die( esc_html( __( 'Access denied.', 'xenbel-notification-manager-for-gravity-forms' ) ) );
	}
	if ( 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) ) {
		return;
	}
	$op = isset( $_POST['op'] ) && is_string( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
	check_admin_referer( 'xenbel_nm_' . $op, 'xenbel_nm_nonce' );
	$locked = false;
	try {
		$p = compact( 'op' );
		foreach ( array( 'person', 'email', 'slug', 'name', 'key', 'value', 'field', 'state', 'mode', 'old', 'new', 'hours', 'remove' ) as $k ) {
			ensure( ! isset( $_POST[ $k ] ) || is_string( $_POST[ $k ] ) );
			if ( isset( $_POST[ $k ] ) ) {
				ensure( false === strpbrk( sanitize_textarea_field( wp_unslash( $_POST[ $k ] ) ), "\r\n" ) );
			}
			$raw = isset( $_POST[ $k ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $k ] ) ) : '';

			$p[ $k ] = sanitize_text_field( $raw );
		}
		foreach ( array( 'keys', 'forms', 'fields', 'chosen' ) as $k ) {
			$p[ $k ] = array();
			if ( isset( $_POST[ $k ] ) ) {
				ensure( is_array( $_POST[ $k ] ) && count( $_POST[ $k ] ) <= 300 );
				foreach ( array_map( 'sanitize_text_field', wp_unslash( $_POST[ $k ] ) ) as $v ) {
					$p[ $k ][] = $v;
				}
			}
		}
		$chosen = $p['chosen'];
		unset( $p['chosen'] );
		if ( 'export' === $op ) {
			ensure( empty( get_option( 'xenbel_nm_settings' )['noexport'] ) );
			$directory = directory();
			if ( ! can_view_directory( $directory ) ) {
				$directory['people'] = array(); }
			export_rows( overview( scope()[0], $directory ) );
		}
		if ( (int) get_option( 'xenbel_nm_busy', 0 ) < time() - 600 && get_option( 'xenbel_nm_busy' ) ) {
			delete_option( 'xenbel_nm_busy' );
		}
		$locked = add_option( 'xenbel_nm_busy', time(), '', false );
		ensure( $locked );
		$results = array();
		if ( 'settings' === $op ) {
			ensure( in_array( $p['hours'], array( '1', '24', '72' ), true ) );
			update_option(
				'xenbel_nm_settings',
				array(
					'hours'    => (int) $p['hours'],
					'remove'   => ! empty( $p['remove'] ),
					'noexport' => isset( $_POST['noexport'] ),
				),
				false
			);
			$results[] = __( 'Settings saved.', 'xenbel-notification-manager-for-gravity-forms' );
		} elseif ( 'undo' === $op ) {
			$saved = get_option( 'xenbel_nm_undo' );
			ensure( $saved && $saved['until'] > time() );
			ensure( isset( $_POST['restore'] ) && is_string( $_POST['restore'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['restore'] ) ), 'xenbel_nm_restore_' . digest( $saved ) ) );
			foreach ( $saved['items'] as $item ) {
				ensure( allowed( (int) $item[0] ) ); }
			list(, $results) = commit_rows( $saved['items'], true );
		} elseif ( in_array( $op, array( 'unlink', 'delete' ), true ) ) {
			$d = permitted_directory();
			if ( 'unlink' === $op ) {
				ensure( isset( $d['links'][ $p['key'] ] ) && $d['links'][ $p['key'] ] === $p['person'] );
				unset( $d['links'][ $p['key'] ] );
			} else {
				ensure( isset( $d['people'][ $p['person'] ] ) && ! in_array( $p['person'], $d['links'], true ) );
				unset( $d['people'][ $p['person'] ] );
			}
			ensure( update_option( 'xenbel_nm_directory', $d, false ) );
			$results[] = __( 'Directory updated. Native addresses retained.', 'xenbel-notification-manager-for-gravity-forms' );
		} else {
			if ( in_array( $op, array( 'bind', 'person' ), true ) ) {
				permitted_directory();
			}
			$plan  = plan( $p );
			$nonce = 'xenbel_nm_confirm_' . digest( array( $p, $plan ) );
			if ( ! isset( $_POST['confirm'] ) ) {
				$view = compact( 'plan', 'nonce', 'p' );
				state( $view );
				return;
			}
			ensure( is_string( $_POST['confirm'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['confirm'] ) ), $nonce ) );
			$results = apply_plan( $p + compact( 'chosen' ), $plan );
		}
	} catch ( \RuntimeException $error ) {
		$results = array( $error->getMessage() );
	} finally {
		if ( $locked ) {
			delete_option( 'xenbel_nm_busy' );
		}
	}
	$view = compact( 'results' );
	state( $view );
}
function preview( $view ) {
	foreach ( $view['results'] ?? array() as $line ) {
		echo '<p role="status">' . esc_html( $line ) . '</p>';
	}
	if ( empty( $view['plan'] ) ) {
		return;
	}
	$plan = $view['plan'];
	$p    = $view['p'];
	$op   = $p['op'];
	unset( $p['op'] );
	echo '<section class="xnm-preview"><h2>' . esc_html( __( 'Review before confirming', 'xenbel-notification-manager-for-gravity-forms' ) ) . '</h2>';
	start( $op, $p );
	wp_nonce_field( $view['nonce'], 'confirm', false );
	if ( isset( $plan['mail'] ) ) {
		echo '<pre>' . esc_html( implode( "\n", $plan['mail'] ) ) . '</pre><p>' . esc_html( __( 'Plain text with synthetic data. Remaining placeholders will be sent literally.', 'xenbel-notification-manager-for-gravity-forms' ) ) . '</p>';
	} else {
		if ( $plan['changes'] ) {
			echo '<p>' . esc_html( ( $plan['d']['people'][ $p['person'] ]['email'] ?? '' ) . ' → ' . implode( ' / ', $plan['changes'] ) ) . '</p>';
		}
		foreach ( $plan['rows'] as $i => $r ) {
			echo '<p>';
			if ( 'replace' === $op ) {
				check( $r[0] . ' ' . $r[1], 'chosen[]', $i, true );
			}
			echo '<strong>' . esc_html( $r[5] . ' #' . $r[0] . ' — ' . $r[1] ) . '</strong><br><del>' . esc_html( wp_json_encode( $r[2], JSON_UNESCAPED_UNICODE ) ) . '</del> → <ins>' . esc_html( wp_json_encode( $r[3], JSON_UNESCAPED_UNICODE ) ) . '</ins></p>';
		}
		if ( $plan['skip'] ) {
			echo '<p>' . esc_html( __( 'Excluded managed, dynamic, unsafe or non-exact values', 'xenbel-notification-manager-for-gravity-forms' ) ) . ' ' . esc_html( implode( ', ', $plan['skip'] ) ) . '</p>';
		}
		if ( ! $plan['rows'] && ! $plan['changes'] ) {
			echo '<p>' . esc_html( __( 'No changes.', 'xenbel-notification-manager-for-gravity-forms' ) ) . '</p></form></section>';
			return;
		}
	}
	finish( 'test' === $op ? __( 'Confirm address and send test', 'xenbel-notification-manager-for-gravity-forms' ) : __( 'Confirm and apply', 'xenbel-notification-manager-for-gravity-forms' ) );
	echo '</section>';
}
require_once __DIR__ . '/views.php';
