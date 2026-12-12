<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Cloudflare D1 Database Adapter Class
 *
 * Connects CodeIgniter 3 to a Cloudflare D1 SQLite database over the
 * Cloudflare D1 HTTP REST API.
 */
class CI_DB_d1_driver extends CI_DB {

	/**
	 * Database driver
	 *
	 * @var	string
	 */
	public $dbdriver = 'd1';

	/**
	 * Cloudflare Account ID
	 *
	 * @var	string
	 */
	public $account_id = '';

	/**
	 * Cloudflare D1 Database ID
	 *
	 * @var	string
	 */
	public $database_id = '';

	/**
	 * Cloudflare API Token
	 *
	 * @var	string
	 */
	public $api_token = '';

	/**
	 * ORDER BY random keyword
	 *
	 * @var	array
	 */
	protected $_random_keyword = array('RANDOM()', 'RANDOM()');

	/**
	 * Last insert row ID returned by D1
	 *
	 * @var	int
	 */
	protected $_last_insert_id = 0;

	/**
	 * Affected rows returned by D1
	 *
	 * @var	int
	 */
	protected $_affected_rows = 0;

	/**
	 * Last error details
	 *
	 * @var	array
	 */
	protected $_last_error = array('code' => 0, 'message' => '');

	/**
	 * Per-request SELECT query memoization cache
	 *
	 * @var	array
	 */
	protected $_query_cache = array();

	// --------------------------------------------------------------------

	/**
	 * Database connection
	 *
	 * Initializes a reusable cURL handle targeting the Cloudflare D1 query endpoint.
	 *
	 * @param	bool	$persistent
	 * @return	object|bool
	 */
	public function db_connect($persistent = FALSE)
	{
		if ( ! function_exists('curl_init'))
		{
			log_message('error', 'Cloudflare D1 driver requires the PHP cURL extension.');
			return FALSE;
		}

		$account_id  = $this->_resolve_setting($this->account_id, 'CF_ACCOUNT_ID', $this->hostname);
		$database_id = $this->_resolve_setting($this->database_id, 'CF_D1_DATABASE_ID', $this->database);
		$api_token   = $this->_resolve_setting($this->api_token, 'CF_API_TOKEN', $this->password);

		if ($account_id === '' || $database_id === '' || $api_token === '')
		{
			$this->_last_error = array(
				'code' => 401,
				'message' => 'Missing Cloudflare D1 credentials (CF_ACCOUNT_ID, CF_D1_DATABASE_ID, CF_API_TOKEN).'
			);
			log_message('error', $this->_last_error['message']);
			error_log('[D1] '.$this->_last_error['message']);
			show_error('Cloudflare D1 is not configured: CF_API_TOKEN (or account/database ID) is missing in server environment variables.', 500, 'Database Configuration Error');
			return FALSE;
		}

		$ch = curl_init();
		if ($ch === FALSE)
		{
			$this->_last_error = array('code' => 500, 'message' => 'Unable to initialize cURL for Cloudflare D1.');
			return FALSE;
		}

		$conn = new stdClass();
		$conn->endpoint = 'https://api.cloudflare.com/client/v4/accounts/'.rawurlencode($account_id).'/d1/database/'.rawurlencode($database_id).'/query';
		$conn->api_token = $api_token;
		$conn->ch = $ch;

		return $conn;
	}

	// --------------------------------------------------------------------

