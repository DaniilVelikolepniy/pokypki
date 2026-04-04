<?php

/**
 * Class shopKmsuppliersPluginStorage
 *
 * @property array $data
 */
class shopKmsuppliersPluginStorage implements ArrayAccess
{
    /**
     * @var array
     */
    protected $storage;

    /**
     * shopKmsuppliersPluginStorage constructor.
     *
     * @param $data array
     */
    public function __construct($data)
    {
        $this->setData($data);
        $this->init();
    }

    protected function init()
    {

    }

    public function setData($data)
    {
        $this->storage = $data;
    }

    public function updateData($data)
    {
//        $this->storage = $this->array_merge_recursive_distinct($this->storage, $data);

        $this->storage = array_merge($this->storage, $data);
    }

    public function &getData()
    {
        return $this->storage;
    }

    /**
     * @param $name
     *
     * @return mixed
     * @throws shopKmsuppliersPluginStorageException
     */
    public function &__get($name)
    {
        $method = 'get' . implode('', array_map('ucfirst', explode('_', $name)));
        if (method_exists($this, $method)) {
            $value = $this->$method();
            return $value;
        }
        if (array_key_exists($name, $this->storage)) {
            return $this->storage[$name];
        }

        throw new shopKmsuppliersPluginStorageException('no ' . $name . ' property');
    }

    /**
     * @param $name
     * @param $value
     */
    public function __set($name, $value)
    {
        $method = 'set' . implode('', array_map('ucfirst', explode('_', $name)));
        if (method_exists($this, $method)) {
            $this->$method($value);
        } else {
            $this->storage[$name] = $value;
        }
    }

    public function __isset($name)
    {
        return array_key_exists($name, $this->storage);
    }

    /**
     * @param mixed $offset
     *
     * @return mixed
     * @throws shopKmsuppliersPluginStorageException
     */
    public function offsetGet($offset)
    {
        return $this->__get($offset);
    }

    public function offsetSet($offset, $value)
    {
        if ($offset === null) {
            $this->storage['nokey'][] = $value;
        } else {
            $this->storage[$offset] = $value;
        }
    }

    /**
     * @param mixed $offset
     *
     * @return bool
     */
    public function offsetExists($offset)
    {
        return $this->__isset($offset);
    }

    public function offsetUnset($offset)
    {
        unset($this->storage[$offset]);
    }

    protected function array_merge_recursive_distinct(array &$array1, array &$array2)
    {
        $merged = $array1;
        foreach ($array2 as $key => &$value) {
            if (is_array($value) && isset($merged[$key]) && is_array($merged[$key])) {
                $merged[$key] = $this->array_merge_recursive_distinct($merged[$key], $value);
            } else {
                $merged[$key] = $value;
            }
        }

        return $merged;
    }
}