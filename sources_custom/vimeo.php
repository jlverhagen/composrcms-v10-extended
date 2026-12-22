<?php

/*CQC: No check*/

/*
This is based on the 8/14/10 version of the official Vimeo PHP API (vimeo-php-lib, https://github.com/vimeo/vimeo-php-lib)
 */

/**
 * Compatibility surface for extensions that still load the retired client.
 * Do not store credentials or perform network, session, cache or file I/O.
 * See Core #92. A new provider must use a separate, supported API client.
 */
class phpVimeo
{
    private const RETIRED = 'Vimeo has retired the Advanced API. Gallery syndication is unavailable.';
    const CACHE_FILE = 'file';

    public function __construct($consumer_key, $consumer_secret, $token = null, $token_secret = null)
    {
    }

    public function auth($permission = 'read', $callback_url = 'oob')
    {
        throw new VimeoAPIException(self::RETIRED);
    }

    public function call($method, $params = NULL, $request_method = 'GET', $url = NULL, $cache = true)
    {
        throw new VimeoAPIException(self::RETIRED);
    }

    public function enableCache($type, $path, $expire = 600)
    {
        throw new VimeoAPIException(self::RETIRED);
    }

    public function getAccessToken($verifier)
    {
        throw new VimeoAPIException(self::RETIRED);
    }

    public function getAuthorizeUrl($token, $permission = 'read')
    {
        throw new VimeoAPIException(self::RETIRED);
    }

    public function getRequestToken($callback_url = 'oob')
    {
        throw new VimeoAPIException(self::RETIRED);
    }

    public function getToken()
    {
        throw new VimeoAPIException(self::RETIRED);
    }

    public function setToken($token, $token_secret, $type = 'access', $session_store = false)
    {
        throw new VimeoAPIException(self::RETIRED);
    }

    public function upload($file_path, $use_multiple_chunks = false, $size = 2097152, $replace_id = null)
    {
        throw new VimeoAPIException(self::RETIRED);
    }

    public function uploadMulti($file_name, $size = 1048576)
    {
        throw new VimeoAPIException(self::RETIRED);
    }

    public static function url_encode_rfc3986($input)
    {
        if (is_array($input)) {
            return array_map(array('phpVimeo', 'url_encode_rfc3986'), $input);
        }
        else if (is_scalar($input)) {
            if (!is_string($input)) {
                if (is_bool($input)) {
                    $input=$input?'1':'0';
                }	else {
                    $input=strval($input);
                }
            }

            return str_replace(array('+', '%7E'), array(' ', '~'), rawurlencode($input));
        }
        else {
            return '';
        }
    }

}

class VimeoAPIException extends Exception {}
