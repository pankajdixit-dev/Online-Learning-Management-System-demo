<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Cloudflare D1 Result Class
 *
 * This class extends the parent result class: CI_DB_result
 */
class CI_DB_d1_result extends CI_DB_result {

	/**
	 * Number of fields in the result set
	 *
	 * @return	int
	 */
	public function num_fields()
	{
		return is_object($this->result_id) ? count($this->result_id->columns) : 0;
	}

	// --------------------------------------------------------------------

	/**
	 * Fetch Field Names
	 *
	 * @return	array
	 */
	public function list_fields()
	{
		return is_object($this->result_id) ? $this->result_id->columns : array();
	}

	// --------------------------------------------------------------------

	/**
	 * Field data
	 *
	 * @return	array
	 */
	public function field_data()
	{
		$retval = array();
		if ( ! is_object($this->result_id))
		{
			return $retval;
		}

		$first_row = isset($this->result_id->rows[0]) ? $this->result_id->rows[0] : array();
		foreach ($this->result_id->columns as $i => $col)
		{
			$retval[$i]             = new stdClass();
			$retval[$i]->name       = $col;
			$retval[$i]->type       = array_key_exists($col, $first_row) ? gettype($first_row[$col]) : 'text';
			$retval[$i]->max_length = NULL;
		}

		return $retval;
	}

	// --------------------------------------------------------------------

	/**
	 * Free the result
	 *
	 * @return	void
	 */
	public function free_result()
	{
		if (is_object($this->result_id))
		{
			$this->result_id->rows = array();
			$this->result_id->columns = array();
			$this->result_id = NULL;
		}
	}

	// --------------------------------------------------------------------

	/**
	 * Result - associative array
	 *
	 * @return	array|bool
	 */
	protected function _fetch_assoc()
	{
		if ( ! is_object($this->result_id) || ! isset($this->result_id->rows[$this->result_id->index]))
		{
			return FALSE;
		}

		return $this->result_id->rows[$this->result_id->index++];
	}

	// --------------------------------------------------------------------

	/**
	 * Result - object
	 *
	 * @param	string	$class_name
	 * @return	object|bool
	 */
	protected function _fetch_object($class_name = 'stdClass')
	{
		if (($row = $this->_fetch_assoc()) === FALSE)
		{
			return FALSE;
		}
		elseif ($class_name === 'stdClass')
		{
			return (object) $row;
		}

		$obj = new $class_name();
		foreach (array_keys($row) as $key)
		{
			$obj->$key = $row[$key];
		}

		return $obj;
	}

	// --------------------------------------------------------------------

	/**
	 * Data Seek
	 *
	 * @param	int	$n
	 * @return	bool
	 */
	public function data_seek($n = 0)
	{
		if ( ! is_object($this->result_id))
		{
			return FALSE;
		}

		$n = (int) $n;
		if ($n < 0 || ($n > 0 && $n >= count($this->result_id->rows)))
		{
			return FALSE;
		}

		$this->result_id->index = $n;
		return TRUE;
	}

}
