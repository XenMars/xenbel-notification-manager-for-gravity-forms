<?php
/**
 * Notification management.
 *
 * @package Xenbel
 */
namespace Xenbel\Notifications;
defined( 'ABSPATH' ) || exit;

function allowed( $id = 0 ) {
	$id = (int) $id;
	return current_user_can( 'manage_options' ) && ( current_user_can( 'gform_full_access', $id ) || current_user_can( 'gravityforms_edit_forms', $id ) ) && ( ! $id || apply_filters( 'xenbel_nm_can_manage_form', true, $id, get_current_user_id() ) );
}
function form( $id ) {
	if ( ! $id || ! allowed( $id ) ) {
		return false;
	}
	$data = \GFAPI::get_form( $id );
	return is_array( $data ) && empty( $data['is_trash'] ) && (int) $data['id'] === (int) $id ? $data : false;
}
function directory() {
	return get_option(
		'xenbel_nm_directory',
		array(
			'people' => array(),
			'links'  => array(),
		)
	);
}
function email( $value ) {
	return is_string( $value ) && ! preg_match( '/[\s,;<>{}]/', $value ) && is_email( $value );
}
function active( $n ) {
	return ! isset( $n['isActive'] ) || ! empty( $n['isActive'] );
}
function kind( $n ) {
	return $n['toType'] ?? 'email';
}
function routes( $n ) {
	return is_array( $n['routing'] ?? null ) ? array_filter( $n['routing'], 'is_array' ) : array();
}
function fields( $n ) {
	$values = array_intersect_key( $n, array_flip( array( 'from', 'replyTo', 'cc', 'bcc', 'subject', 'message' ) ) );
	if ( 'email' === kind( $n ) ) {
		$values['to'] = $n['to'] ?? '';
	}
	if ( 'routing' === kind( $n ) ) {
		foreach ( routes( $n ) as $i => $rule ) {
			if ( is_int( $i ) ) {
				$values[ 'route' . $i ] = $rule['email'] ?? '';
			}
		}
	}
	return array_filter( $values, 'is_string' );
}
function simple( $key, $value ) {
	if ( 'subject' === $key ) {
		return ! preg_match( '/[\r\n{}<>]/', $value );
	}
	if ( 'from' === $key && ! email( $value ) ) {
		return false; }
	if ( 'message' === $key ) {
		return false;
	}
	foreach ( explode( ',', $value ) as $part ) {
		if ( ! email( trim( $part ) ) ) {
			return false;
		}
	}
	return ! preg_match( '/[\r\n]/', $value );
}
function substitute( $value, $old, $replacement, $domain, $body ) {
	$parts = preg_split( '/(\{[^{}]*\}|\[[^\]]*\]|<[^>]*>)/s', $value, -1, PREG_SPLIT_DELIM_CAPTURE );
	foreach ( $parts as $i => $part ) {
		if ( $i % 2 ) {
			continue;
		}
		$parts[ $i ] = preg_replace_callback(
			'/[a-z0-9.!#$%&\'*+\/=?^_\x60{|}~-]+@[a-z0-9.-]*[a-z0-9-]/i',
			function ( $m ) use ( $old, $replacement, $domain ) {
				if ( ! email( $m[0] ) ) {
					return $m[0];
				}
				list($local, $host) = explode( '@', $m[0] );
				if ( $domain ) {
					return 0 === strcasecmp( $old, $host ) ? $local . '@' . $replacement : $m[0];
				}
				return $old === $m[0] ? $replacement : $m[0];
			},
			$part
		);
	}
	$result = implode( '', $parts );
	return $body && wp_kses_post( $result ) !== $result ? $value : $result;
}
function audit( $f, $d ) {
	$out = array();
	$any = false;
	$ids = array();
	foreach ( $f['fields'] ?? array() as $field ) {
		foreach ( $field->inputs ?? array() as $input ) {
			$ids[] = (string) $input['id']; }
		$ids[] = (string) $field->id;
	}
	foreach ( $f['notifications'] ?? array() as $id => $n ) {
		$any   = $any || active( $n );
		$type  = kind( $n );
		$key   = $f['id'] . '/' . $id;
		$level = active( $n ) && ! empty( $f['is_active'] ) ? 'error' : 'info';
		if ( ( is_string( $n['to'] ?? null ) && str_contains( $n['to'], '{recipient:' ) ) || ! in_array( $type, array( 'field', 'email', 'routing' ), true ) || ( ! empty( $n['service'] ) && 0 !== strcasecmp( 'WordPress', (string) $n['service'] ) ) ) {
			$out[] = array( $id, 'info', __( 'Review custom delivery logic.', 'xenbel-notification-manager-for-gravity-forms' ) );
		}
		if ( 'field' === $type && ! in_array( (string) ( $n['to'] ?? '' ), $ids, true ) ) {
			$out[] = array( $id, $level, __( 'Missing destination field.', 'xenbel-notification-manager-for-gravity-forms' ) );
		}
		if ( 'routing' === $type ) {
			if ( ! routes( $n ) ) {
				$out[] = array( $id, $level, __( 'Missing routes.', 'xenbel-notification-manager-for-gravity-forms' ) );
			}
			foreach ( routes( $n ) as $rule ) {
				if ( ! in_array( (string) ( $rule['fieldId'] ?? '' ), $ids, true ) ) {
					$out[] = array( $id, 'warning', __( 'Review routing field.', 'xenbel-notification-manager-for-gravity-forms' ) );
				}
			}
		}
		if ( isset( $d['links'][ $key ] ) && ( 'email' !== $type || ( $d['people'][ $d['links'][ $key ] ]['email'] ?? null ) !== ( $n['to'] ?? '' ) ) ) {
			$out[] = array( $id, $level, __( 'Linked destination changed or recipient missing.', 'xenbel-notification-manager-for-gravity-forms' ) );
		}
		$seen = array();
		foreach ( fields( $n ) as $k => $v ) {
			if ( in_array( $k, array( 'subject', 'message' ), true ) ) {
				continue;
			}
			if ( '' === trim( $v ) && ( 'to' === $k || str_starts_with( $k, 'route' ) ) ) {
				$out[] = array( $id, $level, $k . ' — ' . __( 'Missing destination.', 'xenbel-notification-manager-for-gravity-forms' ) );
			}
			if ( '' === trim( $v ) ) {
				continue;
			}
			foreach ( explode( ',', $v ) as $a ) {
				$a = strtolower( trim( $a ) );
				if ( preg_match( '/\{[^{}]+\}/', $a ) ) {
					if ( preg_match( '/:(\d+)(?:[.:}])/', $a, $m ) && ! in_array( $m[1], $ids, true ) ) {
						$out[] = array( $id, 'warning', $k . ' — ' . __( 'Check merge field reference.', 'xenbel-notification-manager-for-gravity-forms' ) );
					}
					continue;
				}
				if ( ! email( $a ) ) {
					$out[] = array( $id, $level, $k . ' — ' . __( 'Invalid literal address.', 'xenbel-notification-manager-for-gravity-forms' ) );
					continue;
				}
				if ( preg_match( '/@(dev|stage|staging|test)\.|\.(test|invalid|local)$/', $a ) ) {
					$out[] = array( $id, 'warning', $k . ' — ' . __( 'Possible staging destination.', 'xenbel-notification-manager-for-gravity-forms' ) );
				}
				if ( 'from' === $k && wp_parse_url( home_url(), PHP_URL_HOST ) !== explode( '@', $a )[1] ) {
					$out[] = array( $id, 'info', __( 'External sender domain. Check authentication.', 'xenbel-notification-manager-for-gravity-forms' ) );
				}
				if ( in_array( $k, array( 'to', 'cc', 'bcc' ), true ) ) {
					if ( isset( $seen[ $a ] ) ) {
						$out[] = array( $id, 'warning', $k . ' — ' . __( 'Repeated delivery address.', 'xenbel-notification-manager-for-gravity-forms' ) );
					}
					$seen[ $a ] = true;
				}
			}
		}
	}
	if ( ! $any ) {
		$out[] = array( '', empty( $f['is_active'] ) ? 'info' : 'warning', __( 'No enabled notifications.', 'xenbel-notification-manager-for-gravity-forms' ) );
	}
	foreach ( $d['links'] as $key => $person ) {
		list($fid, $nid) = explode( '/', $key );
		if ( (int) $fid === (int) $f['id'] && ! isset( $f['notifications'][ $nid ] ) ) {
			$out[] = array( '', 'warning', __( 'Linked notification missing.', 'xenbel-notification-manager-for-gravity-forms' ) );
		}
	}
	return $out;
}
