作品「{{work_title}}」第{{episode_number}}話「{{episode_title}}」の脚本を評価し、修正案を提案してください。

脚本:
{{script_json}}

ネーム:
{{storyboard_json}}

設定:
{{story_bible}}

AI漫画家:
{{persona}}

確定した出来事（矛盾しないこと）:
{{confirmed_events}}

未回収の伏線:
{{open_foreshadowing}}

観点: 話の筋の通り、人物の一貫性、セリフの自然さ、伏線と確定事項との整合、読みやすさ。
点数は 0〜100 の整数とし、修正案は具体的にコマ番号と修正内容を示してください。

出力は JSON のみとし、次の形に従ってください。
{"score":80,"summary":"全体の評価","suggestions":[{"panel":"コマ1","issue":"問題点","fix":"修正案"}]}
