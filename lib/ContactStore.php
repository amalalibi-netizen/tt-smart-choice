<?php
/**
 * Enregistrement des demandes de contact.
 *
 * Priorite a MySQL (requetes preparees PDO). En cas d'indisponibilite de la
 * base, les demandes sont conservees dans un fichier JSONL afin de ne jamais
 * perdre silencieusement une soumission. L'echec d'ecriture est toujours
 * signale a l'appelant.
 *
 * @package TT_Smart_Choice
 */

declare(strict_types=1);

final class ContactStore
{
    /**
     * Longueurs maximales imposees (protege la base et limite les abus).
     */
    private const LIMITS = [
        'name'    => [2, 120],
        'email'   => [3, 190],
        'phone'   => [6, 30],
        'message' => [10, 2000],
    ];

    /**
     * Valide et normalise une soumission.
     *
     * @param array<string,mixed> $input
     *
     * @return array{errors:array<string,string>,data:array<string,mixed>}
     */
    public static function validate(array $input): array
    {
        $errors = [];

        $name = trim((string) ($input['name'] ?? ''));
        $name = preg_replace('/\s+/u', ' ', $name) ?? '';
        if (mb_strlen($name) < self::LIMITS['name'][0]) {
            $errors['name'] = 'Indiquez votre nom (2 caractères minimum).';
        } elseif (mb_strlen($name) > self::LIMITS['name'][1]) {
            $errors['name'] = 'Le nom ne doit pas dépasser 120 caractères.';
        }

        $email = trim((string) ($input['email'] ?? ''));
        if ($email === '') {
            $errors['email'] = 'Indiquez votre adresse e-mail.';
        } elseif (mb_strlen($email) > self::LIMITS['email'][1]) {
            $errors['email'] = 'L\'adresse e-mail est trop longue (190 caractères maximum).';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'L\'adresse e-mail n\'est pas valide.';
        }

        $phone = trim((string) ($input['phone'] ?? ''));
        if ($phone !== '') {
            if (mb_strlen($phone) < self::LIMITS['phone'][0]) {
                $errors['phone'] = 'Le numéro de téléphone est trop court.';
            } elseif (mb_strlen($phone) > self::LIMITS['phone'][1]) {
                $errors['phone'] = 'Le numéro de téléphone est trop long (30 caractères maximum).';
            } elseif (!preg_match('/^[0-9+().\-\s]{6,30}$/', $phone)) {
                $errors['phone'] = 'Le numéro de téléphone contient des caractères non autorisés.';
            }
        }

        $message = trim((string) ($input['message'] ?? ''));
        if (mb_strlen($message) < self::LIMITS['message'][0]) {
            $errors['message'] = 'Votre message doit contenir au moins 10 caractères.';
        } elseif (mb_strlen($message) > self::LIMITS['message'][1]) {
            $errors['message'] = 'Votre message ne doit pas dépasser 2000 caractères.';
        } elseif (mb_check_encoding($message, 'UTF-8') === false) {
            $errors['message'] = 'Votre message contient des caractères non valides.';
        }

        $subject = trim((string) ($input['subject'] ?? ''));
        $subject = preg_replace('/\s+/u', ' ', $subject) ?? '';
        if (mb_strlen($subject) > 120) {
            $errors['subject'] = 'L\'objet ne doit pas dépasser 120 caractères.';
        }

        // Piege a robots : un champ invisible doit rester vide.
        $honeypot = trim((string) ($input['website'] ?? ''));
        if ($honeypot !== '') {
            $errors['website'] = 'Requête rejetée par la protection anti-spam.';
        }

        // Piege temporel : un formulaire envoyee trop vite est probablement automatise.
        $minFill  = (int) app_config('security.form_min_fill_seconds', 0);
        $rendered = $input['rendered_at'] ?? null;
        if ($minFill > 0 && is_numeric($rendered)) {
            $elapsed = time() - (int) $rendered;
            if ($elapsed >= 0 && $elapsed < $minFill) {
                $errors['rendered_at'] = 'Requête rejetée par la protection anti-spam.';
            }
        }

        return [
            'errors' => $errors,
            'data'   => [
                'name'    => $name,
                'email'   => $email,
                'phone'   => $phone !== '' ? $phone : null,
                'subject' => $subject !== '' ? $subject : null,
                'message' => $message,
            ],
        ];
    }

