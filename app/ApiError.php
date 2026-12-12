<?php

/**
 * An upstream lookup that did not give an answer: Coingecko or Solana RPC failed, or this visitor is over the lookup
 * budget ($status 429). In its own file so the autoloader finds it from any code path, not only after CoinGecko.php
 * has been loaded.
 */
class ApiError extends Exception
{
    public $status;

    public function __construct($message, $status = 0)
    {
        parent::__construct($message);
        $this->status = $status;
    }
}
