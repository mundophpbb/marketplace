<?php
/**
 *
 * Marketplace / Classificados Extension for phpBB.
 *
 * @copyright (c) 2026, Mundo phpBB
 * @license GNU General Public License, version 2 (GPL-2.0)
 *
 */

namespace mundophpbb\marketplace\service;

/**
 * Removes a deleted board member from the marketplace (core.delete_user_after).
 *
 * - Their ads go away with photos, thumbnails and everything attached to them.
 * - Personal data goes away: favorites, comparisons, follows, saved searches, notifications,
 *   blocks, offers, questions, reviews, conversations and messages, security flags, limits.
 * - Records other members or the board still need (purchases, promotions, payment history,
 *   reports, moderation logs, edit history) are kept but point to the guest account.
 *
 * Every step tolerates tables that do not exist on boards that did not run all migrations.
 */
class user_cleanup
{
	/** Tables where rows belonging to the user are deleted: table suffix => user columns. */
	const DELETE = [
		'marketplace_favorites'       => ['user_id'],
		'marketplace_compare'         => ['user_id'],
		'marketplace_follows'         => ['follower_user_id', 'followed_user_id'],
		'marketplace_notifications'   => ['user_id'],
		'marketplace_message_blocks'  => ['blocker_user_id', 'blocked_user_id'],
		'marketplace_user_security'   => ['user_id'],
		'marketplace_user_limits'     => ['user_id'],
		'marketplace_offers'          => ['buyer_id', 'seller_id'],
		'marketplace_questions'       => ['asker_id'],
		'marketplace_reviews'         => ['reviewer_user_id', 'reviewed_user_id'],
		'marketplace_messages'        => ['sender_user_id', 'recipient_user_id'],
		'marketplace_conversations'   => ['buyer_user_id', 'seller_user_id'],
	];

	/** Columns that keep their row but lose the reference to the member. */
	const ANONYMIZE = [
		'marketplace_purchases'       => ['buyer_user_id', 'seller_user_id', 'purchase_decided_by'],
		'marketplace_promotions'      => ['user_id', 'promotion_decided_by'],
		'marketplace_reports'         => ['reporter_id', 'target_user_id', 'report_closed_by'],
		'marketplace_moderation_logs' => ['admin_user_id', 'target_user_id'],
		'marketplace_ad_edit_history' => ['user_id'],
		'marketplace_reviews'         => ['review_reported_by'],
		'marketplace_questions'       => ['answer_by'],
		'marketplace_user_security'   => ['updated_by'],
		'marketplace_ads'             => ['ad_approved_by', 'ad_hidden_by', 'ad_featured_by', 'ad_boosted_by', 'ad_removed_by'],
	];

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var schema|null */
	protected $schema;

	/** @var image_processor|null */
	protected $image_processor;

	/** @var string */
	protected $table_ads;

	/** @var string */
	protected $upload_path;

	public function __construct($db, $schema, $image_processor, $table_ads, $root_path)
	{
		$this->db = $db;
		$this->schema = $schema;
		$this->image_processor = $image_processor;
		$this->table_ads = (string) $table_ads;
		$this->upload_path = (string) $root_path . 'files/marketplace/';
	}

	/**
	 * @param int[] $user_ids
	 * @return array{ads: int, deleted: int, anonymized: int}
	 */
	public function delete_users(array $user_ids)
	{
		$ids = [];
		foreach ($user_ids as $user_id)
		{
			$user_id = (int) $user_id;
			if ($user_id > 0 && $user_id !== ANONYMOUS)
			{
				$ids[$user_id] = $user_id;
			}
		}
		$ids = array_values($ids);
		$stats = ['ads' => 0, 'deleted' => 0, 'anonymized' => 0];
		if (empty($ids))
		{
			return $stats;
		}

		$stats['ads'] = $this->delete_ads($ids);

		// Saved searches first, so their hits can go with them.
		$searches = $this->table('marketplace_saved_searches');
		if ($searches)
		{
			$search_ids = $this->fetch_ids($searches, 'search_id', $this->db->sql_in_set('user_id', $ids));
			$hits = $this->table('marketplace_saved_search_hits');
			if ($hits && !empty($search_ids))
			{
				$stats['deleted'] += $this->run('DELETE FROM ' . $hits . ' WHERE ' . $this->db->sql_in_set('search_id', $search_ids));
			}
			$stats['deleted'] += $this->run('DELETE FROM ' . $searches . ' WHERE ' . $this->db->sql_in_set('user_id', $ids));
		}

		foreach (self::ANONYMIZE as $suffix => $columns)
		{
			$table = $this->table($suffix);
			if (!$table)
			{
				continue;
			}
			foreach ($columns as $column)
			{
				if ($this->has_column($table, $column))
				{
					$stats['anonymized'] += $this->run('UPDATE ' . $table . ' SET ' . $column . ' = ' . ANONYMOUS . ' WHERE ' . $this->db->sql_in_set($column, $ids));
				}
			}
		}

		foreach (self::DELETE as $suffix => $columns)
		{
			$table = $this->table($suffix);
			if (!$table)
			{
				continue;
			}
			$where = [];
			foreach ($columns as $column)
			{
				if ($this->has_column($table, $column))
				{
					$where[] = $this->db->sql_in_set($column, $ids);
				}
			}
			if (!empty($where))
			{
				$stats['deleted'] += $this->run('DELETE FROM ' . $table . ' WHERE ' . implode(' OR ', $where));
			}
		}

		return $stats;
	}

