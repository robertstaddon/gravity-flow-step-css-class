<?php
/**
 * Plugin Name:       Gravity Flow Step CSS Class
 * Plugin URI:        https://github.com/abundantdesigns/gravity-flow-step-css-class
 * Description:       Adds the {current_step_class} merge tag: the current Gravity Flow step name, or when the workflow has finished, the final workflow status (e.g. approved). Optional {current_step_class:complete} uses the configured Workflow Complete step name instead.
 * Version:           1.2.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Abundant Designs
 * Author URI:        https://www.abundantdesigns.com
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       gravity-flow-step-css-class
 *
 * @package Gravity_Flow_Step_CSS_Class
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'GF_STEP_CSS_CLASS_VERSION', '1.2.0' );

/**
 * Convert a human-readable label to a safe CSS class fragment.
 *
 * @param string $label Step name or status string.
 */
function gf_step_css_class_sanitize_label( string $label ): string {
	$s = strtolower( trim( $label ) );
	$s = str_replace( array( ' ', "\t", '_', '.' ), '-', $s );
	$s = preg_replace( '/[^a-z0-9-]+/', '-', $s );
	$s = preg_replace( '/-+/', '-', $s );
	$s = trim( (string) $s, '-' );

	return $s;
}

/**
 * Source label: current step name, or workflow final status when there is no current step.
 *
 * @param array $form                               Gravity Forms form array.
 * @param array $entry                              Entry array.
 * @param bool  $prefer_workflow_complete_step_name When the workflow has ended, use the Workflow Complete step name (merge tag :complete) instead of workflow_final_status.
 */
function gf_step_css_class_get_source_label( array $form, array $entry, bool $prefer_workflow_complete_step_name = false ): string {
	if ( ! function_exists( 'gravity_flow' ) ) {
		return '';
	}

	$flow = gravity_flow();
	$step = $flow->get_current_step( $form, $entry );
	if ( $step ) {
		return (string) $step->get_name();
	}

	$final = (string) rgar( $entry, 'workflow_final_status' );
	if ( '' === $final || 'pending' === $final ) {
		return '';
	}

	if ( $prefer_workflow_complete_step_name && 'cancelled' !== $final && method_exists( $flow, 'get_workflow_complete_step' ) ) {
		$complete_step = $flow->get_workflow_complete_step( (int) rgar( $form, 'id' ), $entry );
		if ( $complete_step && is_object( $complete_step ) ) {
			$name = (string) $complete_step->get_name();
			if ( '' !== $name ) {
				return $name;
			}
		}
	}

	return $final;
}

/**
 * Build the CSS class string for an entry.
 *
 * @param array $form                               Gravity Forms form array.
 * @param array $entry                              Entry array.
 * @param bool  $prefer_workflow_complete_step_name Passed through to the source label resolver.
 */
function gf_step_css_class_build( array $form, array $entry, bool $prefer_workflow_complete_step_name = false ): string {
	$label = gf_step_css_class_get_source_label( $form, $entry, $prefer_workflow_complete_step_name );
	if ( '' === $label ) {
		return '';
	}

	$class = gf_step_css_class_sanitize_label( $label );
	if ( '' === $class && function_exists( 'gravity_flow' ) ) {
		$step = gravity_flow()->get_current_step( $form, $entry );
		if ( $step ) {
			$class = 'step-' . (int) $step->get_id();
		}
	}

	return $class;
}

/**
 * Whether Gravity Forms and Gravity Flow are available.
 */
function gf_step_css_class_dependencies_met(): bool {
	return class_exists( 'GFForms' ) && defined( 'GRAVITY_FLOW_VERSION' );
}

/**
 * Register merge tag in the Gravity Forms merge tag UI.
 *
 * @param array<int, array<string, string>> $merge_tags Existing tags.
 * @param int|string                        $form_id    Form ID.
 * @param array                             $fields     Form fields (unused).
 * @param int|string                        $element_id Editor context (unused).
 */
function gf_step_css_class_register_merge_tag( array $merge_tags, $form_id, $fields, $element_id ): array {
	if ( ! gf_step_css_class_dependencies_met() ) {
		return $merge_tags;
	}

	$merge_tags[] = array(
		'label' => __( 'Current workflow step (CSS class)', 'gravity-flow-step-css-class' ),
		'tag'   => '{current_step_class}',
	);

	$merge_tags[] = array(
		'label' => __( 'Current workflow step — finished workflows use Complete step name (CSS class)', 'gravity-flow-step-css-class' ),
		'tag'   => '{current_step_class:complete}',
	);

	return $merge_tags;
}
add_filter( 'gform_custom_merge_tags', 'gf_step_css_class_register_merge_tag', 10, 4 );

/**
 * Replace {current_step_class} and {current_step_class:complete} during merge tag processing.
 *
 * Colon modifiers follow the same convention as core tags such as {all_fields:nopricing}.
 *
 * @param string               $text       Content containing merge tags.
 * @param array                $form       Form array.
 * @param array                $entry      Entry array.
 * @param bool                 $url_encode Whether values should be URL-encoded.
 * @param bool                 $esc_html   Whether HTML should be escaped.
 * @param bool                 $nl2br      Whether newlines become br.
 * @param string               $format     Output format.
 */
function gf_step_css_class_replace_merge_tag( $text, $form, $entry, $url_encode, $esc_html, $nl2br, $format ) {
	if ( ! is_string( $text ) || false === strpos( $text, '{current_step_class' ) ) {
		return $text;
	}

	if ( ! gf_step_css_class_dependencies_met() || empty( $entry ) || ! is_array( $entry ) || ! is_array( $form ) ) {
		return $text;
	}

	return (string) preg_replace_callback(
		'/\{current_step_class(?::([a-z0-9_-]+))?\}/i',
		static function ( array $matches ) use ( $form, $entry ): string {
			$full      = $matches[0];
			$modifier  = isset( $matches[1] ) ? strtolower( (string) $matches[1] ) : '';
			$has_colon = false !== strpos( $full, ':' );

			if ( $has_colon && 'complete' !== $modifier ) {
				return $full;
			}

			$class = gf_step_css_class_build( $form, $entry, 'complete' === $modifier );

			return esc_attr( $class );
		},
		$text
	);
}
add_filter( 'gform_pre_replace_merge_tags', 'gf_step_css_class_replace_merge_tag', 20, 7 );
