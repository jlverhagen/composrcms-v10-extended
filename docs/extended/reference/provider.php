<?php
/** Private CLI fixture provider. Use only inside a disposable MariaDB environment. */
if (PHP_SAPI !== 'cli') {
    exit(2);
}

final class ReferenceIdentityProvider
{
    public function __construct(private PDO $db)
    {
        if ($db->query('SELECT DATABASE()')->fetchColumn() !== 'identity151') {
            throw new LogicException('Expected the isolated identity151 test schema');
        }
    }

    public function create(string $username, string $email, string $password, ?string $birth = null): string
    {
        $subject = bin2hex(random_bytes(16));
        $q = $this->db->prepare('INSERT INTO identities (subject,username,email,password_hash,active,verified,birth_date) VALUES (?,?,?,?,1,1,?)');
        $q->execute([$subject, $username, $email, password_hash($password, PASSWORD_ARGON2ID), $birth]);
        return $subject;
    }

    public function edit(string $subject, string $username, string $email, bool $active, bool $verified = true): void
    {
        $q = $this->db->prepare('UPDATE identities SET username=?,email=?,active=?,verified=? WHERE subject=?');
        $q->execute([$username, $email, (int) $active, (int) $verified, $subject]);
    }

    public function changePassword(string $subject, string $password): void
    {
        $q = $this->db->prepare('UPDATE identities SET password_hash=? WHERE subject=?');
        $q->execute([password_hash($password, PASSWORD_ARGON2ID), $subject]);
    }
}
