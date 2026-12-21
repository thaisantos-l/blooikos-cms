<?php
/**
 * Card de contato opcional da seção de serviços.
 *
 * @package BlooikosCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Projeta somente a imagem pública, sem dados privados da biblioteca.
 *
 * @param int $id ID do anexo.
 * @return array|null
 */
function blooikos_core_services_cta_icon( $id ) {
	$icon = $id > 0 ? get_post( $id ) : null;
	if ( ! $icon || 'attachment' !== $icon->post_type || '' !== $icon->post_password || 'publish' !== get_post_status( $icon ) ) {
		return null;
	}
	if ( $icon->post_parent && ! blooikos_core_graphql_is_published( get_post( $icon->post_parent ) ) ) {
		return null;
	}
	if ( ! in_array( $icon->post_mime_type, array( 'image/jpeg', 'image/png', 'image/webp' ), true ) ) {
		return null;
	}
	$image = wp_get_attachment_image_src( $id, 'full' );
	if ( ! $image ) {
		return null;
	}
	return array(
		'sourceUrl'    => esc_url_raw( $image[0], array( 'https', 'http' ) ),
		'mimeType'     => $icon->post_mime_type,
		'mediaDetails' => array(
			'width'  => (int) $image[1],
			'height' => (int) $image[2],
		),
	);
}

/**
 * Lê apenas os campos da página inicial publicada e sem senha.
 *
 * @return array|null
 */
function blooikos_core_services_cta_card() {
	$id   = (int) get_option( 'page_on_front' );
	$home = $id && 'page' === get_option( 'show_on_front' ) ? get_post( $id ) : null;
	if ( ! blooikos_core_graphql_is_published( $home ) || 'page' !== $home->post_type ) {
		return null;
	}

	$prefix      = 'blooikos_home_services_cta_';
	$title       = sanitize_text_field( get_post_meta( $id, $prefix . 'title', true ) );
	$description = sanitize_textarea_field( get_post_meta( $id, $prefix . 'description', true ) );
	$label       = sanitize_text_field( get_post_meta( $id, $prefix . 'button_text', true ) );
	$url         = get_post_meta( $id, $prefix . 'button_url', true );
	$has_button  = '' !== $label && blooikos_core_valid_url( $url, true );
	if ( '' === $title && '' === $description && ! $has_button ) {
		return null;
	}
	return array(
		'title'       => $title,
		'description' => $description,
		'icon'        => blooikos_core_services_cta_icon( (int) get_post_meta( $id, $prefix . 'icon', true ) ),
		'buttonText'  => $has_button ? $label : '',
		'buttonUrl'   => $has_button ? esc_url_raw( $url, array( 'https' ) ) : '',
	);
}

/**
 * Mantém o card independente do contrato de conteúdo da Home.
 *
 * @return WP_REST_Response
 */
function blooikos_core_services_cta_get() {
	global $wpdb;
	$card = blooikos_core_services_cta_card();
	if ( $wpdb->last_error ) {
		return blooikos_core_content_error( 'CONTENT_UNAVAILABLE', 503 );
	}
	$response = new WP_REST_Response(
		array(
			'schemaVersion' => 1,
			'card'          => $card,
		)
	);
	$response->header( 'Cache-Control', 'no-store' );
	return $response;
}

/** Registra a leitura do card com as mesmas permissões do conteúdo público. */
function blooikos_core_services_cta_route() {
	register_rest_route(
		'blooikos/v1',
		'/services-cta',
		array(
			'methods'             => 'GET, HEAD',
			'callback'            => 'blooikos_core_services_cta_get',
			'permission_callback' => 'blooikos_core_content_permission',
		)
	);
}
add_action( 'rest_api_init', 'blooikos_core_services_cta_route' );
