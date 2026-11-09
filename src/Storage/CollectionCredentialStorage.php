<?php

/**
 * This file is part of the helpdesk.
 */

namespace Kematjaya\URLBundle\Storage;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * @package App\URLBundle\Storage
 * @license https://opensource.org/licenses/MIT MIT
 * @author  Nur Hidayatullah <kematjaya0@gmail.com>
 */
class CollectionCredentialStorage implements CredentialStorageInterface
{
    /**
     * @var Collection<string, bool>
     */
    private readonly Collection $access;

    public function __construct()
    {
        $this->access = new ArrayCollection();
    }

    public function getAccess(string $routeName): bool
    {
        if (!$this->access->offsetExists($routeName)) {

            return true;
        }

        return (bool) $this->access->offsetGet($routeName);
    }

    public function getAccesses(): Collection
    {
        return $this->access;
    }

    public function setAccess(string $routeName, bool $access): CredentialStorageInterface
    {
        $this->access->set($routeName, $access);

        return $this;
    }

}
