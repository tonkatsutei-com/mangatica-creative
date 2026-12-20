/**
 * Creative 管理画面のタブ切り替え。
 *
 * DOM API のみを使い、HTML 文字列は組み立てない。
 * JS が無効な場合は全パネルを表示する（テンプレート側で display を制御しない）。
 */
( function () {
	'use strict';

	/**
	 * 指定したタブを表示する。
	 *
	 * @param {string} key タブのキー。
	 */
	function activateTab( key ) {
		var tabs = document.querySelectorAll( '[data-mangatica-tab]' );
		var panels = document.querySelectorAll( '[data-mangatica-tabpanel]' );
		var exists = false;

		panels.forEach( function ( panel ) {
			if ( panel.getAttribute( 'data-mangatica-tabpanel' ) === key ) {
				exists = true;
			}
		} );
		if ( ! exists ) {
			return;
		}

		tabs.forEach( function ( tab ) {
			var active = tab.getAttribute( 'data-mangatica-tab' ) === key;
			tab.classList.toggle( 'is-active', active );
			tab.setAttribute( 'aria-selected', active ? 'true' : 'false' );
		} );
		panels.forEach( function ( panel ) {
			panel.style.display = panel.getAttribute( 'data-mangatica-tabpanel' ) === key ? '' : 'none';
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var tabs = document.querySelectorAll( '[data-mangatica-tab]' );
		if ( 0 === tabs.length ) {
			return;
		}
		tabs.forEach( function ( tab ) {
			tab.addEventListener( 'click', function ( event ) {
				event.preventDefault();
				activateTab( tab.getAttribute( 'data-mangatica-tab' ) );
			} );
		} );
		var initial = document.querySelector( '[data-mangatica-tab].is-active' );
		activateTab( initial ? initial.getAttribute( 'data-mangatica-tab' ) : tabs[0].getAttribute( 'data-mangatica-tab' ) );
	} );

	window.mangaticaCreativeActivateTab = activateTab;
}() );
