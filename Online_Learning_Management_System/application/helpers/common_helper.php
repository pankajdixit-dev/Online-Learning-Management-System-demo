<?php  if ( ! defined('BASEPATH')) exit('No direct script access allowed');
/**
 * CodeIgniter
 *
 * An open source application development framework for PHP 5.1.6 or newer
 *
 * @package		CodeIgniter
 * @author		ExpressionEngine Dev Team
 * @copyright	Copyright (c) 2008 - 2011, EllisLab, Inc.
 * @license		http://codeigniter.com/user_guide/license.html
 * @link		http://codeigniter.com
 * @since		Version 1.0
 * @filesource
 */

if (! function_exists('_olms_cached_kv')) {
  function _olms_cached_kv($table, $key, $ttl = 120) {
    static $mem_cache = array();

    if (! isset($mem_cache[$table])) {
      $cache_file = APPPATH.'cache/d1_cache_'.$table.'.json';
      if (is_file($cache_file) && (time() - filemtime($cache_file)) < $ttl) {
        $raw = @file_get_contents($cache_file);
        $decoded = $raw !== FALSE ? json_decode($raw, true) : NULL;
        if (is_array($decoded)) {
          $mem_cache[$table] = $decoded;
        }
      }
    }

    if (! isset($mem_cache[$table])) {
      $CI =& get_instance();
      $CI->load->database();
      $rows = $CI->db->get($table)->result_array();
      $map = array();
      foreach ($rows as $row) {
        if (isset($row['key'])) {
          $map[$row['key']] = isset($row['value']) ? $row['value'] : NULL;
        }
      }
      $mem_cache[$table] = $map;
      @file_put_contents(APPPATH.'cache/d1_cache_'.$table.'.json', json_encode($map), LOCK_EX);
    }

    return array_key_exists($key, $mem_cache[$table]) ? $mem_cache[$table][$key] : NULL;
  }
}

if (! function_exists('_olms_currency_symbol')) {
  function _olms_currency_symbol($currency_code) {
    static $sym_cache = array();
    if (isset($sym_cache[$currency_code])) {
      return $sym_cache[$currency_code];
    }

    $cache_file = APPPATH.'cache/d1_cache_currency.json';
    if (empty($sym_cache) && is_file($cache_file) && (time() - filemtime($cache_file)) < 300) {
      $decoded = json_decode((string) @file_get_contents($cache_file), true);
      if (is_array($decoded)) {
        $sym_cache = $decoded;
        if (isset($sym_cache[$currency_code])) {
          return $sym_cache[$currency_code];
        }
      }
    }

    $CI =& get_instance();
    $CI->load->database();
    $row = $CI->db->get_where('currency', array('code' => $currency_code))->row();
    $symbol = $row ? $row->symbol : '$';
    $sym_cache[$currency_code] = $symbol;
    @file_put_contents($cache_file, json_encode($sym_cache), LOCK_EX);
    return $symbol;
  }
}

if (! function_exists('get_settings')) {
  function get_settings($key = '') {
    return _olms_cached_kv('settings', $key);
  }
}

if (! function_exists('currency')) {
  function currency($price = "") {
		if ($price != "") {
			$currency_code = get_settings('system_currency');
			$symbol = _olms_currency_symbol($currency_code);
			$position = get_settings('currency_position');

			if ($position == 'right') {
				return $price.$symbol;
			}elseif ($position == 'right-space') {
				return $price.' '.$symbol;
			}elseif ($position == 'left') {
				return $symbol.$price;
			}elseif ($position == 'left-space') {
				return $symbol.' '.$price;
			}
		}
  }
}

if (! function_exists('currency_code_and_symbol')) {
  function currency_code_and_symbol($type = "") {
		$currency_code = get_settings('system_currency');
		$symbol = _olms_currency_symbol($currency_code);
		if ($type == "") {
			return $symbol;
		}else {
			return $currency_code;
		}
  }
}

if (! function_exists('get_frontend_settings')) {
  function get_frontend_settings($key = '') {
    return _olms_cached_kv('frontend_settings', $key);
  }
}

if ( ! function_exists('slugify'))
{
  function slugify($text) {
        $text = preg_replace('~[^\\pL\d]+~u', '-', $text);
        $text = trim($text, '-');
        $text = strtolower($text);
        $text = preg_replace('~[^-\w]+~', '', $text);
        if (empty($text))
            return 'n-a';
        return $text;
    }
}

if ( ! function_exists('get_video_extension'))
{
    // Checks if a video is youtube, vimeo or any other
    function get_video_extension($url) {
        if (strpos($url, '.mp4') > 0) {
            return 'mp4';
        } elseif (strpos($url, '.webm') > 0) {
            return 'webm';
        } else {
            return 'unknown';
        }
    }
}

if ( ! function_exists('ellipsis'))
{
    // Checks if a video is youtube, vimeo or any other
    function ellipsis($long_string, $max_character = 30) {
        $short_string = strlen($long_string) > $max_character ? substr($long_string, 0, $max_character)."..." : $long_string;
		return $short_string;
    }
}



// ------------------------------------------------------------------------
/* End of file user_helper.php */
/* Location: ./system/helpers/common.php */
