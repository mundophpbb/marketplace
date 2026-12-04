<?php
/**
 * Marketplace — public questions and answers on an ad.
 *
 * Members ask on an active ad; the seller answers and the pair becomes visible to everyone,
 * so the same question does not have to be answered twice. Unanswered questions are only
 * shown to the asker, the seller and moderators.
 */

namespace mundophpbb\marketplace\service;

class questions
{
	const MIN_LENGTH = 5;
	const MAX_QUESTION = 1000;
	const MAX_ANSWER = 2000;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\config\config|\ArrayAccess */
	protected $config;

	/** @var string */
	protected $table_questions;

	/** @var \mundophpbb\marketplace\service\schema|null */
	protected $schema;

	public function __construct($db, $config, $table_ads, $schema = null)
	{
		$this->db = $db;
		$this->config = $config;
		$this->table_questions = preg_replace('/marketplace_ads$/', 'marketplace_questions', (string) $table_ads);
		$this->schema = $schema;
	}

	public function table()
	{
		return $this->table_questions;
	}

	public function available()
	{
		if (isset($this->config['marketplace_questions_enabled']) && empty($this->config['marketplace_questions_enabled']))
		{
			return false;
		}
		return !$this->schema || $this->schema->table_exists($this->table_questions);
	}

	public function per_hour()
	{
		$limit = isset($this->config['marketplace_questions_per_hour']) ? (int) $this->config['marketplace_questions_per_hour'] : 5;
		return max(1, min(100, $limit));
	}

	/**
	 * @return array ['error' => key, 'args' => []] or ['question' => row]
	 */
	public function ask(array $ad, $user_id, $text, $now = null)
	{
		$now = $now === null ? time() : (int) $now;
		$user_id = (int) $user_id;
		if (!$this->available() || (int) $ad['ad_status'] !== 1 || $user_id <= 0 || $user_id === (int) $ad['user_id'])
		{
			return ['error' => 'MARKETPLACE_QUESTION_NOT_ALLOWED', 'args' => []];
		}

		$text = offers::trim_text($text, self::MAX_QUESTION);
		if ($this->length($text) < self::MIN_LENGTH)
		{
			return ['error' => 'MARKETPLACE_QUESTION_TOO_SHORT', 'args' => [self::MIN_LENGTH]];
		}

		$sql = 'SELECT COUNT(question_id) AS total FROM ' . $this->table_questions . '
			WHERE asker_id = ' . $user_id . '
				AND question_time > ' . ($now - 3600);
		$result = $this->db->sql_query($sql);
		$recent = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);
		if ($recent >= $this->per_hour())
		{
			return ['error' => 'MARKETPLACE_QUESTION_LIMIT', 'args' => [$this->per_hour()]];
		}

		$row = [
			'ad_id'         => (int) $ad['ad_id'],
			'asker_id'      => $user_id,
			'seller_id'     => (int) $ad['user_id'],
			'question_text' => $text,
			'question_time' => $now,
			'answer_text'   => '',
			'answer_time'   => 0,
			'answer_by'     => 0,
		];
		$this->db->sql_query('INSERT INTO ' . $this->table_questions . ' ' . $this->db->sql_build_array('INSERT', $row));
		$row['question_id'] = (int) $this->db->sql_nextid();