	/**
	 * Resolve credential from explicit config, environment variable, or fallback field.
	 *
	 * @param	string	$configured
	 * @param	string	$env_name
	 * @param	string	$fallback
	 * @return	string
	 */
	protected function _resolve_setting($configured, $env_name, $fallback = '')
	{
		if (is_string($configured) && trim($configured, " \t\n\r\0\x0B\"'") !== '')
		{
			return trim($configured, " \t\n\r\0\x0B\"'");
		}

		$env_val = getenv($env_name);
		if ($env_val !== FALSE && trim($env_val, " \t\n\r\0\x0B\"'") !== '')
		{
			return trim($env_val, " \t\n\r\0\x0B\"'");
		}

		if (isset($_ENV[$env_name]) && trim($_ENV[$env_name], " \t\n\r\0\x0B\"'") !== '')
		{
			return trim($_ENV[$env_name], " \t\n\r\0\x0B\"'");
		}

		if (isset($_SERVER[$env_name]) && trim($_SERVER[$env_name], " \t\n\r\0\x0B\"'") !== '')
		{
			return trim($_SERVER[$env_name], " \t\n\r\0\x0B\"'");
		}

		if (is_string($fallback) && trim($fallback) !== '' && trim($fallback) !== 'localhost')
		{
			return trim($fallback);
		}

		return '';
	}

	// --------------------------------------------------------------------

	/**
	 * Database version number
	 *
	 * @return	string
	 */
	public function version()
	{
		if (isset($this->data_cache['version']))
		{
			return $this->data_cache['version'];
		}

		$query = $this->query('SELECT sqlite_version() AS ver');
		if ($query === FALSE)
		{
			return '3.40.0';
		}

		$row = $query->row();
		return $this->data_cache['version'] = ($row && isset($row->ver)) ? $row->ver : '3.40.0';
	}

	// --------------------------------------------------------------------

	/**
	 * Execute the query against Cloudflare D1 HTTP API
	 *
	 * @param	string	$sql
	 * @return	mixed	stdClass result object, TRUE on write success, or FALSE on failure
	 */
	protected function _execute($sql)
	{
		$this->_last_error = array('code' => 0, 'message' => '');
		$is_write = $this->is_write_type($sql);

		if ( ! $is_write && stripos($sql, 'RANDOM()') === FALSE && isset($this->_query_cache[$sql]))
		{
			$cached = $this->_query_cache[$sql];
			$result = new stdClass();
			$result->rows = $cached->rows;
			$result->columns = $cached->columns;
			$result->index = 0;
			return $result;
		}

		if ( ! is_object($this->conn_id) || empty($this->conn_id->ch))
		{
			if ( ! $this->initialize())
			{
				return FALSE;
			}
		}

		$payload = json_encode(array('sql' => $sql), JSON_UNESCAPED_UNICODE);
		if ($payload === FALSE && function_exists('iconv'))
		{
			$clean_sql = iconv('UTF-8', 'UTF-8//IGNORE', $sql);
			$payload = json_encode(array('sql' => $clean_sql), JSON_UNESCAPED_UNICODE);
		}

		if ($payload === FALSE)
		{
			$this->_last_error = array('code' => 400, 'message' => 'Failed to JSON-encode SQL statement.');
			return FALSE;
		}

		curl_setopt_array($this->conn_id->ch, array(
			CURLOPT_URL            => $this->conn_id->endpoint,
			CURLOPT_POST           => TRUE,
			CURLOPT_POSTFIELDS     => $payload,
			CURLOPT_RETURNTRANSFER => TRUE,
			CURLOPT_CONNECTTIMEOUT => 10,
			CURLOPT_TIMEOUT        => 30,
			CURLOPT_TCP_KEEPALIVE  => 1,
			CURLOPT_HTTPHEADER     => array(
				'Authorization: Bearer '.$this->conn_id->api_token,
				'Content-Type: application/json',
				'User-Agent: OLMS-CodeIgniter-D1/1.0'
			)
		));

		$raw = curl_exec($this->conn_id->ch);
		if ($raw === FALSE)
		{
			$this->_last_error = array(
				'code'    => curl_errno($this->conn_id->ch),
				'message' => 'Cloudflare D1 cURL error: '.curl_error($this->conn_id->ch)
			);
			error_log('[D1] '.$this->_last_error['message']);
			show_error('Cloudflare D1 connection failed: '.$this->_last_error['message'], 500, 'Database Connection Error');
			return FALSE;
		}

		$http_code = (int) curl_getinfo($this->conn_id->ch, CURLINFO_HTTP_CODE);
		$decoded = json_decode($raw, TRUE);

		if ( ! is_array($decoded) || empty($decoded['success']))
		{
			$err_code = $http_code;
			$err_msg = 'Cloudflare D1 query failed (HTTP '.$http_code.')';

			if (isset($decoded['errors'][0]))
			{
				$err_code = isset($decoded['errors'][0]['code']) ? $decoded['errors'][0]['code'] : $http_code;
				$err_msg  = isset($decoded['errors'][0]['message']) ? $decoded['errors'][0]['message'] : $err_msg;
			}

			$this->_last_error = array('code' => $err_code, 'message' => $err_msg);
			error_log('[D1] Query error ('.$err_code.'): '.$err_msg);
			show_error('Cloudflare D1 query error ('.$err_code.'): '.$err_msg, 500, 'Database Query Error');
			return FALSE;
		}

		$res0 = isset($decoded['result'][0]) && is_array($decoded['result'][0]) ? $decoded['result'][0] : array();

		if (isset($res0['meta']['changes']))
		{
			$this->_affected_rows = (int) $res0['meta']['changes'];
		}
		else
		{
			$this->_affected_rows = 0;
		}

		if (isset($res0['meta']['last_row_id']) && (int) $res0['meta']['last_row_id'] > 0)
		{
			$this->_last_insert_id = (int) $res0['meta']['last_row_id'];
		}

		if ($is_write)
		{
			$this->_query_cache = array();
			if (defined('APPPATH'))
			{
				foreach (array('settings', 'frontend_settings', 'currency') as $tbl)
				{
					if (stripos($sql, $tbl) !== FALSE)
					{
						@unlink(APPPATH.'cache/d1_cache_'.$tbl.'.json');
					}
				}
			}
			return TRUE;
		}

		$rows = (isset($res0['results']) && is_array($res0['results'])) ? $res0['results'] : array();
		$result = new stdClass();
		$result->rows = $rows;
		$result->columns = ! empty($rows) ? array_keys($rows[0]) : array();
		$result->index = 0;

		if (stripos($sql, 'RANDOM()') === FALSE)
		{
			$cached = new stdClass();
			$cached->rows = $rows;
			$cached->columns = $result->columns;
			$this->_query_cache[$sql] = $cached;
		}

		return $result;
	}

