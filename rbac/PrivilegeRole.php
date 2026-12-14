<?php

namespace app\rbac;

use Yii;
use yii\base\Component;
use app\models\Users;

/**
 * PrivilegeRole
 *
 * Componente per la gestione dei privilegi utente senza usare RBAC.
 * Centralizza i controlli sui ruoli (isX) e sui livelli (can).
 *
 * Esempi d'uso:
 *   Yii::$app->privilegeRole->isAdministrator();
 *   Yii::$app->privilegeRole->isUser();
 *   Yii::$app->privilegeRole->can(\app\rbac\PrivilegeRole::ADMINISTRATOR);   // gerarchico >=
 *   Yii::$app->privilegeRole->can('admin');                                   // identitario
 */
class PrivilegeRole extends Component
{
    /**
     * Definisco i ruoli attivi per i controlli di accesso dell'applicazione. 
     * Possono essere usati per i controlli di accesso e per la visualizzazione condizionale di elementi dell'interfaccia.
     */
    public const ACTIVE_ROLES = [
        self::ADMINISTRATOR,
        self::HOUSEHOLDER,
        self::USER,
    ];

    public const ADMINISTRATOR = 50;
    public const HOUSEHOLDER   = 30;
    public const USER          = 10;

    public const USER_ACTIVE   = 1;

    /**
     * Restituisce l'utente corrente o null se non autenticato
     */
    protected function getUser(): ?Users
    {
        return Yii::$app->user->identity instanceof Users
            ? Yii::$app->user->identity
            : null;
    }

    public function isSysadmin(): bool
    {
        return $this->getUser()?->privilege->level === self::ADMINISTRATOR;
    }

    public function isAdministrator(): bool
    {
        return $this->isSysadmin();
    }

    public function isHouseholder(): bool
    {
        return $this->getUser()?->privilege->level === self::HOUSEHOLDER;
    }

    public function isUser(): bool
    {
        return $this->getUser()?->privilege->level === self::USER;
    }

    /**
     * Controlla se l'utente corrente può visualizzare la colonna delle azioni
     */
    public function canShowActionColumn(): bool
    {
        return $this->getUser()?->is_active === self::USER_ACTIVE;
    }

    /**
     * Metodo generico per i controlli
     * - se riceve un intero → confronto gerarchico (>=)
     * - se riceve una stringa → confronto identitario (===)
     *
     * @param int|string $level
     * @return bool
     */
    public function can(int|string $level): bool
    {
        $user = $this->getUser();
        if (!$user) {
            return false;
        }

        // gestione interi (gerarchico)
        if (is_int($level)) {
            return $user->privilege->level >= $level;
        }

        // gestione stringhe (identitario)
        return match ($level) {
            'admin', 'sysadmin', 'tenantAdmin' => $user->privilege->level >= self::ADMINISTRATOR,
            'householder'                      => $user->privilege->level >= self::HOUSEHOLDER,
            'user'                             => $user->privilege->level >= self::USER,
            default                            => false,
        };
    }
}