    /**
     * Enregistre la demande (MySQL en priorite, JSONL en secours).
     *
     * @param array<string,mixed> $data
     *
     * @return array{ok:bool,storage:string,id:?int,message:string}
     */
    public static function save(array $data): array
    {
        $pdo = Database::pdo();

        if ($pdo !== null) {
            try {
                $sql = 'INSERT INTO contacts (name, email, phone, subject, message, ip, user_agent, status)
                        VALUES (:name, :email, :phone, :subject, :message, :ip, :user_agent, :status)';

                $statement = $pdo->prepare($sql);
                $statement->execute([
                    ':name'       => (string) $data['name'],
                    ':email'      => (string) $data['email'],
                    ':phone'      => $data['phone'] ?? null,
                    ':subject'    => $data['subject'] ?? null,
                    ':message'    => (string) $data['message'],
                    ':ip'         => substr(client_ip(), 0, 45),
                    ':user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                    ':status'     => 'new',
                ]);

                return [
                    'ok'      => true,
                    'storage' => 'mysql',
                    'id'      => (int) $pdo->lastInsertId(),
                    'message' => 'Votre demande a bien été enregistrée.',
                ];
            } catch (PDOException $e) {
                // On tente le repli JSONL, mais l'erreur MySQL reste tracee.
                error_log('[TT Smart Choice] Echec MySQL sur contacts : ' . $e->getMessage());
            }
        }

        return self::saveToJsonl($data);
    }

    /**
     * Repli : ajout d'une ligne JSON dans storage/contacts.jsonl.
     *
     * @param array<string,mixed> $data
     *
     * @return array{ok:bool,storage:string,id:?int,message:string}
     */
    private static function saveToJsonl(array $data): array
    {
        $file = storage_path('contacts.jsonl');

        if (!is_dir(dirname($file))) {
            @mkdir(dirname($file), 0775, true);
        }

        $record = [
            'id'         => null,
            'name'       => (string) $data['name'],
            'email'      => (string) $data['email'],
            'phone'      => $data['phone'] ?? null,
            'subject'    => $data['subject'] ?? null,
            'message'    => (string) $data['message'],
            'ip'         => substr(client_ip(), 0, 45),
            'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
            'status'     => 'new',
            'created_at' => date('c'),
            'storage'    => 'jsonl',
        ];

        $encoded = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            return [
                'ok'      => false,
                'storage' => 'none',
                'id'      => null,
                'message' => 'Impossible d\'encoder la demande. Veuillez réessayer.',
            ];
        }

        $written = @file_put_contents($file, $encoded . PHP_EOL, FILE_APPEND | LOCK_EX);

        if ($written === false) {
            error_log('[TT Smart Choice] Echec d\'ecriture du fichier de contacts.');

            return [
                'ok'      => false,
                'storage' => 'none',
                'id'      => null,
                'message' => 'Votre demande n\'a pas pu être enregistrée. Veuillez réessayer plus tard.',
            ];
        }

        return [
            'ok'      => true,
            'storage' => 'jsonl',
            'id'      => null,
            'message' => 'Votre demande a bien été enregistrée.',
        ];
    }

    /**
     * Nombre de demandes enregistrees (mode JSONL) - utile pour les tests.
     */
    public static function countJsonl(): int
    {
        $file = storage_path('contacts.jsonl');
        if (!is_readable($file)) {
            return 0;
        }

        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        return $lines === false ? 0 : count($lines);
    }
}
