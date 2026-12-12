<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Cloudflare D1 Utility Class
 */
class CI_DB_d1_utility extends CI_DB_utility {

	/**
	 * Export
	 *
	 * @param	array	$params	Preferences
	 * @return	mixed
	 */
	protected function _backup($params = array())
	{
		return $this->db->display_error('db_unsupported_feature');
	}

}
