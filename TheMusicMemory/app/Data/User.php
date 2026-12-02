<?php

namespace App\Data;

use JsonSerializable;

class User implements JsonSerializable
{

    /**
     * Create a new class instance.
     */
    public function __construct(
        private string $login,
        private array $collection,
        private array $whishlist
    ) {
        //
    }

    public static function fromAPI(array $a): self
    {
        return new self(
            login: $a['login'],
            collection:$a['collection'],
            whishlist:$a['whishlist']
        );
    }

    public function toArray(): array
    {
        return [
            'login' => $this->login,
            'collection' => $this->collection,
            'whishlist' => $this->whishlist
        ];
    }
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    public function getLogin()
    {
        return $this->login;
    }
    public function getCollection()
    {
        return $this->collection;
    }
    public function getWhishlist()
    {
        return $this->whishlist;
    }
}
