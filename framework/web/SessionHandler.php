<?php

/**
 * @link https://www.yiiframework.com/
 * @copyright Copyright (c) 2008 Yii Software LLC
 * @license https://www.yiiframework.com/license/
 */

namespace yii\web;

use SessionHandlerInterface;

use function is_int;
use function is_string;

/**
 * SessionHandler implements an [[\SessionHandlerInterface]] for handling [[Session]] with custom session storage.
 *
 * PHP detects [[create_sid()]] and [[validateId()]] by name, without the class implementing `SessionIdInterface`
 * or `SessionUpdateTimestampHandlerInterface`.
 *
 * @author Viktor Khokhryakov <viktor.khokhryakov@gmail.com>
 * @since 2.0.52
 *
 * @phpcs:disable PSR1.Methods.CamelCapsMethodName.NotCamelCaps
 */
class SessionHandler implements SessionHandlerInterface
{
    /**
     * @var Session
     */
    private $_session;
    /**
     * @var string|null the ID returned by the last [[create_sid()]] call, forgotten by [[open()]]
     */
    private $_createdId;


    public function __construct(Session $session)
    {
        $this->_session = $session;
    }

    /**
     * @inheritDoc
     */
    public function close(): bool
    {
        return $this->_session->closeSession();
    }

    /**
     * Returns a new session ID created by [[Session::createSessionId()]].
     * The ID is remembered until [[open()]], so that [[validateId()]] reports it as missing when PHP checks it for
     * collisions.
     * @return string the new session ID
     * @since 2.0.56
     */
    public function create_sid(): string
    {
        $this->_createdId = $this->_session->createSessionId();

        return $this->_createdId;
    }

    /**
     * @inheritDoc
     */
    public function destroy($id): bool
    {
        return $this->_session->destroySession($id);
    }

    /**
     * Returns the number of sessions deleted by [[Session::gcSession()]].
     *
     * PHP accepts an integer from a garbage collection handler, and `true` as one deleted session for handlers written
     * for the boolean contract. Any other result is reported as a failure, as PHP did before this method declared its
     * return type, instead of being coerced or raising a `TypeError`.
     *
     * @param int $max_lifetime The number of seconds after which data is seen as garbage.
     *
     * @return int|false The number of deleted sessions, or `false` on failure.
     */
    public function gc($max_lifetime): int|false
    {
        $deleted = $this->_session->gcSession($max_lifetime);

        if ($deleted === true) {
            return 1;
        }

        return is_int($deleted) ? $deleted : false;
    }

    /**
     * @inheritDoc
     */
    public function open($path, $name): bool
    {
        $this->_createdId = null;

        return $this->_session->openSession($path, $name);
    }

    /**
     * Returns the session data read by [[Session::readSession()]].
     *
     * PHP accepts only a string from a read handler. Any other result, such as the `null` that [[DbSession]] reads from
     * a row without data, is reported as a failure, as PHP did before this method declared its return type, instead of
     * being coerced or raising a `TypeError`.
     *
     * @param string $id The session ID.
     *
     * @return string|false The session data, or `false` on failure.
     */
    public function read($id): string|false
    {
        $data = $this->_session->readSession($id);

        return is_string($data) ? $data : false;
    }

    /**
     * Returns whether a session with the given ID exists.
     * PHP calls this method for the ID supplied by the client when `session.use_strict_mode` is enabled, and for the
     * ID returned by [[create_sid()]] to detect collisions: in `session_regenerate_id()` when strict mode is enabled,
     * and in `session_create_id()` regardless of it. The ID returned by the last [[create_sid()]] call is reported as
     * missing without consulting the storage, as [[Session::createSessionId()]] must return IDs that do not collide;
     * any other ID is checked through [[Session::sessionIdExists()]].
     * @param string $id the session ID
     * @return bool whether the session exists
     * @since 2.0.56
     */
    public function validateId($id): bool
    {
        if ($id === $this->_createdId) {
            return false;
        }

        return $this->_session->sessionIdExists($id);
    }

    /**
     * @inheritDoc
     */
    public function write($id, $data): bool
    {
        return $this->_session->writeSession($id, $data);
    }
}
