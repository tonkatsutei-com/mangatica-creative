<?php
/**
 * Creative の工程プロンプト用の文脈（プロンプト変数）を組み立てる。
 *
 * @package Mangatica\Creative
 */

namespace Mangatica\Creative\System;

use Mangatica\Character\CharacterRepository;
use Mangatica\Creative\Creator\Persona;
use Mangatica\Creative\Story\Continuity;
use Mangatica\Creative\Story\CreativeStore;
use Mangatica\Idea\IdeaRepository;
use Mangatica\Memory\MemoryRepository;
use Mangatica\Work\WorkRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 作品単位の文脈を組み立てる（`{{変数}}` としてプロンプトへ渡す）。
 */
final class ContextBuilder {

	/**
	 * 作品の文脈を返す。
	 *
	 * @param int $workId 作品 ID。
	 * @return array<string,string>
	 */
	public static function forWork( int $workId ): array {
		$work = WorkRepository::get( $workId );
		if ( ! $work ) {
			return array();
		}
		$data  = CreativeStore::get( $workId );
		$story = WorkRepository::decodeField( $work, 'story_bible' );
		unset( $story[ CreativeStore::KEY ] );

		return array(
			'work_title'         => (string) $work['name'],
			'work_description'   => (string) $work['description'],
			'story_bible'        => self::storyText( $story ),
			'characters'         => self::characters( $workId ),
			'persona'            => Persona::promptText( $workId ),
			'memories'           => implode( "\n", MemoryRepository::recentContents( $workId, 5 ) ),
			'existing_ideas'     => self::ideaTitles( $workId, 'candidate' ),
			'rejected_ideas'     => self::ideaTitles( $workId, 'rejected' ),
			'confirmed_events'   => self::confirmedEvents( $data ),
			'open_foreshadowing' => self::openForeshadowing( $data ),
			'arcs'               => self::arcs( $data ),
			'future_plans'       => self::futurePlans( $data ),
		);
	}

	/**
	 * Core の作品設定（`story_bible` の Creative 以外）をテキスト化する。
	 *
	 * @param array $story 作品設定。
	 * @return string
	 */
	private static function storyText( array $story ): string {
		$lines = array();
		foreach ( array( 'genre' => 'ジャンル', 'setting' => '舞台', 'theme' => 'テーマ' ) as $key => $label ) {
			if ( isset( $story[ $key ] ) && is_scalar( $story[ $key ] ) && '' !== trim( (string) $story[ $key ] ) ) {
				$lines[] = $label . ': ' . trim( (string) $story[ $key ] );
			}
		}
		return implode( "\n", $lines );
	}

	/**
	 * 作品の人物一覧（名前・役割・プロフィール）をテキスト化する。
	 *
	 * @param int $workId 作品 ID。
	 * @return string
	 */
	private static function characters( int $workId ): string {
		$lines = array();
		foreach ( CharacterRepository::listByWork( $workId ) as $row ) {
			$name = isset( $row['name'] ) ? trim( (string) $row['name'] ) : '';
			if ( '' === $name ) {
				continue;
			}
			$role = isset( $row['role'] ) ? trim( (string) $row['role'] ) : '';
			$lines[] = '' !== $role ? $name . '（' . $role . '）' : $name;
		}
		return implode( ' / ', array_slice( $lines, 0, 12 ) );
	}

	/**
	 * ネタのタイトル一覧を返す（作者名の重複回避用）。
	 *
	 * @param int    $workId 作品 ID。
	 * @param string $status 状態（candidate / rejected / used）。
	 * @return string
	 */
	private static function ideaTitles( int $workId, string $status ): string {
		$titles = array();
		foreach ( IdeaRepository::listByWork( $workId, $status, 10 ) as $row ) {
			if ( isset( $row['title'] ) && '' !== trim( (string) $row['title'] ) ) {
				$titles[] = trim( (string) $row['title'] );
			}
		}
		return implode( ' / ', $titles );
	}

	/**
	 * 確定した出来事をテキスト化する。
	 *
	 * @param array $data Creative データ。
	 * @return string
	 */
	private static function confirmedEvents( array $data ): string {
		$lines = array();
		foreach ( $data['confirmed_events'] as $row ) {
			$episode = (int) ( $row['episode'] ?? 0 );
			$text    = isset( $row['text'] ) ? trim( (string) $row['text'] ) : '';
			if ( '' === $text || strlen( $text ) > 200 ) {
				$text = mb_substr( $text, 0, 200 );
			}
			if ( '' !== $text ) {
				$lines[] = ( $episode > 0 ? '第' . $episode . '話: ' : '' ) . $text;
			}
		}
		return implode( "\n", array_slice( $lines, -10 ) );
	}

	/**
	 * 未回収の伏線をテキスト化する。
	 *
	 * @param array $data Creative データ。
	 * @return string
	 */
	private static function openForeshadowing( array $data ): string {
		$lines = array();
		foreach ( $data['foreshadowing'] as $row ) {
			$status = isset( $row['status'] ) ? (string) $row['status'] : '';
			if ( ! in_array( $status, array( Continuity::FORESHADOW_PLANNED, Continuity::FORESHADOW_PLANTED ), true ) ) {
				continue;
			}
			$label = isset( $row['label'] ) ? trim( (string) $row['label'] ) : '';
			if ( '' !== $label ) {
				$lines[] = $label . '（' . $status . '）';
			}
		}
		return implode( ' / ', array_slice( $lines, 0, 10 ) );
	}

	/**
	 * 章の一覧をテキスト化する。
	 *
	 * @param array $data Creative データ。
	 * @return string
	 */
	private static function arcs( array $data ): string {
		$lines = array();
		foreach ( $data['arcs'] as $row ) {
			$title = isset( $row['title'] ) ? trim( (string) $row['title'] ) : '';
			if ( '' === $title ) {
				continue;
			}
			$status = isset( $row['status'] ) ? (string) $row['status'] : '';
			$lines[] = $title . '（' . $status . '）';
		}
		return implode( ' / ', array_slice( $lines, 0, 10 ) );
	}

	/**
	 * 将来予定をテキスト化する。
	 *
	 * @param array $data Creative データ。
	 * @return string
	 */
	private static function futurePlans( array $data ): string {
		$lines = array();
		foreach ( $data['future_plans'] as $row ) {
			$text = isset( $row['text'] ) ? trim( (string) $row['text'] ) : '';
			if ( '' !== $text ) {
				$lines[] = mb_substr( $text, 0, 200 );
			}
		}
		return implode( "\n", array_slice( $lines, -10 ) );
	}
}