	// --------------------------------------------------------------------

	/**
	 * Begin Transaction (no-op for stateless D1 HTTP REST API)
	 *
	 * @return	bool
	 */
	protected function _trans_begin()
	{
		return TRUE;
	}

	// --------------------------------------------------------------------

	/**
	 * Commit Transaction (no-op for stateless D1 HTTP REST API)
	 *
	 * @return	bool
	 */
	protected function _trans_commit()
	{
		return TRUE;
	}

	// --------------------------------------------------------------------

	/**
	 * Rollback Transaction (no-op for stateless D1 HTTP REST API)
	 *
	 * @return	bool
	 */
	protected function _trans_rollback()
	{
		return TRUE;
	}

	// --------------------------------------------------------------------

	/**
	 * Affected Rows
	 *
	 * @return	int
	 */
	public function affected_rows()
	{
		return $this->_affected_rows;
	}

	// --------------------------------------------------------------------

	/**
	 * Insert ID
	 *
	 * @return	int
	 */
	public function insert_id()
	{
		return $this->_last_insert_id;
	}

	// --------------------------------------------------------------------

	/**
	 * Show table query
	 *
	 * @param	bool	$prefix_limit
	 * @return	string
	 */
	protected function _list_tables($prefix_limit = FALSE)
	{
		return 'SELECT "name" FROM "sqlite_master" WHERE "type" = \'table\' AND "name" NOT LIKE \'sqlite_%\' AND "name" NOT LIKE \'_cf_%\''
			.(($prefix_limit !== FALSE && $this->dbprefix != '')
				? ' AND "name" LIKE \''.$this->escape_like_str($this->dbprefix).'%\' '.sprintf($this->_like_escape_str, $this->_like_escape_chr)
				: '');
	}

