<?php

class shopSeopagePluginSet
{
	private $id;
	private $product_ids;

	private static $instances = array();

	private function __construct($id)
	{
		$this->id = $id;
	}

	public static function getInstance($id)
	{
		if (!isset(self::$instances[$id]))
		{
			self::$instances[$id] = new self($id);
		}

		return self::$instances[$id];
	}

	public function getProductIds()
	{
		if (!isset($this->product_ids))
		{
			try
			{
				$collection = new shopProductsCollection("set/" . $this->id);
				$this->product_ids = array_keys($collection->getProducts('id'));
			}
			catch (Exception $e)
			{
				$this->product_ids = array();
			}
		}

		return $this->product_ids;
	}
}
