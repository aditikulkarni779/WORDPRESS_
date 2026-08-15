<?php
/**
 * Shared manual nonce verification for public write routes.
 *
 * @package SmartStore\RestApi
 */

namespace SmartStore\RestApi;

defined( 'ABSPATH' ) || exit;

/**
 * Verifies the wp_rest nonce regardless of login state.
 *
 * Used by controllers with routes that must accept guests (cart,
 * analytics tracking) but still need CSRF protection: WordPress core's
 * automatic cookie-auth nonce check (`rest_cookie_check_errors`) only
 * runs for logged-in requests, which would leave guest-accessible write
 * routes with no nonce enforcement at all if left to that default.
 *
 * Not used by WishlistController/CompareController, whose write routes
 * are auth-only — there, core's automatic check already covers it (see
 * those classes' docblocks for that reasoning).
 *
 * Extracted as a trait (rather than left duplicated per controller) so
 * there's exactly one place implementing this security check to get
 * right, used identically by CartController and AnalyticsController.
 */
trait NonceGuardTrait {

	/**
	 * Permission callback: verifies the wp_rest nonce.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return true|\WP_Error
	 */
	public function check_nonce( \WP_REST_Request $request ) {
		$nonce = $request->get_header( 'X-WP-Nonce' );

		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'wp_rest' ) ) {
			return new \WP_Error(
				'smartstore_invalid_nonce',
				__( 'Security check failed. Please refresh the page and try again.', 'smartstore' ),
				array( 'status' => 403 )
			);
		}

		return true;
	}
}
