<?php
/**
 * 長期記憶・関連情報検索（EXT-C05）。
 *
 * @package Mangatica\Creative
 */

namespace Mangatica\Creative\Memory;

use Mangatica\Creative\Story\CreativeStore;
use Mangatica\Episode\EpisodeRepository;
use Mangatica\Idea\IdeaRepository;
use Mangatica\Memory\MemoryRepository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * 記憶・ネタ・エピソード・確定した出来事を横断して語で検索する。
 *
 * Core のリポジトリ（公開 API）から読み出し、PHP 側で一致数を数えて並べる
 * （埋め込み検索は将来候補。EXT-C05）。
 */
final class MemoryRecall {

	/**
	 * 検索の重み（種類ごと）。
	 */
	private const WEIGHTS = array(
		'memory'          => 2,
		'confirmed_event' => 2,
		'episode'         => 1,
		'idea'            => 1,
	);

	/**
	 * 語で検索する。
	 *
	 * @param int    $workId 作品 ID。
	 * @param string $query  検索語（空白区切りで複数語）。
	 * @param int    $limit  件数。
	 * @return array[] 項目の配列（score 降順）。
	 */
	public static function search( int $workId, string $query, int $limit = 10 ): array {
		$words = self::words( $query );
		if ( empty( $words ) || $workId <= 0 ) {
			return array();
		}
		$items = array();

		foreach ( MemoryRepository::listByWork( $workId, 'confirmed', 200 ) as $row ) {
			$text = isset( $row['content'] ) ? (string) $row['content'] : '';
			self::push( $items, 'memory', (int) ( $row['id'] ?? 0 ), $text, $text, null, $words );
		}

		foreach ( IdeaRepository::listByWork( $workId, '', 200 ) as $row ) {
			$title = isset( $row['title'] ) ? (string) $row['title'] : '';
			$text  = isset( $row['content'] ) ? (string) $row['content'] : '';
			self::push( $items, 'idea', (int) ( $row['id'] ?? 0 ), $title, $title . "\n" . $text, null, $words );
		}

		foreach ( EpisodeRepository::listByWork( $workId, 200 ) as $row ) {
			$title   = isset( $row['title'] ) ? (string) $row['title'] : '';
			$summary = isset( $row['summary'] ) ? (string) $row['summary'] : '';
			self::push( $items, 'episode', (int) ( $row['id'] ?? 0 ), $title, $title . "\n" . $summary, (int) ( $row['episode_number'] ?? 0 ), $words );
		}

		foreach ( CreativeStore::get( $workId )['confirmed_events'] as $row ) {
			$text = isset( $row['text'] ) ? (string) $row['text'] : '';
			self::push( $items, 'confirmed_event', (int) ( $row['id'] ?? 0 ), self::title( $text ), $text, isset( $row['episode'] ) ? (int) $row['episode'] : null, $words );
		}

		usort(
			$items,
			static function ( array $a, array $b ): int {
				if ( $a['score'] !== $b['score'] ) {
					return $b['score'] <=> $a['score'];
				}
				return $b['id'] <=> $a['id'];
			}
		);
		return array_slice( $items, 0, max( 1, $limit ) );
	}

	/**
	 * エピソードに関連する情報を検索する（題名・概要・セリフから語を拾う）。
	 *
	 * @param int $workId    作品 ID。
	 * @param int $episodeId エピソード ID。
	 * @param int $limit     件数。
	 * @return array[]
	 */
	public static function related( int $workId, int $episodeId, int $limit = 10 ): array {
		$episode = EpisodeRepository::get( $episodeId );
		if ( ! $episode || (int) $episode['work_id'] !== $workId ) {
			return array();
		}
		$parts   = array( (string) $episode['title'], (string) $episode['summary'] );
		$script  = EpisodeRepository::decodeField( $episode, 'script' );
		$panels  = isset( $script['panels'] ) && is_array( $script['panels'] ) ? $script['panels'] : array();
		foreach ( array_slice( $panels, 0, 4 ) as $panel ) {
			if ( is_array( $panel ) && isset( $panel['dialogue'] ) ) {
				$parts[] = (string) $panel['dialogue'];
			}
		}
		$query  = implode( ' ', $parts );
		$result = array();
		foreach ( self::search( $workId, $query, $limit + 5 ) as $item ) {
			if ( 'episode' === $item['type'] && (int) $item['id'] === $episodeId ) {
				continue;
			}
			$result[] = $item;
			if ( count( $result ) >= $limit ) {
				break;
			}
		}
		return $result;
	}

	/**
	 * 項目を追加する（一致した語の数 × 重みで採点し、完全一致は加点する）。
	 *
	 * @param array    $items   項目の配列（参照）。
	 * @param string   $type    種類。
	 * @param int      $id      行 ID。
	 * @param string   $title   見出し。
	 * @param string   $text    検索対象の本文。
	 * @param int|null $episode 話番号。
	 * @param string[] $words   検索語。
	 * @return void
	 */
	private static function push( array &$items, string $type, int $id, string $title, string $text, ?int $episode, array $words ): void {
		if ( '' === trim( $text ) ) {
			return;
		}
		$hits = 0;
		$hay  = mb_strtolower( $text );
		foreach ( $words as $word ) {
			if ( '' !== $word && false !== mb_strpos( $hay, $word ) ) {
				$hits++;
			}
		}
		if ( $hits <= 0 ) {
			return;
		}
		$score = $hits * ( self::WEIGHTS[ $type ] ?? 1 );
		if ( false !== mb_strpos( $hay, mb_strtolower( trim( implode( ' ', $words ) ) ) ) ) {
			$score += 3;
		}
		$items[] = array(
			'type'    => $type,
			'id'      => $id,
			'title'   => '' !== trim( $title ) ? $title : self::title( $text ),
			'text'    => $text,
			'episode' => $episode,
			'score'   => $score,
		);
	}

	/**
	 * 検索語を小文字の配列へ分割する（2 文字以上）。
	 *
	 * @param string $query 検索語。
	 * @return string[]
	 */
	private static function words( string $query ): array {
		$parts = preg_split( '/[\s　、,]+/u', mb_strtolower( trim( $query ) ) );
		$words = array();
		foreach ( is_array( $parts ) ? $parts : array() as $part ) {
			$part = trim( (string) $part );
			if ( mb_strlen( $part ) >= 2 && ! in_array( $part, $words, true ) ) {
				$words[] = $part;
			}
		}
		return $words;
	}

	/**
	 * 本文の先頭から見出しを作る。
	 *
	 * @param string $text 本文。
	 * @return string
	 */
	private static function title( string $text ): string {
		$line = trim( (string) strtok( trim( $text ), "\n" ) );
		return mb_strlen( $line ) > 40 ? mb_substr( $line, 0, 40 ) . '…' : $line;
	}
}