		return ['question' => $row];
	}

	/**
	 * Answer (or edit the answer to) a question. Only the seller of the ad, or a moderator.
	 *
	 * @return array ['error' => key, 'args' => []] or ['question' => row, 'first_answer' => bool]
	 */
	public function answer($question_id, $actor_id, $text, $is_mod = false, $now = null)
	{
		$now = $now === null ? time() : (int) $now;
		$question = $this->get($question_id);
		if (!$question || ((int) $question['seller_id'] !== (int) $actor_id && !$is_mod))
		{
			return ['error' => 'MARKETPLACE_QUESTION_NOT_ALLOWED', 'args' => []];
		}

		$text = offers::trim_text($text, self::MAX_ANSWER);
		if ($this->length($text) < 1)
		{
			return ['error' => 'MARKETPLACE_ANSWER_EMPTY', 'args' => []];
		}

		$set = [
			'answer_text' => $text,
			'answer_time' => $now,
			'answer_by'   => (int) $actor_id,
		];
		$this->db->sql_query('UPDATE ' . $this->table_questions . ' SET ' . $this->db->sql_build_array('UPDATE', $set) . ' WHERE question_id = ' . (int) $question['question_id']);

		return ['question' => array_merge($question, $set), 'first_answer' => (int) $question['answer_time'] === 0];
	}

	/**
	 * Delete a question: the seller or a moderator at any time, the asker while it is unanswered.
	 *
	 * @return array ['error' => key, 'args' => []] or ['question' => row]
	 */
	public function delete($question_id, $actor_id, $is_mod = false)
	{
		$question = $this->get($question_id);
		$actor_id = (int) $actor_id;
		if (!$question)
		{
			return ['error' => 'MARKETPLACE_QUESTION_NOT_ALLOWED', 'args' => []];
		}

		$allowed = $is_mod
			|| $actor_id === (int) $question['seller_id']
			|| ($actor_id === (int) $question['asker_id'] && (int) $question['answer_time'] === 0);
		if (!$allowed)
		{
			return ['error' => 'MARKETPLACE_QUESTION_NOT_ALLOWED', 'args' => []];
		}

		$this->db->sql_query('DELETE FROM ' . $this->table_questions . ' WHERE question_id = ' . (int) $question['question_id']);
		return ['question' => $question];
	}

	/**
	 * @return array|false
	 */
	public function get($question_id)
	{
		$result = $this->db->sql_query_limit('SELECT * FROM ' . $this->table_questions . ' WHERE question_id = ' . (int) $question_id, 1);
		$row = $this->db->sql_fetchrow($result);
		$this->db->sql_freeresult($result);

		return $row ?: false;
	}

	/**
	 * Questions to show on the ad page for this viewer: answered ones for everybody, plus the
	 * unanswered ones the viewer may see (all for the seller and moderators, own for the asker).
	 */
	public function list_for_ad($ad_id, $viewer_id, $can_see_all = false, $limit = 100)
	{
		$where = 'q.ad_id = ' . (int) $ad_id;
		if (!$can_see_all)
		{
			$where .= ' AND (q.answer_time > 0' . ((int) $viewer_id > 0 && (int) $viewer_id !== ANONYMOUS ? ' OR q.asker_id = ' . (int) $viewer_id : '') . ')';
		}

		$sql = 'SELECT q.*, u.username AS asker_name, u.user_colour AS asker_colour
			FROM ' . $this->table_questions . ' q
			LEFT JOIN ' . USERS_TABLE . ' u ON u.user_id = q.asker_id
			WHERE ' . $where . '
			ORDER BY q.question_time DESC, q.question_id DESC';
		$result = $this->db->sql_query_limit($sql, (int) $limit);
		$rows = [];
		while ($row = $this->db->sql_fetchrow($result))
		{
			$rows[] = $row;
		}
		$this->db->sql_freeresult($result);

		return $rows;
	}

	public function count_unanswered_for_seller($seller_id, $ad_id = 0)
	{
		if (!$this->available())
		{
			return 0;
		}
		$sql = 'SELECT COUNT(question_id) AS total FROM ' . $this->table_questions . '
			WHERE seller_id = ' . (int) $seller_id . ' AND answer_time = 0'
			. ($ad_id ? ' AND ad_id = ' . (int) $ad_id : '');
		$result = $this->db->sql_query($sql);
		$total = (int) $this->db->sql_fetchfield('total');
		$this->db->sql_freeresult($result);

		return $total;
	}

	protected function length($escaped)
	{
		$plain = trim(html_entity_decode((string) $escaped, ENT_COMPAT, 'UTF-8'));
		return function_exists('mb_strlen') ? mb_strlen($plain, 'UTF-8') : strlen($plain);
	}
}
