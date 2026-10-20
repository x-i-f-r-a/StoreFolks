<?php

namespace App\Apps\ShopifyImport;

/** Shopify could not be reached or refused us. The message is safe to show the merchant. */
class ShopifyFailed extends \RuntimeException {}
