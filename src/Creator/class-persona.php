<?php
/**
 * AI 漫画家のプロフィール（EXT-C03）。
 *
 * @package Mangatica\Creative
 */

namespace Mangatica\Creative\Creator;

use Mangatica\Creative\Story\CreativeStore;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AI 漫画家のペンネーム・個性・制作傾向を扱う。
 *
 * 保存先は `story_bible.creative.persona`。Creative の工程プロンプトへは
 * `promptText()` の日本語テキストとして渡す（未設定なら空文字）。
 */
final class Persona {

	/**
	 * 既定値。
	 *
	 * @return array
	 */
	public static function defaults(): array {
		return array(
			'pen_name'    => '',
			'personality' => '',
			'tendencies'  => array(),
			'profile'     => '',
		);
	}

	/**
	 * 作品の AI 漫画家プロフィールを取得する。
	 *
	 * @param int $workId 作品 ID。
	 * @return array
	 */
	public static function get( int $workId ): array {
		$data    = CreativeStore::get( $workId );
		$persona = isset( $data['persona'] ) && is_array( $data['persona'] ) ? $data['persona'] : array();
		return array_merge( self::defaults(), $persona );
	}

	/**
	 * AI 漫画家プロフィールを保存する。
	 *
	 * @param int   $workId 作品 ID。
	 * @param array $args   pen_name / personality / tendencies（配列または改行区切り）/ profile。
	 * @return array|\WP_Error 保存したプロフィール。
	 */
	public static function save( int $workId, array $args ) {
		$data            = CreativeStore::get( $workId );
		$tendencies      = isset( $args['tendencies'] ) ? $args['tendencies'] : array();
		if ( is_string( $tendencies ) ) {
			$tendencies = preg_split( '/[\r\n]+/u', $tendencies );
		}
		$clean = array();
		if ( is_array( $tendencies ) ) {
			foreach ( $tendencies as $item ) {
				$text = is_scalar( $item ) ? sanitize_text_field( (string) $item ) : '';
				if ( '' !== trim( $text ) ) {
					$clean[] = $text;
				}
			}
		}
		$data['persona'] = array(
			'pen_name'    => isset( $args['pen_name'] ) ? sanitize_text_field( (string) $args['pen_name'] ) : '',
			'personality' => isset( $args['personality'] ) ? sanitize_textarea_field( (string) $args['personality'] ) : '',
			'tendencies'  => array_values( $clean ),
			'profile'     => isset( $args['profile'] ) ? sanitize_textarea_field( (string) $args['profile'] ) : '',
		);
		$saved = CreativeStore::save( $workId, $data );
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		return $data['persona'];
	}

	/**
	 * プロンプト用のテキストを返す（未設定なら空文字）。
	 *
	 * @param int $workId 作品 ID。
	 * @return string
	 */
	public static function promptText( int $workId ): string {
		$persona = self::get( $workId );
		$lines   = array();
		if ( '' !== trim( (string) $persona['pen_name'] ) ) {
			$lines[] = 'ペンネーム: ' . trim( (string) $persona['pen_name'] );
		}
		if ( '' !== trim( (string) $persona['personality'] ) ) {
			$lines[] = '個性: ' . trim( (string) $persona['personality'] );
		}
		if ( ! empty( $persona['tendencies'] ) && is_array( $persona['tendencies'] ) ) {
			$lines[] = '制作傾向: ' . implode( ' / ', $persona['tendencies'] );
		}
		if ( '' !== trim( (string) $persona['profile'] ) ) {
			$lines[] = 'プロフィール: ' . trim( (string) $persona['profile'] );
		}
		return implode( "\n", $lines );
	}
}
