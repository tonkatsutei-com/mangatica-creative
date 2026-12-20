<?php
/**
 * Creative 管理画面のテンプレート。
 *
 * 実行コード（AdminPage）がエスケープ済みの値を渡す。静的ラベルはこのファイルで gettext 化する。
 *
 * @package Mangatica\Creative
 */

// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- 動的な値は AdminPage がエスケープ済み。
?>
<div class="wrap mangatica-creative">
	<h1><?php echo $model['page_title']; ?></h1>
	<p class="mangatica-creative__desc"><?php echo $model['page_desc']; ?></p>

	<?php if ( '' !== $model['notice'] ) : ?>
		<div class="notice notice-success is-dismissible"><p><?php echo $model['notice']; ?></p></div>
	<?php endif; ?>

	<nav class="mangatica-creative__tabs" role="tablist" aria-label="<?php esc_attr_e( 'Creative のセクション', 'mangatica-creative' ); ?>">
		<?php foreach ( $model['tabs'] as $tab ) : ?>
			<a class="mangatica-creative__tab<?php echo $tab['active'] ? ' is-active' : ''; ?>" id="mangatica-tab-<?php echo $tab['key']; ?>" href="#mangatica-panel-<?php echo $tab['key']; ?>" role="tab" aria-controls="mangatica-panel-<?php echo $tab['key']; ?>" aria-selected="<?php echo $tab['active'] ? 'true' : 'false'; ?>" data-mangatica-tab="<?php echo $tab['key']; ?>"><?php echo $tab['label']; ?></a>
		<?php endforeach; ?>
	</nav>

	<div class="mangatica-creative__works">
		<strong><?php esc_html_e( '対象の作品', 'mangatica-creative' ); ?>:</strong>
		<?php if ( ! $model['has_works'] ) : ?>
			<p class="description"><?php esc_html_e( '作品がありません。先に Mangatica Core で作品を登録してください。', 'mangatica-creative' ); ?></p>
		<?php else : ?>
			<ul class="mangatica-creative__work-list">
				<?php foreach ( $model['works'] as $work ) : ?>
					<li>
						<?php if ( $work['active'] ) : ?>
							<strong><?php echo $work['name']; ?></strong>
						<?php else : ?>
							<a href="<?php echo $work['url']; ?>"><?php echo $work['name']; ?></a>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</div>

	<div class="mangatica-creative__panels" data-mangatica-tabpanels>

		<div class="mangatica-creative__panel" id="mangatica-panel-license" role="tabpanel" aria-labelledby="mangatica-tab-license" data-mangatica-tabpanel="license">
			<h2><?php esc_html_e( 'ライセンスの状態', 'mangatica-creative' ); ?></h2>
			<table class="widefat striped mangatica-creative__table">
				<tbody>
					<tr>
						<th scope="row"><?php esc_html_e( '状態', 'mangatica-creative' ); ?></th>
						<td><strong data-state="<?php echo $model['state']; ?>"><?php echo $model['state_label']; ?></strong></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'ライセンスキー', 'mangatica-creative' ); ?></th>
						<td>
							<?php
							if ( $model['has_license'] ) {
								echo $model['license'];
							} else {
								esc_html_e( '未設定', 'mangatica-creative' );
							}
							?>
						</td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( '製品', 'mangatica-creative' ); ?></th>
						<td><?php echo $model['product']; ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( '有効期限', 'mangatica-creative' ); ?></th>
						<td><?php echo $model['expires_at']; ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( '最終確認（有効）', 'mangatica-creative' ); ?></th>
						<td><?php echo $model['verified_at']; ?></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( '最終試行', 'mangatica-creative' ); ?></th>
						<td><?php echo $model['attempted_at']; ?></td>
					</tr>
					<?php if ( $model['has_error'] ) : ?>
						<tr>
							<th scope="row"><?php esc_html_e( '最終エラー', 'mangatica-creative' ); ?></th>
							<td><code><?php echo $model['last_error']; ?></code></td>
						</tr>
					<?php endif; ?>
				</tbody>
			</table>

			<h2><?php esc_html_e( 'ライセンスキーの設定', 'mangatica-creative' ); ?></h2>
			<form method="post" action="<?php echo $model['form_action']; ?>">
				<input type="hidden" name="action" value="<?php echo $model['action_save']; ?>" />
				<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_save']; ?>" />
				<p>
					<label for="mangatica-license-key"><?php esc_html_e( 'ライセンスキー', 'mangatica-creative' ); ?></label><br />
					<input type="password" id="mangatica-license-key" name="<?php echo $model['field_name']; ?>" class="regular-text" autocomplete="off" />
				</p>
				<p class="description"><?php esc_html_e( '空にして保存するとライセンスキーを削除します。ライセンスキーは販売サイトの契約情報に記載されています。', 'mangatica-creative' ); ?></p>
				<p><button type="submit" class="button button-primary"><?php esc_html_e( '保存して検証', 'mangatica-creative' ); ?></button></p>
			</form>

			<h2><?php esc_html_e( '再検証', 'mangatica-creative' ); ?></h2>
			<form method="post" action="<?php echo $model['form_action']; ?>">
				<input type="hidden" name="action" value="<?php echo $model['action_refresh']; ?>" />
				<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_refresh']; ?>" />
				<p><button type="submit" class="button"><?php esc_html_e( '今すぐ再検証', 'mangatica-creative' ); ?></button></p>
			</form>
			<p class="description"><?php esc_html_e( 'Creative は契約の期限日まで有効です（猶予期間はありません）。ライセンスが無効になっても、保存済みのデータは保持されます。', 'mangatica-creative' ); ?></p>
		</div>

		<div class="mangatica-creative__panel" id="mangatica-panel-longform" role="tabpanel" aria-labelledby="mangatica-tab-longform" data-mangatica-tabpanel="longform">
			<h2><?php esc_html_e( '長編の構成', 'mangatica-creative' ); ?></h2>
			<?php if ( ! $model['has_works'] || $model['work_id'] <= 0 ) : ?>
				<p><?php esc_html_e( '対象の作品を選択してください。', 'mangatica-creative' ); ?></p>
			<?php else : ?>
				<p><?php esc_html_e( '作品', 'mangatica-creative' ); ?>: <strong><?php echo $model['work_name']; ?></strong></p>
				<?php if ( ! $model['can_edit'] ) : ?>
					<p class="description"><?php esc_html_e( '長編の構成を編集する権限がありません。', 'mangatica-creative' ); ?></p>
				<?php endif; ?>

				<h3><?php esc_html_e( '前話の順序ガード', 'mangatica-creative' ); ?></h3>
				<form method="post" action="<?php echo $model['form_action']; ?>">
					<input type="hidden" name="action" value="<?php echo $model['action_longform']; ?>" />
					<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_longform']; ?>" />
					<input type="hidden" name="mangatica_work_id" value="<?php echo (int) $model['work_id']; ?>" />
					<input type="hidden" name="mangatica_op" value="toggle_guard" />
					<label><input type="checkbox" name="mangatica_order_guard" value="1"<?php echo $model['order_guard_checked']; ?> /> <?php esc_html_e( '前話が完成するまで次の話の生成を止める', 'mangatica-creative' ); ?></label>
					<p class="description"><?php esc_html_e( 'Creative のデータがある作品だけに適用されます（既存の作品には影響しません）。', 'mangatica-creative' ); ?></p>
					<p><button type="submit" class="button"><?php esc_html_e( '保存', 'mangatica-creative' ); ?></button></p>
				</form>

				<h3><?php esc_html_e( '章（アーク）', 'mangatica-creative' ); ?></h3>
				<?php if ( ! $model['has_arcs'] ) : ?>
					<p class="description"><?php esc_html_e( '章はまだありません。', 'mangatica-creative' ); ?></p>
				<?php else : ?>
					<table class="widefat striped mangatica-creative__table">
						<thead><tr>
							<th scope="col"><?php esc_html_e( '章', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '状態', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '話', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '概要', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '操作', 'mangatica-creative' ); ?></th>
						</tr></thead>
						<tbody>
							<?php foreach ( $model['arcs'] as $arc ) : ?>
								<tr>
									<td><strong><?php echo $arc['title']; ?></strong></td>
									<td><?php echo $arc['status']; ?></td>
									<td><?php echo $arc['episodes']; ?></td>
									<td><?php echo $arc['summary']; ?></td>
									<td>
										<form method="post" action="<?php echo $model['form_action']; ?>">
											<input type="hidden" name="action" value="<?php echo $model['action_longform']; ?>" />
											<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_longform']; ?>" />
											<input type="hidden" name="mangatica_work_id" value="<?php echo (int) $model['work_id']; ?>" />
											<input type="hidden" name="mangatica_op" value="remove_arc" />
											<input type="hidden" name="mangatica_arc_id" value="<?php echo (int) $arc['id']; ?>" />
											<button type="submit" class="button-link mangatica-creative__danger"><?php esc_html_e( '削除', 'mangatica-creative' ); ?></button>
										</form>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
				<?php if ( $model['can_edit'] ) : ?>
					<form method="post" action="<?php echo $model['form_action']; ?>" class="mangatica-creative__form">
						<input type="hidden" name="action" value="<?php echo $model['action_longform']; ?>" />
						<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_longform']; ?>" />
						<input type="hidden" name="mangatica_work_id" value="<?php echo (int) $model['work_id']; ?>" />
						<input type="hidden" name="mangatica_op" value="add_arc" />
						<p>
							<label for="mangatica-arc-title"><?php esc_html_e( '章のタイトル', 'mangatica-creative' ); ?></label><br />
							<input type="text" id="mangatica-arc-title" name="mangatica_arc_title" class="regular-text" />
						</p>
						<p>
							<label for="mangatica-arc-status"><?php esc_html_e( '状態', 'mangatica-creative' ); ?></label><br />
							<select id="mangatica-arc-status" name="mangatica_arc_status">
								<?php foreach ( $model['arc_statuses'] as $option ) : ?>
									<option value="<?php echo $option['value']; ?>"><?php echo $option['label']; ?></option>
								<?php endforeach; ?>
							</select>
						</p>
						<p>
							<label for="mangatica-arc-episodes"><?php esc_html_e( '話（カンマ区切りの話番号）', 'mangatica-creative' ); ?></label><br />
							<input type="text" id="mangatica-arc-episodes" name="mangatica_arc_episodes" class="regular-text" placeholder="1, 2, 3" />
						</p>
						<p>
							<label for="mangatica-arc-summary"><?php esc_html_e( '概要', 'mangatica-creative' ); ?></label><br />
							<textarea id="mangatica-arc-summary" name="mangatica_arc_summary" rows="3" class="large-text"></textarea>
						</p>
						<p><button type="submit" class="button"><?php esc_html_e( '章を追加', 'mangatica-creative' ); ?></button></p>
					</form>
				<?php endif; ?>
				<h3><?php esc_html_e( '将来予定（未確定）', 'mangatica-creative' ); ?></h3>
				<?php if ( ! $model['has_future_plans'] ) : ?>
					<p class="description"><?php esc_html_e( '将来予定はまだありません。', 'mangatica-creative' ); ?></p>
				<?php else : ?>
					<table class="widefat striped mangatica-creative__table">
						<thead><tr>
							<th scope="col"><?php esc_html_e( '予定', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '確定', 'mangatica-creative' ); ?></th>
						</tr></thead>
						<tbody>
							<?php foreach ( $model['future_plans'] as $plan ) : ?>
								<tr>
									<td><?php echo $plan['text']; ?></td>
									<td>
										<form method="post" action="<?php echo $model['form_action']; ?>">
											<input type="hidden" name="action" value="<?php echo $model['action_longform']; ?>" />
											<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_longform']; ?>" />
											<input type="hidden" name="mangatica_work_id" value="<?php echo (int) $model['work_id']; ?>" />
											<input type="hidden" name="mangatica_op" value="confirm_plan" />
											<input type="hidden" name="mangatica_plan_id" value="<?php echo (int) $plan['id']; ?>" />
											<label for="mangatica-plan-episode-<?php echo (int) $plan['id']; ?>"><?php esc_html_e( '話', 'mangatica-creative' ); ?></label>
											<input type="number" id="mangatica-plan-episode-<?php echo (int) $plan['id']; ?>" name="mangatica_event_episode" min="0" step="1" value="0" class="small-text" />
											<button type="submit" class="button"><?php esc_html_e( '確定へ移す', 'mangatica-creative' ); ?></button>
										</form>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
				<?php if ( $model['can_edit'] ) : ?>
					<form method="post" action="<?php echo $model['form_action']; ?>" class="mangatica-creative__form">
						<input type="hidden" name="action" value="<?php echo $model['action_longform']; ?>" />
						<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_longform']; ?>" />
						<input type="hidden" name="mangatica_work_id" value="<?php echo (int) $model['work_id']; ?>" />
						<input type="hidden" name="mangatica_op" value="add_plan" />
						<p>
							<label for="mangatica-plan-text"><?php esc_html_e( '将来予定の内容', 'mangatica-creative' ); ?></label><br />
							<textarea id="mangatica-plan-text" name="mangatica_plan_text" rows="2" class="large-text"></textarea>
						</p>
						<p><button type="submit" class="button"><?php esc_html_e( '将来予定を追加', 'mangatica-creative' ); ?></button></p>
					</form>
				<?php endif; ?>

				<h3><?php esc_html_e( '確定した出来事', 'mangatica-creative' ); ?></h3>
				<?php if ( ! $model['has_events'] ) : ?>
					<p class="description"><?php esc_html_e( '確定した出来事はまだありません。', 'mangatica-creative' ); ?></p>
				<?php else : ?>
					<table class="widefat striped mangatica-creative__table">
						<thead><tr>
							<th scope="col"><?php esc_html_e( '話', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '出来事', 'mangatica-creative' ); ?></th>
						</tr></thead>
						<tbody>
							<?php foreach ( $model['confirmed_events'] as $event ) : ?>
								<tr>
									<td><?php echo $event['episode']; ?></td>
									<td><?php echo $event['text']; ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
				<?php if ( $model['can_edit'] ) : ?>
					<form method="post" action="<?php echo $model['form_action']; ?>" class="mangatica-creative__form">
						<input type="hidden" name="action" value="<?php echo $model['action_longform']; ?>" />
						<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_longform']; ?>" />
						<input type="hidden" name="mangatica_work_id" value="<?php echo (int) $model['work_id']; ?>" />
						<input type="hidden" name="mangatica_op" value="add_event" />
						<p>
							<label for="mangatica-event-episode"><?php esc_html_e( '話番号', 'mangatica-creative' ); ?></label><br />
							<input type="number" id="mangatica-event-episode" name="mangatica_event_episode" min="0" step="1" value="0" class="small-text" />
						</p>
						<p>
							<label for="mangatica-event-text"><?php esc_html_e( '出来事', 'mangatica-creative' ); ?></label><br />
							<textarea id="mangatica-event-text" name="mangatica_event_text" rows="2" class="large-text"></textarea>
						</p>
						<p><button type="submit" class="button"><?php esc_html_e( '確定した出来事を追加', 'mangatica-creative' ); ?></button></p>
					</form>
				<?php endif; ?>

			<?php endif; ?>
		</div>

		<div class="mangatica-creative__panel" id="mangatica-panel-continuity" role="tabpanel" aria-labelledby="mangatica-tab-continuity" data-mangatica-tabpanel="continuity">
			<h2><?php esc_html_e( '継続性（伏線・人物関係・成長・世界観）', 'mangatica-creative' ); ?></h2>
			<?php if ( ! $model['has_works'] || $model['work_id'] <= 0 ) : ?>
				<p><?php esc_html_e( '対象の作品を選択してください。', 'mangatica-creative' ); ?></p>
			<?php else : ?>
				<p><?php esc_html_e( '作品', 'mangatica-creative' ); ?>: <strong><?php echo $model['work_name']; ?></strong></p>

				<h3><?php esc_html_e( '伏線と回収状態', 'mangatica-creative' ); ?></h3>
				<?php if ( ! $model['has_foreshadowing'] ) : ?>
					<p class="description"><?php esc_html_e( '伏線はまだありません。', 'mangatica-creative' ); ?></p>
				<?php else : ?>
					<table class="widefat striped mangatica-creative__table">
						<thead><tr>
							<th scope="col"><?php esc_html_e( '伏線', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '設置', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '回収予定', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '状態', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( 'メモ', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '操作', 'mangatica-creative' ); ?></th>
						</tr></thead>
						<tbody>
							<?php foreach ( $model['foreshadowing'] as $row ) : ?>
								<tr>
									<td><strong><?php echo $row['label']; ?></strong></td>
									<td><?php echo $row['planted_in']; ?></td>
									<td><?php echo $row['payoff_in']; ?></td>
									<td><?php echo $row['status']; ?></td>
									<td><?php echo $row['notes']; ?></td>
									<td>
										<?php if ( $model['can_edit'] ) : ?>
											<form method="post" action="<?php echo $model['form_action']; ?>">
												<input type="hidden" name="action" value="<?php echo $model['action_continuity']; ?>" />
												<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_continuity']; ?>" />
												<input type="hidden" name="mangatica_work_id" value="<?php echo (int) $model['work_id']; ?>" />
												<input type="hidden" name="mangatica_op" value="foreshadow_status" />
												<input type="hidden" name="mangatica_foreshadow_id" value="<?php echo (int) $row['id']; ?>" />
												<select name="mangatica_foreshadow_status" aria-label="<?php esc_attr_e( '伏線の状態', 'mangatica-creative' ); ?>">
													<?php foreach ( $model['foreshadow_statuses'] as $option ) : ?>
														<option value="<?php echo $option['value']; ?>"<?php echo $option['value'] === $row['status_value'] ? ' selected="selected"' : ''; ?>><?php echo $option['label']; ?></option>
													<?php endforeach; ?>
												</select>
												<button type="submit" class="button"><?php esc_html_e( '変更', 'mangatica-creative' ); ?></button>
											</form>
											<form method="post" action="<?php echo $model['form_action']; ?>">
												<input type="hidden" name="action" value="<?php echo $model['action_continuity']; ?>" />
												<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_continuity']; ?>" />
												<input type="hidden" name="mangatica_work_id" value="<?php echo (int) $model['work_id']; ?>" />
												<input type="hidden" name="mangatica_op" value="remove_foreshadow" />
												<input type="hidden" name="mangatica_foreshadow_id" value="<?php echo (int) $row['id']; ?>" />
												<button type="submit" class="button-link mangatica-creative__danger"><?php esc_html_e( '削除', 'mangatica-creative' ); ?></button>
											</form>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
				<?php if ( $model['can_edit'] ) : ?>
					<form method="post" action="<?php echo $model['form_action']; ?>" class="mangatica-creative__form">
						<input type="hidden" name="action" value="<?php echo $model['action_continuity']; ?>" />
						<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_continuity']; ?>" />
						<input type="hidden" name="mangatica_work_id" value="<?php echo (int) $model['work_id']; ?>" />
						<input type="hidden" name="mangatica_op" value="add_foreshadow" />
						<p>
							<label for="mangatica-foreshadow-label"><?php esc_html_e( '伏線の内容', 'mangatica-creative' ); ?></label><br />
							<input type="text" id="mangatica-foreshadow-label" name="mangatica_foreshadow_label" class="regular-text" />
						</p>
						<p>
							<label for="mangatica-foreshadow-planted"><?php esc_html_e( '設置する話', 'mangatica-creative' ); ?></label>
							<input type="number" id="mangatica-foreshadow-planted" name="mangatica_foreshadow_planted" min="0" step="1" value="0" class="small-text" />
							<label for="mangatica-foreshadow-payoff"><?php esc_html_e( '回収する話', 'mangatica-creative' ); ?></label>
							<input type="number" id="mangatica-foreshadow-payoff" name="mangatica_foreshadow_payoff" min="0" step="1" value="0" class="small-text" />
						</p>
						<p>
							<label for="mangatica-foreshadow-notes"><?php esc_html_e( 'メモ', 'mangatica-creative' ); ?></label><br />
							<textarea id="mangatica-foreshadow-notes" name="mangatica_foreshadow_notes" rows="2" class="large-text"></textarea>
						</p>
						<p><button type="submit" class="button"><?php esc_html_e( '伏線を追加', 'mangatica-creative' ); ?></button></p>
					</form>
				<?php endif; ?>
				<h3><?php esc_html_e( '人物関係', 'mangatica-creative' ); ?></h3>
				<?php if ( ! $model['has_relationships'] ) : ?>
					<p class="description"><?php esc_html_e( '人物関係はまだありません。', 'mangatica-creative' ); ?></p>
				<?php else : ?>
					<table class="widefat striped mangatica-creative__table">
						<thead><tr>
							<th scope="col"><?php esc_html_e( '人物 A', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '人物 B', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '関係', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( 'メモ', 'mangatica-creative' ); ?></th>
						</tr></thead>
						<tbody>
							<?php foreach ( $model['relationships'] as $row ) : ?>
								<tr>
									<td><?php echo $row['a']; ?></td>
									<td><?php echo $row['b']; ?></td>
									<td><?php echo $row['relation']; ?></td>
									<td><?php echo $row['notes']; ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
				<?php if ( $model['can_edit'] ) : ?>
					<form method="post" action="<?php echo $model['form_action']; ?>" class="mangatica-creative__form">
						<input type="hidden" name="action" value="<?php echo $model['action_continuity']; ?>" />
						<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_continuity']; ?>" />
						<input type="hidden" name="mangatica_work_id" value="<?php echo (int) $model['work_id']; ?>" />
						<input type="hidden" name="mangatica_op" value="add_relation" />
						<p>
							<label for="mangatica-relation-a"><?php esc_html_e( '人物 A', 'mangatica-creative' ); ?></label>
							<input type="text" id="mangatica-relation-a" name="mangatica_relation_a" class="regular-text" />
							<label for="mangatica-relation-b"><?php esc_html_e( '人物 B', 'mangatica-creative' ); ?></label>
							<input type="text" id="mangatica-relation-b" name="mangatica_relation_b" class="regular-text" />
						</p>
						<p>
							<label for="mangatica-relation-text"><?php esc_html_e( '関係', 'mangatica-creative' ); ?></label><br />
							<input type="text" id="mangatica-relation-text" name="mangatica_relation_text" class="regular-text" />
						</p>
						<p>
							<label for="mangatica-relation-notes"><?php esc_html_e( 'メモ', 'mangatica-creative' ); ?></label><br />
							<textarea id="mangatica-relation-notes" name="mangatica_relation_notes" rows="2" class="large-text"></textarea>
						</p>
						<p><button type="submit" class="button"><?php esc_html_e( '人物関係を追加', 'mangatica-creative' ); ?></button></p>
					</form>
				<?php endif; ?>

				<h3><?php esc_html_e( '人物の成長', 'mangatica-creative' ); ?></h3>
				<?php if ( ! $model['has_growth'] ) : ?>
					<p class="description"><?php esc_html_e( '人物の成長はまだありません。', 'mangatica-creative' ); ?></p>
				<?php else : ?>
					<table class="widefat striped mangatica-creative__table">
						<thead><tr>
							<th scope="col"><?php esc_html_e( '人物', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '話', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '変化', 'mangatica-creative' ); ?></th>
						</tr></thead>
						<tbody>
							<?php foreach ( $model['growth'] as $row ) : ?>
								<tr>
									<td><?php echo $row['character']; ?></td>
									<td><?php echo $row['episode']; ?></td>
									<td><?php echo $row['description']; ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
				<?php if ( $model['can_edit'] ) : ?>
					<form method="post" action="<?php echo $model['form_action']; ?>" class="mangatica-creative__form">
						<input type="hidden" name="action" value="<?php echo $model['action_continuity']; ?>" />
						<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_continuity']; ?>" />
						<input type="hidden" name="mangatica_work_id" value="<?php echo (int) $model['work_id']; ?>" />
						<input type="hidden" name="mangatica_op" value="add_growth" />
						<p>
							<label for="mangatica-growth-character"><?php esc_html_e( '人物名', 'mangatica-creative' ); ?></label>
							<input type="text" id="mangatica-growth-character" name="mangatica_growth_character" class="regular-text" />
							<label for="mangatica-growth-episode"><?php esc_html_e( '話番号', 'mangatica-creative' ); ?></label>
							<input type="number" id="mangatica-growth-episode" name="mangatica_growth_episode" min="0" step="1" value="0" class="small-text" />
						</p>
						<p>
							<label for="mangatica-growth-description"><?php esc_html_e( '変化の内容', 'mangatica-creative' ); ?></label><br />
							<textarea id="mangatica-growth-description" name="mangatica_growth_description" rows="2" class="large-text"></textarea>
						</p>
						<p><button type="submit" class="button"><?php esc_html_e( '人物の成長を追加', 'mangatica-creative' ); ?></button></p>
					</form>
				<?php endif; ?>
				<h3><?php esc_html_e( '世界観', 'mangatica-creative' ); ?></h3>
				<form method="post" action="<?php echo $model['form_action']; ?>" class="mangatica-creative__form">
					<input type="hidden" name="action" value="<?php echo $model['action_continuity']; ?>" />
					<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_continuity']; ?>" />
					<input type="hidden" name="mangatica_work_id" value="<?php echo (int) $model['work_id']; ?>" />
					<input type="hidden" name="mangatica_op" value="save_world" />
					<p>
						<label for="mangatica-world-rules"><?php esc_html_e( '世界のルール（1 行 1 項目）', 'mangatica-creative' ); ?></label><br />
						<textarea id="mangatica-world-rules" name="mangatica_world_rules" rows="3" class="large-text"><?php echo $model['world_rules']; ?></textarea>
					</p>
					<p>
						<label for="mangatica-world-locations"><?php esc_html_e( '場所（1 行 1 項目）', 'mangatica-creative' ); ?></label><br />
						<textarea id="mangatica-world-locations" name="mangatica_world_locations" rows="3" class="large-text"><?php echo $model['world_locations']; ?></textarea>
					</p>
					<p>
						<label for="mangatica-world-notes"><?php esc_html_e( 'メモ', 'mangatica-creative' ); ?></label><br />
						<textarea id="mangatica-world-notes" name="mangatica_world_notes" rows="3" class="large-text"><?php echo $model['world_notes']; ?></textarea>
					</p>
					<p><button type="submit" class="button"><?php esc_html_e( '世界観を保存', 'mangatica-creative' ); ?></button></p>
				</form>


			<?php endif; ?>
		</div>

		<div class="mangatica-creative__panel" id="mangatica-panel-persona" role="tabpanel" aria-labelledby="mangatica-tab-persona" data-mangatica-tabpanel="persona">
			<h2><?php esc_html_e( 'AI 漫画家', 'mangatica-creative' ); ?></h2>
			<?php if ( ! $model['has_works'] || $model['work_id'] <= 0 ) : ?>
				<p><?php esc_html_e( '対象の作品を選択してください。', 'mangatica-creative' ); ?></p>
			<?php else : ?>
				<p><?php esc_html_e( '作品', 'mangatica-creative' ); ?>: <strong><?php echo $model['work_name']; ?></strong></p>
				<p class="description"><?php esc_html_e( 'ペンネーム・個性・制作傾向は、Creative の工程（ネタの補充・脚本の評価と修正提案）のプロンプトへ渡されます。', 'mangatica-creative' ); ?></p>
				<?php if ( $model['can_edit'] ) : ?>
					<form method="post" action="<?php echo $model['form_action']; ?>" class="mangatica-creative__form">
						<input type="hidden" name="action" value="<?php echo $model['action_persona']; ?>" />
						<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_persona']; ?>" />
						<input type="hidden" name="mangatica_work_id" value="<?php echo (int) $model['work_id']; ?>" />
						<p>
							<label for="mangatica-persona-pen-name"><?php esc_html_e( 'ペンネーム', 'mangatica-creative' ); ?></label><br />
							<input type="text" id="mangatica-persona-pen-name" name="mangatica_persona_pen_name" class="regular-text" value="<?php echo $model['persona_pen_name']; ?>" />
						</p>
						<p>
							<label for="mangatica-persona-personality"><?php esc_html_e( '個性（作風・人物像）', 'mangatica-creative' ); ?></label><br />
							<textarea id="mangatica-persona-personality" name="mangatica_persona_personality" rows="3" class="large-text"><?php echo $model['persona_personality']; ?></textarea>
						</p>
						<p>
							<label for="mangatica-persona-tendencies"><?php esc_html_e( '制作傾向（1 行 1 項目）', 'mangatica-creative' ); ?></label><br />
							<textarea id="mangatica-persona-tendencies" name="mangatica_persona_tendencies" rows="3" class="large-text"><?php echo $model['persona_tendencies']; ?></textarea>
						</p>
						<p>
							<label for="mangatica-persona-profile"><?php esc_html_e( 'プロフィール', 'mangatica-creative' ); ?></label><br />
							<textarea id="mangatica-persona-profile" name="mangatica_persona_profile" rows="3" class="large-text"><?php echo $model['persona_profile']; ?></textarea>
						</p>
						<p><button type="submit" class="button button-primary"><?php esc_html_e( 'AI 漫画家プロフィールを保存', 'mangatica-creative' ); ?></button></p>
					</form>
				<?php endif; ?>
				<h3><?php esc_html_e( 'プロンプトへ渡す内容（確認用）', 'mangatica-creative' ); ?></h3>
				<textarea readonly="readonly" rows="5" class="large-text" aria-label="<?php esc_attr_e( 'プロンプトへ渡す内容', 'mangatica-creative' ); ?>"><?php echo $model['persona_prompt_text']; ?></textarea>
			<?php endif; ?>
		</div>

		<div class="mangatica-creative__panel" id="mangatica-panel-ideas" role="tabpanel" aria-labelledby="mangatica-tab-ideas" data-mangatica-tabpanel="ideas">
			<h2><?php esc_html_e( 'ネタ帳', 'mangatica-creative' ); ?></h2>
			<?php if ( ! $model['has_works'] || $model['work_id'] <= 0 ) : ?>
				<p><?php esc_html_e( '対象の作品を選択してください。', 'mangatica-creative' ); ?></p>
			<?php else : ?>
				<p><?php esc_html_e( '作品', 'mangatica-creative' ); ?>: <strong><?php echo $model['work_name']; ?></strong></p>

				<h3><?php esc_html_e( '1 回の補充で提案する件数', 'mangatica-creative' ); ?></h3>
				<form method="post" action="<?php echo $model['form_action']; ?>">
					<input type="hidden" name="action" value="<?php echo $model['action_settings']; ?>" />
					<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_settings']; ?>" />
					<label for="mangatica-idea-count"><?php esc_html_e( '件数', 'mangatica-creative' ); ?></label>
					<input type="number" id="mangatica-idea-count" name="mangatica_idea_count" min="1" max="<?php echo (int) $model['idea_count_max']; ?>" step="1" value="<?php echo (int) $model['idea_count']; ?>" class="small-text" />
					<button type="submit" class="button"><?php esc_html_e( '保存', 'mangatica-creative' ); ?></button>
				</form>

				<h3><?php esc_html_e( 'ネタの自動補充（AI）', 'mangatica-creative' ); ?></h3>
				<?php if ( $model['can_generate'] ) : ?>
					<form method="post" action="<?php echo $model['form_action']; ?>">
						<input type="hidden" name="action" value="<?php echo $model['action_ideas']; ?>" />
						<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_ideas']; ?>" />
						<input type="hidden" name="mangatica_work_id" value="<?php echo (int) $model['work_id']; ?>" />
						<input type="hidden" name="mangatica_op" value="expand" />
						<p>
							<label for="mangatica-idea-request"><?php esc_html_e( '要望（任意）', 'mangatica-creative' ); ?></label><br />
							<textarea id="mangatica-idea-request" name="mangatica_idea_request" rows="2" class="large-text"></textarea>
						</p>
						<p class="description"><?php esc_html_e( '設定・人物・AI 漫画家・既存のネタ・却下したネタ・確定した出来事・未回収の伏線を踏まえて提案します。提案は候補としてネタ帳へ追加されます。', 'mangatica-creative' ); ?></p>
						<p><button type="submit" class="button button-primary"><?php esc_html_e( 'ネタを補充（AI）', 'mangatica-creative' ); ?></button></p>
					</form>
				<?php else : ?>
					<p class="description"><?php esc_html_e( 'ネタを補充する権限がありません。', 'mangatica-creative' ); ?></p>
				<?php endif; ?>

				<h3><?php esc_html_e( '候補のネタ', 'mangatica-creative' ); ?></h3>
				<?php if ( ! $model['has_candidates'] ) : ?>
					<p class="description"><?php esc_html_e( '候補のネタはありません。', 'mangatica-creative' ); ?></p>
				<?php else : ?>
					<table class="widefat striped mangatica-creative__table">
						<thead><tr>
							<th scope="col"><?php esc_html_e( 'タイトル', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '内容', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '提案理由', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '操作', 'mangatica-creative' ); ?></th>
						</tr></thead>
						<tbody>
							<?php foreach ( $model['candidate_ideas'] as $idea ) : ?>
								<tr>
									<td><strong><?php echo $idea['title']; ?></strong></td>
									<td><?php echo $idea['content']; ?></td>
									<td><?php echo $idea['reason']; ?></td>
									<td>
										<?php if ( $model['can_generate'] ) : ?>
											<form method="post" action="<?php echo $model['form_action']; ?>">
												<input type="hidden" name="action" value="<?php echo $model['action_ideas']; ?>" />
												<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_ideas']; ?>" />
												<input type="hidden" name="mangatica_work_id" value="<?php echo (int) $model['work_id']; ?>" />
												<input type="hidden" name="mangatica_op" value="reject" />
												<input type="hidden" name="mangatica_idea_id" value="<?php echo (int) $idea['id']; ?>" />
												<button type="submit" class="button-link mangatica-creative__danger"><?php esc_html_e( '却下', 'mangatica-creative' ); ?></button>
											</form>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>

				<h3><?php esc_html_e( '却下したネタ（履歴）', 'mangatica-creative' ); ?></h3>
				<?php if ( ! $model['has_rejected'] ) : ?>
					<p class="description"><?php esc_html_e( '却下したネタはありません。', 'mangatica-creative' ); ?></p>
				<?php else : ?>
					<table class="widefat striped mangatica-creative__table">
						<thead><tr>
							<th scope="col"><?php esc_html_e( 'タイトル', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '内容', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '操作', 'mangatica-creative' ); ?></th>
						</tr></thead>
						<tbody>
							<?php foreach ( $model['rejected_ideas'] as $idea ) : ?>
								<tr>
									<td><strong><?php echo $idea['title']; ?></strong></td>
									<td><?php echo $idea['content']; ?></td>
									<td>
										<?php if ( $model['can_generate'] ) : ?>
											<form method="post" action="<?php echo $model['form_action']; ?>">
												<input type="hidden" name="action" value="<?php echo $model['action_ideas']; ?>" />
												<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_ideas']; ?>" />
												<input type="hidden" name="mangatica_work_id" value="<?php echo (int) $model['work_id']; ?>" />
												<input type="hidden" name="mangatica_op" value="restore" />
												<input type="hidden" name="mangatica_idea_id" value="<?php echo (int) $idea['id']; ?>" />
												<button type="submit" class="button"><?php esc_html_e( '候補へ戻す', 'mangatica-creative' ); ?></button>
											</form>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			<?php endif; ?>
		</div>

		<div class="mangatica-creative__panel" id="mangatica-panel-recall" role="tabpanel" aria-labelledby="mangatica-tab-recall" data-mangatica-tabpanel="recall">
			<h2><?php esc_html_e( '記憶・脚本', 'mangatica-creative' ); ?></h2>
			<?php if ( ! $model['has_works'] || $model['work_id'] <= 0 ) : ?>
				<p><?php esc_html_e( '対象の作品を選択してください。', 'mangatica-creative' ); ?></p>
			<?php else : ?>
				<p><?php esc_html_e( '作品', 'mangatica-creative' ); ?>: <strong><?php echo $model['work_name']; ?></strong></p>

				<h3><?php esc_html_e( '関連情報の検索（長期記憶）', 'mangatica-creative' ); ?></h3>
				<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
					<input type="hidden" name="page" value="<?php echo esc_attr( 'mangatica-creative' ); ?>" />
					<input type="hidden" name="mangatica_tab" value="recall" />
					<input type="hidden" name="mangatica_work_id" value="<?php echo (int) $model['work_id']; ?>" />
					<label for="mangatica-recall-query"><?php esc_html_e( '検索語（空白区切りで複数語）', 'mangatica-creative' ); ?></label>
					<input type="text" id="mangatica-recall-query" name="mangatica_q" class="regular-text" value="<?php echo $model['recall_query']; ?>" />
					<button type="submit" class="button"><?php esc_html_e( '検索', 'mangatica-creative' ); ?></button>
				</form>
				<?php if ( $model['recall_searched'] && ! $model['has_recall_results'] ) : ?>
					<p class="description"><?php esc_html_e( '一致する情報はありません。', 'mangatica-creative' ); ?></p>
				<?php elseif ( $model['has_recall_results'] ) : ?>
					<table class="widefat striped mangatica-creative__table">
						<thead><tr>
							<th scope="col"><?php esc_html_e( '種類', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '見出し', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '内容', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '話', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '一致', 'mangatica-creative' ); ?></th>
						</tr></thead>
						<tbody>
							<?php foreach ( $model['recall_results'] as $row ) : ?>
								<tr>
									<td><?php echo $row['type']; ?></td>
									<td><strong><?php echo $row['title']; ?></strong></td>
									<td><?php echo $row['text']; ?></td>
									<td><?php echo $row['episode']; ?></td>
									<td><?php echo (int) $row['score']; ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>

				<h3><?php esc_html_e( '脚本の評価・修正提案', 'mangatica-creative' ); ?></h3>
				<?php if ( ! $model['has_episodes'] ) : ?>
					<p class="description"><?php esc_html_e( 'この作品のエピソードはありません。', 'mangatica-creative' ); ?></p>
				<?php else : ?>
					<table class="widefat striped mangatica-creative__table">
						<thead><tr>
							<th scope="col"><?php esc_html_e( 'エピソード', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '脚本', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '評価', 'mangatica-creative' ); ?></th>
							<th scope="col"><?php esc_html_e( '操作', 'mangatica-creative' ); ?></th>
						</tr></thead>
						<tbody>
							<?php foreach ( $model['recall_episodes'] as $episode ) : ?>
								<tr>
									<td><strong><?php echo $episode['label']; ?></strong></td>
									<td>
										<?php
										if ( $episode['has_script'] ) {
											esc_html_e( 'あり', 'mangatica-creative' );
										} else {
											esc_html_e( 'なし', 'mangatica-creative' );
										}
										?>
									</td>
									<td>
										<?php if ( $episode['has_review'] ) : ?>
											<strong><?php echo (int) $episode['review_score']; ?></strong>
											<?php echo $episode['review_summary']; ?>
											<br /><small><?php echo $episode['checked_at']; ?></small>
										<?php else : ?>
											<?php esc_html_e( '未実施', 'mangatica-creative' ); ?>
										<?php endif; ?>
									</td>
									<td>
										<?php if ( $model['can_generate'] && $episode['has_script'] ) : ?>
											<form method="post" action="<?php echo $model['form_action']; ?>">
												<input type="hidden" name="action" value="<?php echo $model['action_script']; ?>" />
												<input type="hidden" name="_wpnonce" value="<?php echo $model['nonce_script']; ?>" />
												<input type="hidden" name="mangatica_episode_id" value="<?php echo (int) $episode['id']; ?>" />
												<button type="submit" class="button"><?php esc_html_e( '脚本を評価（AI）', 'mangatica-creative' ); ?></button>
											</form>
										<?php elseif ( ! $episode['has_script'] ) : ?>
											<p class="description"><?php esc_html_e( '先に脚本を生成してください。', 'mangatica-creative' ); ?></p>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					<p class="description"><?php esc_html_e( '脚本の評価は脚本・ネーム・設定・AI 漫画家・確定した出来事・未回収の伏線をもとに点数と修正案を返し、結果をエピソードへ保存します。', 'mangatica-creative' ); ?></p>
				<?php endif; ?>
			<?php endif; ?>
		</div>


	</div>
</div>