	// --------------------------------------------------------------------

	/**
	 * Fetch Field Names
	 *
	 * @param	string	$table	Table name
	 * @return	array|bool
	 */
	public function list_fields($table)
	{
		if (isset($this->data_cache['field_names'][$table]))
		{
			return $this->data_cache['field_names'][$table];
		}

		if (($result = $this->query('PRAGMA TABLE_INFO('.$this->protect_identifiers($table, TRUE, NULL, FALSE).')')) === FALSE)
		{
			return FALSE;
		}

		$this->data_cache['field_names'][$table] = array();
		foreach ($result->result_array() as $row)
		{
			$this->data_cache['field_names'][$table][] = $row['name'];
		}

		return $this->data_cache['field_names'][$table];
	}

	// --------------------------------------------------------------------

	/**
	 * Returns an object with field data
	 *
	 * @param	string	$table
	 * @return	array|bool
	 */
	public function field_data($table)
	{
		if (($query = $this->query('PRAGMA TABLE_INFO('.$this->protect_identifiers($table, TRUE, NULL, FALSE).')')) === FALSE)
		{
			return FALSE;
		}

		$query = $query->result_array();
		if (empty($query))
		{
			return FALSE;
		}

		$retval = array();
		for ($i = 0, $c = count($query); $i < $c; $i++)
		{
			$retval[$i]              = new stdClass();
			$retval[$i]->name        = $query[$i]['name'];
			$retval[$i]->type        = $query[$i]['type'];
			$retval[$i]->max_length  = NULL;
			$retval[$i]->default     = $query[$i]['dflt_value'];
			$retval[$i]->primary_key = isset($query[$i]['pk']) ? (int) $query[$i]['pk'] : 0;
		}

		return $retval;
	}

	// --------------------------------------------------------------------

	/**
	 * Error
	 *
	 * @return	array
	 */
	public function error()
	{
		return $this->_last_error;
	}

	// --------------------------------------------------------------------

	/**
	 * LIMIT clause for SQLite / D1
	 *
	 * @param	string	$sql
	 * @return	string
	 */
	protected function _limit($sql)
	{
		return $sql.' LIMIT '.(int) $this->qb_limit.($this->qb_offset ? ' OFFSET '.(int) $this->qb_offset : '');
	}

	// --------------------------------------------------------------------

	/**
	 * Delete statement without MySQL-only LIMIT
	 *
	 * @param	string	$table
	 * @return	string
	 */
	protected function _delete($table)
	{
		return 'DELETE FROM '.$table.$this->_compile_wh('qb_where');
	}

	// --------------------------------------------------------------------

	/**
	 * Replace statement
	 *
	 * @param	string	$table	Table name
	 * @param	array	$keys	INSERT keys
	 * @param	array	$values	INSERT values
	 * @return	string
	 */
	protected function _replace($table, $keys, $values)
	{
		return 'INSERT OR '.parent::_replace($table, $keys, $values);
	}

	// --------------------------------------------------------------------

	/**
	 * Truncate statement
	 *
	 * @param	string	$table
	 * @return	string
	 */
	protected function _truncate($table)
	{
		return 'DELETE FROM '.$table;
	}

	// --------------------------------------------------------------------

	/**
	 * Close DB Connection
	 *
	 * @return	void
	 */
	protected function _close()
	{
		if (is_object($this->conn_id) && ! empty($this->conn_id->ch))
		{
			curl_close($this->conn_id->ch);
			$this->conn_id->ch = NULL;
		}
	}

}