	/**
	 * Delete the members' ads: photo files, thumbnails, image rows, attached rows, the ads.
	 *
	 * @return int Ads deleted
	 */
	protected function delete_ads(array $ids)
	{
		$ad_ids = $this->fetch_ids($this->table_ads, 'ad_id', $this->db->sql_in_set('user_id', $ids));
		if (empty($ad_ids))
		{
			return 0;
		}

		$images = $this->table('marketplace_images');
		if ($images)
		{
			foreach (array_chunk($ad_ids, 200) as $chunk)
			{
				$result = $this->db->sql_query('SELECT image_filename FROM ' . $images . ' WHERE ' . $this->db->sql_in_set('ad_id', $chunk));
				while ($row = $this->db->sql_fetchrow($result))
				{
					$this->delete_image_file((string) $row['image_filename']);
				}
				$this->db->sql_freeresult($result);
				$this->run('DELETE FROM ' . $images . ' WHERE ' . $this->db->sql_in_set('ad_id', $chunk));
			}
		}

		$cleanup = new ad_cleanup($this->db, $this->schema, $this->table_ads);
		foreach ($ad_ids as $ad_id)
		{
			$cleanup->delete_related($ad_id);
		}
		foreach (array_chunk($ad_ids, 200) as $chunk)
		{
			$this->run('DELETE FROM ' . $this->table_ads . ' WHERE ' . $this->db->sql_in_set('ad_id', $chunk));
		}

		return count($ad_ids);
	}

	protected function delete_image_file($filename)
	{
		// Same rule as the controllers: a bare file name with an image extension, nothing else.
		if ($filename === '' || basename($filename) !== $filename || !preg_match('/^[A-Za-z0-9_.-]+\.(jpe?g|png|gif|webp)$/i', $filename))
		{
			return;
		}
		$path = $this->upload_path . $filename;
		if (is_file($path))
		{
			@unlink($path);
		}
		if ($this->image_processor)
		{
			$this->image_processor->delete_thumbnail($this->upload_path, $filename);
		}
	}

	protected function fetch_ids($table, $column, $where)
	{
		$ids = [];
		$this->db->sql_return_on_error(true);
		$result = $this->db->sql_query('SELECT ' . $column . ' FROM ' . $table . ' WHERE ' . $where);
		$this->db->sql_return_on_error(false);
		if ($result)
		{
			while ($row = $this->db->sql_fetchrow($result))
			{
				$ids[] = (int) $row[$column];
			}
			$this->db->sql_freeresult($result);
		}
		return $ids;
	}

	/**
	 * @return int Affected rows (0 when the query failed)
	 */
	protected function run($sql)
	{
		$this->db->sql_return_on_error(true);
		$ok = $this->db->sql_query($sql);
		$this->db->sql_return_on_error(false);
		return $ok ? (int) $this->db->sql_affectedrows() : 0;
	}

	/**
	 * Full table name for a suffix, or '' when the table does not exist.
	 */
	protected function table($suffix)
	{
		$table = preg_replace('/marketplace_ads$/', $suffix, $this->table_ads);
		if ($this->schema && !$this->schema->table_exists($table))
		{
			return '';
		}
		return $table;
	}

	protected function has_column($table, $column)
	{
		return !$this->schema || $this->schema->column_exists($table, $column);
	}
}
